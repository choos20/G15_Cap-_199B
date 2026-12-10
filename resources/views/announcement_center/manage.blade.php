@extends('layouts.admin')

@section('title', 'Manage Announcements')
@section('subtitle', 'Publish, organize, and follow your announcements')

@php $announcementCenterService = app(\App\Services\AnnouncementCenterService::class); @endphp

@section('content')
    <div class="announcement-center-shell">
        @if(session('status'))<div class="notification-flash" role="status"><x-ui-icon name="check-circle" :size="20" /> {{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert-error" role="alert">{{ $errors->first() }}</div>@endif

        <header class="announcement-center-header">
            <div class="announcement-center-heading">
                <span class="announcement-center-heading__icon{{ $showArchived ? ' is-archived' : '' }}"><x-ui-icon :name="$showArchived ? 'archive' : 'megaphone'" :size="25" /></span>
                <div>
                    <span class="announcement-center-eyebrow">Announcement workspace</span>
                    <h3>{{ $showArchived ? 'Archived announcements' : ($canManageAll ? 'All announcements' : 'Your announcements') }}</h3>
                    <p>{{ $showArchived ? 'Keep past messages organized and restore them when you need them.' : ($canManageAll ? 'Review announcements, audiences, and readership across ProjectLink.' : 'Share updates, manage your drafts, and see who has read your messages.') }}</p>
                </div>
            </div>
            <a class="announcement-center-button is-primary" href="{{ route('announcement_center.create') }}"><x-ui-icon name="plus" :size="18" /> Create Announcement</a>
        </header>

        <div class="announcement-center-toolbar">
            <nav class="announcement-center-segments" aria-label="Announcement status">
                <a href="{{ route('announcement_center.manage') }}" class="{{ ! $showArchived ? 'is-active' : '' }}" aria-current="{{ ! $showArchived ? 'page' : 'false' }}"><x-ui-icon name="megaphone" :size="17" /> Active</a>
                <a href="{{ route('announcement_center.manage', ['archived' => 1]) }}" class="{{ $showArchived ? 'is-active' : '' }}" aria-current="{{ $showArchived ? 'page' : 'false' }}"><x-ui-icon name="archive" :size="17" /> Archived</a>
            </nav>
            <span class="announcement-center-result-count"><strong>{{ number_format($announcements->total()) }}</strong> {{ $showArchived ? 'archived' : 'active' }} {{ $announcements->total() === 1 ? 'announcement' : 'announcements' }}</span>
        </div>

        @if($showArchived && $announcements->isNotEmpty())
            <div class="announcement-center-note"><x-ui-icon name="restore" :size="19" /><p>Archived announcements are hidden from recipients. <strong>Restore</strong> brings an announcement back as a draft.</p></div>
        @endif

        @if($announcements->isEmpty())
            <div class="announcement-center-empty">
                <span class="announcement-center-empty__icon"><x-ui-icon :name="$showArchived ? 'archive' : 'megaphone'" :size="28" /></span>
                <h4>{{ $showArchived ? 'No archived announcements' : 'Ready to share an update?' }}</h4>
                <p>{{ $showArchived ? 'Announcements you archive will appear here. You can open them or restore them as drafts any time.' : 'Create an announcement to keep your audience informed. Your published messages and drafts will appear here.' }}</p>
                @if($showArchived)
                    <a class="announcement-center-button" href="{{ route('announcement_center.manage') }}"><x-ui-icon name="arrow-left" :size="17" /> Back to active</a>
                @else
                    <a class="announcement-center-button is-primary" href="{{ route('announcement_center.create') }}"><x-ui-icon name="plus" :size="18" /> Create Announcement</a>
                @endif
            </div>
        @else
            <div class="announcement-center-list">
                @foreach($announcements as $announcement)
                    @php $labels = $announcementCenterService->audienceLabels($announcement); @endphp
                    <article class="announcement-center-card{{ $announcement->archived_at ? ' is-archived' : '' }}">
                        <div class="announcement-center-card__top">
                            <div class="announcement-center-card__heading">
                                <span class="announcement-center-card__icon"><x-ui-icon :name="$announcement->archived_at ? 'archive' : ($announcement->status === 'draft' ? 'file' : 'megaphone')" :size="21" /></span>
                                <div>
                                    <h4><a href="{{ route('announcement_center.show', $announcement) }}">{{ $announcement->title }}</a></h4>
                                    <div class="announcement-center-card__meta">{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }} <span aria-hidden="true">&middot;</span> {{ $announcement->created_at?->diffForHumans() ?? 'recently' }}</div>
                                </div>
                            </div>
                            @include('announcement_center.partials.status', ['announcement' => $announcement])
                            @if($announcement->category === 'Volunteer recruitment' && ! $announcement->archived_at)
                                <span class="announcement-center-pill is-status">{{ $announcement->recruitmentLifecycleLabel() }}</span>
                            @endif
                        </div>
                        @if($announcement->description)
                            <p class="announcement-center-card__body">{{ \Illuminate\Support\Str::limit($announcement->description, 200) }}</p>
                        @endif
                        <div class="announcement-center-card__facts">
                            <span class="announcement-center-pill">{{ $announcement->category === 'Volunteer recruitment' ? 'Volunteer recruitment' : 'Plain announcement' }}</span>
                            @foreach($labels as $label)<span class="announcement-center-pill"><x-ui-icon name="users" :size="14" /> {{ $label }}</span>@endforeach
                            @if($announcement->priority && $announcement->priority !== 'normal')<span class="announcement-center-pill is-{{ $announcement->priority }}">{{ ucfirst($announcement->priority) }} priority</span>@endif
                            @if($announcement->category === 'Volunteer recruitment')
                                <span class="announcement-center-pill">{{ (int) ($announcement->approved_applicant_count ?? 0) }} / {{ $announcement->slots_needed }} accepted</span>
                                @if($announcement->application_deadline)
                                    <span class="announcement-center-pill">Apply by {{ $announcement->application_deadline->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT</span>
                                @endif
                            @endif
                        </div>
                        <footer class="announcement-center-card__footer">
                            <div class="announcement-center-card__stats">
                                @if($announcement->category === 'Volunteer recruitment')
                                    <span><x-ui-icon name="users" :size="16" /> <strong>{{ number_format((int) ($announcement->applicant_count ?? 0)) }}</strong> applicants</span>
                                    <span><x-ui-icon name="check-circle" :size="16" /> <strong>{{ number_format((int) ($announcement->approved_applicant_count ?? 0)) }}</strong> accepted</span>
                                @else
                                    <span><x-ui-icon name="users" :size="16" /> <strong>{{ number_format((int) ($announcement->recipient_count ?? 0)) }}</strong> recipients</span>
                                    <span><x-ui-icon name="eye" :size="16" /> <strong>{{ number_format((int) ($announcement->readership_count ?? 0)) }}</strong> read</span>
                                @endif
                            </div>
                            <div class="announcement-center-card__actions">
                                @if($announcement->category === 'Volunteer recruitment'
                                    && in_array(auth()->user()->role, \App\Services\AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true)
                                    && (int) $announcement->created_by === (int) auth()->id())
                                    <a class="announcement-center-button is-quiet" href="{{ route('student_org.volunteers.show', $announcement) }}">Review applicants</a>
                                @endif
                                @include('announcement_center.partials.actions', ['announcement' => $announcement])
                            </div>
                        </footer>
                    </article>
                @endforeach
            </div>
            <div class="announcement-center-pagination">{{ $announcements->links('partials.pagination') }}</div>
        @endif
    </div>
@endsection
