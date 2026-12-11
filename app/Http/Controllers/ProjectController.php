<?php

namespace App\Http\Controllers;

use App\Exceptions\DocumentPreviewException;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Services\CsaComplianceService;
use App\Services\DocumentPreviewService;
use App\Services\ProjectDocumentAccess;
use App\Services\ProjectTrackingService;
use App\Services\WorkflowAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public const MAX_ATTACHMENTS = 10;

    public const MAX_ATTACHMENT_SIZE_KB = 5120;

    public function __construct(
        private readonly DocumentPreviewService $documents,
        private readonly ProjectDocumentAccess $documentAccess,
        private readonly ProjectTrackingService $tracking,
        private readonly CsaComplianceService $compliance,
        private readonly WorkflowAssignmentService $assignments,
    ) {}

    public function create(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->role, ['student_org', 'college_department'])) {
            abort(403, 'Only organization accounts can submit projects.');
        }

        $submissionToken = (string) Str::uuid();
        $request->session()->put('project_submission_token', $submissionToken);

        return view('STUDENT_ORGANIZATION_PRESIDENT.projects.create', ['submissionToken' => $submissionToken]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->role, ['student_org', 'college_department'])) {
            abort(403, 'Only organization accounts can submit projects.');
        }

        // Guard against duplicate submissions from double-clicks or a resubmitted
        // back-button page: each create-form load mints a one-time token that
        // must match what's still in the session.
        $expectedToken = $request->session()->get('project_submission_token');
        if (! $expectedToken || $request->input('submission_token') !== $expectedToken) {
            return redirect()->route('student_org.dashboard')
                ->with('status', 'This proposal was already submitted. Check "My proposals" to confirm, or start a new submission from Create proposal.');
        }

        $collectsCsaDetails = $request->boolean('csa_applicability_form')
            && in_array($request->input('csa_location'), ['in_campus', 'within_province', 'outside_province'], true);
        $asksForBudgetApplicability = $collectsCsaDetails
            && in_array($request->input('csa_location'), ['in_campus', 'within_province'], true);

        $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'required|string|max:300',
            'csa_location' => 'required|in:in_campus,within_province,outside_province',
            // The explicit applicability answers are required by the current
            // form while legacy clients can continue to omit them.
            'csa_applicability_form' => 'sometimes|in:1',
            'csa_overnight_physical' => ($collectsCsaDetails ? 'required' : 'sometimes').'|boolean',
            'csa_has_speaker' => ($collectsCsaDetails ? 'required' : 'sometimes').'|boolean',
            'csa_budget_applicable' => ($asksForBudgetApplicability ? 'required' : 'sometimes').'|boolean',
            'attachments' => 'required|array|min:1|max:'.self::MAX_ATTACHMENTS,
            'attachments.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp,zip|max:'.self::MAX_ATTACHMENT_SIZE_KB,
        ], [
            'title.max' => 'Title may not exceed 120 characters.',
            'description.required' => 'Please enter a project description.',
            'attachments.required' => 'Please upload at least one attachment.',
            'attachments.min' => 'Please upload at least one attachment.',
            'description.max' => 'Description may not exceed 300 characters.',
            'csa_overnight_physical.required' => 'Please answer whether the activity involves an overnight stay or physical activities.',
            'csa_has_speaker.required' => 'Please answer whether the activity includes an invited speaker or resource person.',
            'csa_budget_applicable.required' => 'Please answer whether the activity needs a separate budget proposal.',
            'attachments.max' => 'You may upload up to '.self::MAX_ATTACHMENTS.' files only.',
            'attachments.*.mimes' => 'Only PDF, DOC, DOCX, XLS, XLSX, PNG, JPG, JPEG, WEBP, and ZIP files are allowed.',
            'attachments.*.max' => 'Each file must be 5MB or smaller.',
        ]);

        if ($corruptFile = $this->firstCorruptOfficeAttachment($request->file('attachments', []))) {
            return back()->withErrors([
                'attachments' => 'The file "'.$corruptFile.'" appears corrupted or incomplete. Open it and save a fresh copy before uploading.',
            ])->withInput();
        }

        $project = DB::transaction(function () use ($request, $user): Project {
            $project = Project::create([
                'title' => $request->title,
                'description' => $request->description,
                'csa_location' => $request->csa_location,
                'csa_overnight_physical' => $request->boolean('csa_overnight_physical'),
                'csa_has_speaker' => $request->boolean('csa_has_speaker'),
                'csa_budget_applicable' => $request->input('csa_location') === 'outside_province'
                    || $request->boolean('csa_budget_applicable'),
                'created_by' => $user->id,
                'status' => 'submitted',
            ]);

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    if (! $file->isValid()) {
                        continue;
                    }

                    $this->storeProjectAttachment($project->id, $file);
                }
            }

            $this->tracking->recordTransition($project, null, $user);

            return $project;
        });

        $request->session()->forget('project_submission_token');

        if (in_array($user->role, ['student_org', 'college_department'])) {
            return redirect()->route('student_org.dashboard')->with('proposal_success', [
                'status' => $project->status,
                'status_label' => $project->status === 'submitted'
                    ? 'Pending review'
                    : Project::statusLabel($project->status),
                'project_id' => $project->id,
            ]);
        }

        return redirect()->route('dashboard')->with('status', 'Project submitted successfully. CELP Secretary will be notified.');
    }

    public function edit(Request $request, Project $project)
    {
        if (! in_array($request->user()->role, ['student_org', 'college_department']) || $project->created_by !== $request->user()->id) {
            abort(403, 'Only the submitting organization may edit this proposal.');
        }

        if (! str_starts_with($project->status, 'returned_by_')) {
            abort(403, 'Only returned proposals can be edited and resubmitted.');
        }

        return view('STUDENT_ORGANIZATION_PRESIDENT.projects.edit', ['project' => $project->load('attachments')]);
    }

    public function update(Request $request, Project $project)
    {
        if (! in_array($request->user()->role, ['student_org', 'college_department']) || $project->created_by !== $request->user()->id) {
            abort(403, 'Only the submitting organization may update this proposal.');
        }

        if (! str_starts_with($project->status, 'returned_by_')) {
            abort(403, 'Only returned proposals can be resubmitted.');
        }

        $collectsCsaDetails = $request->boolean('csa_applicability_form')
            && in_array($request->input('csa_location'), ['in_campus', 'within_province', 'outside_province'], true);
        $asksForBudgetApplicability = $collectsCsaDetails
            && in_array($request->input('csa_location'), ['in_campus', 'within_province'], true);

        $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'required|string|max:300',
            'csa_location' => 'required|in:in_campus,within_province,outside_province',
            'csa_applicability_form' => 'sometimes|in:1',
            'csa_overnight_physical' => ($collectsCsaDetails ? 'required' : 'sometimes').'|boolean',
            'csa_has_speaker' => ($collectsCsaDetails ? 'required' : 'sometimes').'|boolean',
            'csa_budget_applicable' => ($asksForBudgetApplicability ? 'required' : 'sometimes').'|boolean',
            'attachments' => 'nullable|array|max:'.self::MAX_ATTACHMENTS,
            'attachments.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp,zip|max:'.self::MAX_ATTACHMENT_SIZE_KB,
            'remove_attachments' => 'nullable|array',
            'remove_attachments.*' => 'integer|exists:project_attachments,id',
        ], [
            'title.max' => 'Title may not exceed 120 characters.',
            'description.required' => 'Please enter a project description.',
            'description.max' => 'Description may not exceed 300 characters.',
            'csa_overnight_physical.required' => 'Please answer whether the activity involves an overnight stay or physical activities.',
            'csa_has_speaker.required' => 'Please answer whether the activity includes an invited speaker or resource person.',
            'csa_budget_applicable.required' => 'Please answer whether the activity needs a separate budget proposal.',
            'attachments.max' => 'You may upload up to '.self::MAX_ATTACHMENTS.' files only.',
            'attachments.*.mimes' => 'Only PDF, DOC, DOCX, XLS, XLSX, PNG, JPG, JPEG, WEBP, and ZIP files are allowed.',
            'attachments.*.max' => 'Each file must be 5MB or smaller.',
        ]);

        if ($corruptFile = $this->firstCorruptOfficeAttachment($request->file('attachments', []))) {
            return back()->withErrors([
                'attachments' => 'The file "'.$corruptFile.'" appears corrupted or incomplete. Open it and save a fresh copy before uploading.',
            ])->withInput();
        }

        $requestedRemoveIds = collect($request->input('remove_attachments', []))
            ->map(fn ($id) => (int) $id)
            ->all();
        $removeIds = $project->attachments()
            ->whereIn('id', $requestedRemoveIds)
            ->pluck('id')
            ->all();
        $remainingAttachments = $project->attachments()
            ->when($removeIds, fn ($query) => $query->whereNotIn('id', $removeIds))
            ->count();
        $newFiles = $request->file('attachments') ? count($request->file('attachments')) : 0;

        if ($remainingAttachments + $newFiles < 1) {
            return back()->withErrors(['attachments' => 'Keep or upload at least one attachment.'])->withInput();
        }

        if ($remainingAttachments + $newFiles > self::MAX_ATTACHMENTS) {
            return back()->withErrors(['attachments' => 'You may upload no more than '.self::MAX_ATTACHMENTS.' files in total.'])->withInput();
        }

        $attachmentsToRemove = $project->attachments()->whereIn('id', $removeIds)->get();
        DB::transaction(function () use ($request, $project, $attachmentsToRemove): void {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            abort_unless(str_starts_with($project->status, 'returned_by_'), 403, 'Only returned proposals can be resubmitted.');
            $fromStatus = $project->status;
            $previousReturnComments = $project->review_comments;
            $project->title = $request->title;
            $project->description = $request->description;
            $project->csa_location = $request->csa_location;
            if ($request->boolean('csa_applicability_form')) {
                $project->csa_overnight_physical = $request->boolean('csa_overnight_physical');
                $project->csa_has_speaker = $request->boolean('csa_has_speaker');
                $project->csa_budget_applicable = $request->input('csa_location') === 'outside_province'
                    || $request->boolean('csa_budget_applicable');
            } else {
                if ($request->has('csa_overnight_physical')) {
                    $project->csa_overnight_physical = $request->boolean('csa_overnight_physical');
                }
                if ($request->has('csa_has_speaker')) {
                    $project->csa_has_speaker = $request->boolean('csa_has_speaker');
                }
                if ($request->has('csa_budget_applicable')) {
                    $project->csa_budget_applicable = $request->input('csa_location') === 'outside_province'
                        || $request->boolean('csa_budget_applicable');
                }
            }
            $project->status = 'submitted';
            $project->review_comments = null;
            $project->save();

            foreach ($request->file('attachments', []) as $file) {
                $this->storeProjectAttachment($project->id, $file);
            }
            foreach ($attachmentsToRemove as $attachment) {
                $attachment->delete();
            }
            $this->tracking->recordTransition($project, $fromStatus, $request->user(), previousReturnComments: $previousReturnComments);
        });
        foreach ($attachmentsToRemove as $attachment) {
            $this->documents->deleteStoredFile($attachment);
        }

        return redirect()->route('student_org.notifications')->with('status', 'Proposal updated and resubmitted. CELP Secretary will be notified.');
    }

    // Secretary: list projects awaiting initial review
    public function secretaryIndex(Request $request)
    {
        if ($request->user()->role !== 'celp_secretary') {
            abort(403);
        }

        $search = trim((string) $request->query('q', ''));
        $projects = Project::where('status', 'submitted')
            ->with('creator')
            ->withCount('attachments')
            ->orderByDesc('created_at')
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereHas('creator', fn ($creator) => $creator->whereRaw(
                            'LOWER(COALESCE(organization_name, name)) LIKE ?', [$needle]
                        ));
                });
            })
            ->when(! $this->assignments->isAssigned($request->user()), fn ($query) => $query->whereRaw('1 = 0'))
            ->paginate(10)
            ->withQueryString();

        return view('projects.review', ['projects' => $projects, 'for' => 'secretary', 'search' => $search, 'isCurrentAssignee' => $this->assignments->isAssigned($request->user())]);
    }

    // CELP Coordinator: list projects endorsed by secretary
    public function coordinatorIndex(Request $request)
    {
        if ($request->user()->role !== 'coordinator') {
            abort(403);
        }

        $search = trim((string) $request->query('q', ''));
        $projects = Project::where('status', 'endorsed_by_secretary')
            ->with('creator')
            ->withCount('attachments')
            ->orderByDesc('created_at')
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereHas('creator', fn ($creator) => $creator->whereRaw(
                            'LOWER(COALESCE(organization_name, name)) LIKE ?', [$needle]
                        ));
                });
            })
            ->when(! $this->assignments->isAssigned($request->user()), fn ($query) => $query->whereRaw('1 = 0'))
            ->paginate(10)
            ->withQueryString();

        return view('projects.review', ['projects' => $projects, 'for' => 'coordinator', 'search' => $search, 'isCurrentAssignee' => $this->assignments->isAssigned($request->user())]);
    }

    public function showForReview(Request $request, Project $project)
    {
        abort_unless($this->documentAccess->canReview($request->user(), $project), 403);

        if ($request->user()->role === 'csa_director') {
            return redirect()->route('projects.csa_compliance.show', $project);
        }

        return view('projects.show_review', [
            'project' => $project->load('attachments', 'creator'),
            'canAct' => $this->tracking->canAct($request->user(), $project),
            'isCurrentAssignee' => $this->assignments->isAssigned($request->user()),
        ]);
    }

    public function previewAttachment(Request $request, ProjectAttachment $attachment)
    {
        $project = $this->reviewableAttachmentProject($request, $attachment);
        $extension = strtolower(pathinfo($attachment->file_name, PATHINFO_EXTENSION));

        return view('projects.attachment_preview', [
            'project' => $project->load('creator'),
            'attachment' => $attachment,
            'extension' => strtoupper($extension ?: 'FILE'),
            'previewKind' => $this->documents->previewKind($attachment->file_name),
            'contentUrl' => route('projects.attachments.preview.content', $attachment),
            'downloadUrl' => route('projects.attachments.download', $attachment),
            'backToTracking' => $request->query('from') === 'tracking'
                || in_array($request->user()->role, ['student_org', 'college_department'], true),
        ]);
    }

    public function previewAttachmentContent(Request $request, ProjectAttachment $attachment)
    {
        $this->reviewableAttachmentProject($request, $attachment);

        return $this->documents->response($attachment);
    }

    public function downloadAttachment(Request $request, ProjectAttachment $attachment)
    {
        $this->reviewableAttachmentProject($request, $attachment);

        return $this->documents->response($attachment, true);
    }

    private function storeProjectAttachment(int $projectId, UploadedFile $file): void
    {
        $this->documents->storeUpload($file, new ProjectAttachment(['project_id' => $projectId]), 'project_attachments');
    }

    private function firstCorruptOfficeAttachment(array $files): ?string
    {
        foreach ($files as $file) {
            try {
                $this->documents->validateUpload($file);
            } catch (DocumentPreviewException $error) {
                if ($error->getStatusCode() >= 500) {
                    throw $error;
                }

                return basename($file->getClientOriginalName());
            }
        }

        return null;
    }

    private function reviewableAttachmentProject(Request $request, ProjectAttachment $attachment): Project
    {
        $project = $attachment->project()->first();
        abort_unless($project, 404);
        abort_unless($this->documentAccess->canReadAttachment($request->user(), $project), 403);

        return $project;
    }

    /**
     * Write a review decision to the audit log.
     *
     * The reviewer's comment is copied in here on purpose: advancing a project
     * clears `review_comments` on the row (so the initiator isn't shown stale
     * feedback), which used to destroy the record of why it had been returned.
     * The log keeps that reason recoverable after the fact.
     */
    private function logReview(Project $project, string $fromStatus, Request $request): void
    {
        $this->tracking->recordTransition($project, $fromStatus, $request->user(), $request->input('comments'));
    }

    public function secretaryReview(Request $request, Project $project)
    {
        if ($request->user()->role !== 'celp_secretary') {
            abort(403);
        }

        $request->validate(['action' => 'required|in:endorse,return', 'comments' => 'nullable|string']);

        return DB::transaction(function () use ($request, $project) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assignments->assertAssigned($request->user(), 'celp_secretary', lock: true);
            if ($project->status !== 'submitted') {
                return redirect()->route('projects.secretary_review')->withErrors(['review' => 'This proposal has already moved to another review stage. Refresh the queue before reviewing it.']);
            }
            $fromStatus = $project->status;

            if ($request->action === 'endorse') {
                $project->status = 'endorsed_by_secretary';
                $project->review_comments = null;
                if (Schema::hasColumn('projects', 'notification_seen_at')) {
                    $project->notification_seen_at = null;
                }
                $project->save();

            } else {
                $project->status = 'returned_by_secretary';
                $project->review_comments = $request->comments;
                if (Schema::hasColumn('projects', 'notification_seen_at')) {
                    $project->notification_seen_at = null;
                }
                $project->save();

            }

            $this->logReview($project, $fromStatus, $request);

            return redirect()->route('projects.secretary_review')->with('status', $project->trackingStatusLabel().'.');
        });
    }

    public function coordinatorReview(Request $request, Project $project)
    {
        if ($request->user()->role !== 'coordinator') {
            abort(403);
        }

        // Accept earlier forms using "approve" while new forms submit "endorse".
        $request->validate(['action' => 'required|in:endorse,approve,return', 'comments' => 'nullable|string']);

        return DB::transaction(function () use ($request, $project) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assignments->assertAssigned($request->user(), 'coordinator', lock: true);
            if ($project->status !== 'endorsed_by_secretary') {
                return redirect()->route('projects.coordinator_review')->withErrors(['review' => 'This proposal has already moved to another review stage. Refresh the queue before reviewing it.']);
            }
            $fromStatus = $project->status;

            if (in_array($request->action, ['endorse', 'approve'], true)) {
                $project->status = 'endorsed_by_coordinator';
                $project->review_comments = null;
                if (Schema::hasColumn('projects', 'notification_seen_at')) {
                    $project->notification_seen_at = null;
                }
                $project->save();

            } else {
                $project->status = 'returned_by_coordinator';
                $project->review_comments = $request->comments;
                if (Schema::hasColumn('projects', 'notification_seen_at')) {
                    $project->notification_seen_at = null;
                }
                $project->save();

            }

            $this->logReview($project, $fromStatus, $request);

            return redirect()->route('projects.coordinator_review')->with('status', $project->trackingStatusLabel().'.');
        });
    }

    // CELP Head: list projects endorsed by coordinator, awaiting final CELP checking
    public function celpHeadIndex(Request $request)
    {
        if ($request->user()->role !== 'celp_head') {
            abort(403);
        }

        $search = trim((string) $request->query('q', ''));
        $projects = Project::where('status', 'endorsed_by_coordinator')
            ->with('creator')
            ->withCount('attachments')
            ->orderByDesc('created_at')
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereHas('creator', fn ($creator) => $creator->whereRaw(
                            'LOWER(COALESCE(organization_name, name)) LIKE ?', [$needle]
                        ));
                });
            })
            ->when(! $this->assignments->isAssigned($request->user()), fn ($query) => $query->whereRaw('1 = 0'))
            ->paginate(10)
            ->withQueryString();

        return view('projects.review', ['projects' => $projects, 'for' => 'celp_head', 'search' => $search, 'isCurrentAssignee' => $this->assignments->isAssigned($request->user())]);
    }

    /**
     * Browse every project in the system, at any stage.
     *
     * The stage queues each show one status, which left no way to look up a
     * project once it had moved on. This is the "what happened to X" view:
     * filterable by status, searchable by title or organization, paginated
     * because it grows without bound.
     */
    public function allIndex(Request $request)
    {
        if ($request->user()->role !== 'celp_head') {
            abort(403);
        }

        $status = $request->query('status');
        $term = trim((string) $request->query('q', ''));
        // Optional chart drill-downs refine this existing Head-only listing.
        // Dashboard metrics and the listing's default query stay unchanged.
        $chartFilters = $request->validate([
            'status_group' => ['nullable', 'in:approved,pending,returned'],
            'from' => ['nullable', 'date_format:Y-m'],
            'to' => ['nullable', 'date_format:Y-m'],
            'initiators' => ['nullable', 'boolean'],
        ]);
        if (! empty($chartFilters['from']) && ! empty($chartFilters['to']) && $chartFilters['from'] > $chartFilters['to']) {
            throw ValidationException::withMessages(['to' => 'The final month must be on or after the first month.']);
        }
        $validatedStatuses = $request->validate([
            'statuses' => ['nullable', 'array'],
            'statuses.*' => [Rule::in(array_keys(Project::STATUS_LABELS))],
        ])['statuses'] ?? [];
        if ($validatedStatuses === [] && is_string($status) && array_key_exists($status, Project::STATUS_LABELS)) {
            $validatedStatuses = [$status];
        }
        $activeStatuses = array_values(array_unique($validatedStatuses));
        $chartScope = function ($query) use ($chartFilters): void {
            if (! empty($chartFilters['initiators'])) {
                $query->whereHas('creator', fn ($creator) => $creator->whereIn('role', ['student_org', 'college_department']));
            }
            if (! empty($chartFilters['from'])) {
                $query->where('created_at', '>=', Carbon::createFromFormat('!Y-m', $chartFilters['from'])->startOfMonth());
            }
            if (! empty($chartFilters['to'])) {
                $query->where('created_at', '<', Carbon::createFromFormat('!Y-m', $chartFilters['to'])->addMonth()->startOfMonth());
            }
        };

        // LOWER(...) on both sides rather than LIKE: this app runs on Postgres,
        // where plain LIKE is case-sensitive and would miss most searches.
        $search = function ($query) use ($term) {
            if ($term === '') {
                return;
            }
            $needle = '%'.mb_strtolower($term).'%';
            $query->where(function ($inner) use ($needle) {
                $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                    ->orWhereHas('creator', fn ($c) => $c
                        ->whereRaw('LOWER(organization_name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(name) LIKE ?', [$needle]));
            });
        };

        $projects = Project::query()
            ->with('creator')
            ->withCount('attachments')
            ->when($activeStatuses, fn ($q) => $q->whereIn('status', $activeStatuses))
            ->when(($chartFilters['status_group'] ?? '') === 'approved', fn ($query) => $query->whereIn('status', ['approved', 'csa_cleared']))
            ->when(($chartFilters['status_group'] ?? '') === 'pending', fn ($query) => $query->whereIn('status', ['submitted', 'endorsed_by_secretary', 'endorsed_by_coordinator']))
            ->when(($chartFilters['status_group'] ?? '') === 'returned', fn ($query) => $query->where('status', 'like', 'returned_by_%'))
            ->where($chartScope)
            ->where($search)
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        // Counts ignore the status filter so every tab keeps showing its true
        // total; they do respect the search term so the tabs match the results.
        $statusCounts = Project::query()
            ->where($chartScope)
            ->where($search)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('CELP.head.projects.all', [
            'projects' => $projects,
            'statusCounts' => $statusCounts,
            'activeStatus' => $status,
            'activeStatuses' => $activeStatuses,
            'term' => $term,
        ]);
    }

    public function celpHeadReview(Request $request, Project $project)
    {
        if ($request->user()->role !== 'celp_head') {
            abort(403);
        }

        $request->validate(['action' => 'required|in:approve,return', 'comments' => 'nullable|string']);

        return DB::transaction(function () use ($request, $project) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assignments->assertAssigned($request->user(), 'celp_head', lock: true);
            if ($project->status !== 'endorsed_by_coordinator') {
                return redirect()->route('projects.celp_head_review')->withErrors(['review' => 'This proposal has already moved to another review stage. Refresh the queue before reviewing it.']);
            }
            $fromStatus = $project->status;

            if ($request->action === 'approve') {
                $project->status = 'approved';
                $project->csa_review_cycle = ($project->csa_review_cycle ?? 0) + 1;
                $project->csa_state = 'awaiting_submission';
                $project->review_comments = null;
                if (Schema::hasColumn('projects', 'notification_seen_at')) {
                    $project->notification_seen_at = null;
                }
                $project->save();

            } else {
                $project->status = 'returned_by_celp_head';
                $project->review_comments = $request->comments;
                if (Schema::hasColumn('projects', 'notification_seen_at')) {
                    $project->notification_seen_at = null;
                }
                $project->save();

            }

            $this->logReview($project, $fromStatus, $request);

            if ($project->status === 'approved') {
                $this->compliance->openCycle($project);
            }

            return redirect()->route('projects.celp_head_review')->with('status', $project->trackingStatusLabel().'.');
        });
    }

    // CSA Director: list projects approved by CELP Head, awaiting final compliance clearance
    public function csaDirectorIndex(Request $request)
    {
        if ($request->user()->role !== 'csa_director') {
            abort(403);
        }

        $search = trim((string) $request->query('q', ''));
        $projects = Project::where('status', 'approved')
            ->whereIn('csa_state', ['submitted', 'signed_loi_submitted'])
            ->with('creator')
            ->withCount('attachments')
            ->orderByDesc('created_at')
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereHas('creator', fn ($creator) => $creator->whereRaw(
                            'LOWER(COALESCE(organization_name, name)) LIKE ?', [$needle]
                        ));
                });
            })
            ->when(! $this->assignments->isAssigned($request->user()), fn ($query) => $query->whereRaw('1 = 0'))
            ->paginate(10)
            ->withQueryString();

        return view('projects.review', ['projects' => $projects, 'for' => 'csa_director', 'search' => $search, 'isCurrentAssignee' => $this->assignments->isAssigned($request->user())]);
    }

    public function csaDirectorReview(Request $request, Project $project)
    {
        if ($request->user()->role !== 'csa_director') {
            abort(403);
        }

        $validated = $request->validate([
            'action' => 'required|in:clear,return',
            'edit_token' => ['required', 'uuid'],
            'comments' => ['required_if:action,return', 'string', 'max:2000'],
        ], [
            'comments.required_if' => 'Please explain what changes are needed before returning this proposal.',
        ]);

        return DB::transaction(function () use ($request, $project, $validated) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
            if ($project->status !== 'approved') {
                return redirect()->route('projects.csa_review')->withErrors(['review' => 'This proposal has already moved to another review stage. Refresh the queue before reviewing it.']);
            }
            $this->compliance->review($project, $request->user(), $validated['edit_token'],
                $request->action === 'return' ? 'amendment' : 'clear', [], $validated['comments'] ?? null);

            return redirect()->route('projects.csa_review')->with('status', $project->trackingStatusLabel().'.');
        });
    }
}
