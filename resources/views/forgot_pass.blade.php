@extends('layouts.app')

@section('title', 'Forgot Password')

@push('styles')
    <style>
        .forgot-password-card {
            padding: 28px 40px 26px;
        }

        .forgot-password-title {
            margin-bottom: 6px;
        }

        .forgot-password-form {
            margin-top: 2px;
        }

        .forgot-password-input-wrap {
            position: relative;
        }

        .forgot-password-input-icon {
            position: absolute;
            top: 50%;
            left: 14px;
            z-index: 1;
            color: #334155;
            pointer-events: none;
            transform: translateY(-50%);
        }

        .forgot-password-input-wrap input {
            padding-left: 46px;
        }

        .forgot-password-submit {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .forgot-password-submit__plane,
        .forgot-password-submit__label {
            position: relative;
            z-index: 1;
        }

        .forgot-password-submit__plane {
            flex: 0 0 auto;
            transform-origin: 42% 58%;
        }

        .forgot-password-submit__label {
            transition: opacity 0.14s ease;
        }

        .forgot-password-submit:not(.is-sending):hover .forgot-password-submit__plane {
            animation: forgot-password-plane-hover 0.8s ease-in-out infinite alternate;
        }

        .forgot-password-submit:active:not(:disabled) {
            transform: translateY(1px) scale(0.97);
        }

        .forgot-password-submit.is-sending .forgot-password-submit__plane {
            animation: forgot-password-plane-flight 1.25s cubic-bezier(0.65, 0, 0.35, 1) both;
        }

        @keyframes forgot-password-plane-hover {
            from { transform: translate(0, 0) rotate(0deg); }
            to { transform: translate(4px, -4px) rotate(7deg); }
        }

        @keyframes forgot-password-plane-flight {
            0% { opacity: 1; transform: translate(0, 0) rotate(0deg); }
            34% { opacity: 1; transform: translate(8px, -6px) rotate(8deg); }
            58% { opacity: 0; transform: translate(112px, -72px) rotate(18deg); }
            60% { opacity: 0; transform: translate(-94px, 62px) rotate(-16deg); }
            84% { opacity: 1; transform: translate(-8px, 5px) rotate(-3deg); }
            100% { opacity: 1; transform: translate(0, 0) rotate(0deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            .forgot-password-submit__label {
                transition: none;
            }

            .forgot-password-submit:not(.is-sending):hover .forgot-password-submit__plane,
            .forgot-password-submit.is-sending .forgot-password-submit__plane {
                animation: none;
            }
        }

        @media (max-width: 480px) {
            .forgot-password-card {
                padding: 24px 22px 22px;
            }

        }
    </style>
@endpush

@section('content')
    <div class="page-card forgot-password-card">
        <x-back-button href="{{ route('login') }}">Back to Login</x-back-button>

        <div class="section-title forgot-password-title">Forgot Password</div>
        <div class="section-subtitle">Enter your account email to receive a one-time OTP.</div>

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

        <form class="forgot-password-form" method="POST" action="{{ route('password.request.submit') }}">
            @csrf

            <label for="email">Email</label>
            <div class="forgot-password-input-wrap">
                <x-ui-icon class="forgot-password-input-icon" name="mail" :size="20" />
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" autocomplete="email" required>
            </div>

            <button class="forgot-password-submit auth-flow-submit auth-flow-submit--otp" type="submit" aria-label="Send OTP" data-auth-flow="otp">
                <span class="auth-flow-submit__states">
                    <span class="auth-flow-submit__state auth-flow-submit__state--idle">
                        <span class="auth-flow-submit__icon auth-flow-submit__plane" aria-hidden="true"><x-ui-icon name="send" :size="21" /></span>
                        <span class="auth-flow-submit__label">Send OTP</span>
                    </span>
                    <span class="auth-flow-submit__state auth-flow-submit__state--loading" aria-live="polite">
                        <span class="auth-flow-submit__label">Sending</span>
                        <span class="auth-flow-submit__dots" aria-hidden="true"><span></span><span></span><span></span></span>
                    </span>
                    <span class="auth-flow-submit__state auth-flow-submit__state--success" aria-live="polite">
                        <span class="auth-flow-submit__success-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <circle class="auth-flow-submit__success-ring" cx="12" cy="12" r="9" />
                                <path class="auth-flow-submit__success-check" d="m7.5 12.3 3 3 6-6" />
                            </svg>
                            <span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span><span class="auth-flow-submit__burst"></span>
                        </span>
                        <span class="auth-flow-submit__label auth-flow-submit__success-label">OTP sent</span>
                    </span>
                </span>
            </button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('.forgot-password-form');
            const button = form?.querySelector('.forgot-password-submit');
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const requestPath = @json(parse_url(route('password.request'), PHP_URL_PATH));
            let inFlight = false;

            if (!form || !button) return;

            const resetButton = () => {
                inFlight = false;
                button.disabled = false;
                button.classList.remove('is-flight', 'is-loading', 'is-success');
                button.removeAttribute('aria-busy');
                button.setAttribute('aria-label', 'Send OTP');
            };

            const showNetworkError = () => {
                resetButton();
                const existing = form.querySelector('.forgot-password-submit-error');
                if (existing) existing.remove();
                const message = document.createElement('div');
                message.className = 'alert-error forgot-password-submit-error';
                message.setAttribute('role', 'alert');
                message.textContent = 'Unable to send an OTP right now. Check your connection and try again.';
                form.insertBefore(message, button);
            };

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (inFlight) return;

                inFlight = true;
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.setAttribute('aria-label', 'Sending OTP');

                let flightTimer = null;
                let finishFlight;
                const flightFinished = new Promise((resolve) => {
                    finishFlight = resolve;
                    if (reducedMotion) {
                        button.classList.add('is-loading');
                        resolve();
                        return;
                    }

                    button.classList.add('is-flight');
                    flightTimer = window.setTimeout(() => {
                        button.classList.remove('is-flight');
                        button.classList.add('is-loading');
                        resolve();
                    }, 720);
                });

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const destination = new URL(response.url, window.location.href);

                    if (response.ok && destination.pathname !== requestPath) {
                        const successPage = await response.text();
                        await flightFinished;
                        button.classList.remove('is-loading');
                        button.classList.add('is-success');
                        button.setAttribute('aria-label', 'OTP sent');
                        window.setTimeout(() => {
                            window.history.replaceState({}, '', response.url);
                            document.open();
                            document.write(successPage);
                            document.close();
                        }, 820);
                        return;
                    }

                    if (flightTimer) window.clearTimeout(flightTimer);
                    const errorPage = await response.text();
                    document.open();
                    document.write(errorPage);
                    document.close();
                } catch (error) {
                    if (flightTimer) window.clearTimeout(flightTimer);
                    finishFlight?.();
                    showNetworkError();
                }
            });
        });
    </script>
@endpush
