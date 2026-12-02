@extends('layouts.admin')
@section('title', 'Template History')
@section('subtitle', 'Versions and office actions')
@section('content')
    <link rel="stylesheet" href="{{ asset('css/template-lifecycle.css') }}?v={{ substr(md5_file(public_path('css/template-lifecycle.css')), 0, 12) }}">
    <div class="th-page">
        <header class="th-heading">
            <div>
                <a class="th-back" href="{{ route('templates.manage', $template->trashed() ? ['archived' => 1] : []) }}">← Back to templates</a>
                <h1>{{ $template->original_name }}</h1>
                <p>{{ $template->sourceLabel() }} · Originally uploaded by {{ $template->uploader?->name ?? 'Previous uploader' }} · {{ $template->created_at->format('M j, Y g:i A') }}</p>
            </div>
            <span class="tpl-archive-badge">{{ $template->trashed() ? 'Archived' : 'Active' }}</span>
        </header>
        @if($template->trashed())
            <section class="th-card" aria-label="Archive details">
                <h2>Archive details</h2>
                <p>Archived by {{ $template->archived_by_name }} on {{ $template->archived_at->format('M j, Y g:i A') }}.</p>
                <p class="th-reason"><strong>Reason:</strong> {{ $template->archive_reason }}</p>
                <p>This form is kept for office records. Restore it from Archived templates to make it available again.</p>
            </section>
        @endif
        <section class="th-card" aria-labelledby="th-versions-title">
            <h2 id="th-versions-title">File versions</h2>
            <article class="th-version">
                <div><span class="th-label">Version {{ $template->current_version }} · Current file</span><h3>{{ $template->original_name }}</h3><p>{{ $template->last_replaced_by_name ?? $template->uploader?->name ?? 'Previous uploader' }} · {{ ($template->last_replaced_at ?? $template->created_at)->format('M j, Y g:i A') }}</p></div>
                <div class="th-actions"><a class="th-button" href="{{ route('templates.preview', $template) }}">Preview current</a><a class="th-button" href="{{ route('templates.download', $template) }}">Download current</a></div>
            </article>
            @foreach($template->versions as $version)
                <article class="th-version">
                    <div><span class="th-label">Version {{ $version->version_number }} · Previous file</span><h3>{{ $version->original_name }}</h3><p>{{ $version->uploader_name }} · {{ $version->uploaded_at?->format('M j, Y g:i A') ?? 'Date not recorded' }}</p></div>
                    <div class="th-actions"><a class="th-button" href="{{ route('templates.versions.preview', [$template, $version]) }}">Preview version {{ $version->version_number }}</a><a class="th-button" href="{{ route('templates.versions.download', [$template, $version]) }}">Download version {{ $version->version_number }}</a></div>
                </article>
            @endforeach
            @if($template->versions->isEmpty())<p class="th-empty">No replacements have been recorded. The current file is the original version.</p>@endif
        </section>
        <section class="th-card" aria-labelledby="th-actions-title">
            <h2 id="th-actions-title">Action history</h2>
            <ol class="th-timeline">
                @foreach($template->events as $event)
                    <li><strong>{{ $event->actor_name }}</strong> {{ $event->action }} this template · Version {{ $event->version_number }}<time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('M j, Y g:i A') }}</time>@if($event->reason)<p class="th-reason"><strong>Reason:</strong> {{ $event->reason }}</p>@endif</li>
                @endforeach
                <li><strong>{{ $template->uploader?->name ?? 'Previous uploader' }}</strong> uploaded the original template.<time datetime="{{ $template->created_at->toIso8601String() }}">{{ $template->created_at->format('M j, Y g:i A') }}</time></li>
            </ol>
        </section>
    </div>
@endsection
