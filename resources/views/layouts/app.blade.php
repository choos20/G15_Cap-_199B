<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', config('app.name', 'ProjectLink'))</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo_nobg.png') }}">
    @include('partials.typography')
    <link rel="stylesheet" href="@versionedAsset('css/password-policy.css')">
    <link rel="stylesheet" href="@versionedAsset('css/auth-flow-buttons.css')">

    <style>
        :root {
            --bg-start: #8de9bd;
            --bg-mid: #f5f5f5;
            --bg-end: #27a96b;
            --panel: #ffffff;
            --panel-strong: #f4faf6;
            --border-panel: #d8e9df;
            --text-light: #102b23;
            --text-muted: #52665d;
            --text-dark: #10331e;
            --button-start: #2ca56f;
            --button-end: #17824f;
            --error: #dc2626;
            --error-bg: #fef2f2;
            --radius: 24px;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            min-height: 100%;
        }

        body {
            position: relative;
            isolation: isolate;
            overflow-x: hidden;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: var(--font-sans);
            background: #073b25 url('{{ asset('images/projectlink-campus-bg.png') }}') center / cover no-repeat fixed;
            color: var(--text-dark);
            font-size: 17px;
            line-height: 1.55;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 0 24px;
        }

        body::before {
            position: fixed;
            inset: 0;
            z-index: -2;
            background:
                linear-gradient(120deg, rgba(2, 42, 25, 0.58) 0%, rgba(5, 93, 53, 0.42) 46%, rgba(19, 145, 83, 0.28) 100%),
                radial-gradient(circle at 15% 12%, rgba(166, 255, 190, 0.24), transparent 32%),
                radial-gradient(circle at 90% 92%, rgba(17, 255, 148, 0.22), transparent 28%);
            content: '';
            pointer-events: none;
        }

        body::after {
            position: fixed;
            inset: 0;
            z-index: -1;
            background: linear-gradient(180deg, rgba(3, 42, 26, 0.08), rgba(2, 32, 20, 0.22));
            content: '';
            pointer-events: none;
        }

        .page-wrapper {
            width: 100%;
            max-width: 520px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            padding: 32px 0;
        }

        .page-card {
            position: relative;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid rgba(15, 81, 50, 0.14);
            border-radius: 24px;
            box-shadow: 0 24px 66px rgba(2, 27, 16, 0.24), 0 2px 0 rgba(255, 255, 255, 0.8) inset;
            width: 100%;
            padding: 34px 40px 28px;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .page-card::before {
            position: absolute;
            top: -90px;
            right: -80px;
            width: 220px;
            height: 220px;
            border: 1px solid rgba(15, 81, 50, 0.08);
            border-radius: 50%;
            box-shadow: 0 0 0 32px rgba(15, 81, 50, 0.025), 0 0 0 64px rgba(15, 81, 50, 0.018);
            content: '';
            pointer-events: none;
        }

        .page-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 30px 78px rgba(2, 27, 16, 0.3), 0 2px 0 rgba(255, 255, 255, 0.8) inset;
        }

        .brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 20px;
        }

        .brand img {
            width: 88px;
            height: 88px;
            object-fit: contain;
            margin-bottom: 8px;
            filter: drop-shadow(0 8px 14px rgba(7, 31, 17, 0.2));
        }

        .brand-name {
            position: relative;
            z-index: 1;
            font-family: var(--font-sans);
            font-size: 1.9rem;
            font-weight: 700;
            letter-spacing: -0.04em;
            color: #0f5132;
            text-shadow: none;
        }

        .brand-sub {
            font-size: 0.9rem;
            color: #263c33;
            font-weight: 500;
            margin-top: 5px;
            line-height: 1.5;
        }

        .section-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: #102b23;
            margin: 0 0 5px;
            letter-spacing: -0.025em;
        }

        .section-subtitle {
            font-size: 0.95rem;
            color: #52665d;
            margin: 0 0 20px;
        }

        label {
            display: block;
            text-align: left;
            font-size: 0.82rem;
            font-weight: 650;
            margin: 15px 0 6px;
            color: #183b31;
        }

        input,
        button {
            font-family: var(--font-sans);
        }

        input {
            width: 100%;
            min-height: 52px;
            padding: 12px 15px;
            background: #ffffff;
            border: 1px solid #cbd5d1;
            border-radius: 14px;
            color: var(--text-dark);
            font-size: 0.95rem;
            box-shadow: 0 5px 16px rgba(3, 42, 24, 0.06);
            transition: border-color 0.16s ease, box-shadow 0.16s ease, background 0.16s ease, transform 0.16s ease;
        }

        input:focus {
            outline: none;
            border-color: #0b7656;
            box-shadow: 0 0 0 4px rgba(47, 191, 113, 0.16), 0 10px 22px rgba(3, 42, 24, 0.1);
            background: #ffffff;
            transform: translateY(-1px);
        }

        input.is-invalid {
            border-color: var(--error);
        }

        .field-error {
            font-size: 0.72rem;
            color: var(--error);
            margin-top: 5px;
        }

        button {
            width: 100%;
            min-height: 54px;
            margin-top: 25px;
            padding: 14px 16px;
            background: linear-gradient(135deg, #35d27e 0%, #08a65f 52%, #087e4e 100%);
            border: none;
            border-radius: 14px;
            font-size: 1rem;
            font-weight: 700;
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(0, 145, 77, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.24);
            transition: filter 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;
        }

        button:hover {
            filter: brightness(1.05);
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(0, 145, 77, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.28);
        }

        .alert-error {
            margin-bottom: 18px;
            background: var(--error-bg);
            border: 1px solid #fca5a5;
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.78rem;
            color: var(--error);
        }

        .alert-success {
            margin-bottom: 18px;
            background: rgba(214, 255, 227, 0.85);
            border: 1px solid #8be4a2;
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.78rem;
            color: #166a3f;
        }

        .otp-timer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 12px;
            padding: 10px 14px;
            background: #f4faf6;
            border: 1px solid var(--border-panel);
            border-radius: 10px;
            font-size: 0.8rem;
            color: #52665d;
        }

        .otp-timer strong {
            font-size: 1rem;
            font-variant-numeric: tabular-nums;
            color: #0f5132;
        }

        .otp-timer.is-expired {
            background: var(--error-bg);
            border-color: #fca5a5;
            color: var(--error);
        }

        .otp-timer.is-expired strong {
            color: var(--error);
        }

        button[disabled] {
            opacity: 0.55;
            cursor: not-allowed;
        }

        button[disabled]:hover {
            filter: none;
            transform: none;
        }

        .links {
            margin-top: 22px;
            text-align: center;
            font-size: 0.8rem;
            color: #52665d;
        }

        .links a {
            color: #0f7650;
            text-decoration: none;
            font-weight: 500;
        }

        .links a:hover {
            text-decoration: underline;
        }

        .links p {
            margin: 6px 0;
        }

        @media (max-width: 480px) {
            body {
                padding: 16px;
                background-attachment: scroll;
            }

            .page-card {
                border-radius: 22px;
                padding: 34px 23px 28px;
            }

            .brand img { width: 76px; height: 76px; }
            .brand-name { font-size: 1.78rem; }

            input {
                font-size: 1rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style>

    @stack('styles')
</head>
<body>
    <div class="page-wrapper">
        @yield('content')
    </div>

    <script src="@versionedAsset('js/password-policy.js')"></script>
    @include('partials.confirm_modal')
    @stack('scripts')
    @auth @include('partials.session-timeout') @endauth
    @include('partials.app-update')
</body>
</html>
