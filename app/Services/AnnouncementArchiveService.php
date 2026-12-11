<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AnnouncementArchiveService
{
    public function change(Announcement $announcement, User $actor, bool $archive, ?AnnouncementAttachment $attachment = null, bool $activity = false): void
    {
        $isOversight = in_array($actor->role, ['csa_director', 'celp_head'], true);
        $isOwner = in_array($actor->role, ['student_org', 'college_department', 'coordinator', 'celp_secretary'], true)
            && (int) $announcement->created_by === (int) $actor->id;

        abort_unless($isOversight || $isOwner, 403);
        if ($activity) {
            abort_unless(in_array($actor->role, ['student_org', 'college_department'], true)
                && (int) $announcement->created_by === (int) $actor->id && ! $attachment, 403);
        }

        DB::transaction(function () use ($announcement, $actor, $archive, $attachment, $activity): void {
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());
            if ($activity) {
                abort_unless($announcement->status === 'published'
                    && $announcement->project()->whereIn('status', ['approved', 'csa_cleared'])->exists(), 409, 'Only published activities under cleared projects can be archived or restored here.');
                abort_if($archive && ! $announcement->eventHasPassed(), 409, 'Only past activities can be archived.');
            }
            $subject = $attachment
                ? $announcement->attachments()->lockForUpdate()->findOrFail($attachment->getKey())
                : $announcement;

            abort_if($attachment && $announcement->archived_at !== null, 409, 'Restore the announcement first.');
            abort_if(($subject->archived_at !== null) === $archive, 409, 'This record is already in the requested state.');

            $now = now();
            $values = $archive
                ? ['archived_at' => $now, 'archived_by' => $actor->id]
                : ['archived_at' => null, 'restored_at' => $now, 'restored_by' => $actor->id];
            if (! $attachment && ! $archive && ! $activity) {
                $values['status'] = 'draft';
                $values['published_at'] = null;
            }
            $subject->forceFill($values)->save();

            $action = ($attachment ? 'announcement_attachment.' : 'announcement.').($archive ? 'archived' : 'restored');
            AuditLog::create([
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_role' => $actor->role,
                'action' => $action,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'subject_label' => $attachment ? $attachment->original_name : $announcement->title,
                'summary' => ($archive ? 'Archived ' : 'Restored ').($attachment ? 'announcement attachment.' : 'announcement.'),
                'context' => ['announcement_id' => $announcement->getKey()],
            ]);
        });
    }
}
