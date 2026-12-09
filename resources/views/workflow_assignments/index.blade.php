@extends('layouts.admin')

@section('title', 'Workflow Assignments')
@section('subtitle', 'See who is responsible for each proposal review stage')

@section('content')
    <style>
        .wa-page { --wa-green:#0b6a4a; --wa-ink:#102b23; --wa-muted:#61736d; --wa-line:#e2e9e5; --wa-soft:#f7faf8; display:grid; gap:20px; }
        .wa-intro, .wa-stage { background:#fff; border:1px solid var(--wa-line); border-radius:16px; box-shadow:0 8px 24px rgba(19,48,37,.045); }
        .wa-intro { display:flex; align-items:center; justify-content:space-between; gap:20px; padding:22px 24px; }
        .wa-intro-copy { display:flex; align-items:flex-start; gap:14px; min-width:0; }
        .wa-icon { display:grid; place-items:center; width:44px; height:44px; flex:0 0 44px; border-radius:13px; background:#edf7f1; color:var(--wa-green); }
        .wa-intro h1 { margin:0; color:var(--wa-ink); font-size:1.25rem; line-height:1.3; }
        .wa-intro p { margin:5px 0 0; color:var(--wa-muted); font-size:.91rem; line-height:1.5; }
        .wa-summary { display:inline-flex; align-items:center; gap:8px; padding:8px 12px; border:1px solid #d9e9df; border-radius:999px; background:#f4faf6; color:#286347; font-size:.8rem; font-weight:750; white-space:nowrap; }
        .wa-summary-dot, .wa-state-dot { width:8px; height:8px; border-radius:50%; background:#16845c; }
        .wa-flash { padding:13px 16px; border:1px solid #cfe6d7; border-radius:12px; background:#f1faf4; color:#235b3f; font-size:.9rem; line-height:1.5; }
        .wa-errors { padding:13px 16px; border:1px solid #efd4cf; border-radius:12px; background:#fff7f5; color:#873e34; font-size:.9rem; }
        .wa-list { display:grid; gap:12px; }
        .wa-stage { display:grid; grid-template-columns:minmax(210px,1.1fr) minmax(220px,1.25fr) minmax(150px,.65fr) minmax(250px,1.3fr); align-items:center; gap:20px; padding:18px 20px; }
        .wa-stage-info { display:flex; align-items:center; gap:12px; min-width:0; }
        .wa-stage-info .wa-icon { width:40px; height:40px; flex-basis:40px; border-radius:12px; }
        .wa-stage-title { display:block; color:var(--wa-ink); font-size:.96rem; font-weight:760; line-height:1.35; }
        .wa-stage-description { display:block; margin-top:4px; color:var(--wa-muted); font-size:.78rem; line-height:1.45; }
        .wa-assignee { min-width:0; }
        .wa-assignee-person { display:flex; align-items:center; gap:10px; min-width:0; }
        .wa-assignee strong { display:block; color:var(--wa-ink); font-size:.91rem; line-height:1.4; overflow-wrap:anywhere; }
        .wa-assignee span { display:block; margin-top:3px; color:var(--wa-muted); font-size:.79rem; overflow-wrap:anywhere; }
        .wa-state { display:inline-flex; align-items:center; gap:7px; width:max-content; max-width:100%; padding:7px 10px; border-radius:999px; background:#edf8f1; color:#266341; font-size:.75rem; font-weight:750; }
        .wa-state--empty { background:#f1f4f2; color:#65736c; }
        .wa-state--empty .wa-state-dot { background:#9aa9a1; }
        .wa-action { min-width:0; }
        .wa-action form { display:flex; align-items:center; gap:9px; }
        .wa-select { min-width:0; width:100%; height:42px; padding:0 34px 0 12px; border:1px solid #d8e2dc; border-radius:9px; background:#fff; color:#223b31; font:inherit; font-size:.82rem; }
        .wa-select:focus-visible, .wa-button:focus-visible, .wa-back:focus-visible { outline:3px solid rgba(11,106,74,.22); outline-offset:2px; }
        .wa-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:42px; flex:0 0 auto; padding:0 13px; border:1px solid #0b6a4a; border-radius:9px; background:#0b6a4a; color:white; font:inherit; font-size:.8rem; font-weight:750; cursor:pointer; transition:background .15s ease,border-color .15s ease; }
        .wa-button:hover { border-color:#07543a; background:#07543a; }
        .wa-readonly { color:var(--wa-muted); font-size:.81rem; line-height:1.5; }
        .wa-readonly a { color:var(--wa-green); font-weight:700; text-decoration:none; white-space:nowrap; }
        .wa-readonly a:hover { text-decoration:underline; }
        .wa-footer { display:flex; align-items:flex-start; gap:10px; padding:13px 16px; border:1px solid #dce9e0; border-radius:12px; background:#f4f9f5; color:#3f6250; font-size:.82rem; line-height:1.5; }
        .wa-footer svg { flex:0 0 auto; margin-top:1px; color:#4a8061; }
        @media (max-width:1050px) {
            .wa-stage { grid-template-columns:minmax(180px,1fr) minmax(180px,1fr); gap:16px 22px; }
            .wa-action { grid-column:2; }
        }
        @media (max-width:640px) {
            .wa-intro { align-items:flex-start; flex-direction:column; padding:18px; }
            .wa-stage { grid-template-columns:minmax(0,1fr); gap:13px; padding:16px; }
            .wa-action { grid-column:auto; }
            .wa-action form { align-items:stretch; flex-direction:column; }
            .wa-button { width:100%; }
            .wa-state { margin-left:52px; }
        }
        @media (prefers-reduced-motion:reduce) { .wa-button { transition:none; } }
    </style>

    <main class="wa-page">
        <section class="wa-intro" aria-labelledby="wa-title">
            <div class="wa-intro-copy">
                <span class="wa-icon" aria-hidden="true"><x-ui-icon name="shield" :size="22" /></span>
                <div>
                    <h1 id="wa-title">Workflow Assignment</h1>
                    <p>One active reviewer is responsible for each proposal stage. Reassignment keeps the previous review history intact.</p>
                </div>
            </div>
            <span class="wa-summary"><span class="wa-summary-dot" aria-hidden="true"></span>4 review stages</span>
        </section>

        @if(session('status'))<div class="wa-flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="wa-errors" role="alert">{{ $errors->first() }}</div>@endif

        <section class="wa-list" aria-label="Current proposal workflow reviewers">
            @foreach($assignments as $item)
                <article class="wa-stage">
                    <div class="wa-stage-info">
                        <span class="wa-icon" aria-hidden="true"><x-ui-icon :name="$item['key'] === 'celp_secretary' ? 'star' : ($item['key'] === 'csa_director' ? 'shield' : 'users')" :size="20" /></span>
                        <div>
                            <strong class="wa-stage-title">{{ $item['label'] }}</strong>
                            <span class="wa-stage-description">{{ $item['description'] }}</span>
                        </div>
                    </div>

                    <div class="wa-assignee" aria-label="Current reviewer">
                        @if($item['assignee'])
                            <div class="wa-assignee-person">
                                <x-profile-avatar :name="$item['assignee']->name" :photo-url="$item['assignee']->profilePhotoUrl()" :size="42" :viewable="true" />
                                <div>
                                    <strong>{{ $item['assignee']->name }}</strong>
                                    <span>{{ $item['assignee']->email }}</span>
                                </div>
                            </div>
                        @else
                            <strong>No reviewer assigned</strong>
                            <span>Choose an active {{ $item['role_label'] }} account.</span>
                        @endif
                    </div>

                    @if($item['active_assignee'])
                        <span class="wa-state"><span class="wa-state-dot" aria-hidden="true"></span>{{ $item['key'] === 'celp_secretary' ? 'Primary' : 'Active' }}</span>
                    @else
                        <span class="wa-state wa-state--empty"><span class="wa-state-dot" aria-hidden="true"></span>{{ $item['assignee'] ? 'Account inactive' : 'Not assigned' }}</span>
                    @endif

                    <div class="wa-action">
                        @if($canReassign)
                            @if($item['eligible_users']->isNotEmpty())
                                <form method="POST" action="{{ route('workflow-assignments.update', $item['key']) }}">
                                    @csrf
                                    <select class="wa-select" id="assignment-{{ $item['key'] }}" name="user_id" aria-label="Choose the reviewer for {{ $item['label'] }}" required>
                                        <option value="" disabled @selected(! $item['active_assignee'])>Select active {{ $item['role_label'] }}</option>
                                        @foreach($item['eligible_users'] as $candidate)
                                            <option value="{{ $candidate->id }}" @selected((int) ($item['active_assignee']?->id ?? 0) === (int) $candidate->id)>{{ $candidate->name }}{{ $candidate->id === auth()->id() ? ' (you)' : '' }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="wa-button"><x-ui-icon name="restore" :size="15" />{{ $item['active_assignee'] ? 'Change assignment' : 'Assign reviewer' }}</button>
                                </form>
                            @else
                                <span class="wa-readonly">No active {{ $item['role_label'] }} accounts. Create or reactivate an account first.</span>
                            @endif
                        @else
                            <span class="wa-readonly">{{ $item['active_assignee'] ? 'Current stage owner' : 'Waiting for the CELP Head to assign an active reviewer' }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>

        <div class="wa-footer">
            <x-ui-icon name="circle-help" :size="18" />
            <span>Only the CELP Head can change assignments. A change affects proposals waiting at that stage now and going forward; completed reviews remain attributed to the original reviewer. Previous reviewers keep their accounts and history.</span>
        </div>
    </main>
@endsection
