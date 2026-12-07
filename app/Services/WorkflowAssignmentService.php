<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkflowStageAssignment;
use App\Notifications\ProjectStatusChanged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class WorkflowAssignmentService
{
    public const STAGES = [
        'celp_secretary' => [
            'role' => 'celp_secretary',
            'label' => 'Primary CELP Secretary',
            'role_label' => 'CELP Secretary',
            'description' => 'Receives new and resubmitted proposals for initial review.',
        ],
        'coordinator' => [
            'role' => 'coordinator',
            'label' => 'CELP Coordinator',
            'role_label' => 'CELP Coordinator',
            'description' => 'Reviews proposals endorsed by the CELP Secretary.',
        ],
        'celp_head' => [
            'role' => 'celp_head',
            'label' => 'CELP Head',
            'role_label' => 'CELP Head',
            'description' => 'Makes the final CELP approval decision before CSA review.',
        ],
        'csa_director' => [
            'role' => 'csa_director',
            'label' => 'CSA Director',
            'role_label' => 'CSA Director',
            'description' => 'Reviews submitted compliance documents and grants final clearance.',
        ],
    ];

    public function rows(): Collection
    {
        $assignments = WorkflowStageAssignment::query()->with('assignee')->get()->keyBy('stage');

        return collect(self::STAGES)->map(function (array $stage, string $key) use ($assignments): array {
            $assignment = $assignments->get($key);

            return [
                'key' => $key,
                ...$stage,
                'assignment' => $assignment,
                'assignee' => $assignment?->assignee,
                'active_assignee' => $assignment?->assignee?->is_active ? $assignment->assignee : null,
                'eligible_users' => User::query()->where('role', $stage['role'])
                    ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email', 'role']),
            ];
        })->values();
    }

    public function assignmentForStage(string $stage, bool $lock = false): ?WorkflowStageAssignment
    {
        $query = WorkflowStageAssignment::query()->where('stage', $stage);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function assignmentForRole(string $role): ?WorkflowStageAssignment
    {
        return isset(self::STAGES[$role]) ? $this->assignmentForStage($role) : null;
    }

    public function isAssigned(User $user, ?string $stage = null): bool
    {
        $stage ??= $user->role;
        if (! isset(self::STAGES[$stage]) || $user->role !== self::STAGES[$stage]['role'] || ! $user->is_active) {
            return false;
        }

        return WorkflowStageAssignment::query()->where('stage', $stage)->where('user_id', $user->id)->exists();
    }

    public function deactivateIfUnassigned(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            if (isset(self::STAGES[$user->role])) {
                $assignment = $this->assignmentForStage($user->role, lock: true);
                if ((int) ($assignment?->user_id ?? 0) === (int) $user->id) {
                    return false;
                }
            }

            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedUser->forceFill(['is_active' => false])->save();

            return true;
        });
    }

    public function assertAssigned(User $user, ?string $stage = null, bool $lock = false): void
    {
        $stage ??= $user->role;
        abort_unless(isset(self::STAGES[$stage]) && $user->role === self::STAGES[$stage]['role'] && $user->is_active, 403);
        $assignment = $this->assignmentForStage($stage, $lock);
        abort_unless($assignment && (int) $assignment->user_id === (int) $user->id, 403, 'This workflow stage is assigned to another reviewer.');
    }

    public function assignmentForUser(User $user): ?array
    {
        $stage = self::STAGES[$user->role] ?? null;
        if (! $stage) {
            return null;
        }

        $assignment = $this->assignmentForStage($user->role);

        return [...$stage, 'key' => $user->role, 'is_assigned' => (int) ($assignment?->user_id ?? 0) === (int) $user->id];
    }

    public function assign(string $stage, int $userId, User $actor): bool
    {
        abort_unless($actor->role === 'celp_head', 403);
        abort_unless(isset(self::STAGES[$stage]), 404);

        return DB::transaction(function () use ($stage, $userId, $actor): bool {
            $assignment = WorkflowStageAssignment::query()->where('stage', $stage)->lockForUpdate()->firstOrFail();
            $definition = self::STAGES[$stage];
            $next = User::query()->whereKey($userId)->where('role', $definition['role'])
                ->where('is_active', true)->lockForUpdate()->first();

            if (! $next) {
                throw ValidationException::withMessages(['user_id' => 'Choose an active account with the matching workflow role.']);
            }

            $previous = $assignment->assignee;
            if ((int) $assignment->user_id === (int) $next->id) {
                return false;
            }

            $assignment->forceFill(['user_id' => $next->id, 'assigned_by' => $actor->id, 'assigned_at' => now()])->save();

            AuditLog::create([
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_role' => $actor->role,
                'action' => 'workflow.assignment_changed',
                'subject_type' => User::class,
                'subject_id' => $next->id,
                'subject_label' => $next->name,
                'summary' => $definition['label'].' assignment changed from '.($previous?->name ?? 'Unassigned').' to '.$next->name.'.',
                'context' => [
                    'stage' => $stage,
                    'stage_label' => $definition['label'],
                    'previous_assignee_id' => $previous?->id,
                    'previous_assignee_name' => $previous?->name,
                    'new_assignee_id' => $next->id,
                    'new_assignee_name' => $next->name,
                ],
            ]);

            DB::afterCommit(fn () => $this->notifyPendingProjects($stage, $next, $actor));

            return true;
        });
    }

    private function notifyPendingProjects(string $stage, User $assignee, User $actor): void
    {
        $query = Project::query()->where('status', Project::REVIEW_STAGES[$stage]);
        if ($stage === 'csa_director') {
            $query->whereIn('csa_state', ['submitted', 'signed_loi_submitted']);
        }

        foreach ($query->cursor() as $project) {
            try {
                $title = 'Proposal assigned for review';
                $body = $project->reference().' — '.$project->title.'. Your account is now responsible for this pending stage: '.$project->nextAction();
                $url = $stage === 'csa_director'
                    ? route('projects.csa_compliance.show', $project)
                    : route('projects.show_review', $project);
                Notification::sendNow($assignee, new ProjectStatusChanged($project, $title, $body, $url, $actor), ['database', 'mail']);
            } catch (\Throwable $error) {
                report($error);
            }
        }
    }
}
