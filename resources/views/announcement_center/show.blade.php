@extends('layouts.admin')

@section('title', $announcement->title)
@section('subtitle', 'Announcement details')

@section('content')
    <div class="announcement-center-shell">
        @if(session('status'))<div class="notification-flash" role="status"><x-ui-icon name="check-circle" :size="20" /> {{ session('status') }}</div>@endif

        <header class="announcement-center-header">
            <div class="announcement-center-heading">
                <span class="announcement-center-heading__icon{{ $announcement->archived_at ? ' is-archived' : '' }}"><x-ui-icon :name="$announcement->archived_at ? 'archive' : 'megaphone'" :size="25" /></span>
                <div>
                    <span class="announcement-center-eyebrow">Announcement details</span>
                    <h3>{{ $announcement->title }}</h3>
                    <p>{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }} &middot; {{ $announcement->published_at?->format('M j, Y g:i A') ?? 'Draft' }}</p>
                </div>
            </div>
            <a class="announcement-center-button" href="{{ $canManage ? route('announcement_center.manage', ['archived' => $announcement->archived_at ? 1 : 0]) : route('announcement_center.index') }}"><x-ui-icon name="arrow-left" :size="17" /> Back to announcements</a>
        </header>

        @if($announcement->archived_at && $canManage)
            <div class="announcement-center-note"><x-ui-icon name="archive" :size="19" /><p>This announcement is archived and hidden from recipients. Restore it as a draft when you are ready to use it again.</p></div>
        @endif

        <article class="announcement-center-card announcement-center-detail">
            <div class="announcement-center-card__facts">
                @include('announcement_center.partials.status', ['announcement' => $announcement])
                @if($announcement->category === 'Volunteer recruitment' && ! $announcement->archived_at)
                    <span class="announcement-center-pill is-status">{{ $announcement->recruitmentLifecycleLabel() }}</span>
                @endif
                <span class="announcement-center-pill is-{{ $announcement->priority ?: 'normal' }}">{{ ucfirst($announcement->priority ?: 'normal') }} priority</span>
                @foreach($audienceLabels as $label)<span class="announcement-center-pill"><x-ui-icon name="users" :size="14" /> {{ $label }}</span>@endforeach
                @if($announcement->project)<span class="announcement-center-pill"><x-ui-icon name="calendar" :size="14" /> {{ $announcement->project->title }}</span>@endif
            </div>
            <div class="announcement-center-card__body">{{ $announcement->description }}</div>

            @if($announcement->category === 'Volunteer recruitment')
                <section class="announcement-center-attachments" aria-label="Recruitment details">
                    <h4><x-ui-icon name="users" :size="18" /> Volunteer recruitment</h4>
                    <div class="announcement-center-card__facts">
                        <span class="announcement-center-pill">{{ $announcement->approvedCount() }} of {{ $announcement->slots_needed }} slots accepted</span>
                        @if($announcement->application_deadline)
                            <span class="announcement-center-pill">Applications close {{ $announcement->application_deadline->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</span>
                        @endif
                        @if($announcement->event_date)
                            <span class="announcement-center-pill">Activity {{ $announcement->event_date->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</span>
                        @endif
                        @if($announcement->event_location)
                            <span class="announcement-center-pill">{{ $announcement->event_location }}</span>
                        @endif
                    </div>
                </section>
            @endif

            @if($announcement->attachments->isNotEmpty())
                <section class="announcement-center-attachments" aria-labelledby="announcement-attachments-heading">
                    <h4 id="announcement-attachments-heading"><x-ui-icon name="paperclip" :size="18" /> Attachments <span class="announcement-center-pill">{{ $announcement->attachments->count() }}</span></h4>
                    <div class="announcement-center-attachments__list">
                        @foreach($announcement->attachments as $attachment)
                            <a class="announcement-center-attachment" href="{{ route('announcement_center.attachments.download', [$announcement, $attachment]) }}">
                                <x-ui-icon name="file" :size="24" />
                                <span><strong>{{ $attachment->original_name }}</strong><small>{{ number_format(((int) $attachment->size) / 1024, 1) }} KB &middot; Download attachment</small></span>
                                <x-ui-icon name="download" :size="18" />
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($canManage)
                <footer class="announcement-center-card__footer">
                    <span class="announcement-center-result-count">Manage this announcement</span>
                    @if($announcement->category === 'Volunteer recruitment'
                        && in_array(auth()->user()->role, \App\Services\AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true)
                        && (int) $announcement->created_by === (int) auth()->id())
                        <a class="announcement-center-button is-primary" href="{{ route('student_org.volunteers.show', $announcement) }}">Review applicants</a>
                    @endif
                    @include('announcement_center.partials.actions', ['announcement' => $announcement, 'showPreview' => false])
                </footer>
            @endif
        </article>
    </div>
@endsection
