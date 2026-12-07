<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CsaRequirement;
use App\Models\CsaSubmission;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CsaRequirementService
{
    public function __construct(
        private readonly CsaComplianceService $compliance,
        private readonly ProjectTrackingService $tracking,
    ) {}

    private function unfinishedCopies(): Builder
    {
        return CsaRequirement::whereNotNull('source_requirement_id')->where('is_active', true)
            ->whereHas('project', function (Builder $query): void {
                $query->where('status', 'approved')->whereIn('csa_state', ['awaiting_submission', 'changes_requested', 'submitted'])
                    ->whereColumn('projects.csa_review_cycle', 'csa_requirements.review_cycle');
            });
    }

    public function impactCounts(): array
    {
        return $this->unfinishedCopies()->get(['source_requirement_id', 'project_id', 'is_required'])
            ->groupBy('source_requirement_id')->map(fn (Collection $copies) => [
                'required' => $copies->where('is_required', false)->pluck('project_id')->unique()->count(),
                'optional' => $copies->where('is_required', true)->pluck('project_id')->unique()->count(),
            ])->all();
    }

    public function assertDistinctTitle(string $title, ?Project $project = null, ?CsaRequirement $ignore = null): void
    {
        $query = CsaRequirement::query();
        if ($project) {
            $query->where('project_id', $project->id)->where('review_cycle', $project->csa_review_cycle ?? 0)->where('is_active', true);
        } else {
            $query->whereNull('project_id');
        }
        if ($ignore) {
            $query->whereKeyNot($ignore->id);
        }
        $normalized = Str::lower(Str::squish($title));
        if ($ignore && Str::lower(Str::squish($ignore->title)) === $normalized) {
            return;
        }
        if ($query->get(['title'])->contains(fn (CsaRequirement $item) => Str::lower(Str::squish($item->title)) === $normalized)) {
            throw ValidationException::withMessages(['title' => 'This document is already on the checklist. Edit the existing requirement instead.']);
        }
    }

    public function createStandard(User $actor, array $attributes): CsaRequirement
    {
        abort_unless($actor->role === 'csa_director', 403);
        $this->assertDistinctTitle($attributes['title']);

        return CsaRequirement::create($attributes + ['created_by' => $actor->id]);
    }

    public function updateStandard(User $actor, CsaRequirement $standard, array $attributes, string $scope, ?string $reason): int
    {
        abort_unless($actor->role === 'csa_director' && $standard->project_id === null, 403);

        return DB::transaction(function () use ($actor, $standard, $attributes, $scope, $reason): int {
            $standard = CsaRequirement::whereNull('project_id')->whereKey($standard->id)->lockForUpdate()->firstOrFail();
            $this->assertDistinctTitle($attributes['title'], ignore: $standard);
            $before = $standard->only(['title', 'instructions', 'is_required', 'is_active', 'template_id', 'location_scope', 'condition_key']);
            $standard->update($attributes);
            $updated = 0;
            if ($scope === 'unfinished') {
                $projectIds = $this->unfinishedCopies()->where('source_requirement_id', $standard->id)
                    ->where('is_required', ! $standard->is_required)->orderBy('project_id')->pluck('project_id')->unique();
                foreach ($projectIds as $projectId) {
                    $project = Project::whereKey($projectId)->lockForUpdate()->first();
                    if (! $project || $project->status !== 'approved'
                        || ! in_array($project->csa_state, ['awaiting_submission', 'changes_requested', 'submitted'], true)) {
                        continue;
                    }
                    $submission = $this->compliance->latest($project);
                    if (! $submission || ! in_array($submission->status, ['draft', 'changes_requested', 'submitted'], true)) {
                        continue;
                    }
                    $copies = $this->compliance->requirements($project)->where('source_requirement_id', $standard->id)
                        ->where('is_required', ! $standard->is_required);
                    if ($copies->isNotEmpty()) {
                        $this->changeRequired($project, $submission, $copies, $actor, $standard->is_required, $reason, $scope);
                        $updated++;
                    }
                }
            }
            AuditLog::create([
                'actor_id' => $actor->id, 'actor_name' => $actor->name, 'actor_role' => $actor->role,
                'action' => 'csa.standard_requirement_updated', 'subject_type' => CsaRequirement::class,
                'subject_id' => $standard->id, 'subject_label' => $standard->title,
                'summary' => 'CSA standard requirement updated: '.$standard->title,
                'context' => ['before' => $before, 'after' => $standard->only(array_keys($before)),
                    'scope' => $scope, 'updated_activities' => $updated, 'comments' => $reason],
            ]);

            return $updated;
        });
    }

    /** The caller holds the project row lock. */
    public function updateActivity(Project $project, CsaRequirement $requirement, User $actor, string $token, bool $required, string $reason): bool
    {
        abort_unless($actor->role === 'csa_director' && ! $project->trashed() && $project->status === 'approved', 403);
        abort_unless((int) $requirement->project_id === (int) $project->id
            && (int) $requirement->review_cycle === (int) $project->csa_review_cycle && $requirement->is_active, 404);
        $submission = $this->compliance->latest($project);
        abort_unless($submission && in_array($submission->status, ['draft', 'changes_requested', 'submitted'], true)
            && in_array($project->csa_state, ['awaiting_submission', 'changes_requested', 'submitted'], true), 409, 'This review cycle is closed.');
        $this->compliance->assertToken($submission, $token);
        if ($requirement->is_required === $required) {
            return false;
        }
        $this->changeRequired($project, $submission, collect([$requirement]), $actor, $required, $reason, 'activity');

        return true;
    }

    private function preserveSnapshots(Project $project): void
    {
        foreach (CsaSubmission::where('project_id', $project->id)->where('review_cycle', $project->csa_review_cycle)->get() as $submission) {
            $snapshot = $submission->checklist_snapshot;
            // Older versions stored only IDs. Capture their original fields
            // before changing a requirement those versions still reference.
            if ($snapshot === null || ($snapshot !== [] && ! is_array(reset($snapshot)))) {
                $submission->checklist_snapshot = $this->compliance->snapshotRequirements($this->compliance->submissionRequirements($submission));
                $submission->save();
            }
        }
    }

    private function changeRequired(Project $project, CsaSubmission $submission, Collection $requirements, User $actor, bool $required, ?string $reason, string $scope): void
    {
        $this->preserveSnapshots($project);
        foreach ($requirements as $requirement) {
            $requirement->update(['is_required' => $required]);
        }
        $title = $requirements->pluck('title')->unique()->join('; ');
        $message = $title.': '.($required ? 'Optional to Required.' : 'Required to Optional.');
        if (filled($reason)) {
            $message .= ' '.$reason;
        }
        if ($submission->status === 'submitted' && $required
            && $requirements->contains(fn (CsaRequirement $item) => ! $submission->currentDocuments()->where('requirement_id', $item->id)->exists())) {
            $submission->status = 'changes_requested';
            $submission->reviewed_by = $actor->id;
            $submission->reviewed_at = now();
            $submission->review_comments = $message;
            $project->csa_state = 'changes_requested';
        }
        $submission->edit_token = (string) Str::uuid();
        $submission->save();
        $project->notification_seen_at = null;
        $project->save();
        $this->tracking->recordComplianceEvent($project, $actor, 'project.csa_requirement_updated', $message, [
            'submission_id' => $submission->id, 'version' => $submission->version,
            'requirement_ids' => $requirements->pluck('id')->values()->all(), 'requirement_title' => $title,
            'was_required' => ! $required, 'is_required' => $required, 'scope' => $scope,
        ]);
    }
}
