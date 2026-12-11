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

            <button class="forgot-password-submit" type="submit" aria-label="Send OTP">
                <span class="forgot-password-submit__plane" aria-hidden="true">
                    <x-ui-icon name="send" :size="21" />
                </span>
                <span class="forgot-password-submit__label" aria-live="polite">Send OTP</span>
            </button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('.forgot-password-form');
            const button = form?.querySelector('.forgot-password-submit');
            const label = button?.querySelector('.forgot-password-submit__label');
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let submissionQueued = false;

            if (!form || !button || !label) return;

            form.addEventListener('submit', function (event) {
                if (reducedMotion) return;
                if (submissionQueued || button.classList.contains('is-sending')) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                submissionQueued = true;

                button.classList.add('is-sending');
                button.setAttribute('aria-busy', 'true');
                button.disabled = true;

                window.setTimeout(function () {
                    label.textContent = 'OTP sent';
                    button.setAttribute('aria-label', 'OTP sent');
                    button.classList.add('is-sent');
                }, 760);

                window.setTimeout(function () {
                    label.textContent = 'Send OTP';
                    button.setAttribute('aria-label', 'Send OTP');
                    button.removeAttribute('aria-busy');
                    button.classList.remove('is-sent', 'is-sending');
                    button.disabled = false;
                }, 1550);

                window.setTimeout(function () {
                    form.submit();
                }, 1550);
            });
        });
    </script>
@endpush
