<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\VolunteerApplication;
use App\Models\VolunteerApplicationAttachment;
use App\Services\AttendanceRecordsService;
use App\Services\DocumentPreviewService;
use App\Services\VolunteerWaitlistService;
use App\Support\NotificationSourceResolver;
use App\Support\NotificationVisibility;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ParticipantController extends Controller
{
    public const MAX_APPLICATION_DOCUMENTS = 5;

    private function ensureParticipant(Request $request): void
    {
        if ($request->user()->role !== 'participant') {
            abort(403, 'Unauthorized');
        }
    }

    private function participantOpportunities()
    {
        return Announcement::whereNotNull('project_id')
            ->whereNull('archived_at')
            ->whereNotNull('slots_needed')
            ->where('category', 'Volunteer recruitment')
            ->where('status', 'published')
            ->whereHas('project', fn ($query) => $query->clearedForActivity());
    }

    private function participantAnnouncements()
    {
        return Announcement::where('status', 'published')
            ->whereNull('archived_at')
            ->where(function ($query) {
                $query->whereNull('category')
                    ->orWhere('category', '<>', 'Volunteer recruitment');
            })
            ->where(function ($query) {
                $query->whereNull('project_id')
                    ->orWhereHas('project', fn ($project) => $project->whereIn('status', ['approved', 'csa_cleared']));
            });
    }

    private function filterParticipantOpportunitiesByStatus($query, string $status, string $today)
    {
        if ($status === '') {
            return $query;
        }

        $approvedCountSql = '(SELECT COUNT(*) FROM volunteer_applications
            WHERE volunteer_applications.announcement_id = announcements.id
            AND volunteer_applications.status = ?)';
        $deadlineOpen = fn ($builder) => $builder->where(function ($builder) {
            $builder->whereNull('application_deadline')
                ->orWhere('application_deadline', '>=', now());
        });
        $hasCapacity = fn ($builder) => $builder->whereRaw('announcements.slots_needed > '.$approvedCountSql, ['approved']);

        if ($status === 'waitlist') {
            $deadlineOpen($query);

            return $query->where(fn ($builder) => $builder
                ->whereRaw('announcements.slots_needed <= '.$approvedCountSql, ['approved'])
                ->orWhereHas('applications', fn ($applications) => $applications->where('status', 'waitlisted')))
                ->where(fn ($builder) => $builder->whereNull('event_date')->orWhere('event_date', '>', now('Asia/Manila')->format('Y-m-d H:i:s')));
        }

        if ($status === 'closed') {
            return $query->where(function ($builder) use ($today, $approvedCountSql) {
                $builder->where('application_deadline', '<', now())
                    ->orWhereDate('event_date', '<', $today)
                    ->orWhereRaw('announcements.slots_needed <= '.$approvedCountSql, ['approved']);
            });
        }

        $deadlineOpen($query);
        $hasCapacity($query);

        if ($status === 'ongoing') {
            return $query
                ->where('event_date', '>=', $today.' 00:00:00')
                ->where('event_date', '<=', now());
        }

        return $query->where(function ($builder) {
            $builder->whereNull('event_date')
                ->orWhere('event_date', '>', now());
        });
    }

    public function dashboard(Request $request)
    {
        $this->ensureParticipant($request);
        $user = $request->user();

        $applications = VolunteerApplication::where('user_id', $user->id)
            ->with('announcement.project', 'announcement.creator')
            ->get();

        $pendingCount = $applications->where('status', 'pending')->count();
        $approvedCount = $applications->where('status', 'approved')->count();

        $nextEnrolled = $applications->where('status', 'approved')
            ->filter(fn ($a) => $a->announcement && $a->announcement->event_date && $a->announcement->event_date->isFuture())
            ->sortBy(fn ($a) => $a->announcement->event_date)
            ->first();
        $upcomingCount = $applications->where('status', 'approved')
            ->filter(fn ($a) => $a->announcement && $a->announcement->event_date && $a->announcement->event_date->isFuture())
            ->count();

        $feedPreview = $this->filterParticipantOpportunitiesByStatus(
            $this->participantOpportunities(),
            'open',
            now()->toDateString()
        )
            ->withCount(['applications as approved_volunteers' => fn ($query) => $query->where('status', 'approved')])
            ->with('project', 'creator')
            ->orderByDesc('published_at')
            ->take(4)
            ->get();
        $participantAnnouncements = $this->participantAnnouncements()
            ->with('project', 'creator')
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        $monthStart = now()->startOfMonth()->subMonths(5);
        $participationByMonth = collect();
        $attendanceRecords = AttendanceRecord::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.session_id')
            ->leftJoin('projects', 'projects.id', '=', 'attendance_sessions.project_id')
            ->where('attendance_records.user_id', $user->id)
            ->whereBetween('attendance_sessions.opens_at', [$monthStart, now()])
            ->where(function ($query) {
                $query->whereNotNull('attendance_records.check_in_at')
                    ->orWhere(function ($query) {
                        $query->where('attendance_records.attendance_source', 'qr')
                            ->whereIn('attendance_records.status', ['valid', 'completed'])
                            ->whereNotNull('attendance_records.scanned_at');
                    })
                    ->orWhere(function ($query) {
                        $query->whereIn('attendance_records.attendance_source', AttendanceRecord::CSV_SOURCES)
                            ->where(function ($query) {
                                $query->where('attendance_records.check_in_status', 'Present')
                                    ->orWhere('attendance_records.check_out_status', 'Present');
                            });
                    });
            })
            ->get([
                'attendance_sessions.project_id',
                'projects.created_by as organization_id',
                'attendance_sessions.opens_at',
            ]);
        $organizationsSupported = $attendanceRecords->pluck('organization_id')->filter()->unique()->count();

        // The HoloJourney renderer receives only the participant's verified,
        // latest attendance decisions. Keep this payload separate from the
        // existing summary query so the rest of the dashboard remains stable.
        $verifiedAttendance = Schema::hasTable('project_participant_enrollments')
            ? app(AttendanceRecordsService::class)
                ->entries(['participant_kind' => 'account', 'participant_id' => $user->id])
                ->where('has_attended', 1)
                ->whereBetween('session_date', [$monthStart, now()])
                ->orderBy('session_date')
                ->get(['project_id', 'activity', 'initiator', 'session_date', 'status', 'source', 'record_id'])
                ->sortByDesc('session_date')
                ->unique('project_id')
                ->sortBy('session_date')
                ->values()
            : $attendanceRecords->map(fn ($record) => (object) [
                'project_id' => $record->project_id,
                'activity' => 'Activity',
                'initiator' => 'Community organization',
                'session_date' => $record->opens_at,
                'status' => 'attended',
                'source' => 'verified',
                'record_id' => null,
            ])->sortByDesc('session_date')->unique('project_id')->sortBy('session_date')->values();

        $holoJourneyMonths = collect(range(0, 5))->map(function (int $offset) use ($monthStart, $verifiedAttendance) {
            $month = $monthStart->copy()->addMonths($offset);
            $monthKey = $month->format('Y-m');

            return [
                'key' => $monthKey,
                'short' => $month->format('M'),
                'label' => $month->format('F'),
                'count' => $verifiedAttendance->filter(fn ($record) => Carbon::parse($record->session_date)->format('Y-m') === $monthKey)->count(),
            ];
        })->values();

        $holoJourneyRecords = $verifiedAttendance->map(fn ($record) => [
            'id' => (int) $record->record_id,
            'project_id' => (int) $record->project_id,
            'title' => $record->activity ?: 'Activity',
            'organization' => $record->initiator ?: 'Community organization',
            'date' => Carbon::parse($record->session_date)->toIso8601String(),
            'month' => Carbon::parse($record->session_date)->format('Y-m'),
            'status' => ucfirst((string) ($record->status ?: 'attended')),
            'source' => ucfirst((string) ($record->source ?: 'verified')),
            'url' => route('participant.attendance'),
        ])->values()->all();

        $holoUpcoming = $nextEnrolled?->announcement ? [
            'title' => $nextEnrolled->announcement->title,
            'date' => $nextEnrolled->announcement->event_date?->toIso8601String(),
            'organization' => $nextEnrolled->announcement->creator?->organization_name
                ?: $nextEnrolled->announcement->creator?->name
                ?: 'Community organization',
            'location' => $nextEnrolled->announcement->event_location,
            'url' => route('participant.activities.show', $nextEnrolled->announcement),
        ] : null;

        $participationMonths = collect(range(0, 5))
            ->map(function (int $offset) use ($monthStart) {
                $month = $monthStart->copy()->addMonths($offset);

                return [
                    'key' => $month->format('Y-m'),
                    'label' => $month->format('M'),
                    'count' => 0,
                    'bar_height' => 0,
                    'bar_x' => 35 + ($offset * 88),
                ];
            });

        foreach ($attendanceRecords as $record) {
            $monthKey = Carbon::parse($record->opens_at)->format('Y-m');
            $participationByMonth->put(
                $monthKey,
                $participationByMonth->get($monthKey, collect())->push($record->project_id)->unique()
            );
        }

        $participationMonths = $participationMonths->map(function (array $month) use ($participationByMonth) {
            $month['count'] = $participationByMonth->get($month['key'], collect())->count();

            return $month;
        });

        $maxMonthlyActivities = max(1, (int) $participationMonths->max('count'));
        $participationMonths = $participationMonths->map(function (array $month) use ($maxMonthlyActivities) {
            $month['bar_height'] = $month['count'] > 0
                ? max(4, (int) round($month['count'] / $maxMonthlyActivities * 118))
                : 0;

            return $month;
        });

        $dashboardNotifications = NotificationVisibility::query($user)->latest()->take(3)->get();

        return view('PARTICIPANT.dashboard', [
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'totalApplications' => $applications->count(),
            'nextEnrolled' => $nextEnrolled,
            'feedPreview' => $feedPreview,
            'participantAnnouncements' => $participantAnnouncements,
            'participationMonths' => $participationMonths,
            'totalAttendedActivities' => $participationMonths->sum('count'),
            'organizationsSupported' => $organizationsSupported,
            'upcomingCount' => $upcomingCount,
            'completedActivityCount' => $participationMonths->sum('count'),
            'ongoingActivityCount' => 0,
            'involvementTotal' => $participationMonths->sum('count') + $upcomingCount,
            'timelineActivities' => collect(),
            'dashboardNotifications' => $dashboardNotifications,
            'notificationSources' => NotificationSourceResolver::for($dashboardNotifications),
            'holoJourney' => [
                'months' => $holoJourneyMonths->all(),
                'records' => $holoJourneyRecords,
                'upcoming' => $holoUpcoming,
                'preferenceKey' => 'projectlink:participant-holojourney-'.$user->id,
            ],
        ]);
    }

    public function feed(Request $request)
    {
        $this->ensureParticipant($request);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:open,ongoing,closed,waitlist'],
        ]);
        $search = trim($filters['q'] ?? '');
        $today = now()->toDateString();

        $opportunitiesQuery = $this->participantOpportunities();
        $savedOnly = $request->routeIs('participant.saved');
        if ($savedOnly) {
            $opportunitiesQuery->whereHas('savedBy', fn ($query) => $query->where('users.id', $request->user()->id));
        }
        $categories = (clone $opportunitiesQuery)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $filteredOpportunities = $opportunitiesQuery
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%')
                        ->orWhere('event_location', 'like', '%'.$search.'%')
                        ->orWhereHas('creator', fn ($creator) => $creator
                            ->where('organization_name', 'like', '%'.$search.'%')
                            ->orWhere('name', 'like', '%'.$search.'%'));
                });
            })
            ->when(filled($filters['category'] ?? null), fn ($query) => $query->where('category', $filters['category']));

        $statusCounts = [
            'all' => (clone $filteredOpportunities)->count(),
            'open' => $this->filterParticipantOpportunitiesByStatus(clone $filteredOpportunities, 'open', $today)->count(),
            'ongoing' => $this->filterParticipantOpportunitiesByStatus(clone $filteredOpportunities, 'ongoing', $today)->count(),
            'closed' => $this->filterParticipantOpportunitiesByStatus(clone $filteredOpportunities, 'closed', $today)->count(),
            'waitlist' => $this->filterParticipantOpportunitiesByStatus(clone $filteredOpportunities, 'waitlist', $today)->count(),
        ];
        $selectedStatus = $filters['status'] ?? '';

        $opportunities = $this->filterParticipantOpportunitiesByStatus(clone $filteredOpportunities, $selectedStatus, $today)
            ->withCount([
                'applications as approved_volunteers' => fn ($query) => $query->where('status', 'approved'),
                'applications as waitlisted_volunteers' => fn ($query) => $query->where('status', 'waitlisted'),
            ])
            ->with('project', 'creator')
            ->orderByDesc('published_at')
            ->paginate(10)
            ->withQueryString();
        $applicationStatuses = VolunteerApplication::where('user_id', $request->user()->id)
            ->whereIn('status', ['pending', 'approved', 'waitlisted'])
            ->whereIn('announcement_id', $opportunities->getCollection()->pluck('id'))
            ->pluck('status', 'announcement_id');
        $savedIds = $request->user()->savedActivities()
            ->whereIn('announcements.id', $opportunities->getCollection()->pluck('id'))->pluck('announcements.id');

        return view('PARTICIPANT.feed', [
            'opportunities' => $opportunities,
            'applicationStatuses' => $applicationStatuses,
            'savedIds' => $savedIds,
            'savedOnly' => $savedOnly,
            'feedRoute' => $savedOnly ? 'participant.saved' : 'participant.activities',
            'categories' => $categories,
            'statusCounts' => $statusCounts,
            'filters' => [
                'q' => $search,
                'category' => $filters['category'] ?? '',
                'status' => $selectedStatus,
            ],
        ]);
    }

    private function participantAnnouncementIsViewable(Request $request, Announcement $announcement): bool
    {
        $this->ensureParticipant($request);
        abort_if($announcement->archived_at !== null, 404);

        $isGeneralAnnouncement = $announcement->category === 'General'
            && ($announcement->project_id === null
                || ($announcement->project
                    && in_array($announcement->project->status, ['approved', 'csa_cleared'], true)));
        $isRecruitmentAnnouncement = $announcement->category === 'Volunteer recruitment'
            && $announcement->project_id !== null
            && $announcement->project
            && $announcement->project->canConductActivity();

        $isParticipantApplication = VolunteerApplication::where('announcement_id', $announcement->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if (
            (! $isParticipantApplication && $announcement->status !== 'published')
            || (! $isParticipantApplication && ! $isGeneralAnnouncement && ! $isRecruitmentAnnouncement)
        ) {
            abort(404);
        }

        return $isRecruitmentAnnouncement;
    }

    private function participantViewableAttachment(
        Request $request,
        Announcement $announcement,
        AnnouncementAttachment $attachment
    ): AnnouncementAttachment {
        $this->participantAnnouncementIsViewable($request, $announcement);
        abort_unless($attachment->announcement_id === $announcement->id, 404);
        abort_if($attachment->archived_at !== null, 404);

        return $attachment;
    }

    public function previewActivityAttachmentContent(
        Request $request,
        Announcement $announcement,
        AnnouncementAttachment $attachment,
        DocumentPreviewService $documents
    ) {
        $attachment = $this->participantViewableAttachment($request, $announcement, $attachment);

        return $documents->response($attachment);
    }

    public function downloadActivityAttachment(
        Request $request,
        Announcement $announcement,
        AnnouncementAttachment $attachment,
        DocumentPreviewService $documents
    ) {
        $attachment = $this->participantViewableAttachment($request, $announcement, $attachment);

        return $documents->response($attachment, true);
    }

    public function show(Request $request, Announcement $announcement)
    {
        $isRecruitmentAnnouncement = $this->participantAnnouncementIsViewable($request, $announcement);
        $announcement->load(['project', 'creator', 'attachments' => fn ($query) => $query->visible()]);

        $myApplication = VolunteerApplication::where('announcement_id', $announcement->id)
            ->where('user_id', $request->user()->id)
            ->first();

        return view('PARTICIPANT.activity_show', [
            'announcement' => $announcement,
            'myApplication' => $myApplication,
            'isSaved' => $isRecruitmentAnnouncement && $request->user()->savedActivities()->where('announcements.id', $announcement->id)->exists(),
        ]);
    }

    public function saveActivity(Request $request, Announcement $announcement)
    {
        $this->ensureParticipant($request);
        abort_unless($this->participantOpportunities()->whereKey($announcement->id)->exists(), 404);

        DB::table('saved_activities')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'announcement_id' => $announcement->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Activity saved. Find it in Saved Activities.');
    }

    public function unsaveActivity(Request $request, Announcement $announcement)
    {
        $this->ensureParticipant($request);
        DB::table('saved_activities')->where('user_id', $request->user()->id)
            ->where('announcement_id', $announcement->id)->delete();

        return back()->with('status', 'Activity removed from Saved Activities.');
    }

    public function apply(
        Request $request,
        Announcement $announcement,
        VolunteerWaitlistService $waitlists,
        DocumentPreviewService $documents
    )
    {
        $this->ensureParticipant($request);
        $user = $request->user();

        if (
            $announcement->archived_at !== null
            || $announcement->status !== 'published'
            || $announcement->category !== 'Volunteer recruitment'
            || $announcement->project_id === null
            || $announcement->slots_needed === null
            || ! $announcement->project()->clearedForActivity()->exists()
        ) {
            abort(404);
        }

        if ($announcement->application_deadline && $announcement->application_deadline->lt(now())) {
            return back()->withErrors(['apply' => 'The application deadline for this activity has passed.']);
        }

        if ($announcement->eventHasPassed()) {
            return back()->withErrors(['apply' => 'This activity has already started. Applications are closed.']);
        }

        $existing = VolunteerApplication::where('announcement_id', $announcement->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && in_array($existing->status, ['pending', 'approved', 'waitlisted'])) {
            return back()->withErrors(['apply' => 'You have already applied to this activity.']);
        }

        $request->validate([
            'documents' => 'required|array|min:1|max:'.self::MAX_APPLICATION_DOCUMENTS,
            'documents.*' => 'file|mimes:pdf,doc,docx,xls,xlsx|max:5120',
        ], [
            'documents.required' => 'Please upload at least one supporting document (e.g. parental consent form).',
            'documents.max' => 'You may upload up to '.self::MAX_APPLICATION_DOCUMENTS.' documents.',
            'documents.*.mimes' => 'Documents must be PDF, DOC, DOCX, XLS, or XLSX files.',
        ]);

        $newPaths = [];
        try {
            $result = DB::transaction(function () use ($request, $announcement, $user, $documents, &$newPaths): array {
                // Serialize submissions, approvals and withdrawals on the same activity.
                $lockedAnnouncement = $this->participantOpportunities()->whereKey($announcement->id)->lockForUpdate()->firstOrFail();
                if (! $lockedAnnouncement->recruitmentIsOpen()) {
                    return ['error' => 'Applications and the waitlist are closed for this activity.'];
                }

                $application = VolunteerApplication::where('announcement_id', $announcement->id)
                    ->where('user_id', $user->id)->lockForUpdate()->first();
                if ($application && in_array($application->status, ['pending', 'approved', 'waitlisted'], true)) {
                    return ['error' => 'You have already applied to this activity.'];
                }

                $joinWaitlist = $lockedAnnouncement->isFull()
                    || $lockedAnnouncement->applications()->where('status', 'waitlisted')->exists();
                $oldPaths = $application ? $application->attachments()->pluck('file_path')->all() : [];
                $application ??= new VolunteerApplication(['announcement_id' => $announcement->id, 'user_id' => $user->id]);
                $application->fill([
                    'status' => $joinWaitlist ? 'waitlisted' : 'pending',
                    'queued_at' => now(),
                    'decision_notes' => null,
                    'decided_by' => null,
                    'decided_at' => null,
                ])->save();
                $application->attachments()->delete();

                foreach ($request->file('documents') as $file) {
                    $attachment = $application->attachments()->make([
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                    $documents->storeUpload($file, $attachment, 'volunteer_documents');
                    $newPaths[] = $attachment->file_path;
                }

                $application->setRelation('announcement', $lockedAnnouncement->load('project', 'creator'));

                return ['application' => $application, 'old_paths' => $oldPaths];
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }

        if (isset($result['error'])) {
            return back()->withErrors(['apply' => $result['error']]);
        }

        Storage::disk('local')->delete($result['old_paths']);
        $application = $result['application'];
        $waitlists->notifyApplicationReceived($application, $user);

        return redirect()->route('participant.activities.show', $announcement)->with('status',
            $application->status === 'waitlisted'
                ? 'You joined the waitlist. A place is confirmed only after organizer approval.'
                : 'Application submitted. You will be notified once it is reviewed.');
    }

    public function myApplications(Request $request)
    {
        $this->ensureParticipant($request);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'organization' => ['nullable', Rule::in(['co_curricular', 'extra_curricular'])],
            'status' => ['nullable', Rule::in(['pending', 'waitlisted', 'approved', 'declined', 'withdrawn'])],
            'date' => ['nullable', Rule::in(['upcoming', 'past', 'unscheduled'])],
        ]);

        $userId = $request->user()->id;
        $search = trim($filters['search'] ?? '');
        $organization = $filters['organization'] ?? '';
        $status = $filters['status'] ?? '';
        $date = $filters['date'] ?? '';
        $today = now('Asia/Manila')->toDateString();

        $applications = VolunteerApplication::query()
            ->where('user_id', $userId)
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';

                $query->whereHas('announcement', function ($announcement) use ($needle) {
                    $announcement->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereHas('creator', fn ($creator) => $creator->whereRaw(
                            'LOWER(COALESCE(organization_name, name)) LIKE ?', [$needle]
                        ));
                });
            })
            ->when($organization !== '', fn ($query) => $query->whereHas(
                'announcement.creator',
                fn ($creator) => $creator->where('org_classification', $organization)
            ))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($date === 'upcoming', fn ($query) => $query->whereHas(
                'announcement',
                fn ($announcement) => $announcement->whereDate('event_date', '>=', $today)
            ))
            ->when($date === 'past', fn ($query) => $query->whereHas(
                'announcement',
                fn ($announcement) => $announcement->whereNotNull('event_date')->whereDate('event_date', '<', $today)
            ))
            ->when($date === 'unscheduled', fn ($query) => $query->whereHas(
                'announcement',
                fn ($announcement) => $announcement->whereNull('event_date')
            ))
            ->with('announcement.project', 'announcement.creator', 'attachments')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $attendedProjectIds = DB::table('attendance_records as records')
            ->join('attendance_sessions as sessions', 'sessions.id', '=', 'records.session_id')
            ->where('records.user_id', $userId)
            ->whereNotNull('sessions.project_id');
        $this->whereCheckInRecorded($attendedProjectIds, 'records.');

        return view('PARTICIPANT.applications', [
            'applications' => $applications,
            'attendedProjectIds' => $attendedProjectIds->distinct()->pluck('sessions.project_id'),
            'filters' => [
                'search' => $search,
                'organization' => $organization,
                'status' => $status,
                'date' => $date,
            ],
            'hasApplicationFilters' => $search !== '' || $organization !== '' || $status !== '' || $date !== '',
        ]);
    }

    public function attendanceHistory(Request $request)
    {
        $this->ensureParticipant($request);

        $records = AttendanceRecord::query()
            ->where('user_id', $request->user()->id)
            ->where(function ($query) {
                $query->whereNotNull('check_in_at')
                    ->orWhere(function ($query) {
                        $query->where('attendance_source', 'qr')
                            ->whereIn('status', ['valid', 'completed'])
                            ->whereNotNull('scanned_at');
                    })
                    ->orWhereIn('attendance_source', AttendanceRecord::CSV_SOURCES);
            })
            ->with('session.project')
            ->orderByDesc('check_in_at')
            ->orderByDesc('scanned_at')
            ->paginate(10)->withQueryString();

        return view('PARTICIPANT.attendance_history', ['records' => $records]);
    }

    public function withdraw(Request $request, VolunteerApplication $application, VolunteerWaitlistService $waitlists)
    {
        $this->ensureParticipant($request);

        $result = DB::transaction(function () use ($request, $application): array {
            $announcement = Announcement::whereKey($application->announcement_id)->lockForUpdate()->firstOrFail();
            $lockedApplication = VolunteerApplication::whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplication->user_id !== $request->user()->id) {
                abort(403);
            }

            if (! in_array($lockedApplication->status, ['pending', 'approved', 'waitlisted'], true)) {
                return ['status' => 'unavailable'];
            }

            $projectId = $lockedApplication->announcement()->value('project_id');
            if ($lockedApplication->status !== 'waitlisted' && $projectId && $this->hasCheckInAttendance($lockedApplication->user_id, $projectId)) {
                return ['status' => 'attended'];
            }

            $wasApproved = $lockedApplication->status === 'approved';
            $lockedApplication->update(['status' => 'withdrawn']);

            return ['status' => 'withdrawn', 'was_approved' => $wasApproved, 'announcement' => $announcement];
        });

        if ($result['status'] === 'attended') {
            return back()->withErrors([
                'withdraw' => 'This application can no longer be withdrawn because attendance has been recorded for this activity.',
            ]);
        }

        if ($result['status'] !== 'withdrawn') {
            return back()->withErrors(['withdraw' => 'This application can no longer be withdrawn.']);
        }

        if ($result['was_approved']) {
            $waitlists->notifyVacancy($result['announcement'], $request->user());
        }

        return redirect()->route('participant.applications')->with('status', 'Application withdrawn.');
    }

    private function hasCheckInAttendance(int $userId, int $projectId): bool
    {
        $query = AttendanceRecord::query()
            ->where('user_id', $userId)
            ->whereHas('session', fn ($session) => $session->where('project_id', $projectId));

        $this->whereCheckInRecorded($query);

        return $query->exists();
    }

    private function whereCheckInRecorded($query, string $prefix = '')
    {
        return $query->where(function ($attendance) use ($prefix) {
            $attendance->whereNotNull($prefix.'check_in_at')
                ->orWhere(function ($attendance) use ($prefix) {
                    $attendance->where($prefix.'attendance_source', 'qr')
                        ->whereIn($prefix.'status', ['valid', 'completed'])
                        ->whereNotNull($prefix.'scanned_at');
                })
                ->orWhere(function ($attendance) use ($prefix) {
                    $attendance->whereIn($prefix.'attendance_source', AttendanceRecord::CSV_SOURCES)
                        ->where($prefix.'check_in_status', 'Present');
                });
        });
    }

    public function scanner(Request $request)
    {
        $this->ensureParticipant($request);

        return view('PARTICIPANT.scanner');
    }

    /**
     * Fallback for when the camera can't be used: accepts a pasted scan link
     * or raw token, pulls out the 40-char token, and hands off to the
     * existing geolocation-capture flow in AttendanceController.
     */
    public function resolveScan(Request $request)
    {
        $this->ensureParticipant($request);

        $code = trim((string) $request->query('code', ''));

        $token = $code;
        if (filter_var($code, FILTER_VALIDATE_URL)) {
            $path = parse_url($code, PHP_URL_PATH);
            $token = preg_match('#^/attendance/scan/([a-zA-Z0-9]{40})/?$#', (string) $path, $matches)
                ? $matches[1] : '';
        }

        if (preg_match('/^[a-zA-Z0-9]{40}$/', $token)
            && AttendanceSession::where('qr_token', $token)->exists()) {
            return redirect()->route('attendance.scan.view', ['token' => $token]);
        }

        return redirect()->route('participant.scanner')
            ->withErrors(['code' => "That doesn't look like a valid attendance QR code or link. Please try again."]);
    }

    /**
     * Supporting documents (e.g. parental consent) are private — only the
     * applicant themselves or the org reviewing their application may
     * view or download them. Not gated to the participant role since orgs need it too.
     */
    public function viewDocument(Request $request, VolunteerApplicationAttachment $attachment, DocumentPreviewService $documents)
    {
        $application = $attachment->application()->with('announcement', 'applicant')->first();
        $this->authorizeDocumentAccess($application, $request->user()->id);

        $isReviewingOrg = $application->announcement?->created_by === $request->user()->id;

        return response()->view('volunteer_applications.document_preview', [
            'attachment' => $attachment,
            'application' => $application,
            'extension' => strtoupper(pathinfo($attachment->original_name, PATHINFO_EXTENSION)),
            'previewKind' => $documents->previewKind($attachment->original_name),
            'contentUrl' => route('volunteer_applications.documents.content', $attachment),
            'downloadUrl' => route('volunteer_applications.documents.download', $attachment),
            'backUrl' => $isReviewingOrg
                ? route('student_org.volunteers.show', $application->announcement)
                : route('participant.applications'),
            'backLabel' => $isReviewingOrg ? 'Back to applicants' : 'Back to my applications',
        ], 200, ['Cache-Control' => 'private, no-store, max-age=0']);
    }

    public function documentContent(Request $request, VolunteerApplicationAttachment $attachment, DocumentPreviewService $documents)
    {
        $application = $attachment->application()->with('announcement')->first();
        $this->authorizeDocumentAccess($application, $request->user()->id);

        return $documents->response($attachment);
    }

    public function downloadDocument(
        Request $request,
        VolunteerApplicationAttachment $attachment,
        DocumentPreviewService $documents
    )
    {
        $user = $request->user();
        $application = $attachment->application()->with('announcement')->first();

        $this->authorizeDocumentAccess($application, $user->id);

        return $documents->response($attachment, true);
    }

    private function authorizeDocumentAccess(?VolunteerApplication $application, int $userId): void
    {
        $isOwner = $application && $application->user_id === $userId;
        $isReviewingOrg = $application
            && $application->announcement
            && $application->announcement->created_by === $userId;

        abort_unless($isOwner || $isReviewingOrg, 403);
    }
}
