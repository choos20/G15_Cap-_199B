@extends('layouts.admin')

@section('title', 'About Us')
@section('subtitle', 'This is what participants see in the organization directory.')

@section('content')
    @php
        $logoUrl = $org->orgLogoUrl();
        $advocacies = $org->org_advocacies ?? [];
        $profileChangeOriginals = [
            'org_acronym' => $org->org_acronym,
            'org_year_founded' => $org->org_year_founded,
            'org_description' => $org->org_description,
            'org_vision' => $org->org_vision,
            'org_mission' => $org->org_mission,
            'org_goals' => $org->org_goals,
            'org_advocacies' => $advocacies,
        ];
        $contactChangeOriginals = [
            'org_contact_email' => $org->org_contact_email,
            'org_facebook' => $org->org_facebook,
        ];
        $sectionChecks = [
            'profile' => filled($logoUrl) && filled($org->org_description) && filled($org->org_vision)
                && filled($org->org_mission) && count($org->goalList()) > 0 && count($advocacies) > 0,
            'officers' => $org->role === 'student_org' || $org->officers->isNotEmpty(),
            'contact' => filled($org->org_contact_email),
        ];
        $sectionLabels = [
            'profile' => 'Profile details',
            'officers' => 'Officers',
            'contact' => 'Contact information',
        ];
    @endphp

    <style>
        .ab-tabs { display:flex; gap:26px; border-bottom:1px solid #e2e8f0; margin-bottom:18px; }
        .ab-tab { padding:0 0 12px; color:#52665d; text-decoration:none; font-weight:600; font-size:0.95rem;
                  border-bottom:2px solid transparent; margin-bottom:-1px; }
        .ab-tab:hover { color:#0f172a; }
        .ab-tab.is-on { color:#0b6a4a; border-bottom-color:#0b6a4a; font-weight:700; }

        .ab-layout { display:grid; grid-template-columns:minmax(0,1fr) 340px; gap:20px; align-items:start; }
        .ab-preview-column { position:sticky; top:18px; align-self:start; }
        @media (max-width:1080px) { .ab-layout { grid-template-columns:1fr; } }
        @media (max-width:1080px) { .ab-preview-column { position:static; } }

        .ab-card { background:#fff; border-radius:16px; box-shadow:0 6px 18px rgba(11,42,42,0.06); padding:24px; margin-bottom:18px; }
        .ab-card-head { display:flex; align-items:center; gap:11px; padding-bottom:14px; border-bottom:1px solid #f1f5f9; margin-bottom:18px; }
        .ab-card-head h3 { margin:0; font-size:1.02rem; color:#0f172a; }
        .ab-icon { width:26px; height:26px; border-radius:8px; display:flex; align-items:center; justify-content:center;
                   background:#ecfdf5; color:#047857; flex-shrink:0; }

        .ab-field { margin-bottom:18px; }
        .ab-field:last-child { margin-bottom:0; }
        .ab-label { display:flex; align-items:center; justify-content:space-between; gap:10px;
                    font-size:0.86rem; font-weight:600; color:#334155; margin-bottom:7px; }
        .ab-count { font-size:0.78rem; color:#5b7067; font-variant-numeric:tabular-nums; }
        .ab-input, .ab-textarea, .ab-select {
            width:100%; padding:11px 13px; border:1px solid #d1d5db; border-radius:11px; font:inherit;
            font-size:0.93rem; color:#0f172a; background:#fff; transition:border-color 150ms ease, box-shadow 150ms ease;
        }
        .ab-input:focus, .ab-textarea:focus { outline:none; border-color:#0b6a4a; box-shadow:0 0 0 4px rgba(11,106,74,0.10); }
        .ab-input[readonly] { background:#f1f5f9; color:#52665d; cursor:not-allowed; }
        .ab-textarea { resize:vertical; min-height:84px; line-height:1.6; }
        .ab-hint { font-size:0.8rem; color:#5b7067; margin-top:6px; }
        .ab-grid2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        @media (max-width:620px) { .ab-grid2 { grid-template-columns:1fr; } }

        .ab-logo-row { display:flex; align-items:center; gap:18px; flex-wrap:wrap; }
        .ab-logo { width:96px; height:96px; border-radius:18px; border:1px solid #e2e8f0; background:#f8fafc;
                   display:flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; font-size:2rem; }
        .ab-logo img { width:100%; height:100%; object-fit:cover; }
        .ab-logo-actions { display:flex; gap:10px; align-items:center; }
        .ab-link-btn { background:none; border:none; padding:0; font:inherit; font-size:0.86rem; font-weight:700; cursor:pointer; }
        .ab-link-btn.is-danger { color:#b91c1c; }
        .ab-link-btn.is-go { color:#0b6a4a; }
        .ab-link-btn:hover { text-decoration:underline; }

        .ab-chips { display:flex; flex-wrap:wrap; gap:10px; }
        .ab-chip { position:relative; }
        .ab-chip input { position:absolute; opacity:0; pointer-events:none; }
        .ab-chip span { display:inline-flex; align-items:center; gap:7px; padding:10px 16px; border-radius:999px;
                        border:1px solid #d1d5db; background:#fff; color:#334155; font-size:0.88rem;
                        font-weight:600; cursor:pointer; user-select:none; transition:all 140ms ease; }
        .ab-chip input:checked + span { background:#0b6a4a; border-color:#0b6a4a; color:#fff; }
        .ab-chip input:focus-visible + span { box-shadow:0 0 0 4px rgba(11,106,74,0.18); }

        .ab-preview-label { font-size:0.74rem; font-weight:700; color:#5b7067; letter-spacing:0.08em;
                            text-transform:uppercase; }
        .ab-preview-head { display:flex; align-items:flex-end; justify-content:space-between; gap:12px; margin-bottom:10px; }
        .ab-preview-note { display:block; margin-top:3px; color:#82918b; font-size:.76rem; }
        .ab-preview-link { display:inline-flex; align-items:center; gap:5px; color:#0b6a4a; font-size:.78rem; font-weight:750; text-decoration:none; white-space:nowrap; }
        .ab-preview-link:hover { text-decoration:underline; }
        .ab-preview { background:#fff; border-radius:16px; box-shadow:0 6px 18px rgba(11,42,42,0.06); padding:22px; }
        .ab-pv-logo { width:56px; height:56px; border-radius:14px; border:1px solid #e2e8f0; background:#f8fafc;
                      display:flex; align-items:center; justify-content:center; overflow:hidden; margin-bottom:14px; }
        .ab-pv-logo img { width:100%; height:100%; object-fit:cover; }
        .ab-pv-name { font-weight:700; font-size:1.08rem; color:#0f172a; }
        .ab-pv-sub { color:#52665d; font-size:0.86rem; margin-top:3px; }
        .ab-pv-desc { color:#475569; font-size:0.9rem; line-height:1.6; margin-top:12px; }
        .ab-pv-meta { display:flex; flex-wrap:wrap; gap:7px; margin-top:10px; color:#52665d; font-size:.76rem; }
        .ab-pv-meta span { padding:5px 8px; border:1px solid #e2e8f0; border-radius:7px; background:#f8fafc; }
        .ab-pv-section { margin-top:16px; padding-top:14px; border-top:1px solid #f1f5f9; }
        .ab-pv-section h4 { margin:0 0 5px; color:#334155; font-size:.76rem; letter-spacing:.05em; text-transform:uppercase; }
        .ab-pv-section p { margin:0; color:#52665d; font-size:.82rem; line-height:1.55; white-space:pre-line; }
        .ab-pv-tags { display:flex; flex-wrap:wrap; gap:8px; margin-top:14px; padding-top:14px; border-top:1px solid #f1f5f9; }
        .ab-pv-tag { background:#ecfdf5; color:#047857; font-size:0.76rem; font-weight:700; padding:5px 11px; border-radius:999px; }

        .ab-todo { background:#fffbeb; border:1px solid #fde68a; border-radius:16px; padding:18px 20px; margin-top:16px; }
        .ab-todo h4 { margin:0 0 10px; font-size:0.92rem; color:#92400e; display:flex; align-items:center; gap:8px; }
        .ab-todo ul { margin:0; padding-left:18px; color:#92400e; font-size:0.86rem; line-height:1.9; }

        .ab-progress-card { display:grid; gap:10px; padding:16px 18px; margin-bottom:16px; border:1px solid #dce9e3; border-radius:14px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.04); }
        .ab-progress-head { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .ab-progress-title { color:#173e34; font-size:.86rem; font-weight:800; }
        .ab-progress-value { color:#0b6a4a; font-size:.86rem; font-weight:800; }
        .ab-progress-track { height:8px; overflow:hidden; border-radius:999px; background:#e7efea; }
        .ab-progress-track span { display:block; height:100%; border-radius:inherit; background:#0b7656; transition:width .2s ease; }
        .ab-progress-foot { display:flex; align-items:center; justify-content:space-between; gap:12px; color:#61736d; font-size:.76rem; }
        .ab-section-statuses { display:flex; flex-wrap:wrap; gap:7px; }
        .ab-section-status { display:inline-flex; align-items:center; gap:6px; padding:5px 8px; border:1px solid #e2e8f0; border-radius:999px; background:#f8fafc; color:#64746c; font-size:.72rem; font-weight:700; }
        .ab-section-status.is-done { border-color:#c9e8d6; background:#f1faf4; color:#146c49; }
        .ab-section-status-dot { width:6px; height:6px; border-radius:50%; background:#94a3b8; }
        .ab-section-status.is-done .ab-section-status-dot { background:#16a34a; }
        .ab-pill { display:inline-flex; align-items:center; gap:8px; padding:8px 16px; border-radius:999px;
                   background:#ecfdf5; color:#047857; font-weight:700; font-size:0.88rem; }
        .ab-pill-dot { width:8px; height:8px; border-radius:50%; background:#0ca30c; }

        .ab-bar { display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;
                  background:#fff; border:1px solid #dce9e3; border-radius:14px; box-shadow:0 10px 24px rgba(11,42,42,0.10);
                  padding:14px 20px; margin-top:18px; position:sticky; bottom:14px; z-index:5; }
        .ab-saved { color:#52665d; font-size:0.85rem; }
        .ab-bar-actions { display:flex; align-items:center; justify-content:flex-end; gap:10px; flex-wrap:wrap; margin-left:auto; }
        .ab-btn { padding:11px 17px; gap:8px; border-radius:11px; border:1px solid #d1d5db; background:#fff; color:#0f172a;
                  font:inherit; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; }
        .ab-btn svg { flex:0 0 auto; }
        .ab-btn:hover { border-color:#a8c8ba; background:#f8fcfa; }
        .ab-btn-primary { background:#0b6a4a; border-color:#0b6a4a; color:#fff; }
        .ab-btn-primary:hover { background:#0f8a61; }
        .ab-btn-primary:disabled { opacity:.55; cursor:not-allowed; }
        .ab-unsaved-indicator { display:inline-flex; align-items:center; gap:7px; padding:7px 10px; border:1px solid #f6d38b;
                                border-radius:999px; background:#fff8e8; color:#8a5a00; font-size:.78rem; font-weight:750; white-space:nowrap; }
        .ab-unsaved-indicator svg { flex:0 0 auto; }

        .ab-officer { display:flex; align-items:center; gap:14px; padding:14px 0; border-bottom:1px solid #f1f5f9; }
        .ab-officer:last-of-type { border-bottom:none; }
        .ab-avatar { width:42px; height:42px; border-radius:50%; background:#0b6a4a; color:#fff; font-weight:700;
                     font-size:0.88rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
        .ab-of-name { font-weight:700; color:#0f172a; }
        .ab-of-pos { color:#52665d; font-size:0.86rem; margin-top:2px; }
        .ab-of-actions { margin-left:auto; display:flex; gap:6px; align-items:center; justify-content:flex-end; flex-wrap:wrap; }
        .ab-action-form { display:inline-flex; margin:0; }
        .ab-mini { display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; padding:0; border-radius:9px;
                   border:1px solid #dbe7e1; background:#fff; cursor:pointer; color:#315448; line-height:1; transition:background 140ms ease, border-color 140ms ease, color 140ms ease, transform 140ms ease; }
        .ab-mini:hover:not(:disabled) { background:#effaf4; border-color:#9ed1b6; color:#0b6a4a; transform:translateY(-1px); }
        .ab-mini:disabled { opacity:0.35; cursor:default; }
        .ab-mini-danger { color:#b91c1c; }
        .ab-mini-danger:hover:not(:disabled) { background:#fff1f2; border-color:#fecaca; color:#991b1b; }
        .ab-photo-menu { position:relative; }
        .ab-photo-menu > summary { list-style:none; }
        .ab-photo-menu > summary::-webkit-details-marker { display:none; }
        .ab-photo-panel { position:absolute; z-index:8; top:calc(100% + 8px); right:0; width:min(310px, calc(100vw - 48px)); padding:16px;
                          border:1px solid #dce9e3; border-radius:14px; background:#fff; box-shadow:0 16px 36px rgba(15,23,42,.16); }
        .ab-photo-panel-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:12px; }
        .ab-photo-panel-title { color:#173e34; font-size:.86rem; font-weight:800; }
        .ab-photo-panel-note { margin-top:2px; color:#61736d; font-size:.72rem; line-height:1.35; }
        .ab-photo-picker { display:flex; align-items:center; gap:10px; min-height:58px; padding:10px; border:1px dashed #a8c8ba;
                          border-radius:11px; background:#f8fcfa; color:#0b6a4a; cursor:pointer; }
        .ab-photo-picker:hover { border-color:#0b7656; background:#effaf4; }
        .ab-photo-picker input { position:absolute; width:1px; height:1px; opacity:0; pointer-events:none; }
        .ab-photo-picker-copy { min-width:0; display:grid; gap:2px; }
        .ab-photo-picker-copy strong { font-size:.8rem; }
        .ab-photo-picker-copy small { overflow:hidden; color:#61736d; font-size:.7rem; text-overflow:ellipsis; white-space:nowrap; }
        .ab-photo-preview { display:flex; align-items:center; gap:9px; margin-top:10px; padding:8px; border-radius:10px; background:#f5f8f6; }
        .ab-photo-preview img { width:42px; height:42px; border-radius:50%; object-fit:cover; }
        .ab-photo-preview span { min-width:0; color:#52665d; font-size:.72rem; overflow-wrap:anywhere; }
        .ab-photo-panel-actions { display:flex; align-items:center; gap:8px; margin-top:12px; }
        .ab-photo-panel-actions .ab-btn { flex:1 1 auto; padding:9px 11px; font-size:.78rem; }
        .ab-photo-remove { margin-top:8px; }
        .ab-photo-remove .ab-btn { width:100%; padding:8px 11px; color:#b91c1c; font-size:.78rem; }
        .ab-edit-form { padding:14px 0; border-bottom:1px solid #f1f5f9; }
        .ab-add-photo { margin-top:14px; }
        .ab-add-photo .ab-photo-picker { max-width:520px; }
        .ab-screen-reader-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .ab-empty { padding:34px; text-align:center; color:#52665d; }
        @media (max-width:620px) {
            .ab-bar { align-items:stretch; }
            .ab-bar-actions { width:100%; justify-content:stretch; margin-left:0; }
            .ab-bar-actions > * { flex:1 1 auto; }
            .ab-unsaved-indicator { justify-content:center; }
            .ab-of-actions { margin-left:0; width:100%; justify-content:flex-start; }
            .ab-photo-panel { right:auto; left:0; }
        }
    </style>

    @if(session('status'))
        <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:14px 18px; margin-bottom:18px">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="card" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:14px 18px; margin-bottom:18px">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="card" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:14px 18px; margin-bottom:18px">
            <div style="font-weight:700; margin-bottom:6px">Please fix the following:</div>
            <ul style="margin:0; padding-left:18px">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="ab-progress-card" aria-label="Organization profile completion">
        <div class="ab-progress-head">
            <span class="ab-progress-title">Profile completion</span>
            <span class="ab-progress-value">{{ $completeness['percent'] }}%</span>
        </div>
        <div class="ab-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completeness['percent'] }}" aria-label="{{ $completeness['percent'] }} percent complete">
            <span style="width:{{ $completeness['percent'] }}%"></span>
        </div>
        <div class="ab-progress-foot">
            <span>{{ count($completeness['missing']) }} {{ count($completeness['missing']) === 1 ? 'item' : 'items' }} remaining</span>
            <div class="ab-section-statuses">
                @foreach($sectionLabels as $sectionKey => $sectionLabel)
                    <span class="ab-section-status{{ $sectionChecks[$sectionKey] ? ' is-done' : '' }}"><span class="ab-section-status-dot" aria-hidden="true"></span>{{ $sectionLabel }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="ab-tabs">
        <a href="{{ route('org.about.edit', ['tab' => 'profile']) }}"  class="ab-tab {{ $tab === 'profile' ? 'is-on' : '' }}">Profile @unless($sectionChecks['profile'])<span style="color:#b45309">·</span>@endunless</a>
        <a href="{{ route('org.about.edit', ['tab' => 'officers']) }}" class="ab-tab {{ $tab === 'officers' ? 'is-on' : '' }}">Officers @unless($sectionChecks['officers'])<span style="color:#b45309">·</span>@endunless</a>
        <a href="{{ route('org.about.edit', ['tab' => 'contact']) }}"  class="ab-tab {{ $tab === 'contact' ? 'is-on' : '' }}">Contact @unless($sectionChecks['contact'])<span style="color:#b45309">·</span>@endunless</a>
    </div>

    <div class="ab-layout">
        <div>
            @if($tab === 'profile')
                <form method="POST" action="{{ route('org.about.update') }}" enctype="multipart/form-data" id="ab-form"
                      data-change-detection
                      data-change-baseline="{{ session()->has('_old_input') ? 'server' : 'rendered' }}"
                      data-change-originals="{{ base64_encode(json_encode($profileChangeOriginals)) }}"
                      data-confirm-navigation
                      data-confirm-title="Leave profile editing?"
                      data-confirm-body="You have unsaved profile changes. If you leave now, they will be lost."
                      data-confirm-tone="danger"
                      data-confirm-ok="Leave page"
                      data-confirm-cancel="Keep editing">
                    @csrf

                    <div class="ab-card">
                        <div class="ab-card-head">
                            <span class="ab-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M3 5h18v14H3V5zm3 4h5v6H6V9zm8 0h5M14 13h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            </span>
                            <h3>Identity</h3>
                        </div>

                        <div class="ab-logo-row">
                            <div class="ab-logo" id="ab-logo-box">
                                @if($logoUrl)<img src="{{ $logoUrl }}" alt="Organization logo" id="ab-logo-img">@else<span id="ab-logo-ph">🏢</span>@endif
                            </div>
                            <div>
                                <input type="file" name="org_logo" id="ab-logo-input" accept="image/png,image/jpeg,image/webp" style="display:none">
                                <div class="ab-logo-actions">
                                    <button type="button" class="ab-link-btn is-go" onclick="document.getElementById('ab-logo-input').click()">
                                        {{ $org->org_logo ? 'Replace' : 'Upload organization logo' }}
                                    </button>
                                    @if($logoUrl)
                                        <span style="color:#cbd5e1">·</span>
                                        <button type="submit" form="ab-logo-remove" class="ab-link-btn is-danger"
                                                data-confirm
                                                data-confirm-title="Remove the logo?"
                                                data-confirm-body="Your organization will fall back to a placeholder icon in the directory and on every activity you post."
                                                data-confirm-note="You can upload a new logo at any time."
                                                data-confirm-ok="Remove logo"
                                                data-confirm-cancel="Keep it">Remove</button>
                                    @endif
                                </div>
                                <div class="ab-hint" id="ab-logo-name">PNG, JPG or WEBP · up to 2MB</div>
                            </div>
                        </div>

                        <div class="ab-field" style="margin-top:20px">
                            <div class="ab-label"><label for="organization_name">Organization name</label></div>
                            <input class="ab-input" id="organization_name" type="text"
                                   value="{{ $org->organization_name }}" readonly>
                            <div class="ab-hint">Set by the CSA Director when your account was created. Ask them to change it.</div>
                        </div>

                        <div class="ab-grid2" style="margin-top:18px">
                            <div class="ab-field">
                                <div class="ab-label"><label for="org_acronym">Acronym</label></div>
                                <input class="ab-input" id="org_acronym" name="org_acronym" type="text" maxlength="32"
                                       value="{{ old('org_acronym', $org->org_acronym) }}" placeholder="e.g. SYCOMP">
                            </div>
                            <div class="ab-field">
                                <div class="ab-label"><label for="org_year_founded">Year founded</label></div>
                                <input class="ab-input" id="org_year_founded" name="org_year_founded" type="number"
                                       min="1900" max="{{ now()->year }}"
                                       value="{{ old('org_year_founded', $org->org_year_founded) }}" placeholder="e.g. 2004">
                            </div>
                        </div>

                    </div>

                    <div class="ab-card">
                        <div class="ab-card-head">
                            <span class="ab-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            </span>
                            <h3>About</h3>
                        </div>

                        <div class="ab-field">
                            <div class="ab-label">
                                <label for="org_description">Short description</label>
                                <span class="ab-count"><span id="ab-desc-count">0</span> / 200</span>
                            </div>
                            <textarea class="ab-textarea" id="org_description" name="org_description" maxlength="200"
                                      placeholder="One or two sentences on what your organization does.">{{ old('org_description', $org->org_description) }}</textarea>
                        </div>
                    </div>

                    <div class="ab-card">
                        <div class="ab-card-head">
                            <span class="ab-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/></svg>
                            </span>
                            <h3>Vision, mission and goals</h3>
                        </div>

                        <div class="ab-field">
                            <div class="ab-label"><label for="org_vision">Vision</label></div>
                            <textarea class="ab-textarea" id="org_vision" name="org_vision" maxlength="500"
                                      placeholder="The change your organization wants to see.">{{ old('org_vision', $org->org_vision) }}</textarea>
                        </div>

                        <div class="ab-field">
                            <div class="ab-label"><label for="org_mission">Mission</label></div>
                            <textarea class="ab-textarea" id="org_mission" name="org_mission" maxlength="500"
                                      placeholder="How your organization works towards it.">{{ old('org_mission', $org->org_mission) }}</textarea>
                        </div>

                        <div class="ab-field">
                            <div class="ab-label"><label for="org_goals">Goals and objectives</label></div>
                            <textarea class="ab-textarea" id="org_goals" name="org_goals" rows="4" maxlength="1000"
                                      placeholder="One goal per line.">{{ old('org_goals', $org->org_goals) }}</textarea>
                            <div class="ab-hint">Write one goal per line — they appear as a numbered list on your profile.</div>
                        </div>
                    </div>

                    <div class="ab-card">
                        <div class="ab-card-head">
                            <span class="ab-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M12 3l7 4v10l-7 4-7-4V7l7-4z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                            </span>
                            <h3>Advocacy areas</h3>
                            <span class="ab-count" style="margin-left:auto"><span id="ab-adv-count">{{ count($advocacies) }}</span> of {{ count(\App\Models\User::ADVOCACY_AREAS) }} selected</span>
                        </div>

                        <div class="ab-chips" id="ab-chips">
                            @foreach(\App\Models\User::ADVOCACY_AREAS as $key => $label)
                                <label class="ab-chip">
                                    <input type="checkbox" name="org_advocacies[]" value="{{ $key }}"
                                           @checked(in_array($key, old('org_advocacies', $advocacies), true))>
                                    <span>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" class="ab-check" style="display:none"><path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="ab-hint" style="margin-top:12px">Used to match your organization with community needs. Select every area your organization actually works in.</div>
                    </div>

                    <div class="ab-bar">
                        <span class="ab-saved">
                            @if($org->org_profile_updated_at)
                                Last saved {{ $org->org_profile_updated_at->format('j F Y') }}
                            @else
                                Not saved yet
                            @endif
                        </span>
                        <div class="ab-bar-actions">
                            <a href="{{ route('org.about.edit') }}" class="ab-btn"><x-ui-icon name="restore" :size="16" />Discard</a>
                            <span class="ab-unsaved-indicator" data-change-indicator hidden aria-live="polite">
                                <x-ui-icon name="clock" :size="15" />
                                <span data-change-indicator-label>Unsaved changes</span>
                            </span>
                            <button type="submit" class="ab-btn ab-btn-primary" data-change-submit disabled>
                                <x-ui-icon name="check-circle" :size="16" />
                                <span data-change-submit-label>Save changes</span>
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Kept outside the main form: nested forms are invalid HTML. --}}
                <form method="POST" action="{{ route('org.about.logo.remove') }}" id="ab-logo-remove" style="display:none">
                    @csrf
                    @method('DELETE')
                </form>

            @elseif($tab === 'officers')
                <div class="ab-card">
                    <div class="ab-card-head">
                        <span class="ab-icon">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M8 8a3 3 0 1 1 6 0 3 3 0 0 1-6 0zM4 20a7 7 0 0 1 14 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </span>
                        <h3>Officers</h3>
                        @php $listedOfficerCount = $org->officers->count() + ($org->role === 'student_org' ? 1 : 0); @endphp
                        <span class="ab-count" style="margin-left:auto">{{ $listedOfficerCount }} listed</span>
                    </div>

                    @if($org->role === 'student_org')
                        <div class="ab-officer">
                            <x-profile-avatar :name="$org->name" :photo-url="$org->accountAvatarUrl()" :size="42" :viewable="true" />
                            <div style="flex:1; min-width:0">
                                <div class="ab-of-name">{{ $org->name }}</div>
                                <div class="ab-of-pos">President · listed automatically from your account</div>
                            </div>
                        </div>
                    @endif

                    @if($org->officers->isEmpty() && $org->role !== 'student_org')
                        <div class="ab-empty">
                            <div style="font-size:1.8rem; margin-bottom:8px">👥</div>
                            No officers listed yet. Add them below so participants know who to reach.
                        </div>
                    @else
                        @if($org->officers->isEmpty())
                            <div class="ab-empty" style="padding:18px">
                                No additional officers listed yet. Add other officers below.
                            </div>
                        @endif
                        @foreach($org->officers as $officer)
                            <div class="ab-officer">
                            <x-profile-avatar :name="$officer->name" :photo-url="$officer->avatarUrl()" :size="42" :viewable="true" />
                                <div style="flex:1; min-width:0">
                                    <div class="ab-of-name">{{ $officer->name }}</div>
                                    <div class="ab-of-pos">
                                        {{ $officer->position }}@if($officer->email) · {{ $officer->email }}@endif
                                    </div>
                                </div>
                                <div class="ab-of-actions" aria-label="Actions for {{ $officer->name }}">
                                    <form method="POST" action="{{ route('org.about.officers.move', $officer) }}" class="ab-action-form">
                                        @csrf<input type="hidden" name="direction" value="up">
                                        <button type="submit" class="ab-mini" title="Move {{ $officer->name }} up" aria-label="Move {{ $officer->name }} up" @disabled($loop->first)>
                                            <x-ui-icon name="chevron-up" :size="17" />
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('org.about.officers.move', $officer) }}" class="ab-action-form">
                                        @csrf<input type="hidden" name="direction" value="down">
                                        <button type="submit" class="ab-mini" title="Move {{ $officer->name }} down" aria-label="Move {{ $officer->name }} down" @disabled($loop->last)>
                                            <x-ui-icon name="chevron-down" :size="17" />
                                        </button>
                                    </form>
                                    <button type="button" class="ab-mini" title="Edit {{ $officer->name }}" aria-label="Edit {{ $officer->name }}" aria-expanded="false" data-officer-edit-toggle="{{ $officer->id }}"
                                            onclick="abEditOfficer({{ $officer->id }})">
                                        <x-ui-icon name="pencil" :size="16" />
                                    </button>
                                    <form method="POST" action="{{ route('org.about.officers.destroy', $officer) }}" class="ab-action-form"
                                          data-confirm
                                          data-confirm-title="Remove officer?"
                                          data-confirm-body="{name} will be removed from your officers list and will no longer appear on your public profile."
                                          data-confirm-name="{{ $officer->name }}"
                                          data-confirm-ok="Remove officer"
                                          data-confirm-cancel="Keep them">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="ab-mini ab-mini-danger" title="Remove {{ $officer->name }}" aria-label="Remove {{ $officer->name }}">
                                            <x-ui-icon name="trash" :size="16" />
                                        </button>
                                    </form>
                                    @if($org->role === 'student_org')
                                        <details class="ab-photo-menu">
                                            <summary class="ab-mini" title="Change photo for {{ $officer->name }}" aria-label="Change photo for {{ $officer->name }}">
                                                <x-ui-icon name="cloud-upload" :size="17" />
                                            </summary>
                                            <div class="ab-photo-panel">
                                                <div class="ab-photo-panel-head">
                                                    <div>
                                                        <div class="ab-photo-panel-title">Officer photo</div>
                                                        <div class="ab-photo-panel-note">Add a clear square photo for the public roster.</div>
                                                    </div>
                                                </div>
                                                <form method="POST" action="{{ route('org.about.officers.avatar.update', $officer) }}" enctype="multipart/form-data" class="ab-photo-form">
                                                    @csrf
                                                    <label class="ab-photo-picker" for="officer-avatar-{{ $officer->id }}">
                                                        <x-ui-icon name="cloud-upload" :size="20" />
                                                        <span class="ab-photo-picker-copy">
                                                            <strong>Choose photo</strong>
                                                            <small data-officer-photo-name>JPG, PNG, or WebP · max 2 MB</small>
                                                        </span>
                                                        <input id="officer-avatar-{{ $officer->id }}" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required data-officer-photo-input>
                                                    </label>
                                                    <div class="ab-photo-preview" data-officer-photo-preview hidden>
                                                        <img src="" alt="Selected officer photo preview">
                                                        <span data-officer-photo-preview-name></span>
                                                    </div>
                                                    @error('avatar')
                                                        <div style="margin-top:8px; color:#b91c1c; font-size:.75rem">{{ $message }}</div>
                                                    @enderror
                                                    <div class="ab-photo-panel-actions">
                                                        <button type="submit" class="ab-btn ab-btn-primary"><x-ui-icon name="check-circle" :size="16" />Save photo</button>
                                                    </div>
                                                </form>
                                                @if(filled($officer->avatar_path) || filled($officer->avatar_data))
                                                    <form method="POST" action="{{ route('org.about.officers.avatar.remove', $officer) }}" class="ab-photo-remove" data-confirm
                                                          data-confirm-title="Remove officer photo?"
                                                          data-confirm-body="{name} will return to an initials avatar."
                                                          data-confirm-name="{{ $officer->name }}"
                                                          data-confirm-ok="Remove photo"
                                                          data-confirm-cancel="Keep photo">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="ab-btn"><x-ui-icon name="trash" :size="15" />Remove photo</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </details>
                                    @endif
                                </div>
                            </div>

                            <form method="POST" action="{{ route('org.about.officers.update', $officer) }}"
                                  id="ab-edit-{{ $officer->id }}" class="ab-edit-form" hidden>
                                @csrf
                                <div class="ab-grid2">
                                    <div class="ab-field" style="margin-bottom:0">
                                        <div class="ab-label"><label>Name</label></div>
                                        <input class="ab-input" name="name" value="{{ $officer->name }}" required maxlength="120">
                                    </div>
                                    <div class="ab-field" style="margin-bottom:0">
                                        <div class="ab-label"><label>Position</label></div>
                                        <input class="ab-input" name="position" value="{{ $officer->position }}" required maxlength="80">
                                    </div>
                                </div>
                                <div class="ab-field" style="margin-top:12px; margin-bottom:0">
                                    <div class="ab-label"><label>Email <span style="font-weight:400; color:#5b7067">(optional)</span></label></div>
                                    <input class="ab-input" name="email" type="email" value="{{ $officer->email }}" maxlength="150">
                                </div>
                                <div style="display:flex; gap:10px; margin-top:14px">
                                    <button type="submit" class="ab-btn ab-btn-primary">Save officer</button>
                                    <button type="button" class="ab-btn" onclick="abEditOfficer({{ $officer->id }})">Cancel</button>
                                </div>
                            </form>
                        @endforeach
                    @endif
                </div>

                <div class="ab-card">
                    <div class="ab-card-head">
                        <span class="ab-icon">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
                        </span>
                        <div>
                            <h3 style="margin:0; font-size:1.02rem; color:#0f172a">Add an officer</h3>
                            <div style="margin-top:3px; color:#52665d; font-size:0.85rem">
                                The president is listed automatically. Add other officer positions here.
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('org.about.officers.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="ab-grid2">
                            <div class="ab-field" style="margin-bottom:0">
                                <div class="ab-label"><label for="of-name">Name</label></div>
                                <input class="ab-input" id="of-name" name="name" required maxlength="120" placeholder="e.g. Juan Dela Cruz">
                            </div>
                            <div class="ab-field" style="margin-bottom:0">
                                <div class="ab-label"><label for="of-pos">Position</label></div>
                                <input class="ab-input" id="of-pos" name="position" required maxlength="80" placeholder="e.g. Vice President">
                            </div>
                        </div>
                        <div class="ab-field" style="margin-top:14px">
                            <div class="ab-label"><label for="of-email">Email <span style="font-weight:400; color:#5b7067">(optional)</span></label></div>
                            <input class="ab-input" id="of-email" name="email" type="email" maxlength="150">
                        </div>
                        <div class="ab-add-photo">
                            <div class="ab-label"><label for="of-avatar">Profile photo <span style="font-weight:400; color:#5b7067">(optional)</span></label></div>
                            <label class="ab-photo-picker" for="of-avatar">
                                <x-ui-icon name="cloud-upload" :size="20" />
                                <span class="ab-photo-picker-copy">
                                    <strong>Choose officer photo</strong>
                                    <small id="of-avatar-name">JPG, PNG, or WebP · max 2 MB</small>
                                </span>
                                <input id="of-avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                            </label>
                            <div class="ab-photo-preview" id="of-avatar-preview" hidden>
                                <img src="" alt="Selected officer photo preview">
                                <span id="of-avatar-preview-name"></span>
                            </div>
                        </div>
                        <button type="submit" class="ab-btn ab-btn-primary" style="margin-top:16px"><x-ui-icon name="plus" :size="17" />Add officer</button>
                    </form>
                </div>

            @else
                <form method="POST" action="{{ route('org.about.contact') }}"
                      data-change-detection
                      data-change-originals="{{ base64_encode(json_encode($contactChangeOriginals)) }}"
                      data-confirm-navigation
                      data-confirm-title="Leave contact editing?"
                      data-confirm-body="You have unsaved contact changes. If you leave now, they will be lost."
                      data-confirm-tone="danger"
                      data-confirm-ok="Leave page"
                      data-confirm-cancel="Keep editing">
                    @csrf
                    <div class="ab-card">
                        <div class="ab-card-head">
                            <span class="ab-icon">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M3 6h18v12H3V6zm0 1l9 7 9-7" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                            </span>
                            <h3>Contact</h3>
                        </div>

                        <div class="ab-field">
                            <div class="ab-label"><label for="org_contact_email">Contact email</label></div>
                            <input class="ab-input" id="org_contact_email" name="org_contact_email" type="email" maxlength="150"
                                   value="{{ old('org_contact_email', $org->org_contact_email) }}" placeholder="e.g. sycomp@hnu.edu.ph">
                            <div class="ab-hint">Shown publicly so participants can reach your organization.</div>
                        </div>

                        <div class="ab-field">
                            <div class="ab-label"><label for="org_facebook">Facebook page</label></div>
                            <input class="ab-input" id="org_facebook" name="org_facebook" maxlength="150"
                                   value="{{ old('org_facebook', $org->org_facebook) }}" placeholder="e.g. fb.com/sycomphnu">
                        </div>
                    </div>

                    <div class="ab-bar">
                        <span class="ab-saved">Login email ({{ $org->email }}) stays private.</span>
                        <div class="ab-bar-actions">
                            <span class="ab-unsaved-indicator" data-change-indicator hidden aria-live="polite">
                                <x-ui-icon name="clock" :size="15" />
                                <span data-change-indicator-label>Unsaved changes</span>
                            </span>
                            <button type="submit" class="ab-btn ab-btn-primary" data-change-submit disabled>
                                <x-ui-icon name="check-circle" :size="16" />
                                <span data-change-submit-label>Save contact</span>
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        </div>

        <div class="ab-preview-column">
            <div class="ab-preview-head">
                <div>
                    <div class="ab-preview-label">Live preview</div>
                    <span class="ab-preview-note">What participants will see</span>
                </div>
                <a class="ab-preview-link" href="{{ route('organizations.show', $org) }}"><x-ui-icon name="eye" :size="15" />View public profile</a>
            </div>
            <div class="ab-preview">
                <div class="ab-pv-logo" id="pv-logo">
                    @if($logoUrl)<img src="{{ $logoUrl }}" alt="">@else<span style="font-size:1.4rem">🏢</span>@endif
                </div>
                <div class="ab-pv-name" id="pv-name">{{ $org->org_acronym ?: $org->organization_name ?: 'Your organization' }}</div>
                <div class="ab-pv-sub">{{ $org->initiatorTypeLabel() ?: 'Student Organization' }}</div>
                <div class="ab-pv-desc" id="pv-desc">{{ $org->org_description ?: 'Your short description appears here.' }}</div>
                <div class="ab-pv-meta">
                    <span id="pv-founded">{{ $org->org_year_founded ? 'Founded '.$org->org_year_founded : 'Year founded not added' }}</span>
                </div>
                <div class="ab-pv-section">
                    <h4>Vision</h4>
                    <p id="pv-vision">{{ $org->org_vision ?: 'Your vision will appear here.' }}</p>
                </div>
                <div class="ab-pv-section">
                    <h4>Mission</h4>
                    <p id="pv-mission">{{ $org->org_mission ?: 'Your mission will appear here.' }}</p>
                </div>
                <div class="ab-pv-section">
                    <h4>Goals</h4>
                    <p id="pv-goals">{{ $org->org_goals ?: 'Your goals will appear here.' }}</p>
                </div>
                <div class="ab-pv-tags" id="pv-tags" @if(empty($advocacies)) style="display:none" @endif>
                    @foreach($org->advocacyLabels() as $label)
                        <span class="ab-pv-tag">{{ $label }}</span>
                    @endforeach
                </div>
            </div>

            @if(!empty($completeness['missing']))
                <div class="ab-todo">
                    <h4>💡 To reach 100%</h4>
                    <ul>
                        @foreach($completeness['missing'] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <script src="@versionedAsset('js/profile-change-detection.js')" defer></script>
    <script>
        function abEditOfficer(id) {
            const form = document.getElementById('ab-edit-' + id);
            const toggle = document.querySelector('[data-officer-edit-toggle="' + id + '"]');
            if (!form) return;

            const opening = form.hidden;
            form.hidden = !opening;
            toggle?.setAttribute('aria-expanded', opening ? 'true' : 'false');
            if (opening) form.querySelector('input')?.focus();
        }

        function abBindPhotoPreview(input, preview, previewName, label) {
            if (!input || !preview) return;

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (!file) {
                    preview.hidden = true;
                    if (label) label.textContent = 'JPG, PNG, or WebP · max 2 MB';
                    return;
                }

                if (label) label.textContent = file.name;
                if (previewName) previewName.textContent = file.name;
                const image = preview.querySelector('img');
                if (!image) return;

                const reader = new FileReader();
                reader.addEventListener('load', (event) => {
                    image.src = event.target.result;
                    preview.hidden = false;
                });
                reader.readAsDataURL(file);
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            // Live preview: mirror fields as they are typed. Uses textContent so
            // whatever is typed is shown as text, never parsed as markup.
            const bind = (inputId, targetId, fallback) => {
                const input = document.getElementById(inputId);
                const target = document.getElementById(targetId);
                if (!input || !target) return;
                input.addEventListener('input', () => {
                    target.textContent = input.value.trim() || fallback;
                });
            };
            bind('org_acronym', 'pv-name', {!! json_encode($org->organization_name ?: 'Your organization') !!});
            bind('org_description', 'pv-desc', 'Your short description appears here.');
            bind('org_vision', 'pv-vision', 'Your vision will appear here.');
            bind('org_mission', 'pv-mission', 'Your mission will appear here.');
            bind('org_goals', 'pv-goals', 'Your goals will appear here.');

            const founded = document.getElementById('org_year_founded');
            const foundedPreview = document.getElementById('pv-founded');
            if (founded && foundedPreview) {
                const syncFounded = () => { foundedPreview.textContent = founded.value.trim() ? `Founded ${founded.value.trim()}` : 'Year founded not added'; };
                founded.addEventListener('input', syncFounded);
                syncFounded();
            }

            const desc = document.getElementById('org_description');
            const descCount = document.getElementById('ab-desc-count');
            if (desc && descCount) {
                const sync = () => { descCount.textContent = desc.value.length; };
                desc.addEventListener('input', sync);
                sync();
            }

            // Advocacy chips: keep the counter and preview tags in step with the selection.
            const chips = document.getElementById('ab-chips');
            const advCount = document.getElementById('ab-adv-count');
            const tagWrap = document.getElementById('pv-tags');
            if (chips) {
                const boxes = Array.from(chips.querySelectorAll('input[type=checkbox]'));
                const refresh = () => {
                    const picked = boxes.filter((b) => b.checked);
                    if (advCount) advCount.textContent = picked.length;

                    boxes.forEach((b) => {
                        const check = b.nextElementSibling.querySelector('.ab-check');
                        if (check) check.style.display = b.checked ? '' : 'none';
                    });

                    if (tagWrap) {
                        tagWrap.replaceChildren();
                        picked.forEach((b) => {
                            const tag = document.createElement('span');
                            tag.className = 'ab-pv-tag';
                            tag.textContent = b.nextElementSibling.textContent.trim();
                            tagWrap.appendChild(tag);
                        });
                        tagWrap.style.display = picked.length ? '' : 'none';
                    }
                };
                boxes.forEach((b) => b.addEventListener('change', refresh));
                refresh();
            }

            // Logo: preview the chosen file before it is uploaded.
            const logoInput = document.getElementById('ab-logo-input');
            if (logoInput) {
                logoInput.addEventListener('change', () => {
                    const file = logoInput.files && logoInput.files[0];
                    if (!file) return;
                    const nameEl = document.getElementById('ab-logo-name');
                    if (nameEl) nameEl.textContent = file.name;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        ['ab-logo-box', 'pv-logo'].forEach((id) => {
                            const box = document.getElementById(id);
                            if (!box) return;
                            box.replaceChildren();
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = '';
                            box.appendChild(img);
                        });
                    };
                    reader.readAsDataURL(file);
                });
            }

            document.querySelectorAll('[data-officer-photo-input]').forEach((input) => {
                const panel = input.closest('.ab-photo-panel');
                const preview = panel?.querySelector('[data-officer-photo-preview]');
                const previewName = panel?.querySelector('[data-officer-photo-preview-name]');
                const label = panel?.querySelector('[data-officer-photo-name]');
                abBindPhotoPreview(input, preview, previewName, label);
            });

            const addPhotoInput = document.getElementById('of-avatar');
            abBindPhotoPreview(
                addPhotoInput,
                document.getElementById('of-avatar-preview'),
                document.getElementById('of-avatar-preview-name'),
                document.getElementById('of-avatar-name')
            );
        });
    </script>
@endsection
