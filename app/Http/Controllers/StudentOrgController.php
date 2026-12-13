<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Project;
use App\Models\Template;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\VolunteerWaitlistService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class StudentOrgController extends Controller
{
    protected function ensureOrg(Request $request)
    {
        if (! in_array($request->user()->role, ['student_org', 'college_department'])) {
            abort(403, 'Unauthorized');
        }
    }

    public function index(Request $request)
    {
        $this->ensureOrg($request);

        $user = $request->user();

        $proposalCounts = Project::where('created_by', $user->id)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        // The status breakdown visualization uses the same owner-scoped query
        // as the dashboard metrics, but keeps each real proposal so a floor in
        // HoloCity can open the existing tracking page.
        $proposalRecords = Project::where('created_by', $user->id)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'title', 'status', 'created_at', 'updated_at']);

        $projectsAwaitingSecretary = $proposalCounts['submitted'] ?? 0;
        $projectsAwaitingCoordinator = $proposalCounts['endorsed_by_secretary'] ?? 0;
        $projectsAwaitingCelpHead = $proposalCounts['endorsed_by_coordinator'] ?? 0;
        $projectsAwaitingCsa = $proposalCounts['approved'] ?? 0;
        $approvedActivities = $proposalCounts['csa_cleared'] ?? 0;
        $totalProposals = array_sum($proposalCounts);
        $projectsInReview = $projectsAwaitingSecretary
            + $projectsAwaitingCoordinator
            + $projectsAwaitingCelpHead
            + $projectsAwaitingCsa;
        $projectsReturned = array_sum(array_intersect_key($proposalCounts, array_flip([
            'returned_by_secretary',
            'returned_by_coordinator',
            'returned_by_celp_head',
            'returned_by_csa',
        ])));

        $workflowStages = [
            ['key' => 'secretary', 'label' => 'CELP Secretary', 'count' => $projectsAwaitingSecretary, 'color' => '#c98208'],
            ['key' => 'coordinator', 'label' => 'CELP Coordinator', 'count' => $projectsAwaitingCoordinator, 'color' => '#2563eb'],
            ['key' => 'celp_head', 'label' => 'CELP Head', 'count' => $projectsAwaitingCelpHead, 'color' => '#7c3aed'],
            ['key' => 'csa', 'label' => 'CSA Director', 'count' => $projectsAwaitingCsa, 'color' => '#078d70'],
            ['key' => 'approved', 'label' => 'Fully approved', 'count' => $approvedActivities, 'color' => '#0f766e'],
            ['key' => 'returned', 'label' => 'Returned for updates', 'count' => $projectsReturned, 'color' => '#d94e74'],
        ];
        $workflowTotal = array_sum(array_column($workflowStages, 'count'));
        foreach ($workflowStages as $index => $stage) {
            $workflowStages[$index]['percent'] = $workflowTotal > 0
                ? (int) round($stage['count'] / $workflowTotal * 100)
                : 0;
        }

        $trendStart = now()->startOfMonth()->subMonths(5);
        $trendProjects = Project::where('created_by', $user->id)
            ->where('created_at', '>=', $trendStart)
            ->get(['created_at', 'status']);
        $projectTrend = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $month = now()->startOfMonth()->subMonths($offset);
            $projectsInMonth = $trendProjects->filter(
                fn (Project $project) => $project->created_at->format('Y-m') === $month->format('Y-m')
            );

            $projectTrend[] = [
                'label' => $month->format('M'),
                'approved' => $projectsInMonth->filter(
                    fn (Project $project) => in_array($project->status, ['approved', 'csa_cleared'], true)
                )->count(),
                'pending' => $projectsInMonth->filter(
                    fn (Project $project) => in_array($project->status, [
                        'submitted',
                        'endorsed_by_secretary',
                        'endorsed_by_coordinator',
                    ], true)
                )->count(),
                'returned' => $projectsInMonth->filter(
                    fn (Project $project) => str_starts_with($project->status, 'returned_by_')
                )->count(),
            ];
        }

        $templates = Template::with('uploader')->orderBy('created_at', 'desc')->take(4)->get();

        $latestProject = Project::where('created_by', $user->id)
            ->orderBy('updated_at', 'desc')
            ->first();

        $latestProjectStatusLabel = null;
        $latestProjectNextStep = null;

        if ($latestProject) {
            switch ($latestProject->status) {
                case 'submitted':
                    $latestProjectStatusLabel = 'Awaiting CELP Secretary review';
                    $latestProjectNextStep = 'Prepare to respond to secretary comments and requested updates.';
                    break;
                case 'endorsed_by_secretary':
                    $latestProjectStatusLabel = 'Awaiting CELP Coordinator review';
                    $latestProjectNextStep = 'Your proposal is now with the CELP Coordinator for second checking.';
                    break;
                case 'endorsed_by_coordinator':
                    $latestProjectStatusLabel = 'Awaiting CELP Head review';
                    $latestProjectNextStep = 'Your proposal has been endorsed by the CELP Coordinator and is now with the CELP Head for final CELP checking.';
                    break;
                case 'approved':
                    $latestProjectStatusLabel = 'Awaiting CSA Director compliance review';
                    $latestProjectNextStep = 'Your proposal has been approved by the CELP Head and is now with the CSA Director for final compliance clearance.';
                    break;
                case 'csa_cleared':
                    $latestProjectStatusLabel = 'Fully approved';
                    $latestProjectNextStep = 'Your activity is fully approved and may proceed.';
                    break;
                default:
                    $latestProjectStatusLabel = ucwords(str_replace('_', ' ', $latestProject->status));
                    $latestProjectNextStep = 'Review the proposal status and follow the next CELP step.';
                    break;
            }
        }

        return view('STUDENT_ORGANIZATION_PRESIDENT.dashboard', [
            'totalProposals' => $totalProposals,
            'projectsInReview' => $projectsInReview,
            'projectsReturned' => $projectsReturned,
            'projectsAwaitingSecretary' => $projectsAwaitingSecretary,
            'projectsAwaitingCoordinator' => $projectsAwaitingCoordinator,
            'projectsAwaitingCelpHead' => $projectsAwaitingCelpHead,
            'projectsAwaitingCsa' => $projectsAwaitingCsa,
            'approvedActivities' => $approvedActivities,
            'workflowStages' => $workflowStages,
            'workflowTotal' => $workflowTotal,
            'proposalRecords' => $proposalRecords,
            'projectTrend' => $projectTrend,
            'templates' => $templates,
            'latestProject' => $latestProject,
            'latestProjectStatusLabel' => $latestProjectStatusLabel,
            'latestProjectNextStep' => $latestProjectNextStep,
        ]);
    }

    public function dashboardProposalRecords(Request $request)
    {
        $this->ensureOrg($request);

        $stageStatuses = [
            'secretary' => ['submitted'],
            'coordinator' => ['endorsed_by_secretary'],
            'celp_head' => ['endorsed_by_coordinator'],
            'csa' => ['approved'],
            'approved' => ['csa_cleared'],
            'returned' => [
                'returned_by_secretary',
                'returned_by_coordinator',
                'returned_by_celp_head',
                'returned_by_csa',
            ],
        ];
        $stage = strtolower(trim((string) $request->query('stage', '')));
        abort_unless(array_key_exists($stage, $stageStatuses), 404);

        $offset = max(0, (int) $request->query('offset', 0));
        $limit = min(100, max(1, (int) $request->query('limit', 100)));
        $projects = Project::query()
            ->where('created_by', $request->user()->id)
            ->whereIn('status', $stageStatuses[$stage])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->skip($offset)
            ->take($limit)
            ->get(['id', 'title', 'status', 'created_at', 'updated_at']);

        return response()->json([
            'data' => $projects->map(fn (Project $record) => [
                'id' => (int) $record->id,
                'reference' => $record->reference(),
                'title' => $record->title ?: 'Untitled proposal',
                'status' => (string) $record->status,
                'statusLabel' => Project::statusLabel((string) $record->status),
                'createdAt' => $record->created_at?->toIso8601String(),
                'updatedAt' => $record->updated_at?->toIso8601String(),
                'url' => route('projects.tracking.show', $record),
            ])->values(),
            'offset' => $offset,
            'limit' => $limit,
        ]);
    }

    public function proposals(Request $request)
    {
        $this->ensureOrg($request);

        $archived = $request->boolean('archived');
        $search = trim((string) $request->query('search', ''));
        $requestedStatus = strtolower(trim((string) $request->query('status', '')));
        $statusGroup = strtolower(trim((string) $request->query('status_group', '')));
        $from = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('from'))
            ? (string) $request->query('from') : '';
        $to = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('to'))
            ? (string) $request->query('to') : '';

        if (str_starts_with($requestedStatus, 'group:')) {
            $statusGroup = substr($requestedStatus, 6);
            $requestedStatus = '';
        }

        $statusGroup = in_array($statusGroup, ['returned', 'pending', 'approved'], true) ? $statusGroup : '';
        $statusKey = str_replace(' ', '_', $requestedStatus);
        $statusKey = array_key_exists($statusKey, Project::STATUS_LABELS) ? $statusKey : '';
        $statusAliases = [
            'celp_review' => ['endorsed_by_coordinator'],
            'coordinator_review' => ['endorsed_by_secretary'],
            'approved' => ['approved'],
            'rejected' => [],
        ];
        $statusValues = $statusKey !== '' ? [$statusKey] : ($statusAliases[str_replace(' ', '_', $requestedStatus)] ?? []);
        if ($requestedStatus === 'rejected') {
            $statusGroup = 'returned';
        }

        $owned = Project::withTrashed()->where('created_by', $request->user()->id);
        $activeCount = (clone $owned)->whereNull('archived_at')->count();
        $archivedCount = (clone $owned)->whereNotNull('archived_at')->count();
        $projects = Project::query()
            ->where('created_by', $request->user()->id)
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';

                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereRaw("LOWER(REPLACE(status, '_', ' ')) LIKE ?", [$needle]);
                });
            })
            ->when($statusValues !== [], fn ($query) => $query->whereIn('status', $statusValues))
            ->when($statusGroup === 'returned', fn ($query) => $query->where('status', 'like', 'returned_by_%'))
            ->when($statusGroup === 'pending', fn ($query) => $query->whereIn('status', [
                'submitted', 'endorsed_by_secretary', 'endorsed_by_coordinator',
            ]))
            ->when($statusGroup === 'approved', fn ($query) => $query->whereIn('status', ['approved', 'csa_cleared']))
            ->when($from !== '', fn ($query) => $query->where('created_at', '>=', Carbon::createFromFormat('Y-m', $from)->startOfMonth()))
            ->when($to !== '', fn ($query) => $query->where('created_at', '<=', Carbon::createFromFormat('Y-m', $to)->endOfMonth()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('STUDENT_ORGANIZATION_PRESIDENT.proposals', [
            'projects' => $projects,
            'archived' => $archived,
            'activeCount' => $activeCount,
            'archivedCount' => $archivedCount,
            'proposalFilters' => [
                'search' => $search,
                'status' => $requestedStatus,
                'statusKey' => $statusKey,
                'statusGroup' => $statusGroup,
                'from' => $from,
                'to' => $to,
            ],
            'hasProposalFilters' => $search !== '' || $requestedStatus !== '' || $statusGroup !== '' || $from !== '' || $to !== '',
        ]);
    }

    public function csaCompliance(Request $request)
    {
        $this->ensureOrg($request);

        $projects = Project::where('created_by', $request->user()->id)
            ->whereIn('status', ['approved', 'csa_cleared'])
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->paginate(10)
            ->withQueryString();

        if ($projects->count() === 1) {
            return redirect()->route('projects.csa_compliance.show', $projects->first());
        }

        return view('STUDENT_ORGANIZATION_PRESIDENT.csa_compliance', compact('projects'));
    }

    public function announcements(Request $request)
    {
        $this->ensureOrg($request);

        return view('admin.placeholder', [
            'title' => 'Announcements',
            'description' => 'Publish approved activity and volunteer recruitment announcements for your organization.',
        ]);
    }

    public function volunteers(Request $request)
    {
        $this->ensureOrg($request);
        $user = $request->user();

        $announcements = Announcement::where('created_by', $user->id)
            ->whereNotNull('slots_needed')
            ->with('project')
            ->withCount([
                'applications as pending_count' => fn ($q) => $q->where('status', 'pending'),
                'applications as approved_count' => fn ($q) => $q->where('status', 'approved'),
                'applications as waitlisted_count' => fn ($q) => $q->where('status', 'waitlisted'),
            ])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('STUDENT_ORGANIZATION_PRESIDENT.volunteers', ['announcements' => $announcements]);
    }

    public function showVolunteerApplications(Request $request, Announcement $announcement)
    {
        $this->ensureOrg($request);

        if ($announcement->created_by !== $request->user()->id) {
            abort(403);
        }

        $applications = $announcement->applications()->with('applicant', 'attachments')->orderByDesc('created_at')->get();
        $waitlistPositions = $announcement->applications()->where('status', 'waitlisted')
            ->inQueueOrder()->pluck('id')->flip()->map(fn ($index) => $index + 1);
        $applications = $applications->sortBy(fn ($application) => $waitlistPositions->get($application->id, PHP_INT_MAX))->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $applications = new LengthAwarePaginator(
            $applications->forPage($page, 10)->values(),
            $applications->count(),
            10,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
        $applications->withQueryString();

        return view('STUDENT_ORGANIZATION_PRESIDENT.volunteer_applicants', [
            'announcement' => $announcement,
            'applications' => $applications,
            'waitlistPositions' => $waitlistPositions,
            'nextWaitlistedId' => $waitlistPositions->keys()->first(),
            'enrollmentOpen' => $announcement->recruitmentIsOpen(),
        ]);
    }

    public function approveVolunteer(Request $request, VolunteerApplication $application, VolunteerWaitlistService $waitlists)
    {
        $this->ensureOrg($request);
        $user = $request->user();

        $result = DB::transaction(function () use ($application, $user, $waitlists): array {
            $announcement = Announcement::query()
                ->whereKey($application->announcement_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($announcement->created_by !== $user->id) {
                abort(403);
            }

            $lockedApplication = VolunteerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->with('applicant')
                ->firstOrFail();

            if (! in_array($lockedApplication->status, ['pending', 'waitlisted'], true)) {
                return ['status' => 'decided'];
            }

            if (! $announcement->recruitmentIsOpen()) {
                return ['status' => 'closed'];
            }

            if ($announcement->isFull()) {
                return ['status' => 'full'];
            }

            $nextWaitlisted = $announcement->applications()->where('status', 'waitlisted')
                ->inQueueOrder()->lockForUpdate()->first();
            if ($nextWaitlisted && $nextWaitlisted->id !== $lockedApplication->id) {
                return ['status' => 'queue'];
            }

            $lockedApplication->update([
                'status' => 'approved',
                'decision_notes' => null,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);
            $lockedApplication->setRelation('announcement', $announcement->load('project'));

            $waitlistedApplications = collect();
            if ($announcement->fresh()->isFull()) {
                $waitlistedApplications = $waitlists->queuePendingApplications($announcement);
            }

            return [
                'status' => 'approved',
                'application' => $lockedApplication,
                'waitlisted_applications' => $waitlistedApplications,
            ];
        });

        if ($result['status'] === 'decided') {
            return back()->withErrors(['approve' => 'This application has already been decided.']);
        }

        if ($result['status'] === 'full') {
            return back()->withErrors(['approve' => 'No slots remain for this activity.']);
        }

        if ($result['status'] === 'closed') {
            return back()->withErrors(['approve' => 'Recruitment is closed. Applicant records are read-only.']);
        }

        if ($result['status'] === 'queue') {
            return back()->withErrors(['approve' => 'Review the next waitlisted applicant first. You can decline an ineligible applicant to move to the next person.']);
        }

        $application = $result['application'];
        $waitlists->notifyApplicant($application, 'Volunteer application approved', "Your application for \"{$application->announcement->title}\" has been approved.", $user);

        foreach ($result['waitlisted_applications'] as $waiting) {
            $waitlists->notifyApplicant($waiting, 'You are on the volunteer waitlist', "\"{$application->announcement->title}\" is full. You are waitlisted and will be considered in queue order if a slot opens. Organizer approval is required.", $user);
        }

        return back()->with('status', 'Application approved.');
    }

    public function declineVolunteer(Request $request, VolunteerApplication $application, VolunteerWaitlistService $waitlists)
    {
        $this->ensureOrg($request);
        $user = $request->user();
        $result = DB::transaction(function () use ($application, $user): array {
            $announcement = Announcement::whereKey($application->announcement_id)->lockForUpdate()->firstOrFail();
            abort_unless($announcement->created_by === $user->id, 403);
            $lockedApplication = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedApplication->status, ['pending', 'waitlisted'], true)) {
                return ['status' => 'decided'];
            }
            if (! $announcement->recruitmentIsOpen()) {
                return ['status' => 'closed'];
            }
            $lockedApplication->update([
                'status' => 'declined',
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);
            $lockedApplication->setRelation('announcement', $announcement->load('project'));

            return ['status' => 'declined', 'application' => $lockedApplication];
        });

        if ($result['status'] === 'decided') {
            return back()->withErrors(['decline' => 'This application has already been decided.']);
        }

        if ($result['status'] === 'closed') {
            return back()->withErrors(['decline' => 'Recruitment is closed. Applicant records are read-only.']);
        }

        $declined = $result['application'];
        $waitlists->notifyApplicant($declined, 'Volunteer application update', "Your application for \"{$declined->announcement->title}\" was not approved this time.", $user);

        return back()->with('status', 'Application declined.');
    }

    public function attendance(Request $request)
    {
        $this->ensureOrg($request);

        return view('admin.placeholder', [
            'title' => 'Attendance Management',
            'description' => 'Open and close attendance sessions, and generate location-validated QR codes for approved activities.',
        ]);
    }

    // Evaluations moved to EvaluationController; the sidebar route now points
    // there, so the placeholder that used to live here has been removed.

    public function notifications(Request $request)
    {
        $this->ensureOrg($request);

        // Mark unseen returned projects as seen when the user opens the notifications page (only if column exists)
        if (Schema::hasColumn('projects', 'notification_seen_at')) {
            Project::where('created_by', $request->user()->id)
                ->whereIn('status', ['returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa'])
                ->whereNull('notification_seen_at')
                ->update(['notification_seen_at' => now()]);
        }

        $returnedProjects = Project::where('created_by', $request->user()->id)
            ->whereIn('status', ['returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('STUDENT_ORGANIZATION_PRESIDENT.notifications', [
            'returnedProjects' => $returnedProjects,
        ]);
    }
}
