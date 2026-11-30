@extends('layouts.admin')

@section('title', 'Manage Announcements')
@section('subtitle', 'Review publishing, audiences, and readership')

@php $announcementCenterService = app(\App\Services\AnnouncementCenterService::class); @endphp

@section('content')
    <div class="announcement-center-shell">
        @if(session('status'))<div class="notification-flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert-error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="announcement-center-header">
            <div>
                <h3>Manage All Announcements</h3>
                <p>{{ $canManageAll ? 'Oversight view across published announcements and drafts.' : 'Manage announcements you published.' }}</p>
            </div>
            <div class="announcement-center-actions">
                <a class="announcement-center-button" href="{{ route('announcement_center.manage', ['archived' => $showArchived ? 0 : 1]) }}">{{ $showArchived ? 'Show active' : 'Show archived' }}</a>
                <a class="announcement-center-button is-primary" href="{{ route('announcement_center.create') }}">Create Announcement</a>
            </div>
        </div>

        @if($announcements->isEmpty())
            <div class="announcement-center-empty">No announcements are in this view.</div>
        @else
            <div class="announcement-center-list">
                @foreach($announcements as $announcement)
                    @php $labels = $announcementCenterService->audienceLabels($announcement); @endphp
                    <article class="announcement-center-card">
                        <div class="announcement-center-card__top">
                            <div>
                                <h4>{{ $announcement->title }}</h4>
                                <div class="announcement-center-card__meta">{{ $announcement->creator?->name ?: 'ProjectLink' }} · {{ $announcement->created_at?->diffForHumans() ?? 'recently' }}</div>
                            </div>
                            <span class="announcement-center-pill {{ $announcement->status === 'draft' ? 'is-draft' : '' }}">{{ $announcement->archived_at ? 'Archived' : ucfirst($announcement->status) }}</span>
                        </div>
                        <div class="announcement-center-card__facts">
                            @foreach($labels as $label)<span class="announcement-center-pill">{{ $label }}</span>@endforeach
                            <span class="announcement-center-pill">{{ (int) ($announcement->recipient_count ?? 0) }} recipients</span>
                            <span class="announcement-center-pill">{{ (int) ($announcement->readership_count ?? 0) }} read</span>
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
            <div style="margin-top:16px">{{ $announcements->links('partials.pagination') }}</div>
        @endif
    </div>
@endsection
