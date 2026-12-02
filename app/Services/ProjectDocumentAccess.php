<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;

class ProjectDocumentAccess
{
    public function __construct(private readonly ProjectTrackingService $tracking) {}

    public function canReview(User $user, Project $project): bool
    {
        return in_array($user->role, ProjectTrackingService::STAFF_ROLES, true)
            && $this->tracking->canTrack($user, $project);
    }

    public function canReadAttachment(User $user, Project $project): bool
    {
        return $this->tracking->canTrack($user, $project);
    }
}
