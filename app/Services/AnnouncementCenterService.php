<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementAudience;
use App\Models\AnnouncementRecipient;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Central authorization, audience resolution, and read-state boundary for
 * human-published announcements. Database notifications deliberately do not
 * pass through this service; the bell and megaphone remain independent.
 */
class AnnouncementCenterService
{
    public const PROJECT_INITIATOR_ROLES = [
        'student_org',
        'college_department',
    ];

    public const PUBLISHER_ROLES = [
        'csa_director',
        'celp_head',
        'coordinator',
        'celp_secretary',
        'student_org',
        'college_department',
    ];

    public const OVERSIGHT_ROLES = [
        'csa_director',
        'celp_head',
    ];

    public const GLOBAL_AUDIENCE_KEYS = [
        'everyone',
        'all_participants',
        'all_student_organizations',
        'all_project_initiators',
        'staff_roles',
    ];

    public const ACTIVITY_AUDIENCE_KEYS = [
        'activity_everyone',
        'activity_registered',
        'activity_approved_volunteers',
        'activity_organizers',
    ];

    public function canPublish(User $user): bool
    {
        return in_array($user->role, self::PUBLISHER_ROLES, true);
    }

    public const RECRUITMENT_PROJECT_STATUSES = ['approved', 'csa_cleared'];

    public function canRecruitForProject(User $user, ?Project $project): bool
    {
        return in_array($user->role, self::PROJECT_INITIATOR_ROLES, true)
            && $project !== null
            && ! $project->trashed()
            && (int) $project->created_by === (int) $user->id
            && in_array($project->status, self::RECRUITMENT_PROJECT_STATUSES, true);
    }

    public function canPublishToProject(User $user, ?Project $project): bool
    {
        if (! $this->canPublish($user)) {
            return false;
        }

        if (! in_array($user->role, self::PROJECT_INITIATOR_ROLES, true)) {
            return true;
        }

        return $project !== null
            && (int) $project->created_by === (int) $user->id
            && $project->canConductActivity();
    }

    public function canManageAll(User $user): bool
    {
        return in_array($user->role, self::OVERSIGHT_ROLES, true);
    }

    public function canManage(User $user, Announcement $announcement): bool
    {
        return $this->canManageAll($user)
            || ($this->canPublish($user) && (int) $announcement->created_by === (int) $user->id);
    }

    public function availableProjects(User $user)
    {
        $query = Project::query()->orderBy('title');

        if (in_array($user->role, self::PROJECT_INITIATOR_ROLES, true)) {
            $query->where('created_by', $user->id)
                ->whereIn('status', self::RECRUITMENT_PROJECT_STATUSES);
        }

        if (Schema::hasColumn('projects', 'archived_at')) {
            $query->whereNull('archived_at');
        }

        return $query->get();
    }

    public function organizationTargets()
    {
        return User::query()
            ->where('role', 'student_org')
            ->orderBy('organization_name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Announcements addressed to a user. The legacy fallback keeps existing
     * published rows readable until the new audience rows have been created.
     */
    /** @return Builder<Announcement> */
    public function receivedQuery(User $user): Builder
    {
        $query = Announcement::query()
            ->where('status', 'published')
            ->when(Schema::hasColumn('announcements', 'archived_at'), fn (Builder $query) => $query->whereNull('archived_at'));

        if (! Schema::hasTable('announcement_recipients')) {
            return $this->legacyVisibility($query, $user);
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->whereExists($this->recipientSubquery($user));
            $query->orWhere(function (Builder $query) use ($user): void {
                $this->legacyVisibility($query, $user, true);
            });
        });

        return $query;
    }

    public function unreadQuery(User $user): Builder
    {
        $query = Announcement::query()
            ->where('status', 'published')
            ->when(Schema::hasColumn('announcements', 'archived_at'), fn (Builder $query) => $query->whereNull('archived_at'));

        if (! Schema::hasTable('announcement_recipients')) {
            return $this->legacyVisibility($query, $user);
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->whereExists($this->recipientSubquery($user, true));
            $query->orWhere(function (Builder $query) use ($user): void {
                $this->legacyVisibility($query, $user, true, true);
            });
        });

        return $query;
    }

    public function unreadCount(User $user): int
    {
        return (int) $this->unreadQuery($user)->count('announcements.id');
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Announcement> */
    public function recentReceived(User $user, int $limit = 6): \Illuminate\Database\Eloquent\Collection
    {
        $query = $this->receivedQuery($user)->with('creator', 'project');
        if (Schema::hasTable('announcement_audiences')) {
            $query->with('audiences');
        }

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->take($limit)
            ->get();
    }

    public function mineQuery(User $user): Builder
    {
        return Announcement::query()
            ->where('created_by', $user->id)
            ->when(Schema::hasColumn('announcements', 'archived_at'), fn (Builder $query) => $query->whereNull('archived_at'));
    }

    public function manageQuery(User $user): Builder
    {
        return $this->canManageAll($user)
            ? Announcement::query()
            : Announcement::query()->where('created_by', $user->id);
    }

    public function audienceLabels(Announcement $announcement): array
    {
        if (! Schema::hasTable('announcement_audiences')) {
            return $announcement->project_id === null
                ? ['Everyone — All System Users']
                : ['Everyone in This Activity'];
        }

        return $announcement->relationLoaded('audiences')
            ? $announcement->audiences->map(fn (AnnouncementAudience $audience) => $this->audienceLabel($audience))->values()->all()
            : $announcement->audiences->get()->map(fn (AnnouncementAudience $audience) => $this->audienceLabel($audience))->values()->all();
    }

    public function audienceLabel(AnnouncementAudience $audience): string
    {
        $base = match ($audience->audience_key) {
            'everyone' => 'Everyone — All System Users',
            'all_participants' => 'All Participants',
            'all_student_organizations' => 'All Student Organizations',
            'all_project_initiators' => 'All Project Initiators',
            'staff_roles' => 'Authorized CELP / CSA roles',
            'specific_organization' => 'Specific Student Organization',
            'activity_participants' => 'Participants of a Specific Activity',
            'activity_everyone' => 'Everyone in This Activity',
            'activity_registered' => 'Registered Participants Only',
            'activity_approved_volunteers' => 'Approved Volunteers Only',
            'activity_organizers' => 'Activity Organizers Only',
            default => ucwords(str_replace('_', ' ', (string) $audience->audience_key)),
        };

        if ($audience->audience_key === 'specific_organization' && $audience->target_id) {
            $name = User::query()->whereKey($audience->target_id)->value('organization_name');

            return $name ? $base.': '.$name : $base;
        }

        if (in_array($audience->audience_key, ['activity_participants', ...self::ACTIVITY_AUDIENCE_KEYS], true)
            && $audience->target_id) {
            $title = Project::query()->whereKey($audience->target_id)->value('title');

            return $title ? $base.': '.$title : $base;
        }

        return $base;
    }

    /**
     * Resolve unique active user IDs from normalized audience definitions.
     * Each definition is an array with audience_key and optional target_id.
     */
    public function recipientIdsForSpecs(array $specs, ?int $projectId = null): Collection
    {
        $ids = collect();

        foreach ($specs as $spec) {
            $key = (string) ($spec['audience_key'] ?? '');
            $targetId = isset($spec['target_id']) ? (int) $spec['target_id'] : $projectId;

            if ($key === 'everyone') {
                $ids = $ids->merge($this->activeUserIds());

                continue;
            }

            if ($key === 'all_participants') {
                $ids = $ids->merge($this->roleUserIds(['participant']));

                continue;
            }

            if ($key === 'all_student_organizations') {
                $ids = $ids->merge($this->roleUserIds(['student_org']));

                continue;
            }

            if ($key === 'all_project_initiators') {
                $ids = $ids->merge($this->roleUserIds(self::PROJECT_INITIATOR_ROLES));

                continue;
            }

            if ($key === 'staff_roles') {
                $ids = $ids->merge($this->roleUserIds(['csa_director', 'celp_head', 'coordinator', 'celp_secretary']));

                continue;
            }

            if ($key === 'specific_organization' && $targetId) {
                $ids = $ids->merge($this->activeUserIdsQuery()->whereKey($targetId)->pluck('id'));

                continue;
            }

            if (in_array($key, ['activity_participants', ...self::ACTIVITY_AUDIENCE_KEYS], true) && $targetId) {
                $ids = $ids->merge($this->activityUserIds($targetId, $key));
            }
        }

        return $ids->filter()->map(fn ($id) => (int) $id)->unique()->values();
    }

    public function recipientIdsForAnnouncement(Announcement $announcement): Collection
    {
        $audiences = $announcement->relationLoaded('audiences')
            ? $announcement->audiences
            : $announcement->audiences()->get();

        if ($audiences->isEmpty()) {
            return $this->recipientIdsForSpecs([
                [
                    'audience_key' => $announcement->project_id === null ? 'everyone' : 'activity_everyone',
                    'target_id' => $announcement->project_id,
                ],
            ], $announcement->project_id);
        }

        return $this->recipientIdsForSpecs(
            $audiences->map(fn (AnnouncementAudience $audience) => [
                'audience_key' => $audience->audience_key,
                'target_id' => $audience->target_id,
            ])->all(),
            $announcement->project_id
        );
    }

    public function syncRecipients(Announcement $announcement): Collection
    {
        $ids = $this->recipientIdsForAnnouncement($announcement);

        if (! Schema::hasTable('announcement_recipients')) {
            return $ids;
        }

        AnnouncementRecipient::query()
            ->where('announcement_id', $announcement->id)
            ->whereNotIn('user_id', $ids->all() ?: [0])
            ->delete();

        $now = now();
        $rows = $ids->map(fn (int $userId) => [
            'announcement_id' => $announcement->id,
            'user_id' => $userId,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            AnnouncementRecipient::query()->insertOrIgnore($chunk);
        }

        return $ids;
    }

    public function markRead(User $user, Announcement $announcement): void
    {
        abort_unless($this->receivedQuery($user)->whereKey($announcement->id)->exists(), 403);

        AnnouncementRecipient::query()->updateOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $user->id],
            ['read_at' => now()]
        );
    }

    public function markAllRead(User $user): int
    {
        $announcementIds = $this->receivedQuery($user)->pluck('announcements.id');
        if ($announcementIds->isEmpty()) {
            return 0;
        }

        $now = now();
        $rows = $announcementIds->map(fn ($announcementId) => [
            'announcement_id' => $announcementId,
            'user_id' => $user->id,
            'read_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            AnnouncementRecipient::query()->insertOrIgnore($chunk);
        }

        AnnouncementRecipient::query()
            ->where('user_id', $user->id)
            ->whereIn('announcement_id', $announcementIds->all())
            ->whereNull('read_at')
            ->update(['read_at' => $now, 'updated_at' => $now]);

        return $announcementIds->count();
    }

    private function legacyVisibility(Builder $query, User $user, bool $nested = false, bool $unreadOnly = false): Builder
    {
        if (Schema::hasTable('announcement_audiences')) {
            $query->whereNotExists(DB::table('announcement_audiences as legacy_audience')
                ->selectRaw('1')
                ->whereColumn('legacy_audience.announcement_id', 'announcements.id'));
        }

        if ($unreadOnly && Schema::hasTable('announcement_recipients')) {
            $query->whereNotExists(DB::table('announcement_recipients as legacy_recipient')
                ->selectRaw('1')
                ->whereColumn('legacy_recipient.announcement_id', 'announcements.id')
                ->where('legacy_recipient.user_id', $user->id));
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->whereNull('announcements.project_id');

            if ($user->role === 'participant') {
                $query->orWhereNotNull('announcements.project_id');
            }
        });

        return $query;
    }

    private function recipientSubquery(User $user, bool $unreadOnly = false)
    {
        $query = DB::table('announcement_recipients as announcement_recipient')
            ->selectRaw('1')
            ->whereColumn('announcement_recipient.announcement_id', 'announcements.id')
            ->where('announcement_recipient.user_id', $user->id);

        if ($unreadOnly) {
            $query->whereNull('announcement_recipient.read_at');
        }

        return $query;
    }

    private function activeUserIds(): Collection
    {
        return $this->activeUserIdsQuery()->pluck('id');
    }

    private function activeUserIdsQuery()
    {
        return User::query()->when(
            Schema::hasColumn('users', 'is_active'),
            fn ($query) => $query->where('is_active', true)
        );
    }

    private function roleUserIds(array $roles): Collection
    {
        return $this->activeUserIdsQuery()->whereIn('role', $roles)->pluck('id');
    }

    private function activityUserIds(int $projectId, string $audienceKey): Collection
    {
        $ids = collect();

        if (in_array($audienceKey, ['activity_everyone', 'activity_registered', 'activity_participants'], true)
            && Schema::hasTable('project_participant_enrollments')) {
            $ids = $ids->merge(DB::table('project_participant_enrollments')
                ->where('project_id', $projectId)
                ->whereNotNull('user_id')
                ->pluck('user_id'));
        }

        if (in_array($audienceKey, ['activity_everyone', 'activity_registered', 'activity_participants', 'activity_approved_volunteers'], true)
            && Schema::hasTable('volunteer_applications')) {
            $applicationQuery = DB::table('volunteer_applications as activity_application')
                ->join('announcements as activity_announcement', 'activity_announcement.id', '=', 'activity_application.announcement_id')
                ->where('activity_announcement.project_id', $projectId)
                ->whereNotNull('activity_application.user_id');

            if ($audienceKey === 'activity_approved_volunteers') {
                $applicationQuery->where('activity_application.status', 'approved');
            } else {
                $applicationQuery->where('activity_application.status', '<>', 'declined');
            }

            $ids = $ids->merge($applicationQuery->pluck('activity_application.user_id'));
        }

        if (in_array($audienceKey, ['activity_everyone', 'activity_organizers'], true)
            && Schema::hasTable('projects')) {
            $ids->push(DB::table('projects')->where('id', $projectId)->value('created_by'));
        }

        return $ids->filter()->unique()->values();
    }
}
