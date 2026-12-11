@extends('layouts.app')

@section('title', 'Reset Password')

@push('styles')
    <style>
        .reset-password-card {
            padding: 28px 40px 26px;
        }

        .reset-password-card .section-title {
            margin-top: 20px;
            font-size: 1.75rem;
            line-height: 1.15;
            letter-spacing: -.035em;
        }

        .reset-password-card .section-subtitle {
            margin-top: 8px;
            color: #475569;
            font-size: 1rem;
        }

        .reset-password-form label {
            margin-top: 19px;
            color: #1e293b;
            font-size: .94rem;
            font-weight: 750;
        }

        .reset-password-field {
            position: relative;
        }

        .reset-password-field input {
            padding-right: 54px;
        }

        .reset-password-toggle {
            position: absolute;
            top: 50%;
            right: 8px;
            display: inline-flex;
            width: 38px;
            height: 38px;
            min-height: 38px;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 0;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: #496356;
            box-shadow: none;
            transform: translateY(-50%);
        }

        .reset-password-toggle:hover {
            background: #edf8f1;
            color: #087c5b;
            box-shadow: none;
            transform: translateY(-50%);
        }

        .reset-password-toggle:focus-visible {
            outline: 3px solid rgba(47, 191, 113, .28);
            outline-offset: 2px;
        }

        .reset-password-toggle svg {
            width: 20px;
            height: 20px;
        }

        .reset-password-toggle [hidden] {
            display: none;
        }

        .reset-password-match {
            min-height: 22px;
            margin-top: 7px;
            color: #64748b;
            font-size: .82rem;
            font-weight: 650;
        }

        .reset-password-match[data-state="match"] { color: #087c5b; }
        .reset-password-match[data-state="mismatch"] { color: #b42318; }

        .reset-password-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
        }

        .reset-password-submit__label,
        .reset-password-submit__icon {
            position: relative;
            z-index: 1;
        }

        .reset-password-submit__label { min-width: 112px; }
        .reset-password-submit__icon { display: inline-flex; width: 18px; height: 18px; align-items: center; justify-content: center; }
        .reset-password-submit__spinner,
        .reset-password-submit__check { display: inline-flex; align-items: center; justify-content: center; }
        .reset-password-submit__spinner {
            display: none;
            width: 15px;
            height: 15px;
            border: 2px solid rgba(255, 255, 255, .42);
            border-top-color: #fff;
            border-radius: 50%;
            animation: reset-password-spinner .72s linear infinite;
        }

        .reset-password-submit__check {
            display: none;
            width: 18px;
            height: 18px;
            animation: reset-password-check .36s cubic-bezier(.22, 1.4, .36, 1) both;
        }

        .reset-password-submit__check svg { width: 18px; height: 18px; }
        .reset-password-submit.is-loading { cursor: wait; }
        .reset-password-submit.is-loading .reset-password-submit__spinner { display: inline-flex; }
        .reset-password-submit.is-done .reset-password-submit__check { display: inline-flex; }

        @keyframes reset-password-spinner { to { transform: rotate(360deg); } }
        @keyframes reset-password-check {
            0% { opacity: 0; transform: scale(.35); }
            70% { opacity: 1; transform: scale(1.16); }
            100% { opacity: 1; transform: scale(1); }
        }

        .reset-password-submit-error {
            margin-top: 16px;
            margin-bottom: -8px;
        }

        @media (prefers-reduced-motion: reduce) {
            .reset-password-submit__spinner,
            .reset-password-submit__check { animation: none; }
        }

        @media (max-width: 480px) {
            .reset-password-card {
                padding: 24px 22px 22px;
            }

            .reset-password-card .section-title { font-size: 1.65rem; }
        }
    </style>
@endpush

@section('content')
    <div class="page-card reset-password-card">
        <x-back-button href="{{ route('login') }}">Back to Login</x-back-button>
        <div class="section-title">Reset Password</div>
        <div class="section-subtitle">Create a new password that keeps your account secure.</div>

        @if(session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error">
                <ul style="margin:0; padding-left:18px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.reset.submit') }}" class="reset-password-form" data-confirm-skip>
            @csrf

            <label for="password">New Password</label>
            <div class="reset-password-field">
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="{{ \App\Support\PasswordPolicy::MIN_LENGTH }}"
                    maxlength="{{ \App\Support\PasswordPolicy::MAX_LENGTH }}"
                    autocomplete="new-password"
                    data-password-policy-input
                    required
                >
                <button type="button" class="reset-password-toggle" data-password-toggle="password" aria-label="Show new password" aria-pressed="false">
                    <span data-eye-open>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>
                    </span>
                    <span data-eye-closed hidden>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 3l18 18M10.6 6.3A10 10 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.7M6.2 6.8C3.8 8.2 2.5 12 2.5 12s3.5 6 9.5 6a9.7 9.7 0 0 0 3.3-.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </button>
            </div>
            <x-password-policy />

            <label for="password_confirmation">Confirm Password</label>
            <div class="reset-password-field">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    minlength="{{ \App\Support\PasswordPolicy::MIN_LENGTH }}"
                    maxlength="{{ \App\Support\PasswordPolicy::MAX_LENGTH }}"
                    autocomplete="new-password"
                    data-password-confirmation
                    required
                >
                <button type="button" class="reset-password-toggle" data-password-toggle="password_confirmation" aria-label="Show password confirmation" aria-pressed="false">
                    <span data-eye-open>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>
                    </span>
                    <span data-eye-closed hidden>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 3l18 18M10.6 6.3A10 10 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-3.1 3.7M6.2 6.8C3.8 8.2 2.5 12 2.5 12s3.5 6 9.5 6a9.7 9.7 0 0 0 3.3-.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </button>
            </div>
            <div class="reset-password-match" data-password-match aria-live="polite">Passwords don't match yet</div>

            <button type="submit" class="reset-password-submit" id="reset-password-submit" disabled>
                <span class="reset-password-submit__label" aria-live="polite">Reset Password</span>
                <span class="reset-password-submit__icon" aria-hidden="true">
                    <span class="reset-password-submit__spinner"></span>
                    <span class="reset-password-submit__check">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </span>
            </button>

        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('.reset-password-form');
            const password = form?.querySelector('[data-password-policy-input]');
            const confirmation = form?.querySelector('[data-password-confirmation]');
            const match = form?.querySelector('[data-password-match]');
            const submit = form?.querySelector('#reset-password-submit');
            const label = submit?.querySelector('.reset-password-submit__label');
            const loginPath = @json(parse_url(route('login'), PHP_URL_PATH));

            if (!form || !password || !confirmation || !match || !submit || !label) return;

            let inFlight = false;

            form.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
                const target = document.getElementById(toggle.dataset.passwordToggle);
                const open = toggle.querySelector('[data-eye-open]');
                const closed = toggle.querySelector('[data-eye-closed]');
                if (!target || !open || !closed) return;

                toggle.addEventListener('click', () => {
                    const visible = target.type === 'text';
                    target.type = visible ? 'password' : 'text';
                    toggle.setAttribute('aria-pressed', visible ? 'false' : 'true');
                    toggle.setAttribute('aria-label', visible ? `Show ${target.id === 'password' ? 'new password' : 'password confirmation'}` : `Hide ${target.id === 'password' ? 'new password' : 'password confirmation'}`);
                    open.hidden = !visible;
                    closed.hidden = visible;
                    target.focus({ preventScroll: true });
                });
            });

            const update = () => {
                const hasValue = confirmation.value !== '';
                const matches = hasValue && confirmation.value === password.value;
                const ready = password.checkValidity() && confirmation.checkValidity() && matches;

                submit.disabled = !ready || inFlight;
                match.dataset.state = hasValue ? (matches ? 'match' : 'mismatch') : 'mismatch';
                match.textContent = matches ? 'Passwords match' : "Passwords don't match yet";
            };

            password.addEventListener('input', update);
            confirmation.addEventListener('input', update);
            password.addEventListener('change', update);
            confirmation.addEventListener('change', update);
            update();

            const resetSubmit = () => {
                inFlight = false;
                submit.disabled = false;
                submit.classList.remove('is-loading', 'is-done');
                submit.removeAttribute('aria-busy');
                submit.setAttribute('aria-label', 'Reset Password');
                label.textContent = 'Reset Password';
                update();
            };

            const showNetworkError = () => {
                resetSubmit();
                const existing = form.querySelector('.reset-password-submit-error');
                if (existing) existing.remove();
                const message = document.createElement('div');
                message.className = 'alert-error reset-password-submit-error';
                message.setAttribute('role', 'alert');
                message.textContent = 'Unable to reset your password right now. Check your connection and try again.';
                form.insertBefore(message, submit);
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (inFlight || submit.disabled) return;

                inFlight = true;
                submit.disabled = true;
                submit.classList.add('is-loading');
                submit.setAttribute('aria-busy', 'true');
                submit.setAttribute('aria-label', 'Resetting password');
                label.textContent = 'Resetting…';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const destination = new URL(response.url, window.location.href);

                    if (response.ok && response.redirected && destination.pathname === loginPath) {
                        const successPage = await response.text();
                        submit.classList.remove('is-loading');
                        submit.classList.add('is-done');
                        submit.setAttribute('aria-label', 'Password updated');
                        label.textContent = 'Password updated';
                        window.setTimeout(() => {
                            window.history.replaceState({}, '', response.url);
                            document.open();
                            document.write(successPage);
                            document.close();
                        }, 700);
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
@endpush
