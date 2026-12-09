@extends('layouts.admin')

@section('title', 'Audit Center')
@section('subtitle', 'Choose the security or system history you want to review')

@section('content')
    <style>
        .ac-page { display:grid; gap:18px; }
        .ac-back { display:inline-flex; align-items:center; gap:7px; width:max-content; color:#08734e; font-size:.85rem; font-weight:750; text-decoration:none; }
        .ac-back:hover { text-decoration:underline; }
        .ac-hero { display:flex; align-items:flex-start; gap:14px; padding:22px; border:1px solid #d8eee5; border-radius:18px; background:#fff; }
        .ac-hero-icon { display:grid; place-items:center; flex:0 0 48px; width:48px; height:48px; border-radius:15px; background:#d1fae5; color:#047857; }
        .ac-hero h1 { margin:0; color:#064e3b; font-size:1.35rem; }
        .ac-hero p { margin:7px 0 0; max-width:720px; color:#52716a; font-size:.88rem; line-height:1.55; }
        .ac-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
        .ac-card { display:flex; align-items:flex-start; gap:15px; min-width:0; padding:21px; border:1px solid #e2ebe6; border-radius:15px; background:#fff; color:inherit; text-decoration:none; box-shadow:0 5px 16px rgba(11,42,42,.04); transition:transform 160ms ease,border-color 160ms ease,box-shadow 160ms ease; }
        .ac-card:hover { transform:translateY(-2px); border-color:#afd8c2; box-shadow:0 10px 24px rgba(11,42,42,.08); }
        .ac-card-icon { display:grid; place-items:center; flex:0 0 44px; width:44px; height:44px; border-radius:13px; background:#eaf6ef; color:#08734e; }
        .ac-card h2 { margin:1px 0 6px; color:#173e34; font-size:1rem; }
        .ac-card p { margin:0; color:#52665d; font-size:.84rem; line-height:1.55; }
        .ac-card-action { display:inline-flex; align-items:center; gap:5px; margin-top:13px; color:#08734e; font-size:.78rem; font-weight:800; }
        @media(max-width:700px) { .ac-grid { grid-template-columns:1fr; } .ac-hero { padding:18px; } }
        @media(prefers-reduced-motion:reduce) { .ac-card { transition:none; } .ac-card:hover { transform:none; } }
    </style>

    <div class="ac-page">
        <a class="ac-back" href="{{ route('account.security') }}"><x-ui-icon name="arrow-left" :size="16" /> Back to Security</a>

        <section class="ac-hero" aria-labelledby="audit-center-title">
            <span class="ac-hero-icon" aria-hidden="true"><x-ui-icon name="shield" :size="25" /></span>
            <div>
                <h1 id="audit-center-title">Audit Center</h1>
                <p>Keep sign-in security activity separate from the system history that records who changed accounts, projects, and workflow assignments.</p>
            </div>
        </section>

        <div class="ac-grid">
            <a class="ac-card" href="{{ route('login-audit.index') }}">
                <span class="ac-card-icon" aria-hidden="true"><x-ui-icon name="user-lock" :size="22" /></span>
                <span>
                    <h2>Login &amp; Security Activity</h2>
                    <p>Review successful and failed sign-ins, devices, locations, suspicious activity, and account security events.</p>
                    <span class="ac-card-action">Open login audit logs <x-ui-icon name="arrow-right" :size="14" /></span>
                </span>
            </a>

            @if($canViewSystemAudit)
                <a class="ac-card" href="{{ route('audit.index') }}">
                    <span class="ac-card-icon" aria-hidden="true"><x-ui-icon name="clipboard" :size="22" /></span>
                    <span>
                        <h2>System Audit Trail</h2>
                        <p>See who changed what and when across account, project, and workflow actions.</p>
                        <span class="ac-card-action">Open system audit trail <x-ui-icon name="arrow-right" :size="14" /></span>
                    </span>
                </a>
            @endif
        </div>
    </div>
@endsection
