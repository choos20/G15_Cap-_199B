@extends('layouts.admin')

@section('title', $announcement->title)
@section('subtitle', 'Community announcement')

@section('content')
    <x-back-button href="{{ route('announcements.index') }}">Back to announcements</x-back-button>

    <article class="card" style="padding:28px;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span style="display:inline-flex; padding:4px 10px; border-radius:999px; background:#e4f6ec; color:#08734e; font-size:.76rem; font-weight:800;">{{ $announcement->category ?: 'General' }}</span>
            <time style="color:#52665d; font-size:.84rem;" datetime="{{ optional($announcement->published_at ?? $announcement->created_at)->toIso8601String() }}">{{ ($announcement->published_at ?? $announcement->created_at)->diffForHumans() }}</time>
        </div>
        <h2 style="margin:14px 0 0; color:#123d33;">{{ $announcement->title }}</h2>
        <div style="display:inline-flex; align-items:center; gap:9px; margin-top:10px; color:#0b6a4a; font-weight:650;">
            <x-organization-avatar :organization="$announcement->creator" :size="30" />
            {{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }}
        </div>

        @if($announcement->description)
            <div style="margin-top:22px; color:#334155; line-height:1.75; white-space:pre-line;">{{ $announcement->description }}</div>
        @endif

        @if($announcement->project)
            <div style="margin-top:22px; padding:15px 16px; border:1px solid #e2e8f0; border-radius:12px; background:#f8fafc; color:#334155;">
                Related activity: <strong>{{ $announcement->project->title }}</strong>
            </div>
        @endif

        @if($announcement->attachments->isNotEmpty())
            <div style="margin-top:24px;">
                <h3 style="margin:0 0 10px; color:#123d33; font-size:1rem;">Attachments</h3>
                <div style="display:grid; gap:8px;">
                    @foreach($announcement->attachments as $attachment)
                        <a href="{{ asset('storage/'.$attachment->file_path) }}" data-file-preview data-preview-name="{{ $attachment->original_name }}" style="display:flex; align-items:center; gap:10px; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; color:#2563eb; text-decoration:none;">
                            {{ $attachment->original_name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
@endsection
