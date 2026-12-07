<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Notifications\ProjectStatusChanged;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ProjectTrackingService
{
    public const STAFF_ROLES = ['celp_secretary', 'coordinator', 'celp_head', 'csa_director'];

    public const REVIEW_LABELS = [
        'celp_secretary' => 'Proposal Endorsement',
        'coordinator' => 'Proposal Endorsement',
        'celp_head' => 'Proposal Approval',
        'csa_director' => 'Compliance Clearance',
    ];

    public const REVIEW_ACTIONS = [
        'celp_secretary' => 'Endorse to Coordinator',
        'coordinator' => 'Endorse to CELP Head',
        'celp_head' => 'Approve for CSA Review',
        'csa_director' => 'Clear for Compliance',
    ];

    public const QUEUE_ROUTES = [
        'celp_secretary' => 'projects.secretary_review',
        'coordinator' => 'projects.coordinator_review',
        'celp_head' => 'projects.celp_head_review',
        'csa_director' => 'projects.csa_review',
    ];

    private const REACHED_STATUSES = [
        'coordinator' => ['endorsed_by_secretary', 'endorsed_by_coordinator', 'approved', 'csa_cleared', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa'],
        'celp_head' => ['endorsed_by_coordinator', 'approved', 'csa_cleared', 'returned_by_celp_head', 'returned_by_csa'],
        'csa_director' => ['approved', 'csa_cleared', 'returned_by_csa'],
    ];

    public function supports(User $user): bool
    {
        return in_array($user->role, [...self::STAFF_ROLES, 'student_org', 'college_department'], true);
    }

    public function visibleTo(User $user): Builder
    {
        $query = Project::query();

        return match ($user->role) {
            'celp_secretary', 'celp_head' => $query,
            'student_org', 'college_department' => $query->where('created_by', $user->id),
            'coordinator', 'csa_director' => $query->where(function (Builder $query) use ($user): void {
                $statuses = self::REACHED_STATUSES[$user->role];
                $query->whereIn('status', $statuses)
                    ->orWhereHas('workflowHistory', function (Builder $history) use ($user, $statuses): void {
                        $history->where(function (Builder $history) use ($user, $statuses): void {
                            $history->where('actor_role', $user->role)
                                ->orWhereIn('context->from_status', $statuses)
                                ->orWhereIn('context->to_status', $statuses);
                        });
                    });
            }),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function canTrack(User $user, Project $project): bool
    {
        if (in_array($user->role, ['celp_secretary', 'celp_head'], true)) {
            return true;
        }
        if (in_array($user->role, ['student_org', 'college_department'], true)) {
            return (int) $project->created_by === (int) $user->id;
        }
        if (! isset(self::REACHED_STATUSES[$user->role])) {
            return false;
        }
        if (in_array($project->status, self::REACHED_STATUSES[$user->role], true)) {
            return true;
        }

        return $this->visibleTo($user)->withTrashed()->whereKey($project->id)->exists();
    }

    public function canAct(User $user, Project $project): bool
    {
        return ! $project->trashed()
            && ($user->role !== 'csa_director' || in_array($project->csa_state, ['submitted', 'signed_loi_submitted'], true))
            && isset(Project::REVIEW_STAGES[$user->role])
            && Project::REVIEW_STAGES[$user->role] === $project->status;
    }

    public function recordComplianceEvent(Project $project, User $actor, string $action, ?string $comments, array $context = [], bool $notify = true): void
    {
        $title = $this->eventLabel($action, $project->status);
        AuditLog::create([
            'actor_id' => $actor->id, 'actor_name' => $actor->name, 'actor_role' => $actor->role,
            'action' => $action, 'subject_type' => Project::class, 'subject_id' => $project->id,
            'subject_label' => $project->title, 'summary' => $title.': '.$project->reference(),
            'context' => $context + ['to_status' => $project->status, 'csa_state' => $project->csa_state, 'comments' => $comments],
        ]);
        if ($notify) {
            $detail = $action === 'project.csa_requirement_updated' ? $comments : null;
            DB::afterCommit(function () use ($project, $actor, $title, $detail): void {
                try {
                    $this->notifyChange($project, $actor, $title, $detail);
                } catch (\Throwable $error) {
                    report($error);
                }
            });
        }
    }

    /** Persist history in the same transaction as the status change. */
    public function recordTransition(Project $project, ?string $fromStatus, User $actor, ?string $comments = null, ?string $previousReturnComments = null): void
    {
        $action = match (true) {
            $fromStatus === null => 'project.submitted',
            $project->status === 'submitted' => 'project.resubmitted',
            str_starts_with($project->status, 'returned_by_') => 'project.returned',
            default => 'project.advanced',
        };
        $title = $this->eventLabel($action, $project->status);

        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role,
            'action' => $action,
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'subject_label' => $project->title,
            'summary' => $title.': '.$project->reference().' — '.$project->title,
            'context' => array_filter([
                'from_status' => $fromStatus,
                'to_status' => $project->status,
                'comments' => $comments,
                'previous_return_comments' => $previousReturnComments,
                'organization' => $project->creator?->organization_name ?? $project->creator?->name,
            ], static fn ($value) => $value !== null && $value !== ''),
        ]);

        // Do not notify users about a transaction that later rolls back.
        DB::afterCommit(function () use ($project, $actor, $title): void {
            try {
                $this->notifyChange($project, $actor, $title);
            } catch (\Throwable $error) {
                report($error);
            }
        });
    }

    public function eventLabel(string $action, ?string $status): string
    {
        return match ($action) {
            'project.submitted' => 'Proposal submitted',
            'project.resubmitted' => 'Proposal revised and resubmitted',
            'project.archived' => 'Proposal archived',
            'project.restored' => 'Proposal restored',
            'project.csa_submitted' => 'Requirements submitted to CSA',
            'project.csa_documents_requested' => 'Additional CSA documents requested',
            'project.csa_requirement_requested' => 'CSA requirement added',
            'project.csa_requirement_updated' => 'CSA requirement changed',
            'project.csa_review_saved' => 'CSA document review updated',
            'project.csa_initial_accepted' => 'Initial CSA documents accepted · Signed LOI requested',
            'project.csa_signed_loi_submitted' => 'Signed LOI submitted for CSA verification',
            'project.csa_signed_loi_correction' => 'Corrected signed LOI requested',
            default => match ($status) {
                'endorsed_by_secretary' => 'Endorsed by CELP Secretary',
                'endorsed_by_coordinator' => 'Endorsed by CELP Coordinator',
                'approved' => 'Approved by CELP Head — awaiting CSA clearance',
                'csa_cleared' => 'Cleared by CSA Director — fully approved',
                'returned_by_secretary' => 'Returned by CELP Secretary',
                'returned_by_coordinator' => 'Returned by CELP Coordinator',
                'returned_by_celp_head' => 'Returned by CELP Head',
                'returned_by_csa' => 'Returned by CSA Director',
                default => 'Review update recorded',
            },
        };
    }

    private function notifyChange(Project $project, User $actor, string $title, ?string $detail = null): void
    {
        $history = $project->workflowHistory()->get(['actor_role', 'context']);
        $statuses = collect([$project->status])->merge($history->flatMap(
            fn (AuditLog $entry) => [$entry->context['from_status'] ?? null, $entry->context['to_status'] ?? null]
        ))->filter()->unique();

        $roles = ['celp_secretary'];
        foreach (self::REACHED_STATUSES as $role => $reachedStatuses) {
            if ($statuses->intersect($reachedStatuses)->isNotEmpty() || $history->contains('actor_role', $role)) {
                $roles[] = $role;
            }
        }

        $recipients = User::query()->where('is_active', true)->whereKeyNot($actor->id)
            ->where(function (Builder $query) use ($roles, $project): void {
                $query->whereIn('role', $roles)->orWhere('id', $project->created_by);
            })->get();
        $body = $project->reference().' — '.$project->title.'. '.$project->trackingStatusLabel().'. '.$project->nextAction();
        if (filled($detail)) {
            $body .= ' '.$detail;
        }
        if (str_starts_with($project->status, 'returned_by_') && filled($project->review_comments)) {
            $body .= ' Return reason: '.$project->review_comments;
        }
        $url = $detail !== null ? route('projects.csa_compliance.show', $project) : route('projects.tracking.show', $project);
        $notification = new ProjectStatusChanged($project, $title, $body, $url, $actor);

        foreach ($recipients as $recipient) {
            // Save the bell notification even when outgoing mail is unavailable.
            foreach (['database', 'mail'] as $channel) {
                try {
                    Notification::sendNow($recipient, $notification, [$channel]);
                } catch (\Throwable $error) {
                    report($error);
                }
            }
        }
    }
}
