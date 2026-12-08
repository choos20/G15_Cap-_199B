@extends('layouts.admin')

@section('title', 'Account created')
@section('subtitle', 'The new account is ready to use')

@section('content')
    <style>
        .ac-screen {
            --ac-primary: #0F5132;
            --ac-secondary: #1B7A4C;
            --ac-accent: #2FBF71;
            --ac-tint: rgba(47, 191, 113, .09);
            --ac-border: rgba(15, 81, 50, .28);
            --ac-surface: #fff;
            --ac-surface-soft: #f8fbf9;
            --ac-text: #17221d;
            --ac-muted: #5f6f67;
            --ac-shadow: 0 18px 46px rgba(15, 81, 50, .12);
            max-width: 600px;
            margin: 0 auto;
            color: var(--ac-text);
            font-family: 'Source Sans 3', var(--font-sans), sans-serif;
            font-size: 14px;
        }

        .ac-card { overflow: hidden; border: .5px solid var(--ac-border); border-radius: 18px; background: var(--ac-surface); box-shadow: var(--ac-shadow); }
        .ac-banner { position: relative; height: 132px; overflow: hidden; padding: 20px 28px; background: linear-gradient(135deg, var(--ac-primary), var(--ac-secondary)); }
        .ac-banner-label { position: relative; z-index: 1; color: rgba(255,255,255,.85) !important; font-size: 12px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; }
        .ac-banner-shape { position: absolute; display: block; border-radius: 50%; background: rgba(255,255,255,.16); pointer-events: none; }
        .ac-banner-shape--one { top: -46px; right: -20px; width: 140px; height: 140px; background: rgba(255,255,255,.12); }
        .ac-banner-shape--two { right: 86px; bottom: -34px; width: 78px; height: 78px; background: rgba(255,255,255,.2); }
        .ac-banner-shape--three { top: 48px; left: 26%; width: 8px; height: 8px; background: rgba(255,255,255,.35); }
        .ac-banner-shape--four { top: 28px; right: 24%; width: 7px; height: 7px; background: rgba(255,255,255,.24); }

        .ac-badge { position: absolute; z-index: 2; bottom: -30px; left: 28px; display: grid; width: 68px; height: 68px; place-items: center; border: 5px solid #fff; border-radius: 50%; background: var(--ac-surface); color: var(--ac-secondary); box-shadow: 0 8px 20px rgba(15,81,50,.2); }
        .ac-badge::after { position: absolute; inset: -7px; border: 2px solid var(--ac-accent); border-radius: 50%; content: ''; opacity: 0; animation: ac-pulse 1.15s ease-out .55s 2; }
        .ac-badge svg { width: 32px; height: 32px; }
        .ac-check-path { stroke-dasharray: 30; stroke-dashoffset: 30; animation: ac-check-draw .6s ease-out .35s forwards; }

        .ac-body { padding: 44px 28px 24px; }
        .ac-title { margin: 0; color: var(--ac-text); font-size: 24px; font-weight: 600; line-height: 1.2; }
        .ac-title:focus, .ac-title:focus-visible { outline: none; }
        .ac-lede { max-width: 560px; margin: 9px 0 0; color: var(--ac-muted); font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }

        .ac-summary { overflow: hidden; margin-top: 22px; border: .5px solid var(--ac-border); border-radius: 14px; background: var(--ac-surface); }
        .ac-summary-head { position: relative; display: flex; min-width: 0; align-items: center; gap: 13px; padding: 15px 16px; background: linear-gradient(110deg, var(--ac-tint), transparent 72%); }
        .ac-avatar-wrap { position: relative; display: grid; width: 58px; height: 58px; flex: 0 0 58px; place-items: center; border: 3px solid var(--ac-secondary); border-radius: 50%; background: var(--ac-surface); }
        .ac-avatar-wrap > [aria-hidden="true"] { width: 52px !important; height: 52px !important; flex: 0 0 52px !important; border: 0 !important; border-radius: 50% !important; color: #FFFFFF !important; }
        .ac-avatar-wrap > [aria-hidden="true"] span { color: #FFFFFF !important; }
        .ac-status-dot { position: absolute; right: -1px; bottom: 1px; width: 14px; height: 14px; border: 2px solid var(--ac-surface); border-radius: 50%; background: var(--ac-accent); }
        .ac-summary-identity { min-width: 0; }
        .ac-name { min-width: 0; overflow-wrap: anywhere; color: var(--ac-text); font-size: 17px; font-weight: 600; line-height: 1.25; }
        .ac-role { display: inline-flex; max-width: 100%; margin-top: 6px; padding: 4px 10px; border-radius: 999px; background: var(--ac-primary); color: #fff; font-size: 12px; font-weight: 500; line-height: 1.25; overflow-wrap: anywhere; }
        .ac-summary-rows { margin: 0; }
        .ac-row { display: grid; grid-template-columns: 90px minmax(0,1fr); gap: 12px; min-width: 0; padding: 10px 16px; border-top: .5px solid rgba(15,81,50,.16); }
        .ac-row dt { color: var(--ac-muted); font-size: 12px; font-weight: 500; }
        .ac-row dd { min-width: 0; margin: 0; color: var(--ac-text); font-size: 14px; font-weight: 500; text-align: right; overflow-wrap: anywhere; }
        .ac-row-status { display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; }
        .ac-row-status::before { width: 7px; height: 7px; border-radius: 50%; background: var(--ac-accent); content: ''; }

        .ac-steps { display: flex; align-items: flex-start; justify-content: center; margin-top: 23px; }
        .ac-step { display: flex; min-width: 0; flex: 0 1 126px; flex-direction: column; align-items: center; gap: 7px; color: var(--ac-muted); text-align: center; }
        .ac-step-marker { display: grid; width: 24px; height: 24px; place-items: center; border-radius: 50%; background: var(--ac-primary); color: #fff; }
        .ac-step-marker svg { width: 14px; height: 14px; }
        .ac-step-label { font-size: 12px; line-height: 1.3; overflow-wrap: anywhere; }
        .ac-step-line { width: min(60px,12vw); height: 2px; flex: 0 1 60px; margin: 11px 4px 0; background: rgba(15,81,50,.28); }
        .ac-step.is-warning .ac-step-marker { background: #b7791f; }
        .ac-step.is-warning .ac-step-label { color: #976b1c; font-weight: 600; }

        .ac-note { display: flex; min-width: 0; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 11px 13px; border: .5px solid var(--ac-border); border-radius: 10px; background: var(--ac-tint); color: var(--ac-text); font-size: 14px; line-height: 1.6; overflow-wrap: anywhere; }
        .ac-note svg { flex: 0 0 17px; margin-top: 3px; color: var(--ac-secondary); }
        .ac-note strong { font-weight: 600; overflow-wrap: anywhere; }
        .ac-note-warn { border-color: rgba(183,121,31,.35); background: rgba(183,121,31,.1); }
        .ac-note-warn svg { color: #b7791f; }
        .ac-note-copy { min-width: 0; }
        .ac-resend-form { margin-top: 10px; }
        .ac-resend { min-height: 34px; padding: 7px 11px; border: 1px solid var(--ac-primary); border-radius: 8px; background: var(--ac-primary); color: #fff; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }

        .ac-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; padding-top: 20px; border-top: .5px solid rgba(15,81,50,.2); }
        .ac-btn { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; gap: 8px; padding: 8px 14px; border: .5px solid transparent; border-radius: 8px; color: var(--ac-text); font: 500 14px/1.3 'Source Sans 3', var(--font-sans), sans-serif; text-decoration: none; cursor: pointer; }
        .ac-btn svg { width: 16px !important; height: 16px !important; flex: 0 0 16px; }
        .ac-actions a.pl-back-button { min-height: 40px; margin: 0; padding: 8px 14px; border: 1px solid #0F5132; border-radius: 8px; background-color: #0F5132; background-image: linear-gradient(135deg, #0F5132, #1B7A4C); color: #FFFFFF; font: 500 14px/1.3 'Source Sans 3', var(--font-sans), sans-serif; text-decoration: none; }
        .ac-actions a.pl-back-button:hover { background-color: #0B3D26; background-image: none; color: #FFFFFF; text-decoration: none; }
        .ac-actions a.pl-back-button:focus-visible { outline: 2px solid #2FBF71; outline-offset: 2px; }
        .ac-btn:focus-visible, .ac-resend:focus-visible { outline: 3px solid rgba(47,191,113,.48); outline-offset: 3px; }
        .ac-primary { background: linear-gradient(135deg, var(--ac-primary), var(--ac-secondary)); color: #fff; }
        .ac-primary:hover { filter: brightness(1.08); }
        .ac-secondary { border-color: rgba(15,81,50,.28); background: transparent; color: var(--ac-text); }
        .ac-secondary:hover { background: var(--ac-tint); }
        .ac-text-action { padding-right: 4px; padding-left: 4px; color: var(--ac-secondary); }
        .ac-text-action:hover { color: var(--ac-primary); text-decoration: underline; text-underline-offset: 3px; }
        .ac-sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }

        @keyframes ac-check-draw { to { stroke-dashoffset: 0; } }
        @keyframes ac-pulse { 0% { opacity: .65; transform: scale(1); } 100% { opacity: 0; transform: scale(1.45); } }
        @keyframes ac-fade-up { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .ac-animate { animation: ac-fade-up .5s ease-out both; animation-delay: calc(var(--ac-step,0) * .1s); }

        @media (prefers-color-scheme: dark) {
            .ac-screen { --ac-surface: #10231b; --ac-surface-soft: #152e24; --ac-text: #effaf4; --ac-muted: #b5c8be; --ac-border: rgba(111,222,157,.35); --ac-shadow: 0 18px 46px rgba(0,0,0,.28); }
        }
        :where(html[data-theme="dark"], html.dark) .ac-screen { --ac-surface: #10231b; --ac-surface-soft: #152e24; --ac-text: #effaf4; --ac-muted: #b5c8be; --ac-border: rgba(111,222,157,.35); --ac-shadow: 0 18px 46px rgba(0,0,0,.28); }
        @media (max-width: 620px) {
            .ac-screen { max-width: 100%; }
            .ac-body { padding-right: 18px; padding-left: 18px; }
            .ac-banner { padding-right: 18px; padding-left: 18px; }
            .ac-badge { left: 18px; }
            .ac-actions { align-items: stretch; }
            .ac-actions .ac-btn { flex: 1 1 auto; }
        }
        @media (prefers-reduced-motion: reduce) {
            .ac-animate, .ac-badge::after, .ac-check-path { animation: none; }
            .ac-check-path { stroke-dashoffset: 0; }
        }
    </style>

    <div class="ac-screen">
        <div class="ac-card">
            <div class="ac-banner">
                <span class="ac-banner-label">SUCCESS</span>
                <span class="ac-banner-shape ac-banner-shape--one" aria-hidden="true"></span>
                <span class="ac-banner-shape ac-banner-shape--two" aria-hidden="true"></span>
                <span class="ac-banner-shape ac-banner-shape--three" aria-hidden="true"></span>
                <span class="ac-banner-shape ac-banner-shape--four" aria-hidden="true"></span>
            </div>

            <div class="ac-badge" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path class="ac-check-path" d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>

            <div class="ac-body">
                <span class="ac-sr-only" role="status" aria-live="polite">Account created</span>
                <h1 class="ac-title ac-animate" id="account-created-heading" tabindex="-1" style="--ac-step:0">Account created</h1>
                <p class="ac-lede ac-animate" style="--ac-step:1">
                    {{ $created->first_name ?: $created->name }} can sign in right away with the password sent to their email.
                    No verification code is needed — you vouched for this account by creating it.
                </p>

                <section class="ac-summary ac-animate" style="--ac-step:2" aria-label="Created account summary">
                    <div class="ac-summary-head">
                        <div class="ac-avatar-wrap">
                            <x-profile-avatar :name="$created->name" :photo-url="$created->accountAvatarUrl()" :size="52" />
                            <span class="ac-status-dot" aria-label="Active"></span>
                        </div>
                        <div class="ac-summary-identity">
                            <div class="ac-name">{{ $created->name }}</div>
                            <span class="ac-role">{{ role_label($created->role) }}</span>
                        </div>
                    </div>
                    <dl class="ac-summary-rows">
                        @if(filled($created->email))
                            <div class="ac-row"><dt>Email</dt><dd>{{ $created->email }}</dd></div>
                        @endif
                        @if(filled($created->username))
                            <div class="ac-row"><dt>Nickname</dt><dd>{{ $created->username }}</dd></div>
                        @endif
                        <div class="ac-row"><dt>Status</dt><dd><span class="ac-row-status">{{ ($created->is_active ?? true) ? 'Active' : 'Inactive' }}</span></dd></div>
                    </dl>
                </section>

                <div class="ac-steps ac-animate" style="--ac-step:3" aria-label="Account setup progress">
                    <div class="ac-step">
                        <span class="ac-step-marker" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m6 12 4 4 8-8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="ac-step-label">Account created</span>
                    </div>
                    <span class="ac-step-line" aria-hidden="true"></span>
                    <div class="ac-step{{ $mailed ? '' : ' is-warning' }}">
                        <span class="ac-step-marker" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="{{ $mailed ? 'm6 12 4 4 8-8' : 'M12 7v6m0 4v.01' }}" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="ac-step-label">Details emailed</span>
                    </div>
                    <span class="ac-step-line" aria-hidden="true"></span>
                    <div class="ac-step">
                        <span class="ac-step-marker" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m6 12 4 4 8-8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                        <span class="ac-step-label">Ready to sign in</span>
                    </div>
                </div>

                @if($mailed)
                    <div class="ac-note ac-note-ok ac-animate" style="--ac-step:4">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 6h18v12H3V6zm0 0l9 7 9-7" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                        <span class="ac-note-copy">Their sign-in details were emailed to <strong>{{ $created->email }}</strong>.</span>
                    </div>
                @else
                    <div class="ac-note ac-note-warn ac-animate" style="--ac-step:4">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 9v5m0 3.5v.01M10.3 3.9L2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <div class="ac-note-copy">
                            The account exists, but the email to <strong>{{ $created->email }}</strong> could not be sent,
                            so they don't have their password yet. Check the address is correct, then use
                            <strong>Edit</strong> on the account list to resend or set a new password.
                            @if($mailError)
                                <br><span style="font-size:12px; opacity:.85">{{ \Illuminate\Support\Str::limit($mailError, 140) }}</span>
                            @endif
                            <form method="POST" action="{{ route('users.password.reset', $created) }}" class="ac-resend-form" data-confirm
                                  data-confirm-title="Resend sign-in details?"
                                  data-confirm-body="{{ $created->name }}'s current password stops working immediately, and a new one is emailed to them."
                                  data-confirm-name="{{ $created->name }}"
                                  data-confirm-note="They must set their own password at next sign-in."
                                  data-confirm-ok="Resend sign-in details"
                                  data-confirm-cancel="Cancel">
                                @csrf
                                <button type="submit" class="ac-resend">Resend sign-in details</button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="ac-actions ac-animate" style="--ac-step:5">
                    <x-back-button href="{{ route(dashboard_route_for(auth()->user())) }}" class="ac-btn ac-primary">Back to dashboard</x-back-button>
                    <a href="{{ route('users.create') }}" class="ac-btn ac-secondary">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        Create another account
                    </a>
                    <a href="{{ route('users.index') }}" class="ac-btn ac-text-action">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 7a3 3 0 1 1 6 0m-6 7a5 5 0 0 1 10 0v2H6v-2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Manage accounts
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const heading = document.getElementById('account-created-heading');
            if (heading) window.requestAnimationFrame(() => heading.focus({ preventScroll: true }));
        });
    </script>
@endsection
