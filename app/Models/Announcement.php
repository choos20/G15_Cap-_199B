<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property int|null $project_id
 * @property int $created_by
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $event_location
 * @property Carbon|null $event_date
 * @property Carbon|null $completed_at
 * @property int|null $completed_by
 * @property-read int|null $approved_volunteers
 */
class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'category',
        'project_id',
        'created_by',
        'status',
        'priority',
        'slots_needed',
        'application_deadline',
        'published_at',
        'event_date',
        'event_location',
        'latitude',
        'longitude',
        'completed_at',
        'completed_by',
    ];

    protected $casts = [
        'application_deadline' => 'datetime',
        'published_at' => 'datetime',
        'event_date' => 'datetime',
        'completed_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'archived_at' => 'datetime',
        'restored_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function attachments()
    {
        return $this->hasMany(AnnouncementAttachment::class);
    }

    public function audiences()
    {
        return $this->hasMany(AnnouncementAudience::class);
    }

    public function recipients()
    {
        return $this->hasMany(AnnouncementRecipient::class);
    }

    public function applications()
    {
        return $this->hasMany(VolunteerApplication::class);
    }

    public function savedBy()
    {
        return $this->belongsToMany(User::class, 'saved_activities')->withTimestamps();
    }

    public function recruitmentIsOpen(): bool
    {
        return $this->category === 'Volunteer recruitment'
            && $this->slots_needed > 0
            && $this->status === 'published'
            && $this->archived_at === null
            && $this->project !== null
            && $this->project->canConductActivity()
            && ($this->application_deadline === null || $this->application_deadline->gte(now()))
            && ! $this->eventHasPassed();
    }

    public function recruitmentLifecycleLabel(): ?string
    {
        if ($this->category !== 'Volunteer recruitment') {
            return null;
        }

        if ($this->archived_at !== null) {
            return 'Archived';
        }

        if ($this->status !== 'published') {
            return 'Draft';
        }

        if (! $this->project?->canConductActivity()) {
            return 'Awaiting CSA clearance';
        }

        if ($this->participantApplicationStatus() === 'ongoing') {
            return 'Ongoing';
        }

        return $this->recruitmentIsOpen() ? 'Open for applications' : 'Closed';
    }

    /**
     * The beneficiary evaluation batch for this activity, if one has been
     * opened. Created lazily the first time the initiator encodes a form.
     */
    public function evaluation()
    {
        return $this->hasOne(Evaluation::class);
    }

    public function narrativeReport()
    {
        return $this->hasOne(NarrativeReport::class);
    }

    public function approvedCount(): int
    {
        return (int) ($this->getAttribute('approved_volunteers')
            ?? $this->applications()->where('status', 'approved')->count());
    }

    public function remainingSlots(): ?int
    {
        if ($this->slots_needed === null) {
            return null;
        }

        return max(0, $this->slots_needed - $this->approvedCount());
    }

    public function isFull(): bool
    {
        return $this->slots_needed !== null && $this->remainingSlots() <= 0;
    }

    public function eventStartsAt(): ?Carbon
    {
        $eventDate = $this->getRawOriginal('event_date')
            ?? $this->getAttributes()['event_date']
            ?? null;

        return $eventDate !== null ? Carbon::parse($eventDate, 'Asia/Manila') : null;
    }

    public function eventHasPassed(): bool
    {
        return $this->eventStartsAt()?->lte(now()) ?? false;
    }

    public function participantApplicationStatus(): string
    {
        $today = now()->startOfDay();
        $approvedCount = $this->getAttribute('approved_volunteers')
            ?? $this->applications()->where('status', 'approved')->count();

        if (
            ($this->application_deadline && $this->application_deadline->lt(now()))
            || ($this->event_date && $this->event_date->copy()->startOfDay()->lt($today))
            || ($this->slots_needed !== null && $approvedCount >= $this->slots_needed)
        ) {
            return 'closed';
        }

        if (
            $this->event_date
            && $this->event_date->toDateString() === $today->toDateString()
            && $this->event_date->lte(now())
        ) {
            return 'ongoing';
        }

        return 'open';
    }

    /**
     * For volunteer recruitment posts (slots_needed set): why this isn't
     * currently showing up in the participant activity feed, or null if it
     * is (or if it isn't a recruitment post at all, e.g. a general notice).
     */
    public function participantVisibilityIssue(): ?string
    {
        if (
            $this->category !== 'Volunteer recruitment'
            || $this->slots_needed === null
            || $this->project_id === null
        ) {
            return null;
        }

        if ($this->status !== 'published') {
            return 'Draft — publish it to make the recruitment visible to volunteers.';
        }

        if (! $this->project || ! $this->project->canConductActivity()) {
            $projectTitle = $this->project?->title ?? 'the linked activity';

            return "Not visible — \"{$projectTitle}\" has not finished CELP/CSA approval.";
        }

        return null;
    }

    public function participantApplicationIssue(): ?string
    {
        if (
            $this->category !== 'Volunteer recruitment'
            || $this->slots_needed === null
            || $this->project_id === null
            || $this->status !== 'published'
            || ! $this->project
            || ! $this->project->canConductActivity()
        ) {
            return null;
        }

        if ($this->application_deadline && $this->application_deadline->isPast()) {
            return 'Applications closed — the deadline has passed.';
        }

        if ($this->event_date && $this->event_date->isPast()) {
            return 'Applications closed — this activity has already started.';
        }

        if ($this->isFull()) {
            return 'Recruitment full — no slots remain.';
        }

        return null;
    }
}
