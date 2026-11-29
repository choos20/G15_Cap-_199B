@extends('layouts.admin')

@section('title', 'Community announcements')
@section('subtitle', 'General notices and updates for the ProjectLink community')

@section('content')
    <style>
        .announcement-directory-filters { display:grid; grid-template-columns:minmax(220px,1fr) minmax(180px,260px) auto auto; gap:12px; align-items:end; }
        .announcement-directory-field { min-width:0; }
        .announcement-directory-field label { display:block; margin-bottom:6px; color:#334155; font-size:.85rem; font-weight:700; }
        .announcement-directory-field input, .announcement-directory-field select { width:100%; min-height:42px; padding:10px 12px; border:1px solid #cbded1; border-radius:10px; background:#fff; color:#17352d; font:inherit; }
        .announcement-directory-button { display:inline-flex; align-items:center; justify-content:center; min-height:42px; padding:10px 16px; border:0; border-radius:10px; background:#087c5b; color:#fff; font-weight:700; text-decoration:none; cursor:pointer; }
        .announcement-directory-card { display:grid; gap:9px; padding:18px; border:1px solid #e3ebe6; border-radius:15px; background:#fff; text-decoration:none; color:inherit; transition:border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease; }
        .announcement-directory-card:hover { border-color:#91d6ad; box-shadow:0 8px 20px rgba(15,78,55,.09); transform:translateY(-1px); }
        .announcement-directory-card:focus-visible { outline:3px solid #8bd5b8; outline-offset:3px; }
        .announcement-directory-meta { display:flex; align-items:center; gap:8px; flex-wrap:wrap; color:#52665d; font-size:.8rem; }
        .announcement-directory-badge { display:inline-flex; padding:4px 9px; border-radius:999px; background:#e4f6ec; color:#08734e; font-size:.72rem; font-weight:800; }
        .announcement-directory-title { color:#123d33; font-size:1.05rem; font-weight:800; }
        .announcement-directory-body { color:#475569; font-size:.9rem; line-height:1.55; white-space:pre-line; }
        .announcement-directory-empty { padding:30px; border:1px solid #e2e8f0; border-radius:16px; background:#f8fafc; color:#475569; text-align:center; }
        @media(max-width:700px) { .announcement-directory-filters { grid-template-columns:1fr; } }
    </style>

    <div class="card" style="padding:22px;">
        <form method="GET" action="{{ route('announcements.index') }}" class="announcement-directory-filters">
            <div class="announcement-directory-field">
                <label for="announcement-search">Search announcements</label>
                <input id="announcement-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Title, organization, or content">
            </div>
            <div class="announcement-directory-field">
                <label for="announcement-category">Category</label>
                <select id="announcement-category" name="category">
                    <option value="">All categories</option>
                    @foreach($categoryOptions as $option)
                        <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <button class="announcement-directory-button" type="submit">Search</button>
            @if($search !== '' || $category !== '')
                <a class="announcement-directory-button" href="{{ route('announcements.index') }}" style="background:#f1f5f9; color:#334155;">Clear</a>
            @endif
        </form>
    </div>

    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin:20px 0 12px;">
        <p class="notification-count" style="margin:0">{{ $announcements->total() }} matching announcements</p>
        <span style="color:#52665d; font-size:.82rem">Volunteer recruitment appears in Browse Activities.</span>
    </div>

    @if($announcements->isEmpty())
        <div class="announcement-directory-empty">
            {{ $search !== '' || $category !== '' ? 'No announcements match your filters.' : 'No community announcements are available yet.' }}
        </div>
    @else
        <div style="display:grid; gap:10px;">
            @foreach($announcements as $announcement)
                <a class="announcement-directory-card" href="{{ route('announcements.show', $announcement) }}">
                    <div class="announcement-directory-meta">
                        <span class="announcement-directory-badge">{{ $announcement->category ?: 'General' }}</span>
                        <span>{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'ProjectLink' }}</span>
                        <span>·</span>
                        <time datetime="{{ optional($announcement->published_at ?? $announcement->created_at)->toIso8601String() }}">{{ ($announcement->published_at ?? $announcement->created_at)->diffForHumans() }}</time>
                    </div>
                    <div class="announcement-directory-title">{{ $announcement->title }}</div>
                    @if($announcement->description)
                        <div class="announcement-directory-body">{{ IlluminateSupportStr::limit($announcement->description, 280) }}</div>
                    @endif
                    @if($announcement->project)
                        <div class="announcement-directory-meta">Related activity: {{ $announcement->project->title }}</div>
                    @endif
                </a>
            @endforeach
        </div>
        {{ $announcements->links('partials.pagination') }}
    @endif
@endsection
