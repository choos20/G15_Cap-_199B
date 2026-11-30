@extends('layouts.admin')

@section('title', $announcement->title)
@section('subtitle', 'Announcement details')

@section('content')
    <div class="announcement-center-shell">
        @if(session('status'))<div class="notification-flash" role="status">{{ session('status') }}</div>@endif

        <div class="announcement-center-header">
            <div>
                <h3>{{ $announcement->title }}</h3>
                <p>{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }} · {{ $announcement->published_at?->format('M j, Y g:i A') ?? 'Draft' }}</p>
            </div>
            <div class="announcement-center-actions">
                <a class="announcement-center-button" href="{{ route('announcement_center.index') }}">Back to received</a>
                @if($canManage)<a class="announcement-center-button is-primary" href="{{ route('announcement_center.edit', $announcement) }}">Edit</a>@endif
            </div>
        </div>

        <article class="announcement-center-card">
            <div class="announcement-center-card__facts">
                <span class="announcement-center-pill">{{ ucfirst($announcement->priority ?: 'normal') }} priority</span>
                @foreach($audienceLabels as $label)<span class="announcement-center-pill">{{ $label }}</span>@endforeach
                @if($announcement->project)<span class="announcement-center-pill">Related activity: {{ $announcement->project->title }}</span>@endif
            </div>
            <div class="announcement-center-card__body" style="margin-top:18px; font-size:1.02rem">{{ $announcement->description }}</div>

            @if($announcement->attachments->isNotEmpty())
                <div style="margin-top:20px; display:grid; gap:8px">
                    <strong style="color:#123d33">Attachments</strong>
                    @foreach($announcement->attachments as $attachment)
                        <a href="{{ route('announcement_center.attachments.download', [$announcement, $attachment]) }}" style="color:#087c5b; font-weight:800; text-decoration:none">{{ $attachment->original_name }} <small style="color:#52665d">({{ number_format(((int) $attachment->size) / 1024, 1) }} KB)</small></a>
                    @endforeach
                </div>
            @endif
        </article>
    </div>
@endsection
