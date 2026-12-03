<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\ProjectStatusChanged;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

class VolunteerWaitlistService
{
    /** Called while the announcement is locked by the approving transaction. */
    public function queuePendingApplications(Announcement $announcement): Collection
    {
        $applications = $announcement->applications()->where('status', 'pending')
            ->with('applicant')->lockForUpdate()->get();

        foreach ($applications as $application) {
            $application->update([
                'status' => 'waitlisted',
                'queued_at' => $application->queued_at ?? $application->created_at ?? now(),
            ]);
            $application->setRelation('announcement', $announcement);
        }

        return $applications;
    }

    public function notifyApplicant(VolunteerApplication $application, string $title, string $body, User $actor): void
    {
        if ($application->applicant && $application->announcement?->project) {
            $this->notify($application->applicant, new ProjectStatusChanged(
                $application->announcement->project, $title, $body,
                route('participant.applications'), $actor, 'volunteer_applications'
            ));
        }
    }

    public function notifyApplicationReceived(VolunteerApplication $application, User $actor): void
    {
        $announcement = $application->announcement;
        if ($announcement->creator && $announcement->project) {
            $waitlisted = $application->status === 'waitlisted';
            $this->notify($announcement->creator, new ProjectStatusChanged(
                $announcement->project,
                $waitlisted ? 'New waitlist application' : 'New volunteer application',
                $actor->name.($waitlisted ? ' joined the waitlist for ' : ' applied to ').'"'.$announcement->title.'".',
                route('student_org.volunteers.show', $announcement), $actor, 'volunteer_applications'
            ));
        }
    }

    public function notifyVacancy(Announcement $announcement, User $actor): void
    {
        if (! $announcement->recruitmentIsOpen() || $announcement->isFull() || ! $announcement->creator) {
            return;
        }

        $next = $announcement->applications()->where('status', 'waitlisted')
            ->inQueueOrder()->with('applicant')->first();
        if (! $next) {
            return;
        }

        $this->notify($announcement->creator, new ProjectStatusChanged(
            $announcement->project,
            'Volunteer slot available',
            "A slot opened for \"{$announcement->title}\". Review the next waitlisted applicant: ".($next->applicant?->name ?? 'Applicant').'.',
            route('student_org.volunteers.show', $announcement), $actor, 'volunteer_applications'
        ));
    }

    private function notify(User $recipient, ProjectStatusChanged $notification): void
    {
        // Keep the in-app update even when the mail provider is unavailable.
        foreach (['database', 'mail'] as $channel) {
            try {
                Notification::sendNow($recipient, $notification, [$channel]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }
}
