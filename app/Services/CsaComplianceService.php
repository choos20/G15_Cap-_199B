<?php

namespace App\Services;

use App\Exceptions\DocumentPreviewException;
use App\Models\CsaDocument;
use App\Models\CsaRequirement;
use App\Models\CsaSubmission;
use App\Models\CsaSignedLoiReview;
use App\Models\Project;
use App\Models\TemplateVersion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CsaComplianceService
{
    public function __construct(
        private readonly DocumentPreviewService $documents,
        private readonly ProjectTrackingService $tracking,
    ) {}

    public function requirements(Project $project): Collection
    {
        return CsaRequirement::where('project_id', $project->id)
            ->where('review_cycle', $project->csa_review_cycle ?? 0)
            ->where('is_active', true)->with('template', 'templateVersion')->orderBy('id')->get();
    }

    private function applicableStandards(Project $project): Collection
    {
        return CsaRequirement::whereNull('project_id')->where('is_active', true)->orderBy('id')->get()
            ->filter(function (CsaRequirement $item) use ($project): bool {
                $scope = $item->location_scope ?? 'all';
                if ($scope !== 'all' && (! $project->csa_location || ($scope !== 'classified' && $scope !== $project->csa_location))) {
                    return false;
                }
                return match ($item->condition_key ?? 'always') {
                    'overnight_physical' => (bool) $project->csa_overnight_physical,
                    'speaker' => (bool) $project->csa_has_speaker,
                    'budget' => $project->csa_location === 'outside_province' || (bool) $project->csa_budget_applicable,
                    'waiver_medical' => in_array($project->csa_location, ['within_province', 'outside_province'], true) || (bool) $project->csa_overnight_physical,
                    default => true,
                };
            });
    }

    public function latest(Project $project): ?CsaSubmission
    {
        return CsaSubmission::where('project_id', $project->id)
            ->where('review_cycle', $project->csa_review_cycle ?? 0)->orderByDesc('version')->first();
    }

    public function snapshotRequirements(Collection $requirements): array
    {
        return $requirements->map(fn (CsaRequirement $requirement) => $requirement->getAttributes())->values()->all();
    }

    public function submissionRequirements(CsaSubmission $submission): Collection
    {
        $snapshot = $submission->checklist_snapshot;
        if ($snapshot !== null && ($snapshot === [] || is_array(reset($snapshot)))) {
            return CsaRequirement::hydrate($snapshot)->load('template', 'templateVersion');
        }
        $ids = $snapshot ?? $submission->currentDocuments()->pluck('requirement_id')->all();

        return CsaRequirement::whereIn('id', $ids)->with('template', 'templateVersion')->orderBy('id')->get();
    }

    /** The caller holds the project row lock for every workflow mutation. */
    public function openCycle(Project $project): CsaSubmission
    {
        if ($existing = $this->latest($project)) {
            return $existing;
        }
        abort_unless($project->status === 'approved' && ! $project->trashed(), 403);
        $cycle = $project->csa_review_cycle ?? 0;
        $standards = $this->applicableStandards($project)
            ->unique(fn (CsaRequirement $item) => Str::lower(Str::squish($item->title)));
        foreach ($standards as $standard) {
            $copy = $standard->replicate();
            $copy->project_id = $project->id;
            $copy->review_cycle = $cycle;
            $copy->source_requirement_id = $standard->id;
            $copy->template_version_id = $standard->template_id
                ? TemplateVersion::where('template_id', $standard->template_id)->orderByDesc('version_number')->value('id') : null;
            $copy->save();
        }
        $previousCycle = CsaRequirement::where('project_id', $project->id)->where('review_cycle', '<', $cycle)->max('review_cycle');
        if ($previousCycle !== null) {
            foreach (CsaRequirement::where('project_id', $project->id)->where('review_cycle', $previousCycle)
                ->whereNull('source_requirement_id')->where('is_active', true)->get() as $additional) {
                if (! CsaRequirement::where('project_id', $project->id)->where('review_cycle', $cycle)->where('title', $additional->title)->exists()) {
                    $copy = $additional->replicate();
                    $copy->review_cycle = $cycle;
                    $copy->save();
                }
            }
        }
        $submission = CsaSubmission::create([
            'project_id' => $project->id, 'review_cycle' => $cycle,
            'version' => (CsaSubmission::where('project_id', $project->id)->max('version') ?? 0) + 1,
            'status' => 'draft', 'edit_token' => (string) Str::uuid(),
        ]);
        $endorsedDocuments = [];
        foreach ($project->attachments()->get() as $attachment) {
            // Preserve a database copy even if a later proposal amendment
            // replaces the original attachment or its storage path.
            $bytes = $this->documents->contents($attachment);
            $copy = CsaDocument::create([
                'submission_id' => $submission->id, 'requirement_id' => null,
                'original_name' => $attachment->file_name, 'file_path' => $attachment->file_path,
                'file_data' => $bytes, 'file_mime' => $attachment->file_mime ?? $attachment->mime_type,
                'file_size' => strlen($bytes), 'file_sha256' => hash('sha256', $bytes),
                'file_disk' => $attachment->file_disk, 'uploaded_by' => $project->created_by,
                'review_status' => 'accepted',
            ]);
            $endorsedDocuments[] = $copy->id;
        }
        $history = $project->workflowHistory()->orderBy('id')->get();
        $endorsement = $history->last(fn ($event) => $event->actor_role === 'celp_head' && ($event->context['to_status'] ?? null) === 'approved');
        $submission->endorsement_snapshot = [
            'title' => $project->title, 'description' => $project->description,
            'endorsed_at' => $endorsement?->created_at?->toIso8601String(), 'captured_at' => now()->toIso8601String(), 'document_ids' => $endorsedDocuments,
            'history' => $history->map(fn ($event) => [
                'id' => $event->id, 'action' => $event->action, 'actor_name' => $event->actor_name,
                'actor_role' => $event->actor_role, 'context' => $event->context,
                'created_at' => $event->created_at?->toIso8601String(),
            ])->all(),
        ];
        $submission->checklist_snapshot = $this->snapshotRequirements($this->requirements($project));
        $submission->save();
        $project->forceFill(['csa_state' => 'awaiting_submission'])->save();

        return $submission;
    }

    public function assertOwner(User $user, Project $project): void
    {
        abort_unless(in_array($user->role, ['student_org', 'college_department'], true)
            && (int) $user->id === (int) $project->created_by, 403);
    }

    public function assertEditable(Project $project): void
    {
        abort_unless(! $project->trashed() && $project->status === 'approved', 403, 'CSA documents can be submitted only after CELP Head endorsement.');
        if (! in_array($project->csa_state, [null, 'awaiting_submission', 'changes_requested'], true)) {
            throw ValidationException::withMessages(['compliance' => 'This submission is being reviewed. Refresh the page for its current status.']);
        }
    }

    public function assertToken(CsaSubmission $submission, string $token): void
    {
        if (! hash_equals($submission->edit_token, $token)) {
            throw ValidationException::withMessages(['compliance' => 'This checklist has changed since you opened it. Refresh the page before continuing.']);
        }
    }

    public function save(Project $project, User $owner, string $token, array $files, bool $submit): CsaSubmission
    {
        $this->assertOwner($owner, $project);
        $this->assertEditable($project);
        $previous = $this->latest($project);
        abort_unless($previous, 409, 'Prepare the checklist before attaching documents.');
        $this->assertToken($previous, $token);
        $requirements = $this->requirements($project)->keyBy('id');
        foreach (array_keys($files) as $id) {
            if (! $requirements->has($id)) {
                throw ValidationException::withMessages(['documents' => 'A selected document does not belong to this activity checklist.']);
            }
        }
        // Validate the complete package before creating a version or writing
        // any files. Saved attachments and new uploads both satisfy a row.
        if ($submit) {
            if ($requirements->isEmpty()) {
                throw ValidationException::withMessages(['compliance' => 'CSA must publish this activity’s requirements before you can submit.']);
            }
            $existing = $previous->currentDocuments()->get()->keyBy('requirement_id');
            $missing = [];
            foreach ($requirements as $requirement) {
                $document = $existing->get($requirement->id);
                if (isset($files[$requirement->id])) {
                    continue;
                }
                if ($requirement->is_required && ! $document) {
                    $missing['documents.'.$requirement->id] = $requirement->title.' — A required document is missing. Attach it before submitting.';
                } elseif ($document?->review_status === 'needs_correction') {
                    $missing['documents.'.$requirement->id] = $requirement->title.' — Replace the document CSA marked for correction before submitting.';
                }
            }
            if ($missing) {
                throw ValidationException::withMessages($missing);
            }
        }
        $submission = $previous;
        if ($previous->status === 'changes_requested') {
            $submission = $previous->replicate();
            $submission->version = (CsaSubmission::where('project_id', $project->id)->max('version') ?? 0) + 1;
            $submission->status = 'draft';
            $submission->submitted_at = $submission->submitted_by = null;
            $submission->reviewed_at = $submission->reviewed_by = $submission->review_comments = null;
            $submission->save();
            foreach ($previous->currentDocuments()->get() as $document) {
                $copy = $document->replicate();
                $copy->submission_id = $submission->id;
                $copy->save();
            }
        }
        abort_unless($submission->status === 'draft', 409);
        $stored = [];
        try {
            foreach ($files as $id => $file) {
                try {
                    $newDocument = $this->documents->storeUpload($file, new CsaDocument([
                        'submission_id' => $submission->id, 'requirement_id' => $id,
                        'uploaded_by' => $owner->id, 'review_status' => 'pending',
                    ]), 'csa_compliance');
                } catch (\Throwable $error) {
                    Log::error('csa.document_storage_failed', [
                        'project_id' => $project->id, 'requirement_id' => $id, 'document_title' => $requirements[$id]->title,
                        'file_name' => $file->getClientOriginalName(), 'exception' => $error,
                    ]);
                    throw ValidationException::withMessages(['documents.'.$id => $requirements[$id]->title
                        .' — The selected file reached the server but could not be saved. Existing attachments are unchanged. '
                        .($error instanceof DocumentPreviewException ? $error->getMessage() : 'Please retry or contact an administrator.')]);
                }
                $stored[] = $newDocument;
                $submission->currentDocuments()->where('requirement_id', $id)->whereKeyNot($newDocument->id)->update(['replaced_at' => now()]);
            }
            if ($submit) {
                $submission->status = 'submitted';
                $submission->submitted_at = now();
                $submission->submitted_by = $owner->id;
                $project->csa_state = 'submitted';
            } else {
                $project->csa_state = $previous->status === 'changes_requested' || $project->csa_state === 'changes_requested'
                    ? 'changes_requested' : 'awaiting_submission';
            }
            $submission->edit_token = (string) Str::uuid();
            $submission->checklist_snapshot = $this->snapshotRequirements($requirements);
            $submission->save();
            $project->save();
            if ($submit) {
                $this->tracking->recordComplianceEvent($project, $owner, 'project.csa_submitted',
                    'CSA compliance version '.$submission->version.' submitted.', ['submission_id' => $submission->id, 'version' => $submission->version]);
            }

        } catch (\Throwable $error) {
            foreach ($stored as $document) {
                $this->documents->deleteStoredFile($document);
            }
            throw $error;
        }

        return $submission;
    }

    public function review(Project $project, User $reviewer, string $token, string $action, array $decisions, ?string $comments, array $loi = []): void
    {
        abort_unless($reviewer->role === 'csa_director' && ! $project->trashed() && $project->status === 'approved', 403);
        $submission = $this->latest($project);
        abort_unless($submission, 409, 'Prepare a checklist first.');
        $this->assertToken($submission, $token);
        if ($action !== 'amendment' && ($submission->status !== 'submitted' || $project->csa_state !== 'submitted')) {
            throw ValidationException::withMessages(['compliance' => 'Only a compliance package submitted by the project initiator can be reviewed.']);
        }
        $documents = $submission->currentDocuments()->get()->keyBy('id');
        foreach ($decisions as $id => $decision) {
            $document = $documents->get($id);
            if (! $document) {
                throw ValidationException::withMessages(['compliance' => 'A review decision refers to a document outside this submission.']);
            }
            if ($decision['status'] === 'needs_correction' && blank($decision['comments'] ?? null)) {
                throw ValidationException::withMessages(['decisions.'.$id.'.comments' => 'Explain what needs correcting in this document.']);
            }
            $document->update([
                'review_status' => $decision['status'], 'review_comments' => $decision['comments'] ?? null,
                'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
            ]);
        }
        if ($action === 'clear') {
            throw ValidationException::withMessages(['compliance' => 'Initial documents must be accepted and the signed LOI verified before final clearance.']);
        } elseif ($action === 'accept_initial') {
            $requirements = $this->requirements($project);
            $documents = $submission->currentDocuments()->get()->keyBy('requirement_id');
            if ($requirements->isEmpty() || $requirements->contains(fn ($item) => $item->is_required
                && $documents->get($item->id)?->review_status !== 'accepted')
                || $documents->contains(fn ($document) => $document->review_status === 'needs_correction')) {
                throw ValidationException::withMessages(['compliance' => 'Accept every required document and resolve corrections before proceeding.']);
            }
            $acceptedDocuments = $documents->filter(fn ($document) => $document->review_status === 'accepted');
            $reviewed = $acceptedDocuments->first(function ($document) use ($requirements): bool {
                $requirement = $requirements->firstWhere('id', $document->requirement_id);

                return $requirement && Str::contains(Str::lower($requirement->title), 'letter of intent');
            }) ?? $acceptedDocuments->first();
            if (! $reviewed || $reviewed->review_status !== 'accepted') {
                throw ValidationException::withMessages(['compliance' => 'Accept the Letter of Intent before requesting the signed copy.']);
            }
            CsaSignedLoiReview::create(['project_id' => $project->id, 'submission_id' => $submission->id,
                'reviewed_document_id' => $reviewed->id, 'signatory' => null,
                'print_instructions' => null, 'authorized_by' => $reviewer->id, 'authorized_at' => now()]);
            $project->forceFill(['csa_state' => 'awaiting_signed_loi', 'notification_seen_at' => null])->save();
            $submission->status = 'awaiting_signed_loi';
            $this->tracking->recordComplianceEvent($project, $reviewer, 'project.csa_initial_accepted', 'Initial documents accepted; signed LOI requested.', ['submission_id' => $submission->id]);
        } elseif ($action === 'request_documents') {
            $project->forceFill(['csa_state' => 'changes_requested', 'notification_seen_at' => null])->save();
            $submission->status = 'changes_requested';
            $this->tracking->recordComplianceEvent($project, $reviewer, 'project.csa_documents_requested', $comments,
                ['submission_id' => $submission->id, 'version' => $submission->version]);
        } elseif ($action === 'amendment') {
            $project->forceFill(['status' => 'returned_by_csa', 'csa_state' => 'amendment_required', 'review_comments' => $comments, 'notification_seen_at' => null])->save();
            $submission->status = 'amendment_required';
            $this->tracking->recordTransition($project, 'approved', $reviewer, $comments);
        } else {
            $this->tracking->recordComplianceEvent($project, $reviewer, 'project.csa_review_saved', 'CSA document review updated.',
                ['submission_id' => $submission->id, 'version' => $submission->version], notify: false);
        }
        $submission->forceFill([
            'reviewed_by' => $reviewer->id, 'reviewed_at' => now(),
            'review_comments' => $comments, 'edit_token' => (string) Str::uuid(),
        ])->save();
    }

    public function addRequirement(Project $project, User $reviewer, string $token, array $attributes): void
    {
        abort_unless($reviewer->role === 'csa_director' && ! $project->trashed() && $project->status === 'approved', 403);
        $submission = $this->latest($project);
        abort_unless($submission, 409, 'Prepare a checklist first.');
        $this->assertToken($submission, $token);
        if (! in_array($submission->status, ['draft', 'submitted', 'changes_requested'], true)) {
            abort(409, 'This review cycle is closed.');
        }
        $requirement = CsaRequirement::create($attributes + [
            'project_id' => $project->id, 'review_cycle' => $project->csa_review_cycle ?? 0,
            'created_by' => $reviewer->id,
            'template_version_id' => ! empty($attributes['template_id'])
                ? TemplateVersion::where('template_id', $attributes['template_id'])->orderByDesc('version_number')->value('id') : null,
        ]);
        if ($submission->status === 'submitted') {
            $submission->status = 'changes_requested';
            $submission->reviewed_by = $reviewer->id;
            $submission->reviewed_at = now();
            $submission->review_comments = 'Additional requirement: '.$requirement->title.'. '.$requirement->instructions;
        }
        $submission->edit_token = (string) Str::uuid();
        $submission->save();
        $project->forceFill(['csa_state' => 'changes_requested'])->save();
        $this->tracking->recordComplianceEvent($project, $reviewer, 'project.csa_requirement_requested',
            $requirement->instructions, ['requirement_id' => $requirement->id, 'requirement_title' => $requirement->title,
                'due_date' => $requirement->due_date?->format('Y-m-d')]);
    }

    public function applyStandard(Project $project, User $reviewer, string $token): int
    {
        abort_unless($reviewer->role === 'csa_director' && ! $project->trashed() && $project->status === 'approved', 403);
        $submission = $this->latest($project);
        abort_unless($submission, 409, 'Prepare a checklist first.');
        $this->assertToken($submission, $token);
        abort_unless(in_array($submission->status, ['draft', 'submitted', 'changes_requested'], true), 409, 'Initial review has already been completed.');
        $existing = CsaRequirement::where('project_id', $project->id)->where('review_cycle', $project->csa_review_cycle ?? 0)->pluck('source_requirement_id')->filter();
        $titles = $this->requirements($project)->map(fn (CsaRequirement $item) => Str::lower(Str::squish($item->title)));
        $standards = $this->applicableStandards($project)->whereNotIn('id', $existing)
            ->reject(fn (CsaRequirement $item) => $titles->contains(Str::lower(Str::squish($item->title))))
            ->unique(fn (CsaRequirement $item) => Str::lower(Str::squish($item->title)));
        if ($standards->isEmpty()) {
            throw ValidationException::withMessages(['compliance' => 'There are no new standard requirements to add. Configure the standard checklist first.']);
        }
        foreach ($standards as $standard) {
            $copy = $standard->replicate();
            $copy->forceFill([
                'project_id' => $project->id, 'review_cycle' => $project->csa_review_cycle ?? 0,
                'source_requirement_id' => $standard->id, 'created_by' => $reviewer->id,
                'template_version_id' => $standard->template_id
                    ? TemplateVersion::where('template_id', $standard->template_id)->orderByDesc('version_number')->value('id') : null,
            ])->save();
        }
        if ($submission->status === 'submitted') {
            $submission->status = 'changes_requested';
            $submission->reviewed_by = $reviewer->id;
            $submission->reviewed_at = now();
            $submission->review_comments = 'Please complete the additional standard requirements listed in the checklist.';
        }
        $submission->edit_token = (string) Str::uuid();
        $submission->save();
        $project->forceFill(['csa_state' => 'changes_requested'])->save();
        $this->tracking->recordComplianceEvent($project, $reviewer, 'project.csa_requirement_requested',
            'Please complete the additional standard requirements listed in the checklist.',
            ['requirement_title' => $standards->pluck('title')->join('; ')]);

        return $standards->count();
    }
}
