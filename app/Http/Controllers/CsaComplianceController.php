<?php

namespace App\Http\Controllers;

use App\Exceptions\DocumentPreviewException;
use App\Http\Requests\SaveCsaComplianceRequest;
use App\Models\Announcement;
use App\Models\CsaDocument;
use App\Models\CsaRequirement;
use App\Models\CsaSubmission;
use App\Models\CsaSignedLoiReview;
use App\Models\Project;
use App\Models\Template;
use App\Services\CsaComplianceService;
use App\Services\CsaRequirementService;
use App\Services\DocumentPreviewService;
use App\Services\ProjectTrackingService;
use App\Services\WorkflowAssignmentService;
use App\Support\CsaUploadLimits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CsaComplianceController extends Controller
{
    private const LOI_TEMPLATE_RULES = [
        'required', 'file', 'max:10240',
        'extensions:pdf,doc,docx,xls,xlsx',
        'mimes:pdf,doc,docx,xls,xlsx',
        'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public function __construct(
        private readonly CsaComplianceService $compliance,
        private readonly ProjectTrackingService $tracking,
        private readonly DocumentPreviewService $documents,
        private readonly CsaRequirementService $requirements,
        private readonly WorkflowAssignmentService $assignments,
    ) {}

    public function show(Request $request, Project $project)
    {
        abort_unless($this->tracking->canTrack($request->user(), $project), 403);
        $request->validate(['version' => ['nullable', 'integer', 'min:1']]);
        $project->load('creator');
        $current = $this->compliance->latest($project);
        $submission = $request->filled('version')
            ? CsaSubmission::where('project_id', $project->id)->where('version', $request->integer('version'))->firstOrFail()
            : $current;
        $isOwner = in_array($request->user()->role, ['student_org', 'college_department'], true)
            && (int) $request->user()->id === (int) $project->created_by;
        $isCsa = $request->user()->role === 'csa_director';
        $isCurrentCsaAssignee = $isCsa && $this->assignments->isAssigned($request->user(), 'csa_director');
        $isCurrent = $submission && $current && $submission->id === $current->id;
        $requirements = $this->compliance->requirements($project);
        if ($submission && ! $isCurrent) {
            $requirements = $this->compliance->submissionRequirements($submission);
        }
        $loiRequirement = $requirements->first(fn (CsaRequirement $requirement): bool => Str::contains(Str::lower($requirement->title), 'letter of intent'));
        $loiTemplate = $loiRequirement?->templateVersion ?? $loiRequirement?->template;
        if ($loiTemplate && $loiRequirement?->template?->source !== 'csa') {
            $loiTemplate = null;
        }
        $documents = $submission && ($isOwner || $submission->submitted_at !== null)
            ? $submission->currentDocuments()->with('submission')->get()->keyBy('requirement_id') : collect();
        $canEdit = $isOwner && $isCurrent && ! $project->trashed() && $project->status === 'approved'
            && in_array($project->csa_state, ['awaiting_submission', 'changes_requested'], true);
        $canReview = $isCurrentCsaAssignee && $isCurrent && ! $project->trashed() && $project->status === 'approved'
            && $project->csa_state === 'submitted' && $submission->status === 'submitted';
        $loiReview = $submission ? CsaSignedLoiReview::where('submission_id', $submission->id)->with(['reviewedDocument', 'signedDocument'])->first() : null;
        $canManageLoiTemplate = $isCurrentCsaAssignee && $isCurrent && ! $project->trashed()
            && $project->status === 'approved' && $loiReview
            && in_array($project->csa_state, ['awaiting_signed_loi', 'signed_loi_correction'], true);

        return view('projects.compliance.show', [
            'project' => $project, 'submission' => $submission, 'currentSubmission' => $current,
            'requirements' => $requirements, 'documents' => $documents,
            'isOwner' => $isOwner, 'isCsa' => $isCsa, 'isCurrent' => $isCurrent,
            'isCurrentCsaAssignee' => $isCurrentCsaAssignee,
            'canEdit' => $canEdit, 'canReview' => $canReview,
            'canManage' => $isCurrentCsaAssignee && ! $project->trashed() && $project->status === 'approved' && (! $submission || $isCurrent) && ! in_array($project->csa_state, ['awaiting_signed_loi', 'signed_loi_submitted', 'signed_loi_correction'], true),
            'canChangeRequirements' => $isCurrentCsaAssignee && $isCurrent && ! $project->trashed() && $project->status === 'approved'
                && in_array($submission->status, ['draft', 'changes_requested', 'submitted'], true),
            'versions' => CsaSubmission::where('project_id', $project->id)->orderByDesc('version')->get(),
            'endorsedDocuments' => $submission ? CsaDocument::whereIn('id', $submission->endorsement_snapshot['document_ids'] ?? [])->get() : collect(),
            'history' => $project->workflowHistory()->orderBy('created_at')->orderBy('id')->get(),
            'tracking' => $this->tracking,
            'templates' => $isCsa ? Template::where('source', 'csa')->orderBy('original_name')->get() : collect(),
            'uploadLimits' => app(CsaUploadLimits::class)->current(),
            'loiReview' => $loiReview,
            'loiRequirement' => $loiRequirement,
            'loiTemplate' => $loiTemplate,
            'canManageLoiTemplate' => $canManageLoiTemplate,
        ]);
    }

    public function start(Request $request, Project $project)
    {
        if ($request->user()->role !== 'csa_director') {
            $this->compliance->assertOwner($request->user(), $project);
        }
        DB::transaction(function () use ($project, $request): void {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            if ($request->user()->role === 'csa_director') {
                $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
            }
            $this->compliance->openCycle($locked);
        });

        return redirect()->route('projects.csa_compliance.show', $project);
    }

    public function save(SaveCsaComplianceRequest $request, Project $project)
    {
        $this->compliance->assertOwner($request->user(), $project);
        $validated = $request->validated();
        try {
            foreach ($request->file('documents', []) as $requirementId => $file) {
                try {
                    $this->documents->validateUpload($file);
                } catch (DocumentPreviewException $error) {
                    Log::warning('csa.document_validation_failed', [
                        'project_id' => $project->id, 'requirement_id' => $requirementId,
                        'reason' => $error->getMessage(),
                    ]);

                    throw ValidationException::withMessages([
                        'documents.'.$requirementId => $this->compliance->requirements($project)->firstWhere('id', $requirementId)?->title.' — '.basename($file->getClientOriginalName()).': '.$error->getMessage(),
                    ]);
                }
            }
            DB::transaction(function () use ($request, $project, $validated): void {
                $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
                $this->compliance->save($locked, $request->user(), $validated['edit_token'], $request->file('documents', []), $validated['action'] === 'submit');
            });
        } catch (ValidationException $error) {
            $request->rememberFailedUploads();
            throw $error;
        }

        $message = $validated['action'] === 'submit' ? 'Requirements submitted to CSA.' : 'Draft saved. Your documents are ready to continue later.';
        if ($request->expectsJson()) {
            $request->session()->flash('status', $message);

            return response()->json(['message' => $message, 'redirect' => route('projects.csa_compliance.show', $project)]);
        }

        return redirect()->route('projects.csa_compliance.show', $project)
            ->with('status', $message);
    }

    public function review(Request $request, Project $project)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $validated = $request->validate([
            'edit_token' => ['required', 'uuid'],
            'action' => ['required', 'in:save_review,request_documents,clear,amendment,accept_initial'],
            'comments' => ['required_if:action,request_documents,amendment,accept_initial', 'nullable', 'string', 'max:2000'],
            'decisions' => ['nullable', 'array', 'max:1000'],
            'decisions.*.status' => ['required', 'in:pending,accepted,needs_correction'],
            'decisions.*.comments' => ['nullable', 'string', 'max:2000'],
        ], [
            'comments.required' => 'Add a message for the project initiator before accepting or requesting a document change.',
        ]);
        DB::transaction(function () use ($request, $project, $validated): void {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
            $this->compliance->review($locked, $request->user(), $validated['edit_token'], $validated['action'],
                $validated['decisions'] ?? [], $validated['comments'] ?? null, $validated);
        });

        return redirect()->route('projects.csa_compliance.show', $project)->with('status', match ($validated['action']) {
            'clear' => 'CSA clearance granted. The activity is fully approved.',
            'accept_initial' => 'Initial documents accepted. The signed LOI is now requested.',
            'request_documents' => 'Document request sent to the project initiator.',
            'amendment' => 'Proposal returned for amendment and a new CELP review.',
            default => 'Document review saved.',
        });
    }

    public function uploadLoiTemplate(Request $request, Project $project)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $validated = $request->validate([
            'edit_token' => ['required', 'uuid'],
            'loi_template' => self::LOI_TEMPLATE_RULES,
        ], [
            'loi_template.extensions' => 'LOI templates must be a PDF, DOC, DOCX, XLS or XLSX file.',
            'loi_template.mimes' => 'LOI templates must be a PDF, DOC, DOCX, XLS or XLSX file.',
            'loi_template.mimetypes' => 'The LOI template contents must be a PDF, Word document or Excel spreadsheet.',
            'loi_template.max' => 'LOI templates must be 10MB or smaller.',
            'loi_template.required' => 'Please choose an LOI template to upload.',
        ]);
        $file = $request->file('loi_template');
        try {
            $this->documents->validateUpload($file);
        } catch (DocumentPreviewException $error) {
            throw ValidationException::withMessages(['loi_template' => $error->getMessage()]);
        }

        $stored = null;
        try {
            DB::transaction(function () use ($request, $project, $validated, $file, &$stored): void {
                $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
                $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
                abort_unless($locked->status === 'approved' && in_array($locked->csa_state, ['awaiting_signed_loi', 'signed_loi_correction'], true), 409);
                $submission = $this->compliance->latest($locked);
                abort_unless($submission && in_array($submission->status, ['awaiting_signed_loi', 'signed_loi_correction'], true), 409);
                $this->compliance->assertToken($submission, $validated['edit_token']);
                abort_unless(CsaSignedLoiReview::where('submission_id', $submission->id)->lockForUpdate()->exists(), 409);

                $loiRequirement = CsaRequirement::where('project_id', $locked->id)
                    ->where('review_cycle', $locked->csa_review_cycle ?? 0)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get()
                    ->first(fn (CsaRequirement $requirement): bool => Str::contains(Str::lower($requirement->title), 'letter of intent'));
                if (! $loiRequirement) {
                    throw ValidationException::withMessages(['loi_template' => 'The current CSA checklist has no Letter of Intent requirement.']);
                }

                $stored = $this->documents->storeUpload($file, new Template([
                    'uploaded_by' => $request->user()->id,
                    'source' => 'csa',
                ]), 'templates');
                $loiRequirement->forceFill(['template_id' => $stored->id, 'template_version_id' => null])->save();

                $snapshot = $submission->checklist_snapshot;
                if (is_array($snapshot)) {
                    foreach ($snapshot as &$item) {
                        if (is_array($item) && (int) ($item['id'] ?? 0) === (int) $loiRequirement->id) {
                            $item['template_id'] = $stored->id;
                            $item['template_version_id'] = null;
                        }
                    }
                    unset($item);
                    $submission->checklist_snapshot = $snapshot;
                }
                $submission->forceFill(['edit_token' => (string) Str::uuid()])->save();
                $locked->forceFill(['notification_seen_at' => null])->save();
                $this->tracking->recordComplianceEvent($locked, $request->user(), 'project.csa_loi_template_updated',
                    'CSA LOI template uploaded and attached to the current checklist.', ['submission_id' => $submission->id, 'template_id' => $stored->id]);
            });
        } catch (\Throwable $error) {
            if ($stored) {
                $this->documents->deleteStoredFile($stored);
            }
            throw $error;
        }

        return redirect()->route('projects.csa_compliance.show', $project)->with('status', 'LOI template uploaded and attached. The project initiator can now download it.');
    }

    public function uploadSignedLoi(Request $request, Project $project)
    {
        $this->compliance->assertOwner($request->user(), $project);
        $validated = $request->validate(['edit_token' => ['required', 'uuid'], 'signed_loi' => ['required', 'file', 'mimes:pdf,doc,docx,png,jpg,jpeg,webp', 'max:5120']]);
        $file = $request->file('signed_loi');
        try {
            $this->documents->validateUpload($file);
        } catch (DocumentPreviewException $error) {
            throw ValidationException::withMessages(['signed_loi' => $error->getMessage()]);
        }
        $stored = null;
        $replaced = false;
        try {
            DB::transaction(function () use ($request, $project, $validated, $file, &$stored, &$replaced): void {
                $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->status === 'approved' && in_array($locked->csa_state, ['awaiting_signed_loi', 'signed_loi_correction', 'signed_loi_submitted'], true), 409);
                $submission = $this->compliance->latest($locked);
                abort_unless($submission && in_array($submission->status, ['awaiting_signed_loi', 'signed_loi_correction', 'signed_loi_submitted'], true), 409);
                $this->compliance->assertToken($submission, $validated['edit_token']);
                $review = CsaSignedLoiReview::where('submission_id', $submission->id)->lockForUpdate()->firstOrFail();
                $previousDocumentId = $review->signed_document_id;
                $stored = $this->documents->storeUpload($file, new CsaDocument(['submission_id' => $submission->id, 'requirement_id' => null, 'uploaded_by' => $request->user()->id, 'review_status' => 'pending']), 'csa_compliance');
                if ($previousDocumentId) {
                    CsaDocument::whereKey($previousDocumentId)->where('submission_id', $submission->id)->whereNull('replaced_at')->update(['replaced_at' => now()]);
                }
                $review->update(['signed_document_id' => $stored->id, 'correction_reason' => null, 'verified_by' => null, 'verified_at' => null, 'printed_copies_received_at' => null]);
                $submission->forceFill(['status' => 'signed_loi_submitted', 'edit_token' => (string) Str::uuid()])->save();
                $locked->forceFill(['csa_state' => 'signed_loi_submitted', 'notification_seen_at' => null])->save();
                $replaced = $previousDocumentId !== null;
                $this->tracking->recordComplianceEvent($locked, $request->user(), $replaced ? 'project.csa_signed_loi_replaced' : 'project.csa_signed_loi_submitted', $replaced ? 'Signed LOI replaced and resubmitted for CSA verification.' : 'Signed LOI submitted for CSA verification.', array_filter(['document_id' => $stored->id, 'previous_document_id' => $previousDocumentId, 'submission_id' => $submission->id], static fn ($value): bool => $value !== null));
            });
        } catch (\Throwable $error) {
            if ($stored) $this->documents->deleteStoredFile($stored);
            throw $error;
        }
        return redirect()->route('projects.csa_compliance.show', $project)->with('status', $replaced ? 'Replacement signed LOI submitted for CSA verification.' : 'Signed LOI submitted for CSA verification.');
    }

    public function verifySignedLoi(Request $request, Project $project)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $validated = $request->validate(['edit_token' => ['required', 'uuid'], 'action' => ['required', 'in:correct,clear'], 'reason' => ['required_if:action,correct', 'nullable', 'string', 'max:2000'], 'signature_verified' => ['exclude_unless:action,clear', 'required', 'accepted'], 'printed_received' => ['exclude_unless:action,clear', 'required', 'accepted']]);
        DB::transaction(function () use ($request, $project, $validated): void {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
            abort_unless($locked->status === 'approved' && $locked->csa_state === 'signed_loi_submitted', 409);
            $submission = $this->compliance->latest($locked);
            abort_unless($submission, 409);
            $this->compliance->assertToken($submission, $validated['edit_token']);
            $review = CsaSignedLoiReview::where('submission_id', $submission->id)->lockForUpdate()->firstOrFail();
            abort_unless($review->signed_document_id, 409);
            if ($validated['action'] === 'correct') {
                $review->update(['correction_reason' => $validated['reason']]);
                $locked->forceFill(['csa_state' => 'signed_loi_correction', 'notification_seen_at' => null])->save();
                $submission->status = 'signed_loi_correction';
                $this->tracking->recordComplianceEvent($locked, $request->user(), 'project.csa_signed_loi_correction', $validated['reason'], ['submission_id' => $submission->id, 'document_id' => $review->signed_document_id]);
            } else {
                $review->update(['verified_by' => $request->user()->id, 'verified_at' => now(), 'printed_copies_received_at' => now()]);
                $locked->forceFill(['status' => 'csa_cleared', 'csa_state' => 'cleared', 'review_comments' => null, 'notification_seen_at' => null])->save();
                $submission->forceFill(['status' => 'cleared', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
                Announcement::query()->firstOrCreate(
                    ['project_id' => $locked->id, 'category' => 'Volunteer recruitment'],
                    [
                        'created_by' => $locked->created_by,
                        'title' => $locked->title,
                        'description' => $locked->description === null ? null : Str::limit($locked->description, 300),
                        'status' => 'draft',
                    ],
                );
                $this->tracking->recordTransition($locked, 'approved', $request->user(), 'Signed LOI verified and printed copies received.');
            }
            $submission->edit_token = (string) Str::uuid();
            $submission->save();
        });
        return redirect()->route('projects.csa_compliance.show', $project)->with('status', $validated['action'] === 'clear' ? 'Final CSA clearance granted.' : 'Corrected signed LOI requested.');
    }

    public function addRequirement(Request $request, Project $project)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $request->validate(['edit_token' => ['required', 'uuid']]);
        $attributes = $this->requirementAttributes($request, true);
        DB::transaction(function () use ($request, $project, $attributes): void {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
            $this->requirements->assertDistinctTitle($attributes['title'], $locked);
            $this->compliance->addRequirement($locked, $request->user(), $request->string('edit_token')->toString(), $attributes);
        });

        return redirect()->route('projects.csa_compliance.show', $project)->with('status', 'Requirement added. The project initiator has been notified.');
    }

    public function checklist(Request $request)
    {
        abort_unless($request->user()->role === 'csa_director', 403);

        $allRequirements = CsaRequirement::whereNull('project_id')->with('template')->orderBy('id')->get();
        $requirements = CsaRequirement::whereNull('project_id')->with('template')->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('projects.compliance.checklist', [
            'requirements' => $requirements,
            'impactCounts' => $this->requirements->impactCounts(),
            'duplicateNames' => $allRequirements->groupBy(fn (CsaRequirement $item) => Str::lower(Str::squish($item->title)))
                ->filter(fn ($items) => $items->count() > 1)->map(fn ($items) => $items->first()->title)->values(),
            'templates' => Template::where('source', 'csa')->orderBy('original_name')->get(),
        ]);
    }

    public function applyStandard(Request $request, Project $project)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $validated = $request->validate(['edit_token' => ['required', 'uuid']]);
        $count = DB::transaction(function () use ($request, $project, $validated): int {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);

            return $this->compliance->applyStandard($locked, $request->user(), $validated['edit_token']);
        });

        return redirect()->route('projects.csa_compliance.show', $project)->with('status', $count.' standard requirement(s) added. The initiator has been notified.');
    }

    public function storeStandard(Request $request)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $this->requirements->createStandard($request->user(), $this->requirementAttributes($request));

        return redirect()->route('csa.requirements.index')->with('status', 'Standard requirement added for future endorsements.');
    }

    public function updateStandard(Request $request, CsaRequirement $requirement)
    {
        abort_unless($request->user()->role === 'csa_director' && $requirement->project_id === null, 403);
        $attributes = $this->requirementAttributes($request);
        $validated = $request->validate([
            'update_scope' => ['sometimes', 'required', 'in:future,unfinished'],
            'change_reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $scope = $validated['update_scope'] ?? 'unfinished';
        $count = $this->requirements->updateStandard($request->user(), $requirement, $attributes, $scope, $validated['change_reason'] ?? null);

        return redirect()->route('csa.requirements.index')->with('status', $scope === 'future'
            ? 'Standard checklist updated for future activities only.'
            : 'Standard checklist saved. Required/Optional settings updated for '.$count.' unfinished activity checklist(s).'.($count ? ' The affected project initiators have been notified.' : ''));
    }

    public function updateRequirement(Request $request, Project $project, CsaRequirement $requirement)
    {
        abort_unless($request->user()->role === 'csa_director', 403);
        $validated = $request->validate([
            'edit_token' => ['required', 'uuid'], 'is_required' => ['required', 'boolean'],
            'change_reason' => ['required', 'string', 'max:2000'],
        ]);
        $changed = DB::transaction(function () use ($request, $project, $requirement, $validated): bool {
            $locked = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->assignments->assertAssigned($request->user(), 'csa_director', lock: true);
            $current = CsaRequirement::whereKey($requirement->id)->lockForUpdate()->firstOrFail();

            return $this->requirements->updateActivity($locked, $current, $request->user(), $validated['edit_token'],
                (bool) $validated['is_required'], $validated['change_reason']);
        });

        return redirect()->route('projects.csa_compliance.show', $project)->with('status', $changed
            ? 'Required/Optional setting updated. The project initiator has been notified.'
            : 'This requirement already has that Required/Optional setting.');
    }

    private function requirementAttributes(Request $request, bool $additional = false): array
    {
        $attributes = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'instructions' => [$additional ? 'required' : 'nullable', 'string', 'max:2000'],
            'is_required' => ['required', 'boolean'],
            'is_active' => [$additional ? 'exclude' : 'required', 'boolean'],
            'location_scope' => [$additional ? 'exclude' : 'nullable', Rule::in(['all', 'classified', 'in_campus', 'within_province', 'outside_province'])],
            'condition_key' => [$additional ? 'exclude' : 'nullable', Rule::in(['always', 'overnight_physical', 'speaker', 'budget', 'waiver_medical'])],
            'template_id' => ['nullable', 'integer', Rule::exists('templates', 'id')->where('source', 'csa')->whereNull('archived_at')],
            'due_date' => [$additional ? 'nullable' : 'exclude', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Manila')->format('Y-m-d')],
        ]);
        $attributes['title'] = Str::squish($attributes['title']);

        return $attributes;
    }

    private function readableDocument(Request $request, CsaDocument $document): Project
    {
        $submission = $document->submission()->firstOrFail();
        $project = $submission->project()->firstOrFail();
        abort_unless($this->tracking->canTrack($request->user(), $project), 403);
        abort_if($document->requirement_id !== null && ($submission->submitted_at === null || $document->replaced_at !== null)
            && (int) $request->user()->id !== (int) $project->created_by, 403, 'Draft documents are visible only to their submitting organization.');

        return $project;
    }

    public function preview(Request $request, CsaDocument $document)
    {
        $project = $this->readableDocument($request, $document);

        return view('projects.compliance.preview', [
            'document' => $document, 'project' => $project,
            'previewKind' => $this->documents->previewKind($document->original_name),
        ]);
    }

    public function content(Request $request, CsaDocument $document)
    {
        $this->readableDocument($request, $document);

        return $this->documents->response($document);
    }

    public function download(Request $request, CsaDocument $document)
    {
        $this->readableDocument($request, $document);

        return $this->documents->response($document, true);
    }

    public function form(Request $request, CsaRequirement $requirement)
    {
        if ($requirement->project_id !== null) {
            $project = Project::withTrashed()->findOrFail($requirement->project_id);
            abort_unless($this->tracking->canTrack($request->user(), $project), 403);
        }
        $form = $requirement->templateVersion ?? $requirement->template;
        abort_unless($form, 404, 'This requirement does not have an attached form.');

        return $this->documents->response($form, true);
    }
}
