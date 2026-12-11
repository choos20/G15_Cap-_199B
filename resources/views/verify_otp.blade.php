@extends('layouts.app')

@section('title', 'Verify OTP')

@push('styles')
    <style>
        .verify-otp-card { padding: 28px 40px 26px; }
        .verify-otp-card .section-title { margin-top:20px; font-size:1.75rem; line-height:1.15; letter-spacing:-.035em; }
        .verify-otp-card .section-subtitle { margin-top:8px; color:#475569; font-size:1rem; }
        .verify-otp-form label { margin-top:20px; color:#1e293b; font-size:.94rem; font-weight:750; }
        .otp-entry { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:9px; margin-top:7px; }
        .otp-digit { width:100%; min-height:58px; padding:8px 4px; border-radius:12px; color:#123d2b; font-size:1.45rem; font-weight:750; line-height:1; text-align:center; letter-spacing:.04em; }
        .otp-digit:focus { border-color:#0b7656; box-shadow:0 0 0 4px rgba(47,191,113,.17),0 10px 22px rgba(3,42,24,.1); transform:translateY(-1px); }
        .otp-entry.has-error .otp-digit { border-color:#ef6b73; background:#fff8f8; animation:otp-entry-shake .38s ease-in-out; }
        @keyframes otp-entry-shake { 0%,100%{transform:translateX(0)} 25%{transform:translateX(-5px)} 75%{transform:translateX(5px)} }
        .otp-error { margin-top:15px; padding:10px 13px; border:1px solid #f3a4a9; border-radius:10px; background:#fff1f2; color:#b42318; font-size:.86rem; font-weight:650; line-height:1.4; }
        .verify-otp-card .otp-timer { margin-top:16px; padding:13px 15px; border-radius:12px; font-size:.9rem; }
        .verify-otp-card .otp-timer strong { color:#087c5b; font-size:1.2rem; font-variant-numeric:tabular-nums; letter-spacing:.03em; }
        .verify-otp-card .otp-timer.is-warning { border-color:#f2b2a9; background:#fff7f5; color:#b42318; }
        .verify-otp-card .otp-timer.is-warning strong { color:#b42318; }
        .otp-attempts { display:flex; align-items:center; gap:9px; margin-top:12px; color:#475569; font-size:.86rem; font-weight:650; }
        .otp-attempts__dots { display:inline-flex; gap:4px; }
        .otp-attempts__dots span { width:8px; height:8px; border-radius:50%; background:#d5e1da; }
        .otp-attempts__dots span.is-available { background:#0b8d63; }
        .verify-otp-submit { display:inline-flex; align-items:center; justify-content:center; gap:9px; }
        .verify-otp-submit__label,.verify-otp-submit__icon { position:relative; z-index:1; }
        .verify-otp-submit__label { min-width:88px; }
        .verify-otp-submit__icon { display:inline-flex; width:17px; height:17px; align-items:center; justify-content:center; }
        .verify-otp-submit__spinner { display:none; width:14px; height:14px; border:2px solid rgba(255,255,255,.42); border-top-color:#fff; border-radius:50%; animation:verify-otp-spinner .72s linear infinite; }
        .verify-otp-submit.is-loading { cursor:wait; }
        .verify-otp-submit.is-loading .verify-otp-submit__spinner { display:inline-flex; }
        @keyframes verify-otp-spinner { to { transform:rotate(360deg); } }
        .otp-resend { display:inline-flex; min-height:42px; align-items:center; justify-content:center; padding:7px 12px; border-radius:9px; color:#087c5b; font-size:.9rem; font-weight:750; text-decoration:none; transition:background-color .16s ease,color .16s ease,opacity .16s ease; }
        .otp-resend:hover { background:#edf8f1; color:#065f46; }
        .otp-resend[aria-disabled="true"] { opacity:.5; pointer-events:none; }
        @media (prefers-reduced-motion:reduce) { .otp-entry.has-error .otp-digit,.verify-otp-submit__spinner { animation:none; } .otp-resend { transition:none; } }
        @media (max-width:480px) { .verify-otp-card { padding:24px 22px 22px; } .otp-entry { gap:6px; } .otp-digit { min-height:52px; font-size:1.25rem; } }
    </style>
@endpush

@section('content')
    <div class="page-card verify-otp-card">
        <x-back-button href="{{ route('password.request') }}">Back to password reset</x-back-button>
        <div class="section-title">Verify OTP</div>
        <div class="section-subtitle">Enter the 6-digit code sent to your email.</div>

        @if(session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if($errors->has('otp'))
            <div class="otp-error" id="otp-inline-error" role="alert">{{ $errors->first('otp') }}</div>
        @elseif($errors->any())
            <div class="alert-error">
                <ul style="margin:0; padding-left:18px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $oldOtp = preg_replace('/\D+/', '', (string) old('otp'));
            $attemptsRemaining = max(0, min($maxAttempts, (int) $attemptsLeft));
        @endphp

        <form method="POST" action="{{ route('password.verify.submit') }}" class="verify-otp-form">
            @csrf
            <label id="otp-label">OTP Code</label>
            <input type="hidden" id="otp" name="otp" value="{{ $oldOtp }}">
            <div class="otp-entry @if($errors->has('otp')) has-error @endif" id="otp-entry" role="group" aria-labelledby="otp-label" data-attempts-left="{{ $attemptsRemaining }}">
                @for($index = 0; $index < 6; $index++)
                    <input class="otp-digit" type="text" inputmode="numeric" maxlength="1" value="{{ substr($oldOtp, $index, 1) }}" autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}" data-otp-digit data-index="{{ $index }}" aria-label="OTP digit {{ $index + 1 }}">
                @endfor
            </div>

            <div class="otp-timer" id="otp-timer" data-seconds-left="{{ $secondsLeft }}">
                <span id="otp-timer-text">Code expires in</span>
                <strong id="otp-timer-clock">--:--</strong>
            </div>

            <div class="otp-attempts" id="otp-attempts">
                <span class="otp-attempts__dots" aria-hidden="true">
                    @for($index = 0; $index < $maxAttempts; $index++)
                        <span class="{{ $index < $attemptsRemaining ? 'is-available' : '' }}"></span>
                    @endfor
                </span>
                <span>{{ $attemptsRemaining }} of {{ $maxAttempts }} attempts remaining.</span>
            </div>

            <button type="submit" id="otp-submit" class="verify-otp-submit" @disabled(strlen($oldOtp) !== 6 || $attemptsRemaining <= 0)>
                <span class="verify-otp-submit__label">Verify OTP</span>
                <span class="verify-otp-submit__icon" aria-hidden="true"><span class="verify-otp-submit__spinner"></span></span>
            </button>
        </form>

        <div class="links">
            <p><a class="otp-resend" id="otp-resend" href="{{ route('password.request') }}" aria-disabled="{{ $secondsLeft > 0 && $attemptsRemaining > 0 ? 'true' : 'false' }}" @if($secondsLeft > 0 && $attemptsRemaining > 0) tabindex="-1" @endif>Request a new OTP</a></p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var box = document.getElementById('otp-timer');
            var text = document.getElementById('otp-timer-text');
            var clock = document.getElementById('otp-timer-clock');
            var submit = document.getElementById('otp-submit');
            var form = document.querySelector('.verify-otp-form');
            var hidden = document.getElementById('otp');
            var entry = document.getElementById('otp-entry');
            var digits = Array.from(document.querySelectorAll('[data-otp-digit]'));
            var submitLabel = submit ? submit.querySelector('.verify-otp-submit__label') : null;
            var resend = document.getElementById('otp-resend');
            var remaining = parseInt(box.dataset.secondsLeft, 10) || 0;
            var attemptsLeft = parseInt(entry.dataset.attemptsLeft, 10) || 0;

            function syncResend() {
                if (!resend) return;
                var available = remaining <= 0 || attemptsLeft <= 0;
                resend.setAttribute('aria-disabled', available ? 'false' : 'true');
                if (available) resend.removeAttribute('tabindex');
                else resend.setAttribute('tabindex', '-1');
            }

            function expire() {
                box.classList.add('is-expired');
                box.classList.remove('is-warning');
                text.textContent = 'Code expired — request a new OTP.';
                clock.textContent = '00:00';
                submit.disabled = true;
                syncResend();
            }

            function render() {
                if (remaining <= 0) {
                    expire();
                    return;
                }
                var m = Math.floor(remaining / 60);
                var s = remaining % 60;
                clock.textContent = ('0' + m).slice(-2) + ':' + ('0' + s).slice(-2);
                box.classList.toggle('is-warning', remaining <= 30);
                remaining -= 1;
                setTimeout(render, 1000);
            }

            function syncOtp() {
                var value = digits.map(function (digit) { return digit.value; }).join('');
                hidden.value = value;
                if (submit && !submit.classList.contains('is-loading')) submit.disabled = value.length !== 6 || attemptsLeft <= 0;
            }

            digits.forEach(function (digit, index) {
                digit.addEventListener('input', function () {
                    digit.value = digit.value.replace(/\D/g, '').slice(-1);
                    if (digit.value && digits[index + 1]) digits[index + 1].focus();
                    syncOtp();
                    entry.classList.remove('has-error');
                });
                digit.addEventListener('keydown', function (event) {
                    if (event.key === 'Backspace' && !digit.value && digits[index - 1]) {
                        digits[index - 1].value = '';
                        digits[index - 1].focus();
                        syncOtp();
                    } else if (event.key === 'ArrowLeft' && digits[index - 1]) {
                        event.preventDefault();
                        digits[index - 1].focus();
                    } else if (event.key === 'ArrowRight' && digits[index + 1]) {
                        event.preventDefault();
                        digits[index + 1].focus();
                    }
                });
                digit.addEventListener('paste', function (event) {
                    event.preventDefault();
                    var pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                    pasted.split('').forEach(function (value, offset) {
                        if (digits[offset]) digits[offset].value = value;
                    });
                    var focusIndex = Math.min(pasted.length, digits.length - 1);
                    if (digits[focusIndex]) digits[focusIndex].focus();
                    syncOtp();
                });
            });

            resend?.addEventListener('click', function (event) {
                if (resend.getAttribute('aria-disabled') === 'true') event.preventDefault();
            });

            form?.addEventListener('submit', function (event) {
                syncOtp();
                if (hidden.value.length !== 6 || attemptsLeft <= 0) {
                    event.preventDefault();
                    entry.classList.remove('has-error');
                    void entry.offsetWidth;
                    entry.classList.add('has-error');
                    var error = document.getElementById('otp-inline-error');
                    if (!error) {
                        error = document.createElement('div');
                        error.id = 'otp-inline-error';
                        error.className = 'otp-error';
                        error.setAttribute('role', 'alert');
                        entry.insertAdjacentElement('afterend', error);
                    }
                    error.textContent = attemptsLeft <= 0 ? 'No attempts remain. Request a new OTP.' : 'Enter all 6 digits to continue.';
                    return;
                }
                submit.disabled = true;
                submit.classList.add('is-loading');
                if (submitLabel) submitLabel.textContent = 'Verifying…';
            });

            syncResend();
            syncOtp();
            render();
        })();
    </script>
@endpush
