@php
    $announcementStatus = $announcement->archived_at ? 'archived' : $announcement->status;
    $announcementStatusIcon = match ($announcementStatus) {
        'archived' => 'archive',
        'draft' => 'file',
        default => 'check-circle',
    };
@endphp
<span class="announcement-center-pill is-status is-{{ $announcementStatus }}">
    <x-ui-icon :name="$announcementStatusIcon" :size="14" />
    {{ ucfirst($announcementStatus) }}
</span>
