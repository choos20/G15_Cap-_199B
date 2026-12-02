@extends('layouts.admin')

@section('title', \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] ?? 'Proposal Review')
@section('subtitle', 'Review proposals awaiting your office decision')

@section('content')
    @php
        $queueTitles = [
            'secretary' => 'Proposals awaiting Secretary endorsement',
            'coordinator' => 'Proposals awaiting Coordinator endorsement',
            'celp_head' => 'Proposals awaiting CELP Head approval',
            'csa_director' => 'Proposals awaiting CSA compliance clearance',
        ];
        $queueBlurbs = [
            'secretary' => 'Check baseline requirements before endorsing a proposal to the coordinator.',
            'coordinator' => 'Review proposals endorsed by the CELP Secretary and endorse them to the CELP Head or return them for revision.',
            'celp_head' => 'Review Coordinator-endorsed proposals and approve them for CSA compliance review or return them for revision.',
            'csa_director' => 'Give final compliance clearance so the activity can proceed.',
        ];
        $queueKey = is_string($for ?? null) ? $for : 'secretary';
    @endphp

    <a href="{{ route('projects.tracking.index') }}" style="display:inline-flex; align-items:center; gap:8px; color:#0b6a4a; font-weight:600; margin-bottom:18px; text-decoration:none"><x-ui-icon name="clock" :size="18" /> Track forwarded, returned, and completed proposals</a>

    @if(session('status'))
        <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:16px 20px; margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif

    @error('review')
        <div class="card" role="alert" style="border-left:4px solid #b45309; background:#fffbeb; color:#92400e; padding:16px 20px; margin-bottom:20px">{{ $message }}</div>
    @enderror

    <div class="card" style="padding:24px; margin-bottom:20px">
        <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap">
            <div style="width:48px; height:48px; border-radius:16px; display:flex; align-items:center; justify-content:center; background:#eff6ff; color:#1d4ed8; flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 4h7l3 3h6v13H4V4z" fill="currentColor"/></svg>
            </div>
            <div style="flex:1; min-width:min(180px,100%)">
                <h3 style="margin:0">{{ $queueTitles[$queueKey] ?? 'Proposals awaiting review' }}</h3>
                <div style="color:#52665d; margin-top:4px">{{ $queueBlurbs[$queueKey] ?? '' }}</div>
            </div>
            <div style="margin-left:auto; background:#f1f5f9; color:#334155; font-weight:700; padding:8px 16px; border-radius:999px; font-size:0.9rem">
                {{ $projects->count() }} {{ \Illuminate\Support\Str::plural('proposal', $projects->count()) }}
            </div>
        </div>
    </div>

    @if($projects->isEmpty())
        <div class="card" style="padding:40px; text-align:center; color:#52665d">
            <div style="font-size:2rem; margin-bottom:10px">📭</div>
            Nothing is waiting in this queue right now.
        </div>
    @else
        <div style="display:grid; gap:14px">
            @foreach($projects as $p)
                <div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:18px; padding:20px 22px; flex-wrap:wrap">
                    <div style="flex:1; min-width:min(260px,100%)">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap">
                            <div style="font-weight:700; font-size:1.05rem; color:#0f172a">{{ $p->title }}</div>
                            <span style="font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; padding:4px 10px; border-radius:999px; background:{{ $p->attachments_count > 0 ? '#dcfce7' : '#fef3c7' }}; color:{{ $p->attachments_count > 0 ? '#166534' : '#92400e' }}">
                                {{ $p->attachments_count }} {{ \Illuminate\Support\Str::plural('file', $p->attachments_count) }}
                            </span>
                        </div>
                        @if($p->description)
                            <div style="color:#475569; margin-top:8px; max-width:640px; overflow:hidden; text-overflow:ellipsis; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;">{{ $p->description }}</div>
                        @endif
                        <div style="font-size:0.88rem; color:#52665d; margin-top:10px; display:flex; gap:14px; flex-wrap:wrap">
                            <span style="display:inline-flex; align-items:center; gap:8px">
                                <x-organization-avatar :organization="$p->creator" :size="28" />
                                {{ $p->creator->organization_name ?? $p->creator->name ?? '—' }}
                            </span>
                            <span>🕒 Submitted {{ $p->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                    <a href="{{ route('projects.show_review', $p->id) }}" style="flex-shrink:0; display:inline-flex; align-items:center; gap:6px; padding:12px 20px; border-radius:12px; background:#0b6a4a; color:#fff; text-decoration:none; font-weight:700">
                        Open Proposal
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
