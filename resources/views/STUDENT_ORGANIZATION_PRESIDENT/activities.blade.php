@extends('layouts.admin')

@section('title', 'My Activities')
@section('subtitle', 'Track your outreach activities and complete the certificate workflow')

@section('content')
    <style>
        .my-act-hero { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; flex-wrap:wrap; margin-bottom:20px; }
        .my-act-kicker { color:#0b7656; font-size:.72rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        .my-act-hero h2 { margin:5px 0 6px; color:#12231d; font-size:1.55rem; }
        .my-act-hero p { margin:0; color:#52665d; line-height:1.55; }
        .my-act-flow { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-top:14px; color:#52665d; font-size:.83rem; }
        .my-act-flow span { padding:6px 10px; border:1px solid #d9e9df; border-radius:999px; background:#f7fcf9; color:#27624a; font-weight:700; }
        .my-act-list { display:grid; gap:14px; }
        .my-act-item { display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap; padding:20px; border:1px solid #dfe9e3; border-radius:16px; background:#fff; }
        .my-act-main { min-width:240px; flex:1 1 420px; }
        .my-act-title { display:flex; align-items:center; gap:10px; flex-wrap:wrap; color:#15241e; font-size:1.05rem; font-weight:800; }
        .my-act-meta { margin-top:7px; color:#61736a; font-size:.88rem; line-height:1.55; }
        .my-act-meta strong { color:#334d40; }
        .my-act-tags { display:flex; gap:7px; flex-wrap:wrap; margin-top:12px; }
        .my-act-tag { display:inline-flex; align-items:center; padding:5px 10px; border-radius:999px; font-size:.75rem; font-weight:750; }
        .my-act-tag--draft { background:#f1f5f9; color:#475569; }
        .my-act-tag--published { background:#ecfdf5; color:#166534; }
        .my-act-tag--complete { background:#dcfce7; color:#166534; }
        .my-act-tag--pending { background:#fff7ed; color:#9a3412; }
        .my-act-actions { display:flex; align-items:center; gap:9px; flex-wrap:wrap; }
        .my-act-actions a { display:inline-flex; align-items:center; min-height:38px; padding:8px 13px; border:1px solid #cdded4; border-radius:9px; color:#27624a; background:#fff; text-decoration:none; font-size:.82rem; font-weight:800; }
        .my-act-actions a:hover { border-color:#9fcab0; background:#f4fbf7; }
        .my-act-actions a.my-act-primary { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
        .my-act-actions a.my-act-primary:hover { background:#095a3e; }
        .my-act-hero-action { display:inline-flex; align-items:center; min-height:40px; padding:9px 14px; border:1px solid #0b6a4a; border-radius:9px; background:#0b6a4a; color:#fff; text-decoration:none; font-size:.84rem; font-weight:800; }
        .my-act-hero-action:hover { background:#095a3e; }
        .my-act-empty { padding:32px; border:1px dashed #b9d5c4; border-radius:16px; color:#52665d; text-align:center; background:#f8fcf9; }
        @media(max-width:640px) { .my-act-item { align-items:flex-start; } .my-act-actions { width:100%; } }
    </style>

    @if(session('status'))
        <div class="card" role="status" style="margin-bottom:18px; padding:14px 18px; border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a">{{ session('status') }}</div>
    @endif

    <section class="card" style="padding:24px; margin-bottom:20px">
        <div class="my-act-hero">
            <div>
                <div class="my-act-kicker">Activities &amp; Volunteers</div>
                <h2>My Activities</h2>
                <p>Open an activity to mark it completed after the event, then issue certificates to eligible attendees.</p>
                <div class="my-act-flow" aria-label="Activity completion workflow">
                    <span>1. Publish</span><strong aria-hidden="true">→</strong><span>2. Mark completed</span><strong aria-hidden="true">→</strong><span>3. Issue certificates</span>
                </div>
            </div>
            <a href="{{ route('student_org.announcements') }}" class="my-act-hero-action">Manage announcements</a>
        </div>
    </section>

    <section class="card" style="padding:24px">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:16px">
            <div>
                <h3 style="margin:0; color:#12231d">Your activity list</h3>
                <p style="margin:5px 0 0; color:#61736a; font-size:.88rem">Drafts remain visible here so you can publish and continue the completion workflow.</p>
            </div>
            <span style="color:#52665d; font-size:.84rem">{{ $activities->total() }} {{ IlluminateSupportStr::plural('activity', $activities->total()) }}</span>
        </div>

        @if($activities->isEmpty())
            <div class="my-act-empty">No volunteer activities have been created yet. Start by creating a volunteer-recruitment announcement.</div>
        @else
            <div class="my-act-list">
                @foreach($activities as $activity)
                    @php
                        $isCompleted = $activity->isCompleted();
                        $detailUrl = $activity->status === 'published'
                            ? route('activities.show', $activity)
                            : route('student_org.announcements.show', $activity);
                    @endphp
                    <article class="my-act-item">
                        <div class="my-act-main">
                            <div class="my-act-title">
                                {{ $activity->title }}
                                @if($isCompleted)
                                    <span class="my-act-tag my-act-tag--complete">Completed</span>
                                @elseif($activity->status === 'published')
                                    <span class="my-act-tag my-act-tag--published">Published</span>
                                @else
                                    <span class="my-act-tag my-act-tag--draft">Draft</span>
                                @endif
                            </div>
                            <div class="my-act-meta">
                                <strong>{{ $activity->event_date ? $activity->event_date->timezone('Asia/Manila')->format('M j, Y g:i A') : 'Date not set' }}</strong>
                                · {{ $activity->event_location ?: 'Location not recorded' }}
                                · {{ $activity->approved_volunteers }} approved participant{{ $activity->approved_volunteers === 1 ? '' : 's' }}
                            </div>
                            <div class="my-act-tags">
                                @if($isCompleted)
                                    <span class="my-act-tag my-act-tag--complete">Ready for certificate issuing</span>
                                @elseif($activity->status === 'draft')
                                    <span class="my-act-tag my-act-tag--pending">Publish before marking completed</span>
                                @else
                                    <span class="my-act-tag my-act-tag--pending">Open after the event to mark completed</span>
                                @endif
                            </div>
                        </div>
                        <div class="my-act-actions">
                            <a href="{{ $detailUrl }}" class="my-act-primary">Open activity</a>
                            @if($isCompleted)
                                <a href="{{ route('student_org.certificates.index', $activity) }}">Issue certificates</a>
                            @elseif($activity->status === 'draft')
                                <a href="{{ route('student_org.announcements.edit', $activity) }}">Continue setup</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div style="margin-top:18px"><x-pagination :paginator="$activities" /></div>
        @endif
    </section>
@endsection
