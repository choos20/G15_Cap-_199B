<?php

namespace Tests\Support;

use App\Models\Announcement;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

trait ParticipantOpportunityFixtures
{
    private function account(string $role = 'participant'): User
    {
        return User::factory()->create([
            'role' => $role, 'username' => 'opportunity-'.Str::uuid(), 'must_change_password' => false,
        ]);
    }

    private function opportunity(User $organizer, array $attributes = []): Announcement
    {
        $project = Project::create([
            'title' => 'Community project', 'created_by' => $organizer->id, 'status' => 'csa_cleared',
        ]);

        return Announcement::create(array_merge([
            'project_id' => $project->id, 'created_by' => $organizer->id,
            'title' => 'Community opportunity', 'category' => 'Volunteer recruitment',
            'status' => 'published', 'slots_needed' => 1, 'published_at' => now(),
            'event_date' => now('Asia/Manila')->addWeek()->format('Y-m-d H:i:s'),
            'application_deadline' => now()->addDays(3),
        ], $attributes));
    }

    private function application(Announcement $announcement, string $status = 'pending', ?User $participant = null, array $attributes = []): VolunteerApplication
    {
        return VolunteerApplication::create(array_merge([
            'announcement_id' => $announcement->id, 'user_id' => ($participant ?? $this->account())->id,
            'status' => $status, 'queued_at' => now(),
        ], $attributes));
    }

    private function documents(): array
    {
        return ['documents' => [UploadedFile::fake()->createWithContent('consent.pdf', '%PDF-1.4 consent')]];
    }
}
