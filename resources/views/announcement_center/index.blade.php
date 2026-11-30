@extends('layouts.admin')

@section('title', 'Announcement Center')
@section('subtitle', 'One place for published announcements and readership')

@php
    $announcementCenterService = app(\App\Services\AnnouncementCenterService::class);
@endphp

@section('content')
    <div class="announcement-center-shell">
        @if(session('status'))
            <div class="notification-flash" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="announcement-center-header">
            <div>
                <h3>Announcement Center</h3>
                <p>Human-published announcements live here, independently from system notifications.</p>
            </div>
            <div class="announcement-center-actions">
                @if($canPublish)
                    <a class="announcement-center-button is-primary" href="{{ route('announcement_center.create') }}">Create Announcement</a>
                    <a class="announcement-center-button" href="{{ route('announcement_center.manage') }}">Manage All Announcements</a>
                @endif
            </div>
        </div>

        <div class="announcement-center-tabs" role="tablist" aria-label="Announcement center views">
            <a class="{{ $tab === 'received' ? 'is-active' : '' }}" href="{{ route('announcement_center.index', ['tab' => 'received']) }}" role="tab" aria-selected="{{ $tab === 'received' ? 'true' : 'false' }}">Received announcements</a>
            @if($canPublish)
                <a class="{{ $tab === 'mine' ? 'is-active' : '' }}" href="{{ route('announcement_center.index', ['tab' => 'mine']) }}" role="tab" aria-selected="{{ $tab === 'mine' ? 'true' : 'false' }}">My Announcements</a>
            @endif
            <form method="POST" action="{{ route('announcement_center.read_all') }}" style="margin-left:auto">
                @csrf
                <button class="announcement-center-button" type="submit">Mark All as Read</button>
            </form>
        </div>

        @if($tab === 'mine' && $canPublish)
            <section aria-labelledby="my-announcements-heading">
                <h4 id="my-announcements-heading" style="margin:0 0 10px; color:#123d33">My Announcements</h4>
                @if($mine->isEmpty())
                    <div class="announcement-center-empty">You have not created an announcement yet.</div>
                @else
                    <div class="announcement-center-list">
                        @foreach($mine as $announcement)
                            @php
                                $labels = $announcementCenterService->audienceLabels($announcement);
                                $readership = (int) ($announcement->readership_count ?? 0);
                                $recipients = (int) ($announcement->recipient_count ?? 0);
                            @endphp
                            <article class="announcement-center-card">
                                <div class="announcement-center-card__top">
                                    <div>
                                        <h4>{{ $announcement->title }}</h4>
                                        <div class="announcement-center-card__meta">Created {{ $announcement->created_at?->diffForHumans() ?? 'recently' }}@if($announcement->project) · {{ $announcement->project->title }}@endif</div>
                                    </div>
                                    <span class="announcement-center-pill {{ $announcement->status === 'draft' ? 'is-draft' : '' }}">{{ ucfirst($announcement->status) }}</span>
                                </div>
                                <div class="announcement-center-card__facts">
                                    @foreach($labels as $label)<span class="announcement-center-pill">{{ $label }}</span>@endforeach
                                    @if($announcement->priority && $announcement->priority !== 'normal')<span class="announcement-center-pill is-{{ $announcement->priority }}">{{ ucfirst($announcement->priority) }} priority</span>@endif
                                    <span class="announcement-center-pill">{{ $recipients }} recipients</span>
                                    <span class="announcement-center-pill">{{ $readership }} read</span>
                                </div>
                                <div class="announcement-center-card__actions">
                                    <a href="{{ route('announcement_center.show', $announcement) }}">Preview</a>
                                    <a href="{{ route('announcement_center.edit', $announcement) }}">Edit</a>
                                    @if($announcement->archived_at)
                                        <form method="POST" action="{{ route('announcement_center.restore', $announcement) }}">@csrf<button class="announcement-center-button" type="submit">Restore</button></form>
                                    @else
                                        <form method="POST" action="{{ route('announcement_center.archive', $announcement) }}">@csrf<button class="announcement-center-button is-danger" type="submit">Archive</button></form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div style="margin-top:16px">{{ $mine->links('partials.pagination') }}</div>
                @endif
            </section>
        @else
            <section aria-labelledby="received-announcements-heading">
                <h4 id="received-announcements-heading" style="margin:0 0 10px; color:#123d33">Received announcements</h4>
                @if($received->isEmpty())
                    <div class="announcement-center-empty">No announcements are addressed to you yet.</div>
                @else
                    <div class="announcement-center-list">
                        @foreach($received as $announcement)
                            @php $isUnread = in_array($announcement->id, $unreadIds, true); @endphp
                            <article class="announcement-center-card{{ $isUnread ? ' is-unread' : '' }}">
                                <div class="announcement-center-card__top">
                                    <div>
                                        <h4>{{ $announcement->title }}</h4>
                                        <div class="announcement-center-card__meta">{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }} · {{ $announcement->published_at?->diffForHumans() ?? 'Published' }}@if($announcement->project) · {{ $announcement->project->title }}@endif</div>
                                    </div>
                                    @if($isUnread)<span class="announcement-center-pill">Unread</span>@endif
                                </div>
                                <div class="announcement-center-card__body">{{ \Illuminate\Support\Str::limit($announcement->description, 260) }}</div>
                                <div class="announcement-center-card__actions">
                                    <a href="{{ route('announcement_center.show', $announcement) }}">Read full announcement</a>
                                    @if($announcement->attachments->isNotEmpty())<span class="announcement-center-pill">{{ $announcement->attachments->count() }} attachment{{ $announcement->attachments->count() === 1 ? '' : 's' }}</span>@endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div style="margin-top:16px">{{ $received->links('partials.pagination') }}</div>
                @endif
            </section>
        @endif
    </div>
@endsection
