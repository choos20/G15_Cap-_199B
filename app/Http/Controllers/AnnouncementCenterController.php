<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\AnnouncementArchiveService;
use App\Services\AnnouncementCenterService;
use App\Services\DocumentPreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementCenterController extends Controller
{
    public function __construct(
        private readonly AnnouncementCenterService $center,
        private readonly AnnouncementArchiveService $archiveService,
        private readonly DocumentPreviewService $documents,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->validate([
            'tab' => ['nullable', 'in:received,mine'],
        ])['tab'] ?? 'received';

        $received = $this->center->receivedQuery($user)
            ->with(['creator', 'project', 'attachments' => fn ($query) => $query->visible(), 'audiences'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'received_page')
            ->withQueryString();

        $mine = $this->center->mineQuery($user)
            ->with(['creator', 'project', 'attachments' => fn ($query) => $query->visible(), 'audiences'])
            ->withCount([
                'recipients as recipient_count',
                'recipients as readership_count' => fn ($query) => $query->whereNotNull('read_at'),
            ])
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'mine_page')
            ->withQueryString();

        return view('announcement_center.index', [
            'tab' => $tab,
            'received' => $received,
            'mine' => $mine,
            'unreadIds' => $this->center->unreadQuery($user)->pluck('announcements.id')->all(),
            'canPublish' => $this->center->canPublish($user),
            'canManageAll' => $this->center->canManageAll($user),
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! Schema::hasTable('announcement_audiences') || ! Schema::hasTable('announcement_recipients')) {
            return response()->json([
                'unread_count' => 0,
                'can_publish' => $this->center->canPublish($user),
                'can_manage_all' => $this->center->canManageAll($user),
                'received' => [],
            ]);
        }
        $announcements = $this->center->recentReceived($user, 6);

        return response()->json([
            'unread_count' => $this->center->unreadCount($user),
            'can_publish' => $this->center->canPublish($user),
            'can_manage_all' => $this->center->canManageAll($user),
            'received' => $announcements->map(fn (Announcement $announcement) => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'url' => route('announcement_center.show', $announcement),
                'published_at' => optional($announcement->published_at)->diffForHumans(),
                'priority' => $announcement->priority ?: 'normal',
            ])->values(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->center->canPublish($request->user()), 403);

        return view('announcement_center.create', $this->formViewData($request));
    }

    public function previewRecipients(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->center->canPublish($user), 403);

        $validated = $request->validate([
            'audiences' => ['required', 'array', 'min:1', 'max:20'],
            'audiences.*' => ['string', 'max:120'],
            'project_id' => ['nullable', 'integer'],
        ]);
        $specs = $this->normalizeAudienceSpecs($user, $validated['audiences'], $validated['project_id'] ?? null);
        $ids = $this->center->recipientIdsForSpecs($specs, $validated['project_id'] ?? null);

        return response()->json([
            'count' => $ids->count(),
            'audiences' => collect($specs)->map(fn (array $spec) => $this->audienceLabelForSpec($spec))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->center->canPublish($user), 403);

        $validated = $this->validateAnnouncement($request);
        $specs = $this->normalizeAudienceSpecs($user, $validated['audiences'], $validated['project_id'] ?? null);
        $recipientIds = $this->center->recipientIdsForSpecs($specs, $validated['project_id'] ?? null);
        $isPublished = $validated['status'] === 'published';
        $isRecruitment = $validated['category'] === 'Volunteer recruitment';

        $this->requirePublicationConfirmation($request, $isPublished, $recipientIds->count());

        $announcement = DB::transaction(function () use ($request, $validated, $specs, $recipientIds, $user, $isPublished, $isRecruitment): Announcement {
            $isInitiator = in_array($user->role, AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true);
            if ($isInitiator && ($isPublished || $isRecruitment)) {
                $project = Project::query()
                    ->whereKey($validated['project_id'])
                    ->where('created_by', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $project || ($isRecruitment
                    ? ! $this->center->canRecruitForProject($user, $project)
                    : ($isPublished && ! $this->center->canPublishToProject($user, $project)))) {
                    throw ValidationException::withMessages([
                        'project_id' => $isRecruitment
                            ? 'Select your own CELP-approved activity before creating or publishing a recruitment.'
                            : 'The selected activity must have CSA clearance before you can publish.',
                    ]);
                }
            }

            if ($isRecruitment && Announcement::query()
                ->where('project_id', $validated['project_id'])
                ->where('category', 'Volunteer recruitment')
                ->exists()) {
                throw ValidationException::withMessages([
                    'project_id' => 'This activity already has a volunteer-recruitment announcement. Edit the existing announcement instead.',
                ]);
            }

            $announcement = Announcement::create([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'category' => $validated['category'],
                'project_id' => $validated['project_id'] ?? null,
                'created_by' => $user->id,
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'slots_needed' => $isRecruitment ? $validated['slots_needed'] : null,
                'application_deadline' => $isRecruitment && ! empty($validated['application_deadline'])
                    ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['application_deadline'], 'Asia/Manila')->utc()
                    : null,
                'event_date' => $isRecruitment ? ($validated['event_date'] ?? null) : null,
                'event_location' => $isRecruitment ? ($validated['event_location'] ?? null) : null,
                'latitude' => $isRecruitment ? ($validated['latitude'] ?? null) : null,
                'longitude' => $isRecruitment ? ($validated['longitude'] ?? null) : null,
                'published_at' => $isPublished ? now() : null,
            ]);

            $this->replaceAudiences($announcement, $specs);
            $this->storeAttachments($request, $announcement);

            if ($isPublished) {
                $this->center->syncRecipients($announcement->load('audiences'));
            }

            $this->recordAudit(
                'announcement.created',
                "Created announcement \"{$announcement->title}\".",
                $announcement,
                [
                    'status' => $announcement->status,
                    'priority' => $announcement->priority,
                    'recipient_count' => $recipientIds->count(),
                ]
            );

            if ($isPublished) {
                $this->recordAudit(
                    'announcement.published',
                    "Published announcement \"{$announcement->title}\".",
                    $announcement,
                    ['recipient_count' => $recipientIds->count()]
                );
            }

            return $announcement;
        });

        return redirect()
            ->route('announcement_center.index', ['tab' => 'mine'])
            ->with('status', $isPublished ? 'Announcement published successfully.' : 'Announcement saved as a draft.');
    }

    public function show(Request $request, Announcement $announcement): View
    {
        $user = $request->user();
        $received = $this->center->receivedQuery($user)->whereKey($announcement->id)->exists();
        $canManage = $this->center->canManage($user, $announcement);
        abort_unless($received || $canManage, 403);

        if ($received) {
            $this->center->markRead($user, $announcement);
        }

        $announcement->load(['creator', 'project', 'attachments' => fn ($query) => $query->visible(), 'audiences']);

        return view('announcement_center.show', [
            'announcement' => $announcement,
            'audienceLabels' => $this->center->audienceLabels($announcement),
            'canManage' => $canManage,
        ]);
    }

    public function markRead(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        $this->center->markRead($request->user(), $announcement);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => $this->center->unreadCount($request->user())]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $this->center->markAllRead($request->user());
        $count = $this->center->unreadCount($request->user());

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => $count]);
        }

        return back()->with('status', 'All announcements marked as read.');
    }

    public function manage(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->center->canPublish($user), 403);

        $announcements = $this->center->manageQuery($user)
            ->with('project', 'audiences')
            ->withCount([
                'recipients as recipient_count',
                'recipients as readership_count' => fn ($query) => $query->whereNotNull('read_at'),
                'applications as applicant_count',
                'applications as approved_applicant_count' => fn ($query) => $query->where('status', 'approved'),
            ])
            ->when($request->boolean('archived'), fn ($query) => $query->whereNotNull('archived_at'))
            ->when(! $request->boolean('archived'), fn ($query) => $query->whereNull('archived_at'))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('announcement_center.manage', [
            'announcements' => $announcements,
            'showArchived' => $request->boolean('archived'),
            'canManageAll' => $this->center->canManageAll($user),
        ]);
    }

    public function edit(Request $request, Announcement $announcement): View
    {
        abort_unless($this->center->canManage($request->user(), $announcement), 403);
        $announcement->load(['audiences', 'attachments' => fn ($query) => $query->visible(), 'project']);

        return view('announcement_center.create', $this->formViewData($request, $announcement));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->center->canManage($user, $announcement), 403);

        $validated = $this->validateAnnouncement($request, $announcement);
        $specs = $this->normalizeAudienceSpecs($user, $validated['audiences'], $validated['project_id'] ?? null);
        $recipientIds = $this->center->recipientIdsForSpecs($specs, $validated['project_id'] ?? null);
        $isPublished = $validated['status'] === 'published';
        $isRecruitment = $validated['category'] === 'Volunteer recruitment';

        if ($announcement->category === 'Volunteer recruitment' && ! $isRecruitment) {
            throw ValidationException::withMessages([
                'category' => 'A volunteer-recruitment announcement must remain linked to its activity.',
            ]);
        }

        if ($announcement->category === 'Volunteer recruitment'
            && (int) ($validated['project_id'] ?? 0) !== (int) $announcement->project_id) {
            throw ValidationException::withMessages([
                'project_id' => 'A volunteer-recruitment announcement must remain linked to its activity.',
            ]);
        }

        if ($isRecruitment && (int) $validated['slots_needed'] < $announcement->approvedCount()) {
            throw ValidationException::withMessages([
                'slots_needed' => 'Slots needed cannot be fewer than the volunteers already approved.',
            ]);
        }

        $this->requirePublicationConfirmation($request, $isPublished, $recipientIds->count());

        DB::transaction(function () use ($request, $validated, $specs, $recipientIds, $announcement, $isPublished, $isRecruitment, $user): void {
            $announcement = Announcement::whereKey($announcement->id)->lockForUpdate()->firstOrFail();
            abort_if($announcement->archived_at !== null, 409, 'Restore the announcement before editing it.');
            $removalIds = array_map('intval', $validated['remove_attachments'] ?? []);
            $existing = $announcement->attachments()->visible()->lockForUpdate()->get();
            if ($existing->whereIn('id', $removalIds)->count() !== count($removalIds)) {
                throw ValidationException::withMessages(['remove_attachments' => 'An attachment changed while you were editing. Reload the announcement and review your changes.']);
            }
            if ($existing->count() - count($removalIds) + count($request->file('attachments', [])) > 5) {
                throw ValidationException::withMessages(['attachments' => 'Keep up to 5 attachments in total. Mark an existing file for removal before adding its replacement.']);
            }
            $wasPublished = $announcement->status === 'published' && $announcement->published_at !== null;

            $isInitiator = in_array($user->role, AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true);
            if ($isInitiator && ($isPublished || $isRecruitment)) {
                $project = Project::query()
                    ->whereKey($validated['project_id'])
                    ->where('created_by', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $project || ($isRecruitment
                    ? ! $this->center->canRecruitForProject($user, $project)
                    : ($isPublished && ! $this->center->canPublishToProject($user, $project)))) {
                    throw ValidationException::withMessages([
                        'project_id' => $isRecruitment
                            ? 'Select your own CELP-approved activity before creating or publishing a recruitment.'
                            : 'The selected activity must have CSA clearance before you can publish.',
                    ]);
                }
            }

            if ($isRecruitment && $announcement->category !== 'Volunteer recruitment'
                && Announcement::query()
                    ->where('project_id', $validated['project_id'])
                    ->where('category', 'Volunteer recruitment')
                    ->where('id', '<>', $announcement->id)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'project_id' => 'This activity already has a volunteer-recruitment announcement. Edit the existing announcement instead.',
                ]);
            }

            $announcement->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'category' => $validated['category'],
                'project_id' => $validated['project_id'] ?? null,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'slots_needed' => $isRecruitment ? $validated['slots_needed'] : null,
                'application_deadline' => $isRecruitment && ! empty($validated['application_deadline'])
                    ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['application_deadline'], 'Asia/Manila')->utc()
                    : null,
                'event_date' => $isRecruitment ? ($validated['event_date'] ?? null) : null,
                'event_location' => $isRecruitment ? ($validated['event_location'] ?? null) : null,
                'latitude' => $isRecruitment ? ($validated['latitude'] ?? null) : null,
                'longitude' => $isRecruitment ? ($validated['longitude'] ?? null) : null,
                'published_at' => $isPublished ? ($announcement->published_at ?? now()) : null,
            ]);
            $this->replaceAudiences($announcement, $specs);
            foreach ($existing->whereIn('id', $removalIds) as $attachment) {
                $this->archiveService->change($announcement, $user, true, $attachment);
            }
            $this->storeAttachments($request, $announcement);

            if ($isPublished) {
                $this->center->syncRecipients($announcement->load('audiences'));
            }

            $this->recordAudit(
                'announcement.modified',
                "Modified announcement \"{$announcement->title}\".",
                $announcement,
                [
                    'status' => $announcement->status,
                    'recipient_count' => $recipientIds->count(),
                    'was_published' => $wasPublished,
                ]
            );

            if (! $wasPublished && $isPublished) {
                $this->recordAudit(
                    'announcement.published',
                    "Published announcement \"{$announcement->title}\".",
                    $announcement,
                    ['recipient_count' => $recipientIds->count()]
                );
            }
        });

        return redirect()
            ->route('announcement_center.manage')
            ->with('status', 'Announcement updated successfully.');
    }

    public function archive(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($this->center->canManage($request->user(), $announcement), 403);
        $this->archiveService->change($announcement, $request->user(), true);

        return back()->with('status', 'Announcement archived.');
    }

    public function restore(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($this->center->canManage($request->user(), $announcement), 403);
        $this->archiveService->change($announcement, $request->user(), false);

        return back()->with('status', 'Announcement restored as a draft.');
    }

    public function downloadAttachment(Request $request, Announcement $announcement, AnnouncementAttachment $attachment)
    {
        $user = $request->user();
        $canSee = $this->center->receivedQuery($user)->whereKey($announcement->id)->exists()
            || $this->center->canManage($user, $announcement);
        abort_unless($canSee, 403);
        abort_unless((int) $attachment->announcement_id === (int) $announcement->id, 404);
        abort_if($attachment->archived_at !== null, 404);

        return $this->documents->response($attachment, ! $request->routeIs('announcement_center.attachments.preview'));
    }

    private function formViewData(Request $request, ?Announcement $announcement = null): array
    {
        $user = $request->user();

        return [
            'announcement' => $announcement,
            'projects' => $this->center->availableProjects($user),
            'organizationTargets' => $this->center->organizationTargets(),
            'canManageAll' => $this->center->canManageAll($user),
            'isProjectInitiator' => in_array($user->role, AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true),
        ];
    }

    private function validateAnnouncement(Request $request, ?Announcement $announcement = null): array
    {
        $user = $request->user();
        $isProjectInitiator = in_array($user->role, AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true);
        if (! $request->exists('category')) {
            $request->merge(['category' => $announcement?->category ?? 'General']);
        }
        $isRecruitment = $request->input('category') === 'Volunteer recruitment';

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['required', Rule::in($isProjectInitiator ? ['General', 'Volunteer recruitment'] : ['General'])],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'status' => ['required', 'in:draft,published'],
            'project_id' => ['nullable', 'integer'],
            'slots_needed' => [
                Rule::excludeIf(! $isRecruitment),
                Rule::requiredIf($isRecruitment),
                'integer',
                'min:1',
            ],
            'application_deadline' => [
                Rule::excludeIf(! $isRecruitment),
                ...$this->applicationDeadlineRules($announcement),
            ],
            'event_date' => [
                Rule::excludeIf(! $isRecruitment),
                ...$this->eventDateRules($announcement),
            ],
            'event_location' => [Rule::excludeIf(! $isRecruitment), 'nullable', 'string', 'max:255'],
            'latitude' => [Rule::excludeIf(! $isRecruitment), 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [Rule::excludeIf(! $isRecruitment), 'nullable', 'numeric', 'between:-180,180'],
            'audiences' => ['required', 'array', 'min:1', 'max:20'],
            'audiences.*' => ['required', 'string', 'max:120'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,png,pdf', 'max:5120'],
            'remove_attachments' => [Rule::prohibitedIf($announcement === null), 'nullable', 'array', 'max:5'],
            'remove_attachments.*' => ['required', 'integer', 'distinct', Rule::exists('announcement_attachments', 'id')->where(fn ($query) => $query->where('announcement_id', $announcement?->id)->whereNull('archived_at'))],
        ]);
    }

    private function eventDateRules(?Announcement $announcement = null): array
    {
        return [
            'bail',
            'nullable',
            'date',
            function (string $attribute, mixed $value, \Closure $fail) use ($announcement): void {
                if ($value === null || $value === ''
                    || $announcement?->event_date?->timezone('Asia/Manila')->format('Y-m-d\TH:i') === $value) {
                    return;
                }

                if (Carbon::parse($value, 'Asia/Manila')->isPast()) {
                    $fail('The event date and time must be now or in the future.');
                }
            },
        ];
    }

    private function applicationDeadlineRules(?Announcement $announcement = null): array
    {
        return [
            'bail',
            'nullable',
            'date_format:Y-m-d\TH:i',
            function (string $attribute, mixed $value, \Closure $fail) use ($announcement): void {
                if ($value === null || $value === ''
                    || $announcement?->application_deadline?->timezone('Asia/Manila')->format('Y-m-d\TH:i') === $value) {
                    return;
                }

                $deadline = Carbon::createFromFormat('Y-m-d\TH:i', $value, 'Asia/Manila');
                if ($deadline->lt(now('Asia/Manila')->startOfMinute())) {
                    $fail('The application deadline must be now or in the future.');
                } elseif ($deadline->gt(now('Asia/Manila')->addYear()->startOfMinute())) {
                    $fail('The application deadline must be within one year.');
                }
            },
        ];
    }

    private function normalizeAudienceSpecs($user, array $rawAudiences, mixed $projectId): array
    {
        $rawAudiences = array_values(array_unique(array_map('strval', $rawAudiences)));
        if (in_array('everyone', $rawAudiences, true)) {
            $rawAudiences = ['everyone'];
        }

        $isInitiator = in_array($user->role, AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true);
        if ($isInitiator) {
            $project = $this->center->availableProjects($user)->firstWhere('id', (int) $projectId);
            if (! $project) {
                throw ValidationException::withMessages([
                    'project_id' => 'Select a CELP-approved activity you own before choosing an audience.',
                ]);
            }

            $invalid = array_diff($rawAudiences, AnnouncementCenterService::ACTIVITY_AUDIENCE_KEYS);
            if ($invalid !== []) {
                throw ValidationException::withMessages([
                    'audiences' => 'Project Initiators may only address people connected to an activity they manage.',
                ]);
            }

            return collect($rawAudiences)->map(fn (string $key) => [
                'audience_key' => $key,
                'target_id' => (int) $project->id,
            ])->all();
        }

        if ($projectId !== null && $projectId !== ''
            && ! $this->center->availableProjects($user)->contains('id', (int) $projectId)) {
            throw ValidationException::withMessages([
                'project_id' => 'The related activity is not available to your role.',
            ]);
        }

        $specs = [];
        foreach ($rawAudiences as $audience) {
            if (in_array($audience, AnnouncementCenterService::GLOBAL_AUDIENCE_KEYS, true)) {
                $specs[] = ['audience_key' => $audience, 'target_id' => null];

                continue;
            }

            if ($audience === 'activity_participants') {
                $project = $this->center->availableProjects($user)->firstWhere('id', (int) $projectId);
                if (! $project) {
                    throw ValidationException::withMessages([
                        'project_id' => 'Select a valid related activity for activity participants.',
                    ]);
                }
                $specs[] = ['audience_key' => $audience, 'target_id' => (int) $project->id];

                continue;
            }

            if (Str::startsWith($audience, 'specific_organization:')) {
                $targetId = (int) Str::after($audience, ':');
                if (! $this->center->organizationTargets()->contains('id', $targetId)) {
                    throw ValidationException::withMessages([
                        'audiences' => 'Choose a valid student organization.',
                    ]);
                }
                $specs[] = ['audience_key' => 'specific_organization', 'target_id' => $targetId];

                continue;
            }

            throw ValidationException::withMessages([
                'audiences' => 'One or more selected audience options are not available to your role.',
            ]);
        }

        if ($specs === []) {
            throw ValidationException::withMessages([
                'audiences' => 'Select at least one target audience.',
            ]);
        }

        return $specs;
    }

    private function audienceLabelForSpec(array $spec): string
    {
        $label = match ($spec['audience_key']) {
            'everyone' => 'Everyone — All System Users',
            'all_participants' => 'All Participants',
            'all_student_organizations' => 'All Student Organizations',
            'all_project_initiators' => 'All Project Initiators',
            'staff_roles' => 'Authorized CELP / CSA roles',
            'activity_participants' => 'Participants of a Specific Activity',
            'activity_everyone' => 'Everyone in This Activity',
            'activity_registered' => 'Registered Participants Only',
            'activity_approved_volunteers' => 'Approved Volunteers Only',
            'activity_organizers' => 'Activity Organizers Only',
            'specific_organization' => 'Specific Student Organization',
            default => ucwords(str_replace('_', ' ', (string) $spec['audience_key'])),
        };

        if ($spec['audience_key'] === 'specific_organization' && ! empty($spec['target_id'])) {
            $organization = User::query()->whereKey($spec['target_id'])->value('organization_name');

            return $organization ? $label.': '.$organization : $label;
        }

        if (in_array($spec['audience_key'], ['activity_participants', ...AnnouncementCenterService::ACTIVITY_AUDIENCE_KEYS], true)
            && ! empty($spec['target_id'])) {
            $activity = Project::query()->whereKey($spec['target_id'])->value('title');

            return $activity ? $label.': '.$activity : $label;
        }

        return $label;
    }

    private function requirePublicationConfirmation(Request $request, bool $isPublished, int $recipientCount): void
    {
        if (! $isPublished) {
            return;
        }

        if (! $request->boolean('confirm_publish')) {
            throw ValidationException::withMessages([
                'confirm_publish' => 'Confirm the announcement details before publishing.',
            ]);
        }

        $previewCount = $request->input('recipient_count');
        if ($previewCount !== null && (int) $previewCount !== $recipientCount) {
            throw ValidationException::withMessages([
                'recipient_count' => 'The audience changed. Review the current unique recipient count and confirm again.',
            ]);
        }
    }

    private function replaceAudiences(Announcement $announcement, array $specs): void
    {
        $announcement->audiences()->delete();
        $announcement->audiences()->createMany($specs);
    }

    private function storeAttachments(Request $request, Announcement $announcement): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $attachment = $announcement->attachments()->make([
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]);
            $this->documents->storeUpload($file, $attachment, 'announcement_attachments', 'public');
        }
    }

    private function recordAudit(string $action, string $summary, Announcement $announcement, array $context = []): void
    {
        if (Schema::hasTable('audit_logs')) {
            AuditLog::record($action, $summary, $announcement, $context);
        }
    }
}
