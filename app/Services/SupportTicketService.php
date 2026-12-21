<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\SupportRoutingRule;
use App\Models\SupportTicket;
use App\Models\SupportTicketAssignmentHistory;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use App\Models\SupportTicketStatusHistory;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupportTicketService
{
    public const ATTACHMENT_DISK = 'local';
    public const MAX_ATTACHMENT_KB = 5120; // 5 MB
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx'];

    public function activeRoutingRules(): Collection
    {
        if (! Schema::hasTable('support_routing_rules')) {
            return collect();
        }

        return SupportRoutingRule::query()
            ->with(['primaryUser:id,name,role', 'escalationUser:id,name,role'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function allRoutingRules(): Collection
    {
        if (! Schema::hasTable('support_routing_rules')) {
            return collect();
        }

        return SupportRoutingRule::query()
            ->with(['primaryUser:id,name,role', 'escalationUser:id,name,role'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function findRuleForCategory(string $category): ?SupportRoutingRule
    {
        if (! Schema::hasTable('support_routing_rules')) {
            return null;
        }

        return SupportRoutingRule::query()
            ->where('category', $category)
            ->first();
    }

    public function createTicket(
        User $requester,
        string $category,
        string $subject,
        string $description,
        ?UploadedFile $attachment = null
    ): SupportTicket {
        $rule = $this->findRuleForCategory($category);
        $assignedRole = $rule?->primary_role ?: 'celp_secretary';
        $assignedOffice = $rule?->office_label ?: $this->roleOfficeLabel($assignedRole);
        $assignedUserId = $rule?->primary_user_id;

        if ($assignedUserId && ! User::query()->where('id', $assignedUserId)->where('is_active', true)->exists()) {
            $assignedUserId = null;
        }

        $ticket = DB::transaction(function () use (
            $requester,
            $category,
            $subject,
            $description,
            $attachment,
            $assignedRole,
            $assignedOffice,
            $assignedUserId
        ): SupportTicket {
            $ticketNumber = $this->generateTicketNumber();

            $ticket = SupportTicket::create([
                'ticket_number' => $ticketNumber,
                'requester_id' => $requester->id,
                'requester_name' => $requester->name,
                'requester_email' => $requester->email,
                'requester_role' => $requester->role,
                'category' => $category,
                'subject' => trim($subject),
                'description' => trim($description),
                'status' => SupportTicket::STATUS_ASSIGNED,
                'assigned_office' => $assignedOffice,
                'assigned_role' => $assignedRole,
                'assigned_to_user_id' => $assignedUserId,
                'last_replied_at' => now(),
            ]);

            SupportTicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $requester->id,
                'from_status' => null,
                'to_status' => SupportTicket::STATUS_ASSIGNED,
                'note' => 'Ticket submitted and automatically assigned to ' . $assignedOffice . '.',
            ]);

            SupportTicketAssignmentHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $requester->id,
                'from_role' => null,
                'from_user_id' => null,
                'to_role' => $assignedRole,
                'to_user_id' => $assignedUserId,
                'action' => 'auto_assigned',
                'note' => 'Automatically routed by category.',
            ]);

            if ($attachment) {
                $this->storeAttachment($ticket, null, $requester, $attachment);
            }

            return $ticket;
        });

        AuditLog::record(
            'support.ticket.created',
            'Submitted support ticket ' . $ticket->ticket_number . ' (' . $ticket->assigned_office . ').',
            $ticket,
            ['ticket_number' => $ticket->ticket_number, 'category' => $ticket->category, 'assigned_role' => $ticket->assigned_role]
        );

        $this->notifyAssignedStaff(
            $ticket,
            'New support ticket ' . $ticket->ticket_number,
            $requester->name . ' submitted "' . $ticket->subject . '" (' . $ticket->assigned_office . ').',
            $requester
        );

        $this->notifyUser(
            $requester,
            $ticket,
            'Support ticket ' . $ticket->ticket_number . ' received',
            'Your concern "' . $ticket->subject . '" has been routed to ' . $ticket->assigned_office . '.',
            $requester
        );

        return $ticket;
    }

    public function addReply(
        SupportTicket $ticket,
        User $author,
        string $body,
        ?UploadedFile $attachment = null,
        bool $requestMoreInfo = false
    ): SupportTicketMessage {
        $isRequester = (int) $ticket->requester_id === (int) $author->id;
        $previousStatus = $ticket->status;
        $newStatus = $previousStatus;

        $message = DB::transaction(function () use (
            $ticket,
            $author,
            $body,
            $attachment,
            $isRequester,
            $requestMoreInfo,
            $previousStatus,
            &$newStatus
        ): SupportTicketMessage {
            $message = SupportTicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $author->id,
                'body' => trim($body),
                'is_internal_note' => false,
            ]);

            if ($attachment) {
                $this->storeAttachment($ticket, $message, $author, $attachment);
            }

            if ($isRequester) {
                if ($previousStatus === SupportTicket::STATUS_WAITING_FOR_USER) {
                    $newStatus = SupportTicket::STATUS_IN_PROGRESS;
                }
            } else {
                if ($requestMoreInfo) {
                    $newStatus = SupportTicket::STATUS_WAITING_FOR_USER;
                } elseif (in_array($previousStatus, [SupportTicket::STATUS_OPEN, SupportTicket::STATUS_ASSIGNED], true)) {
                    $newStatus = SupportTicket::STATUS_IN_PROGRESS;
                }
            }

            $updates = ['last_replied_at' => now()];
            if ($newStatus !== $previousStatus) {
                $updates['status'] = $newStatus;
                SupportTicketStatusHistory::create([
                    'ticket_id' => $ticket->id,
                    'changed_by' => $author->id,
                    'from_status' => $previousStatus,
                    'to_status' => $newStatus,
                    'note' => $requestMoreInfo ? 'Support requested additional information.' : 'Status updated on reply.',
                ]);
            }

            $ticket->update($updates);

            return $message;
        });

        $ticket->refresh();

        if ($isRequester) {
            $this->notifyAssignedStaff(
                $ticket,
                'Requester replied on ' . $ticket->ticket_number,
                $author->name . ' posted a follow-up on "' . $ticket->subject . '".',
                $author
            );
        } else {
            $title = $requestMoreInfo
                ? 'More information requested on ' . $ticket->ticket_number
                : 'Support replied on ' . $ticket->ticket_number;
            $noteBody = $requestMoreInfo
                ? $author->name . ' requested additional information on "' . $ticket->subject . '".'
                : $author->name . ' replied to your support ticket "' . $ticket->subject . '".';

            if ($ticket->requester) {
                $this->notifyUser($ticket->requester, $ticket, $title, $noteBody, $author);
            }
        }

        return $message;
    }

    public function updateStatus(SupportTicket $ticket, User $actor, string $status, ?string $note = null): SupportTicket
    {
        $fromStatus = $ticket->status;
        if ($fromStatus === $status) {
            return $ticket;
        }

        DB::transaction(function () use ($ticket, $actor, $fromStatus, $status, $note): void {
            $updates = ['status' => $status];

            if ($status === SupportTicket::STATUS_RESOLVED) {
                $updates['resolved_at'] = now();
            } elseif ($status === SupportTicket::STATUS_CLOSED) {
                $updates['closed_at'] = now();
                if (! $ticket->resolved_at) {
                    $updates['resolved_at'] = now();
                }
            }

            $ticket->update($updates);

            SupportTicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => $status,
                'note' => $note ? trim($note) : null,
            ]);
        });

        $ticket->refresh();

        AuditLog::record(
            'support.ticket.status_changed',
            'Changed support ticket ' . $ticket->ticket_number . ' status from ' . $fromStatus . ' to ' . $status . '.',
            $ticket,
            ['ticket_number' => $ticket->ticket_number, 'from' => $fromStatus, 'to' => $status]
        );

        if ($ticket->requester && (int) $ticket->requester_id !== (int) $actor->id) {
            $title = match ($status) {
                SupportTicket::STATUS_RESOLVED => 'Support ticket ' . $ticket->ticket_number . ' resolved',
                SupportTicket::STATUS_CLOSED => 'Support ticket ' . $ticket->ticket_number . ' closed',
                SupportTicket::STATUS_WAITING_FOR_USER => 'More information needed on ' . $ticket->ticket_number,
                default => 'Status updated on ' . $ticket->ticket_number,
            };
            $body = 'Your ticket "' . $ticket->subject . '" is now marked as ' . $ticket->statusLabel() . '.';
            $this->notifyUser($ticket->requester, $ticket, $title, $body, $actor);
        } elseif ((int) $ticket->requester_id === (int) $actor->id) {
            $this->notifyAssignedStaff(
                $ticket,
                'Ticket ' . $ticket->ticket_number . ' updated by requester',
                $actor->name . ' marked "' . $ticket->subject . '" as ' . $ticket->statusLabel() . '.',
                $actor
            );
        }

        return $ticket;
    }

    public function reassign(
        SupportTicket $ticket,
        User $actor,
        string $toRole,
        ?int $toUserId = null,
        ?string $note = null
    ): SupportTicket {
        $fromRole = $ticket->assigned_role;
        $fromUserId = $ticket->assigned_to_user_id;
        $officeLabel = $this->roleOfficeLabel($toRole);

        if ($toUserId) {
            $targetUser = User::query()->where('id', $toUserId)->where('is_active', true)->first();
            if (! $targetUser) {
                $toUserId = null;
            }
        }

        DB::transaction(function () use ($ticket, $actor, $fromRole, $fromUserId, $toRole, $toUserId, $officeLabel, $note): void {
            $ticket->update([
                'assigned_role' => $toRole,
                'assigned_office' => $officeLabel,
                'assigned_to_user_id' => $toUserId,
            ]);

            SupportTicketAssignmentHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $actor->id,
                'from_role' => $fromRole,
                'from_user_id' => $fromUserId,
                'to_role' => $toRole,
                'to_user_id' => $toUserId,
                'action' => 'reassigned',
                'note' => $note ? trim($note) : null,
            ]);
        });

        $ticket->refresh();

        AuditLog::record(
            'support.ticket.reassigned',
            'Reassigned support ticket ' . $ticket->ticket_number . ' to ' . $officeLabel . '.',
            $ticket,
            ['ticket_number' => $ticket->ticket_number, 'from_role' => $fromRole, 'to_role' => $toRole, 'to_user_id' => $toUserId]
        );

        $this->notifyAssignedStaff(
            $ticket,
            'Support ticket ' . $ticket->ticket_number . ' assigned to you',
            $actor->name . ' assigned "' . $ticket->subject . '" to ' . $officeLabel . '.',
            $actor
        );

        return $ticket;
    }

    public function escalate(SupportTicket $ticket, User $actor, ?string $note = null): SupportTicket
    {
        $fromRole = $ticket->assigned_role;
        $fromUserId = $ticket->assigned_to_user_id;
        $fromStatus = $ticket->status;

        $rule = $this->findRuleForCategory($ticket->category);
        $targetRole = match ($fromRole) {
            'celp_secretary' => $rule?->escalation_role ?: 'coordinator',
            'coordinator' => 'celp_head',
            'csa_director' => 'csa_director',
            default => 'celp_head',
        };
        $targetUserId = ($targetRole === $rule?->escalation_role) ? $rule?->escalation_user_id : null;
        $targetOffice = $this->roleOfficeLabel($targetRole);

        DB::transaction(function () use (
            $ticket,
            $actor,
            $fromRole,
            $fromUserId,
            $fromStatus,
            $targetRole,
            $targetUserId,
            $targetOffice,
            $note
        ): void {
            $ticket->update([
                'status' => SupportTicket::STATUS_ESCALATED,
                'escalated_from_role' => $fromRole,
                'escalated_at' => now(),
                'assigned_role' => $targetRole,
                'assigned_office' => $targetOffice,
                'assigned_to_user_id' => $targetUserId,
            ]);

            SupportTicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => SupportTicket::STATUS_ESCALATED,
                'note' => $note ? trim($note) : 'Escalated to ' . $targetOffice . '.',
            ]);

            SupportTicketAssignmentHistory::create([
                'ticket_id' => $ticket->id,
                'changed_by' => $actor->id,
                'from_role' => $fromRole,
                'from_user_id' => $fromUserId,
                'to_role' => $targetRole,
                'to_user_id' => $targetUserId,
                'action' => 'escalated',
                'note' => $note ? trim($note) : 'Escalated for higher-level review.',
            ]);
        });

        $ticket->refresh();

        AuditLog::record(
            'support.ticket.escalated',
            'Escalated support ticket ' . $ticket->ticket_number . ' from ' . $fromRole . ' to ' . $targetRole . '.',
            $ticket,
            ['ticket_number' => $ticket->ticket_number, 'from_role' => $fromRole, 'to_role' => $targetRole]
        );

        $this->notifyAssignedStaff(
            $ticket,
            'Escalated support ticket ' . $ticket->ticket_number,
            $actor->name . ' escalated "' . $ticket->subject . '" to ' . $targetOffice . '.',
            $actor
        );

        if ($ticket->requester) {
            $this->notifyUser(
                $ticket->requester,
                $ticket,
                'Support ticket ' . $ticket->ticket_number . ' escalated',
                'Your ticket "' . $ticket->subject . '" has been escalated to ' . $targetOffice . ' for further review.',
                $actor
            );
        }

        return $ticket;
    }

    public function canReopen(SupportTicket $ticket): bool
    {
        if ($ticket->status !== SupportTicket::STATUS_RESOLVED || ! $ticket->resolved_at) {
            return false;
        }

        $rule = $this->findRuleForCategory($ticket->category);
        $days = max(1, (int) ($rule?->reopen_window_days ?? 7));

        return $ticket->resolved_at->copy()->addDays($days)->isFuture();
    }

    public function reopenWindowDays(SupportTicket $ticket): int
    {
        $rule = $this->findRuleForCategory($ticket->category);

        return max(1, (int) ($rule?->reopen_window_days ?? 7));
    }

    public function staffQueueQuery(User $user, bool $includeAllOversight = false): Builder
    {
        $query = SupportTicket::query()->with(['requester:id,name,email,role', 'assignee:id,name,role']);

        if ($user->role === 'celp_head') {
            if ($includeAllOversight) {
                return $query;
            }

            return $query->where(function (Builder $q) use ($user): void {
                $q->where('assigned_role', 'celp_head')
                    ->orWhere('assigned_to_user_id', $user->id)
                    ->orWhere('status', SupportTicket::STATUS_ESCALATED)
                    ->orWhereNotNull('escalated_at');
            });
        }

        if ($user->role === 'coordinator') {
            return $query->where(function (Builder $q) use ($user): void {
                $q->where('assigned_role', 'coordinator')
                    ->orWhere('assigned_to_user_id', $user->id)
                    ->orWhere('escalated_from_role', 'celp_secretary');
            });
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('assigned_role', $user->role)
                ->orWhere('assigned_to_user_id', $user->id);
        });
    }

    public function roleOfficeLabel(string $role): string
    {
        return match ($role) {
            'celp_secretary' => 'CELP Secretary',
            'coordinator' => 'CELP Coordinator',
            'csa_director' => 'CSA Director',
            'celp_head' => 'CELP Head / System Admin',
            default => ucwords(str_replace('_', ' ', $role)),
        };
    }

    public function categoryLabel(string $category): string
    {
        $rule = $this->findRuleForCategory($category);
        if ($rule) {
            return $rule->label;
        }

        return ucwords(str_replace('_', ' ', $category));
    }

    protected function storeAttachment(
        SupportTicket $ticket,
        ?SupportTicketMessage $message,
        User $uploader,
        UploadedFile $file
    ): SupportTicketAttachment {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $safeFilename = Str::uuid()->toString() . ($extension !== '' ? '.' . $extension : '');
        $directory = 'private/support-attachments/' . $ticket->id;
        $storedPath = $file->storeAs($directory, $safeFilename, self::ATTACHMENT_DISK);

        return SupportTicketAttachment::create([
            'ticket_id' => $ticket->id,
            'message_id' => $message?->id,
            'uploaded_by' => $uploader->id,
            'original_name' => Str::limit((string) $file->getClientOriginalName(), 240, ''),
            'stored_path' => $storedPath,
            'mime_type' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
            'file_size' => (int) ($file->getSize() ?: 0),
        ]);
    }

    protected function generateTicketNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'PL-SUP-' . $year . '-';

        $latest = SupportTicket::query()
            ->where('ticket_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('ticket_number');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        while (SupportTicket::query()->where('ticket_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    protected function notifyAssignedStaff(SupportTicket $ticket, string $title, string $body, ?User $actor = null): void
    {
        $recipients = collect();

        if ($ticket->assigned_to_user_id) {
            $assignedUser = User::query()
                ->where('id', $ticket->assigned_to_user_id)
                ->where('is_active', true)
                ->first();
            if ($assignedUser) {
                $recipients->push($assignedUser);
            }
        }

        if ($recipients->isEmpty()) {
            $recipients = User::query()
                ->where('role', $ticket->assigned_role)
                ->where('is_active', true)
                ->get();
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn (User $u) => $actor && (int) $u->id === (int) $actor->id);

        if ($recipients->isEmpty()) {
            return;
        }

        $url = route('support.tickets.show', $ticket);
        try {
            Notification::send($recipients, new SupportTicketUpdated($ticket, $title, $body, $url, $actor));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function notifyUser(User $recipient, SupportTicket $ticket, string $title, string $body, ?User $actor = null): void
    {
        $url = route('support.tickets.show', $ticket);
        try {
            $recipient->notify(new SupportTicketUpdated($ticket, $title, $body, $url, $actor));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
