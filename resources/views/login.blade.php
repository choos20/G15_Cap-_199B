@extends('layouts.app')

@section('title', 'ProjectLink | Login')

@section('content')
    <style>
        .password-field { position: relative; }
        .input-with-icon { position: relative; }
        .input-with-icon .field-icon {
            position: absolute;
            z-index: 1;
            top: 50%;
            left: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #2f8d5d;
            pointer-events: none;
            transform: translateY(-50%);
        }
        .input-with-icon .field-icon svg { width: 19px; height: 19px; }
        .input-with-icon input { padding-left: 44px; }
        .password-field input {
            padding-right: 50px;
            appearance: none;
            -webkit-appearance: none;
            -ms-appearance: none;
        }
        .password-field input::-ms-reveal,
        .password-field input::-ms-clear,
        .password-field input::-webkit-credentials-auto-fill-button {
            display: none !important;
            visibility: hidden !important;
            width: 0 !important;
            height: 0 !important;
        }
        .password-toggle {
            position: absolute;
            z-index: 2;
            top: 50%;
            right: 8px;
            width: 34px;
            height: 34px;
            min-height: 34px;
            margin: 0;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #315d47;
            background: transparent;
            border: 0;
            border-radius: 9px;
            box-shadow: none;
            font-size: inherit;
            transform: translateY(-50%);
        }
        .password-toggle[hidden] { display: none; }
        .password-toggle:hover { background: rgba(44, 165, 111, .12); color: #146c43; box-shadow: none; transform: translateY(-50%); }
        .password-toggle:focus-visible { outline: 2px solid #8be4a2; outline-offset: 2px; }
        .password-toggle svg { width: 19px; height: 19px; }
        .input-with-icon.has-error input {
            border: 2px solid #ff4354;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(255, 67, 84, .18), 0 7px 18px rgba(115, 19, 35, .12);
            padding-left: 60px;
        }
        .input-with-icon.has-error .field-icon {
            left: 8px;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #ffe1e5;
            color: #d92d3d;
        }
        .field-error {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-top: 9px;
            padding: 11px 13px;
            border: 1px solid #ffb8bd;
            border-radius: 10px;
            background: #ffe8ea;
            color: #b42318;
            font-size: .84rem;
            font-weight: 700;
            line-height: 1.35;
            box-shadow: 0 5px 14px rgba(126, 23, 39, .08);
        }
        .field-error::before {
            display: inline-flex;
            width: 22px;
            height: 22px;
            align-items: center;
            justify-content: center;
            flex: 0 0 22px;
            border: 2px solid currentColor;
            border-radius: 50%;
            content: '!';
            font-size: .78rem;
            font-weight: 800;
        }
        .login-captcha {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 18px 0 2px;
        }
        .login-captcha .cf-turnstile {
            display: flex;
            width: 100%;
            min-height: 65px;
            align-items: center;
            justify-content: center;
        }
        .login-captcha .cf-turnstile > div,
        .login-captcha .cf-turnstile iframe {
            max-width: 100%;
        }
        .brand-logo-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 88px;
            height: 88px;
            min-height: 0;
            margin: 0 0 8px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: transparent;
            box-shadow: none;
            cursor: pointer;
            perspective: 700px;
            transition: transform .2s ease, filter .2s ease;
        }
        .brand-logo-button img { width: 88px; height: 88px; margin: 0; transform-style: preserve-3d; }
        .brand-logo-button:hover { transform: scale(1.07); filter: drop-shadow(0 0 16px rgba(94, 255, 137, .5)); }
        .brand-logo-button:focus-visible { outline: 3px solid rgba(206, 255, 219, .82); outline-offset: 5px; }
        .brand-logo-button.is-rotating img { animation: projectlink-logo-turn 1.2s cubic-bezier(.32, .72, .34, 1) both; }
        @keyframes projectlink-logo-turn {
            0% { transform: rotateY(0deg) scale(1); }
            45% { transform: rotateY(180deg) scale(1.04); }
            100% { transform: rotateY(360deg) scale(1); }
        }
        .forgot-password {
            display: flex;
            justify-content: flex-end;
            margin-top: 0;
            font-size: .84rem;
        }
        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: 10px;
        }
        .remember-device {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            color: #52665d;
            font-size: .84rem;
            font-weight: 500;
            cursor: pointer;
        }
        .remember-device input[type="checkbox"] {
            width: 18px;
            min-width: 18px;
            height: 18px;
            min-height: 18px;
            margin: 0;
            padding: 0;
            appearance: none;
            border: 1px solid #9ab9aa;
            border-radius: 5px;
            background: #ffffff;
            box-shadow: none;
            cursor: pointer;
            transform: none;
        }
        .remember-device input[type="checkbox"]:checked {
            position: relative;
            border-color: #0f7650;
            background: #0f7650;
        }
        .remember-device input[type="checkbox"]:checked::after {
            position: absolute;
            top: 1px;
            left: 5px;
            width: 5px;
            height: 9px;
            border: solid #ffffff;
            border-width: 0 2px 2px 0;
            content: '';
            transform: rotate(45deg);
        }
        .remember-device input[type="checkbox"]:focus-visible {
            outline: 3px solid rgba(47, 191, 113, .28);
            outline-offset: 2px;
        }
        .forgot-password a {
            color: #0f7650;
            font-weight: 700;
            text-decoration: none;
            text-underline-offset: 3px;
        }
        .forgot-password a:hover { color: #0b5137; text-decoration: underline; }
        .app-download-link {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-width: 0;
            min-height: 72px;
            margin-top: 14px;
            padding: 10px;
            border: 1px solid #b9dec8;
            border-radius: 14px;
            background: #edf9f1;
            color: #123b2b !important;
            font-weight: 700 !important;
            text-decoration: none !important;
            text-align: left;
            transition: border-color .16s ease, transform .16s ease, box-shadow .16s ease;
        }
        .app-download-link:hover { border-color: #087c5b; background: #e8f8ee; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(8,124,91,.14); }
        .app-download-link:focus-visible { outline: 3px solid #087c5b; outline-offset: 3px; }
        .app-download-icon { display: grid; place-items: center; flex: 0 0 42px; width: 42px; height: 42px; border-radius: 10px; background: #3ddc84; color: #064b2e; }
        .app-download-icon svg { width: 25px; height: 25px; }
        .app-download-copy { flex: 1 1 auto; min-width: 0; }
        .app-download-copy strong, .app-download-copy span { display: block; overflow-wrap: anywhere; }
        .app-download-copy strong { font-size: .95rem; line-height: 1.3; }
        .app-download-copy span { margin-top: 3px; color: #34584a; font-size: .875rem; font-weight: 400; line-height: 1.35; }
        .app-download-arrow { flex: 0 0 20px; width: 20px; height: 20px; color: #087c5b; }
        .login-submit {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 52px;
            margin-top: 22px;
            transition: filter .16s ease, transform .16s ease, box-shadow .16s ease;
        }
        .login-submit:hover:not(:disabled) {
            filter: brightness(1.07);
            box-shadow: 0 15px 30px rgba(0, 145, 77, .38), inset 0 1px 0 rgba(255, 255, 255, .3);
        }
        .login-submit:active:not(:disabled) {
            transform: translateY(1px) scale(.97);
        }
        .login-submit__label,
        .login-submit__icon {
            position: relative;
            z-index: 1;
        }
        .login-submit__label { min-width: 72px; }
        .login-submit__icon {
            display: inline-flex;
            width: 18px;
            height: 18px;
            align-items: center;
            justify-content: center;
        }
        .login-submit__arrow,
        .login-submit__spinner,
        .login-submit__check { display: inline-flex; align-items: center; justify-content: center; }
        .login-submit__arrow { flex: 0 0 auto; }
        .login-submit:not(.is-loading):not(.is-done):hover .login-submit__arrow {
            animation: login-arrow-nudge .62s ease-in-out;
        }
        .login-submit__spinner {
            display: none;
            width: 15px;
            height: 15px;
            border: 2px solid rgba(255, 255, 255, .42);
            border-top-color: #fff;
            border-radius: 50%;
            animation: login-spinner .72s linear infinite;
        }
        .login-submit__check {
            display: none;
            width: 18px;
            height: 18px;
            animation: login-check-pop .36s cubic-bezier(.22, 1.4, .36, 1) both;
        }
        .login-submit__check svg { width: 18px; height: 18px; }
        .login-submit.is-loading { cursor: wait; }
        .login-submit.is-loading .login-submit__arrow,
        .login-submit.is-done .login-submit__arrow { display: none; }
        .login-submit.is-loading .login-submit__spinner { display: inline-flex; }
        .login-submit.is-done .login-submit__check { display: inline-flex; }
        @keyframes login-arrow-nudge {
            0%, 100% { transform: translateX(0); }
            45% { transform: translateX(6px); }
            72% { transform: translateX(3px); }
        }
        @keyframes login-spinner { to { transform: rotate(360deg); } }
        @keyframes login-check-pop {
            0% { opacity: 0; transform: scale(.35); }
            70% { opacity: 1; transform: scale(1.16); }
            100% { opacity: 1; transform: scale(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            .login-submit { transition: none; }
            .login-submit:not(.is-loading):not(.is-done):hover .login-submit__arrow,
            .login-submit__spinner,
            .login-submit__check { animation: none; }
        }
        @media (max-width: 480px) {
            .login-options { align-items: flex-start; flex-wrap: wrap; }
            .forgot-password { margin-left: auto; }
        }
    </style>

    <div class="page-card">
        <div class="brand">
            <button type="button" class="brand-logo-button" id="brand-logo-trigger" aria-label="Animate ProjectLink logo" title="Animate logo">
                <img src="{{ asset('images/Logo_nobg.png') }}" alt="ProjectLink Logo">
            </button>
            <div class="brand-name">ProjectLink</div>
            <div class="brand-sub">Community Extension Project Monitoring &amp; <br>
            Volunteer Management System</div>
        </div>

        <div class="section-title">Sign in to your account</div>
        <div class="section-subtitle">Use your registered email and password to continue.</div>

        @if(session('inactive_logout'))
            <div class="alert-success">Your session ended due to inactivity. Please sign in again to continue.</div>
        @endif

        @if (session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->has('login'))
            <div class="alert-error">{{ $errors->first('login') }}</div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="login-form" novalidate>
            @csrf

            <label for="user">Username or Email</label>
            <div class="input-with-icon {{ $errors->has('user') ? 'has-error' : '' }}">
                <span class="field-icon" aria-hidden="true"><x-ui-icon name="user" :size="19" /></span>
                <input
                    type="text"
                    id="user"
                    name="user"
                    value="{{ old('user') }}"
                    placeholder="Enter your username or email"
                    class="{{ $errors->has('user') ? 'is-invalid' : '' }}"
                    aria-invalid="{{ $errors->has('user') ? 'true' : 'false' }}"
                    @if($errors->has('user')) aria-describedby="user-error" @endif
                    required
                    autofocus
                >
            </div>
            @error('user')
                <div class="field-error" id="user-error">{{ $message }}</div>
            @enderror

            <label for="password">Password</label>
            <div class="password-field input-with-icon {{ $errors->has('password') ? 'has-error' : '' }}">
                <span class="field-icon" aria-hidden="true"><x-ui-icon name="lock" :size="19" /></span>
                <input
                    type="password"
                    id="password"
                    name="password"
                    maxlength="{{ \App\Support\PasswordPolicy::MAX_LENGTH }}"
                    placeholder="Enter your password"
                    class="{{ $errors->has('password') ? 'is-invalid' : '' }}"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @if($errors->has('password')) aria-describedby="password-error" @endif
                    required
                >
                <button type="button" class="password-toggle" id="password-toggle" aria-label="Show password" aria-pressed="false" hidden>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <div class="field-error" id="password-error">{{ $message }}</div>
            @enderror

            <div class="login-options">
                <label class="remember-device" for="remember">
                    <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                    <span>Remember this device</span>
                </label>
                <div class="forgot-password">
                    <a href="{{ route('password.request') }}">Forgot Password?</a>
                </div>
            </div>

            @if(session('captcha_required'))
                @if(config('services.turnstile.site_key'))
                    <div class="login-captcha" aria-label="Security verification">
                        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-action="login" data-size="flexible" data-theme="light" data-appearance="always"></div>
                    </div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                @else
                    <div class="alert-error">The security check is temporarily unavailable. Please contact an administrator.</div>
                @endif
            @endif

            <button type="submit" class="login-submit auth-flow-submit auth-flow-submit--login" id="login-submit" aria-label="Sign in" data-auth-flow="login">
                <span class="auth-flow-submit__states">
                    <span class="auth-flow-submit__state auth-flow-submit__state--idle">
                        <span class="auth-flow-submit__label">Sign in</span>
                        <span class="auth-flow-submit__icon auth-flow-submit__arrow" aria-hidden="true"><x-ui-icon name="arrow-right" :size="18" /></span>
                    </span>
                    <span class="auth-flow-submit__state auth-flow-submit__state--loading" aria-live="polite">
                        <span class="auth-flow-submit__label">Signing in</span>
                        <span class="auth-flow-submit__icon" aria-hidden="true"><span class="auth-flow-submit__spinner"></span></span>
                    </span>
                    <span class="auth-flow-submit__state auth-flow-submit__state--success" aria-live="polite">
                        <span class="auth-flow-submit__success-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <circle class="auth-flow-submit__success-ring" cx="12" cy="12" r="9" />
                                <path class="auth-flow-submit__success-check" d="m7.5 12.3 3 3 6-6" />
                            </svg>
                            <span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span>
                        </span>
                        <span class="auth-flow-submit__label auth-flow-submit__success-label">Welcome back</span>
                    </span>
                </span>
            </button>
        </form>

        <div class="links">
            <p>Need an account? Contact the CELP Office.</p>
            <a class="app-download-link" href="{{ asset('downloads/projectlink.apk') }}" download="ProjectLink.apk">
                <span class="app-download-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="m6.4 3.2-1-1.7.7-.4 1.1 1.9a10 10 0 0 1 9.6 0l1.1-1.9.7.4-1 1.7A7.6 7.6 0 0 1 21 9H3a7.6 7.6 0 0 1 3.4-5.8ZM8 6.4a.7.7 0 1 0 0-1.4.7.7 0 0 0 0 1.4Zm8 0a.7.7 0 1 0 0-1.4.7.7 0 0 0 0 1.4ZM3 10h18v6a2 2 0 0 1-2 2h-1v3a1 1 0 1 1-2 0v-3H8v3a1 1 0 1 1-2 0v-3H5a2 2 0 0 1-2-2v-6Z"/></svg></span>
                <span class="app-download-copy"><strong>Download ProjectLink for Android</strong><span>Monitor projects and volunteers on the go.</span></span>
                <svg class="app-download-arrow" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 19h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </div>
    </div>

    <script>
        (() => {
            const logoButton = document.getElementById('brand-logo-trigger');
            const logo = logoButton?.querySelector('img');
            if (!logoButton || !logo) return;

            logoButton.addEventListener('click', () => {
                logoButton.classList.remove('is-rotating');
                void logo.offsetWidth;
                logoButton.classList.add('is-rotating');
                window.setTimeout(() => logoButton.classList.remove('is-rotating'), 1200);
            });

            logo.addEventListener('animationend', () => logoButton.classList.remove('is-rotating'));
        })();

        (() => {
            const password = document.getElementById('password');
            const toggle = document.getElementById('password-toggle');
            if (!password || !toggle) return;

            const updateIcon = () => {
                const isVisible = password.type === 'text';
                toggle.innerHTML = isVisible
                    ? '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/><path d="m3 3 18 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>'
                    : '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>';
            };

            const updateToggle = () => {
                if (password.value.length === 0) {
                    password.type = 'password';
                    toggle.setAttribute('aria-label', 'Show password');
                    toggle.setAttribute('aria-pressed', 'false');
                    toggle.hidden = true;
                } else {
                    toggle.hidden = false;
                }
                updateIcon();
            };

            password.addEventListener('input', updateToggle);
            toggle.addEventListener('mousedown', (event) => event.preventDefault());
            toggle.addEventListener('click', () => {
                const isVisible = password.type === 'text';
                password.type = isVisible ? 'password' : 'text';
                toggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
                toggle.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
                updateIcon();
            });
            updateToggle();
        })();

        (() => {
            const form = document.querySelector('.login-form');
            const button = document.getElementById('login-submit');
            const loginPath = @json(parse_url(route('login'), PHP_URL_PATH));

            if (!form || !button) return;

            let inFlight = false;

            const resetButton = () => {
                inFlight = false;
                button.disabled = false;
                button.classList.remove('is-loading', 'is-success');
                button.removeAttribute('aria-busy');
                button.setAttribute('aria-label', 'Sign in');
            };

            const showNetworkError = () => {
                resetButton();
                const existing = form.querySelector('.login-submit-error');
                if (existing) existing.remove();
                const message = document.createElement('div');
                message.className = 'alert-error login-submit-error';
                message.setAttribute('role', 'alert');
                message.textContent = 'Unable to sign in right now. Check your connection and try again.';
                form.insertBefore(message, button);
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (inFlight) return;

                inFlight = true;
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                button.setAttribute('aria-label', 'Signing in');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const destination = new URL(response.url, window.location.href);

                    if (response.ok && destination.pathname !== loginPath) {
                        button.classList.remove('is-loading');
                        button.classList.add('is-success');
                        button.setAttribute('aria-label', 'Welcome back');
                        window.setTimeout(() => window.location.assign(response.url), 820);
                        return;
                    }

                    const errorPage = await response.text();
                    document.open();
                    document.write(errorPage);
                    document.close();
                } catch (error) {
                    showNetworkError();
                }
            });
        })();
    </script>

@endsection
