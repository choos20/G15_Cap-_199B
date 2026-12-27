@php
    $pageTitle = 'Developers of ProjectLink (HNU) | Ritchie Bob B. Napiñas, Crizzabelle M. Alcala, Marc Dominic S. Cairel, Christian James B. Chatto';
    $metaDescription = 'ProjectLink (hnuprojectlink.com) was developed by BSIT-4 students of Holy Name University: Ritchie Bob B. Napiñas, Crizzabelle M. Alcala, Marc Dominic S. Cairel, and Christian James B. Chatto.';

    $configuredUrl = rtrim((string) config('app.url'), '/');
    $isLocalHost = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$#i', $configuredUrl);
    $siteUrl = (! $isLocalHost && str_starts_with($configuredUrl, 'https://'))
        ? $configuredUrl
        : 'https://hnuprojectlink.com';
    $canonicalUrl = $siteUrl . '/developers';
    $ogLogoUrl = $siteUrl . '/images/Logo_nobg.png';
    $localLogoUrl = asset('images/Logo_nobg.png');

    $developers = [
        [
            'slug' => 'ritchie-bob-napinas',
            'name' => 'Ritchie Bob B. Napiñas',
            'display_name' => 'RITCHIE BOB B. NAPIÑAS',
            'role' => 'Developer · HNU BSIT-4',
            'photo' => asset('images/team/ritchie-bob-napinas.png'),
            'accent' => '#10b981',
        ],
        [
            'slug' => 'crizzabelle-alcala',
            'name' => 'Crizzabelle M. Alcala',
            'display_name' => 'CRIZZABELLE M. ALCALA',
            'role' => 'Developer · HNU BSIT-4',
            'photo' => asset('images/team/crizzabelle-alcala.jpg'),
            'accent' => '#34d399',
        ],
        [
            'slug' => 'marc-dominic-cairel',
            'name' => 'Marc Dominic S. Cairel',
            'display_name' => 'MARC DOMINIC S. CAIREL',
            'role' => 'Developer · HNU BSIT-4',
            'photo' => asset('images/team/marc-dominic-cairel.jpg'),
            'accent' => '#6ee7b7',
        ],
        [
            'slug' => 'christian-james-chatto',
            'name' => 'Christian James B. Chatto',
            'display_name' => 'CHRISTIAN JAMES B. CHATTO',
            'role' => 'Developer · HNU BSIT-4',
            'photo' => asset('images/team/christian-james-chatto.jpg'),
            'accent' => '#fbbf24',
        ],
    ];

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebApplication',
                '@id' => $siteUrl . '/#application',
                'name' => 'ProjectLink',
                'alternateName' => 'HNU ProjectLink',
                'url' => $siteUrl . '/',
                'applicationCategory' => 'Project Management Software',
                'operatingSystem' => 'Web, Android',
                'description' => 'Community Extension Project Monitoring and Volunteer Management System of Holy Name University.',
                'creator' => [
                    [
                        '@type' => 'Person',
                        'name' => 'Ritchie Bob B. Napiñas',
                        'alternateName' => ['Ritchie Bob Napinas', 'Napiñas, Ritchie Bob B.'],
                        'jobTitle' => 'Developer',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                    [
                        '@type' => 'Person',
                        'name' => 'Crizzabelle M. Alcala',
                        'alternateName' => 'Alcala, Crizzabelle M.',
                        'jobTitle' => 'Developer',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                    [
                        '@type' => 'Person',
                        'name' => 'Marc Dominic S. Cairel',
                        'alternateName' => 'Cairel, Marc Dominic S.',
                        'jobTitle' => 'Developer',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                    [
                        '@type' => 'Person',
                        'name' => 'Christian James B. Chatto',
                        'alternateName' => 'Chatto, Christian James B.',
                        'jobTitle' => 'Developer',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                ],
            ],
            [
                '@type' => 'AboutPage',
                '@id' => $canonicalUrl,
                'url' => $canonicalUrl,
                'name' => 'Developers of ProjectLink (HNU)',
                'description' => $metaDescription,
                'mainEntity' => [
                    '@id' => $siteUrl . '/#application',
                ],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="theme-color" content="#0f5132">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ProjectLink | HNU">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogLogoUrl }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogLogoUrl }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ $localLogoUrl }}">
    @include('partials.typography')
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --forest: #041711;
            --forest-mid: #08271d;
            --emerald: #10b981;
            --mint: #6ee7b7;
            --gold: #fbbf24;
            --hnu-green: #087c5b;
            --ink: #ecfdf5;
            --muted: #a7d5c3;
        }

        html, body {
            min-height: 100%;
            background: var(--forest);
            color: var(--ink);
            font-family: var(--font-sans, system-ui, -apple-system, Segoe UI, Roboto, sans-serif);
            overflow-x: hidden;
        }

        body {
            position: relative;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            min-height: 100dvh;
        }

        /* Drifting HNU Emerald, Mint & Subtle Gold Nebula Glows */
        .nebula {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
        }

        .nebula__orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: .34;
            will-change: transform;
        }

        .nebula__orb--cyan {
            width: 540px;
            height: 540px;
            top: -110px;
            left: -120px;
            background: radial-gradient(circle, rgba(16, 185, 129, .7), transparent 70%);
            animation: drift-a 18s ease-in-out infinite alternate;
        }

        .nebula__orb--pink {
            width: 480px;
            height: 480px;
            top: 20%;
            right: -130px;
            background: radial-gradient(circle, rgba(110, 231, 183, .48), transparent 70%);
            animation: drift-b 22s ease-in-out infinite alternate;
        }

        .nebula__orb--violet {
            width: 520px;
            height: 520px;
            bottom: 8%;
            left: 30%;
            background: radial-gradient(circle, rgba(251, 191, 36, .28), transparent 70%);
            animation: drift-c 20s ease-in-out infinite alternate;
        }

        /* Canvases: Stars + Particle Network (#bg) & Burst FX (#fx) */
        canvas {
            position: fixed;
            inset: 0;
            pointer-events: none;
        }

        #bg { z-index: 1; }
        #fx { z-index: 12; }

        /* Glowing HNU Emerald Horizon + Moving Perspective Grid */
        .horizon {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 40vh;
            height: 2px;
            z-index: 1;
            pointer-events: none;
            background: linear-gradient(90deg, transparent 0%, rgba(16, 185, 129, .8) 28%, rgba(110, 231, 183, .95) 50%, rgba(251, 191, 36, .65) 72%, transparent 100%);
            box-shadow: 0 0 24px 4px rgba(16, 185, 129, .45), 0 0 60px 10px rgba(52, 211, 153, .25);
        }

        .floor {
            position: fixed;
            left: -55%;
            right: -55%;
            bottom: 0;
            height: 40vh;
            z-index: 1;
            pointer-events: none;
            background:
                linear-gradient(rgba(16, 185, 129, .34) 1px, transparent 1px) 0 0 / 50px 50px,
                linear-gradient(90deg, rgba(110, 231, 183, .26) 1px, transparent 1px) 0 0 / 50px 50px;
            transform: perspective(320px) rotateX(62deg);
            transform-origin: bottom;
            animation: grid-flow 1.6s linear infinite;
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, .85) 35%, #000 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, .85) 35%, #000 100%);
        }

        /* Screen Flash */
        .flash {
            position: fixed;
            inset: 0;
            background: radial-gradient(circle, #ffffff 0%, rgba(110, 231, 183, .75) 60%, rgba(16, 185, 129, .45) 100%);
            z-index: 15;
            opacity: 0;
            pointer-events: none;
        }

        .flash.go {
            animation: screen-flash .6s ease-out;
        }

        /* Top Bar — Matches ProjectLink Landing Page Header */
        .top-nav {
            position: sticky;
            top: 0;
            z-index: 10;
            width: 100%;
            background: rgba(255, 255, 255, .97);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #dbe7e1;
            box-shadow: 0 2px 14px rgba(4, 23, 17, .12);
        }

        .top-nav__inner {
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            color: #0f2b23;
            text-decoration: none;
        }

        .brand img {
            width: 38px;
            height: 38px;
            object-fit: contain;
        }

        .brand__title {
            display: block;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -.01em;
            color: #0f2b23;
            line-height: 1.15;
        }

        .brand__sub {
            display: block;
            font-size: .68rem;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #4b6359;
        }

        .top-nav__links {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 16px;
            border: 1px solid #d5e4dc;
            border-radius: 10px;
            background: #ffffff;
            color: #16372c;
            font-size: .88rem;
            font-weight: 700;
            text-decoration: none;
            transition: border-color 160ms ease, background 160ms ease, transform 160ms ease, box-shadow 160ms ease;
        }

        .nav-pill:hover,
        .nav-pill:focus-visible {
            border-color: var(--hnu-green);
            background: #f1fbf6;
            transform: translateY(-1px);
            outline: none;
        }

        .nav-pill--primary {
            border-color: var(--hnu-green);
            background: var(--hnu-green);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(8, 124, 91, .24);
        }

        .nav-pill--primary:hover,
        .nav-pill--primary:focus-visible {
            background: #066348;
            border-color: #066348;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(8, 124, 91, .34);
        }

        /* Main Stage */
        .stage {
            position: relative;
            z-index: 4;
            flex: 1 0 auto;
            width: 100%;
            max-width: 1320px;
            margin: 0 auto;
            padding: 28px 24px 44px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 22px;
        }

        .stage__header {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .stage__eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 14px;
            border: 1px solid rgba(110, 231, 183, .38);
            border-radius: 999px;
            background: rgba(16, 185, 129, .14);
            color: #d1fae5;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .74rem;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .stage__title {
            font-size: clamp(1.5rem, 3.6vw, 2.35rem);
            font-weight: 900;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: #f0fdf4;
            text-shadow: 0 0 18px rgba(16, 185, 129, .75), 0 0 38px rgba(110, 231, 183, .35);
        }

        .stage__status {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 6px 16px;
            border: 1px solid rgba(110, 231, 183, .42);
            border-radius: 999px;
            background: rgba(6, 28, 20, .82);
            color: var(--mint);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .86rem;
            font-weight: 700;
            letter-spacing: .12em;
            transition: border-color 250ms ease, color 250ms ease, box-shadow 250ms ease;
        }

        .stage__status.is-complete {
            border-color: var(--gold);
            color: #fef3c7;
            box-shadow: 0 0 24px rgba(251, 191, 36, .42);
        }

        .stage__hint {
            font-size: .88rem;
            color: var(--muted);
            max-width: 620px;
        }

        /* Developer Cards Grid */
        .cards-grid {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 22px;
            align-items: stretch;
            justify-items: center;
        }

        .dev-card {
            position: relative;
            width: 100%;
            max-width: 295px;
            height: 392px;
            border-radius: 22px;
            padding: 2px;
            overflow: hidden;
            cursor: pointer;
            border: 0;
            background: none;
            color: inherit;
            font: inherit;
            text-align: center;
            transition: transform 140ms ease, box-shadow 220ms ease;
            box-shadow: 0 18px 42px rgba(2, 16, 11, .7);
        }

        .dev-card:focus-visible {
            outline: 3px solid var(--mint);
            outline-offset: 4px;
        }

        .dev-card::before {
            content: '';
            position: absolute;
            inset: -60%;
            background: conic-gradient(var(--emerald), transparent 22%, var(--mint) 48%, var(--gold) 68%, transparent 82%, var(--emerald));
            animation: spin 3.2s linear infinite;
        }

        .dev-card.open {
            cursor: default;
            box-shadow: 0 20px 50px rgba(16, 185, 129, .26), 0 0 30px rgba(110, 231, 183, .16);
        }

        .dev-card__in {
            position: absolute;
            inset: 2px;
            border-radius: 20px;
            background: linear-gradient(160deg, #0b2d23 0%, #071e17 60%, #04130e 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 14px;
            padding: 20px 16px;
            overflow: hidden;
        }

        .dev-card__scan {
            position: absolute;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--mint);
            box-shadow: 0 0 18px 3px var(--emerald);
            animation: scan 2.6s linear infinite;
            z-index: 3;
        }

        .dev-card__ring {
            position: relative;
            width: 214px;
            height: 214px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
        }

        .dev-card__ring::before,
        .dev-card__ring::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid transparent;
            border-top-color: var(--emerald);
            border-bottom-color: var(--mint);
            animation: spin 2.4s linear infinite;
        }

        .dev-card__ring::after {
            inset: 10px;
            border-style: dashed;
            border-top-color: var(--gold);
            border-bottom-color: var(--emerald);
            animation-direction: reverse;
            animation-duration: 6s;
        }

        .dev-card__sil,
        .dev-card__photo {
            position: absolute;
            width: 176px;
            height: 176px;
            border-radius: 50%;
        }

        .dev-card__sil {
            background: radial-gradient(circle at 50% 35%, #114334, #072219);
            overflow: hidden;
            box-shadow: inset 0 0 24px rgba(16, 185, 129, .24);
        }

        .dev-card__sil::before,
        .dev-card__sil::after {
            content: '';
            position: absolute;
            background: #04130e;
            left: 50%;
            transform: translateX(-50%);
        }

        .dev-card__sil::before {
            width: 62px;
            height: 74px;
            border-radius: 50%;
            top: 32px;
        }

        .dev-card__sil::after {
            width: 140px;
            height: 92px;
            border-radius: 50% 50% 0 0;
            top: 112px;
        }

        .dev-card__photo {
            object-fit: cover;
            object-position: center top;
            background: #ffffff;
            opacity: 0;
            border: 2px solid rgba(110, 231, 183, .75);
            box-shadow: 0 0 26px rgba(16, 185, 129, .38);
        }

        .dev-card__lock {
            position: absolute;
            bottom: -4px;
            z-index: 4;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 58px;
            height: 64px;
            background: transparent;
            border: 0;
            filter: drop-shadow(0 0 12px rgba(16, 185, 129, .85)) drop-shadow(0 4px 10px rgba(2, 16, 11, .9));
            animation: shield-pulse 2.6s ease-in-out infinite;
        }

        .dev-card__lock svg {
            width: 58px;
            height: 64px;
            display: block;
        }

        @keyframes shield-pulse {
            0%, 100% {
                transform: translateY(0) scale(1);
                filter: drop-shadow(0 0 10px rgba(16, 185, 129, .78)) drop-shadow(0 4px 10px rgba(2, 16, 11, .9));
            }
            50% {
                transform: translateY(-2px) scale(1.04);
                filter: drop-shadow(0 0 18px rgba(110, 231, 183, 1)) drop-shadow(0 0 28px rgba(16, 185, 129, .6));
            }
        }

        .dev-card__name {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 1.02rem;
            font-weight: 800;
            letter-spacing: .09em;
            color: #ffffff;
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 1.28;
            text-shadow: 0 0 12px rgba(16, 185, 129, .4);
        }

        .dev-card__role {
            font-size: .82rem;
            font-weight: 600;
            letter-spacing: .04em;
            color: var(--mint);
            min-height: 20px;
            transition: color 220ms ease;
        }

        .dev-card.open .dev-card__role {
            color: #a7f3d0;
        }

        .dev-card.charge {
            animation: shake .08s linear infinite;
        }

        .dev-card.open .dev-card__lock,
        .dev-card.open .dev-card__sil,
        .dev-card.open .dev-card__scan {
            display: none;
        }

        .dev-card.open .dev-card__photo {
            animation: glitch .9s forwards;
        }

        /* Controls Bar */
        .controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 12px;
            min-height: 44px;
        }

        .ctrl-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 999px;
            border: 1px solid var(--mint);
            background: rgba(16, 185, 129, .16);
            color: #d1fae5;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .85rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 160ms ease, color 160ms ease, box-shadow 160ms ease, transform 160ms ease, opacity 200ms ease;
        }

        .ctrl-btn:hover,
        .ctrl-btn:focus-visible {
            background: var(--emerald);
            border-color: var(--emerald);
            color: #041711;
            box-shadow: 0 0 24px rgba(16, 185, 129, .55);
            transform: translateY(-1px);
            outline: none;
        }

        .ctrl-btn--replay {
            border-color: var(--gold);
            color: #fef3c7;
            background: rgba(251, 191, 36, .16);
        }

        .ctrl-btn--replay:hover,
        .ctrl-btn--replay:focus-visible {
            background: var(--gold);
            border-color: var(--gold);
            color: #041711;
            box-shadow: 0 0 24px rgba(251, 191, 36, .55);
        }

        .ctrl-btn[hidden] {
            display: none;
        }

        /* SEO-friendly real HTML text (accessible to screen readers & Google even while locked) */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .dev-footer {
            position: relative;
            z-index: 4;
            padding: 14px 24px 22px;
            text-align: center;
            font-size: .8rem;
            color: rgba(167, 213, 195, .82);
        }

        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes scan { from { top: -2%; } to { top: 102%; } }
        @keyframes grid-flow { to { background-position: 0 50px, 0 0; } }
        @keyframes screen-flash { 15% { opacity: .78; } 100% { opacity: 0; } }
        @keyframes shake {
            25% { translate: 4px -2px; }
            75% { translate: -4px 2px; }
        }
        @keyframes drift-a { to { transform: translate(80px, 60px) scale(1.1); } }
        @keyframes drift-b { to { transform: translate(-90px, 50px) scale(1.12); } }
        @keyframes drift-c { to { transform: translate(60px, -60px) scale(1.08); } }
        @keyframes glitch {
            0% { opacity: 0; clip-path: inset(0 0 100% 0); filter: hue-rotate(180deg); }
            30% { opacity: 1; clip-path: inset(20% 0 40% 0); translate: -12px 0; }
            50% { clip-path: inset(55% 0 5% 0); translate: 12px 0; }
            70% { clip-path: inset(0 0 25% 0); translate: -5px 0; }
            100% { opacity: 1; clip-path: inset(0); translate: 0 0; filter: none; }
        }

        @media (max-width: 1180px) {
            .cards-grid {
                grid-template-columns: repeat(2, minmax(0, 295px));
                justify-content: center;
            }
        }

        @media (max-width: 640px) {
            .top-nav {
                padding: 14px 16px 6px;
            }
            .stage {
                padding: 14px 16px 36px;
            }
            .cards-grid {
                grid-template-columns: minmax(0, 295px);
                justify-content: center;
            }
            .stage__title {
                letter-spacing: .12em;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
            .dev-card.open .dev-card__photo {
                opacity: 1;
                clip-path: inset(0);
                filter: none;
            }
        }
    </style>
</head>
<body>
    <div class="nebula" aria-hidden="true">
        <div class="nebula__orb nebula__orb--cyan"></div>
        <div class="nebula__orb nebula__orb--pink"></div>
        <div class="nebula__orb nebula__orb--violet"></div>
    </div>
    <canvas id="bg" aria-hidden="true"></canvas>
    <canvas id="fx" aria-hidden="true"></canvas>
    <div class="horizon" aria-hidden="true"></div>
    <div class="floor" aria-hidden="true"></div>
    <div class="flash" id="flash" aria-hidden="true"></div>

    <header class="top-nav">
        <div class="top-nav__inner">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ $localLogoUrl }}" alt="ProjectLink Logo">
                <span>
                    <span class="brand__title">ProjectLink</span>
                    <span class="brand__sub">Holy Name University</span>
                </span>
            </a>
            <nav class="top-nav__links" aria-label="Primary navigation">
                <a href="{{ route('home') }}" class="nav-pill">Home</a>
                <a href="{{ route('login') }}" class="nav-pill nav-pill--primary">Sign In</a>
            </nav>
        </div>
    </header>

    <main class="stage">
        <header class="stage__header">
            <span class="stage__eyebrow">Holy Name University · BSIT-4 Capstone Team</span>
            <h1 class="stage__title">MEET THE DEVELOPERS</h1>
            <div class="stage__status" id="status" role="status" aria-live="polite">Unlocked 0/{{ count($developers) }}</div>
            <p class="stage__hint">Tap any encrypted profile card to decrypt the developers behind ProjectLink (hnuprojectlink.com).</p>
        </header>

        <section class="cards-grid" aria-label="ProjectLink Developers">
            @foreach($developers as $dev)
                <button
                    type="button"
                    class="dev-card"
                    data-dev-card
                    data-name="{{ $dev['display_name'] }}"
                    data-role="{{ $dev['role'] }}"
                    data-accent="{{ $dev['accent'] }}"
                    aria-label="Unlock developer {{ $dev['name'] }}, {{ $dev['role'] }}"
                    aria-pressed="false"
                >
                    {{-- Real semantic HTML text always present in DOM for search engines & assistive tech --}}
                    <span class="sr-only">{{ $dev['name'] }} — {{ $dev['role'] }} of ProjectLink, Holy Name University</span>

                    <span class="dev-card__in">
                        <span class="dev-card__scan" aria-hidden="true"></span>
                        <span class="dev-card__ring">
                            <span class="dev-card__sil" aria-hidden="true"></span>
                            <img
                                class="dev-card__photo"
                                src="{{ $dev['photo'] }}"
                                alt="{{ $dev['name'] }}, Developer of ProjectLink at Holy Name University"
                                loading="eager"
                            >
                            <span class="dev-card__lock" aria-hidden="true">
                                <svg viewBox="0 0 100 112" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <defs>
                                        <linearGradient id="shield-rim-{{ $loop->index }}" x1="12" y1="8" x2="88" y2="104" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#ecfdf5"/>
                                            <stop offset="48%" stop-color="#86bda8"/>
                                            <stop offset="100%" stop-color="#2c634f"/>
                                        </linearGradient>
                                        <radialGradient id="shield-core-{{ $loop->index }}" cx="50%" cy="48%" r="54%">
                                            <stop offset="0%" stop-color="#10b981" stop-opacity="0.95"/>
                                            <stop offset="55%" stop-color="#064e3b" stop-opacity="0.98"/>
                                            <stop offset="100%" stop-color="#022017" stop-opacity="1"/>
                                        </radialGradient>
                                        <linearGradient id="padlock-glow-{{ $loop->index }}" x1="50" y1="34" x2="50" y2="74" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#ecfdf5"/>
                                            <stop offset="100%" stop-color="#34d399"/>
                                        </linearGradient>
                                    </defs>
                                    {{-- Outer metallic cyber shield --}}
                                    <path d="M50 4 L89 19 C89 58 76 87 50 107 C24 87 11 58 11 19 Z" fill="url(#shield-rim-{{ $loop->index }})" stroke="#042318" stroke-width="2.5"/>
                                    {{-- Inner deep-emerald glowing core --}}
                                    <path d="M50 12 L82 24.5 C81.5 56.5 70.5 81 50 98.5 C29.5 81 18.5 56.5 18 24.5 Z" fill="url(#shield-core-{{ $loop->index }})" stroke="#6ee7b7" stroke-width="1.4"/>
                                    {{-- Rivets on metallic rim --}}
                                    <circle cx="50" cy="8.2" r="1.8" fill="#063425"/>
                                    <circle cx="15.2" cy="21.5" r="1.6" fill="#063425"/>
                                    <circle cx="84.8" cy="21.5" r="1.6" fill="#063425"/>
                                    <circle cx="50" cy="102.5" r="1.8" fill="#063425"/>
                                    {{-- Subtle circuit lines --}}
                                    <path d="M50 14 V30 M50 78 V94 M22 52 H32 M68 52 H78 M32 28 L38 34 M68 28 L62 34 M32 76 L38 70 M68 76 L62 70" stroke="#6ee7b7" stroke-opacity="0.52" stroke-width="1.2" stroke-linecap="round"/>
                                    {{-- Concentric HUD reticle rings --}}
                                    <circle cx="50" cy="53" r="23" stroke="#34d399" stroke-opacity="0.7" stroke-width="1.3"/>
                                    <circle cx="50" cy="53" r="18.5" stroke="#a7f3d0" stroke-opacity="0.85" stroke-width="1.1" stroke-dasharray="3 3"/>
                                    {{-- Neon glowing padlock --}}
                                    <path d="M41.5 49 V43.5 C41.5 38.6 45.3 35 50 35 C54.7 35 58.5 38.6 58.5 43.5 V49" stroke="#ecfdf5" stroke-width="3.2" stroke-linecap="round"/>
                                    <rect x="37" y="48.5" width="26" height="21" rx="3.8" fill="url(#padlock-glow-{{ $loop->index }})" stroke="#ffffff" stroke-width="1.2"/>
                                    {{-- Keyhole --}}
                                    <circle cx="50" cy="56.5" r="2.7" fill="#022017"/>
                                    <path d="M48.5 58 L47.6 64.5 H52.4 L51.5 58 Z" fill="#022017"/>
                                </svg>
                            </span>
                        </span>
                        <span class="dev-card__name" data-dev-name aria-hidden="true">LOCKED</span>
                        <span class="dev-card__role" data-dev-role aria-hidden="true">Tap to decrypt</span>
                    </span>
                </button>
            @endforeach
        </section>

        <div class="controls">
            <button type="button" class="ctrl-btn" id="unlock-all">Unlock All</button>
            <button type="button" class="ctrl-btn ctrl-btn--replay" id="replay" hidden>Replay</button>
        </div>
    </main>

    <footer class="dev-footer">
        ProjectLink was developed by BSIT-4 students of Holy Name University:
        Ritchie Bob B. Napiñas, Crizzabelle M. Alcala, Marc Dominic S. Cairel, and Christian James B. Chatto.
    </footer>

    <script>
        (() => {
            const bg = document.getElementById('bg');
            const fx = document.getElementById('fx');
            const flash = document.getElementById('flash');
            const statusEl = document.getElementById('status');
            const replayBtn = document.getElementById('replay');
            const unlockAllBtn = document.getElementById('unlock-all');
            const cards = Array.from(document.querySelectorAll('[data-dev-card]'));
            const total = cards.length;
            const b = bg.getContext('2d');
            const f = fx.getContext('2d');
            const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const cipher = '#$%&@01XZ';

            let W = 0;
            let H = 0;
            let stars = [];
            let nodes = [];
            let meteors = [];
            let bits = [];
            let unlockedCount = 0;

            function resize() {
                W = bg.width = fx.width = window.innerWidth;
                H = bg.height = fx.height = window.innerHeight;

                const starCount = W < 640 ? 55 : 110;
                stars = Array.from({ length: starCount }, () => ({
                    x: Math.random() * W,
                    y: Math.random() * H * 0.65,
                    r: 0.6 + Math.random() * 1.4,
                    phase: Math.random() * Math.PI * 2,
                    speed: 0.015 + Math.random() * 0.03,
                }));

                const nodeCount = W < 640 ? 28 : 68;
                nodes = Array.from({ length: nodeCount }, () => ({
                    x: Math.random() * W,
                    y: Math.random() * H * 0.8,
                    vx: (Math.random() - 0.5) * 0.55,
                    vy: (Math.random() - 0.5) * 0.55,
                }));
            }

            resize();
            window.addEventListener('resize', resize, { passive: true });

            function spawnMeteor() {
                if (calm || meteors.length > 2) return;
                meteors.push({
                    x: Math.random() * W * 0.8 + W * 0.1,
                    y: Math.random() * H * 0.25,
                    vx: -6 - Math.random() * 5,
                    vy: 3 + Math.random() * 3,
                    len: 65 + Math.random() * 55,
                    life: 1,
                });
            }

            if (!calm) {
                window.setInterval(() => {
                    if (Math.random() < 0.55) spawnMeteor();
                }, 2800);
            }

            function loop() {
                b.clearRect(0, 0, W, H);

                // Twinkling stars
                for (let i = 0; i < stars.length; i++) {
                    const s = stars[i];
                    if (!calm) s.phase += s.speed;
                    const alpha = 0.25 + 0.65 * (0.5 + 0.5 * Math.sin(s.phase));
                    b.fillStyle = `rgba(234, 246, 255, ${alpha.toFixed(2)})`;
                    b.beginPath();
                    b.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                    b.fill();
                }

                // Occasional shooting stars
                meteors = meteors.filter((m) => m.life > 0);
                for (let i = 0; i < meteors.length; i++) {
                    const m = meteors[i];
                    m.x += m.vx;
                    m.y += m.vy;
                    m.life -= 0.025;
                    const grad = b.createLinearGradient(m.x, m.y, m.x - m.vx * 8, m.y - m.vy * 8);
                    grad.addColorStop(0, `rgba(255, 255, 255, ${Math.max(m.life, 0)})`);
                    grad.addColorStop(1, 'rgba(16, 185, 129, 0)');
                    b.strokeStyle = grad;
                    b.lineWidth = 2;
                    b.beginPath();
                    b.moveTo(m.x, m.y);
                    b.lineTo(m.x - m.vx * 8, m.y - m.vy * 8);
                    b.stroke();
                }

                // Connected particle network
                for (let i = 0; i < nodes.length; i++) {
                    const p = nodes[i];
                    if (!calm) {
                        p.x = (p.x + p.vx + W) % W;
                        p.y = (p.y + p.vy + H * 0.8) % (H * 0.8);
                    }
                    b.fillStyle = 'rgba(110, 231, 183, 0.8)';
                    b.fillRect(p.x, p.y, 2, 2);

                    for (let j = i + 1; j < nodes.length; j++) {
                        const q = nodes[j];
                        const d = Math.hypot(p.x - q.x, p.y - q.y);
                        if (d < 115) {
                            b.strokeStyle = `rgba(16, 185, 129, ${((1 - d / 115) * 0.52).toFixed(2)})`;
                            b.lineWidth = 1;
                            b.beginPath();
                            b.moveTo(p.x, p.y);
                            b.lineTo(q.x, q.y);
                            b.stroke();
                        }
                    }
                }

                // Burst particles
                f.clearRect(0, 0, W, H);
                bits = bits.filter((p) => p.l > 0);
                for (let i = 0; i < bits.length; i++) {
                    const p = bits[i];
                    p.x += p.vx;
                    p.y += p.vy;
                    p.vy += 0.13;
                    p.l -= 0.014;
                    f.globalAlpha = Math.max(p.l, 0);
                    f.fillStyle = p.c;
                    f.fillRect(p.x, p.y, p.s, p.s * 1.6);
                }
                f.globalAlpha = 1;

                window.requestAnimationFrame(loop);
            }

            loop();

            function burstAt(x, y, count, accent) {
                if (calm) return;
                const palette = [accent || '#10b981', '#10b981', '#34d399', '#6ee7b7', '#fbbf24', '#ffffff'];
                for (let i = 0; i < count; i++) {
                    const angle = Math.random() * Math.PI * 2;
                    const speed = 2.5 + Math.random() * 8.5;
                    bits.push({
                        x,
                        y,
                        vx: Math.cos(angle) * speed,
                        vy: Math.sin(angle) * speed - 2.6,
                        l: 1,
                        s: 3 + Math.random() * 4,
                        c: palette[i % palette.length],
                    });
                }
            }

            function triggerFlash() {
                if (calm) return;
                flash.classList.remove('go');
                void flash.offsetWidth;
                flash.classList.add('go');
            }

            function updateCounter() {
                if (unlockedCount >= total) {
                    statusEl.textContent = `Unlocked ${unlockedCount}/${total} · TEAM COMPLETE`;
                    statusEl.classList.add('is-complete');
                    replayBtn.hidden = false;
                    unlockAllBtn.hidden = true;
                    burstAt(W / 2, H * 0.38, 130, '#fbbf24');
                } else {
                    statusEl.textContent = `Unlocked ${unlockedCount}/${total}`;
                    statusEl.classList.remove('is-complete');
                }
            }

            function unlockCard(card) {
                if (card.dataset.state === 'charging' || card.dataset.state === 'open') return;
                card.dataset.state = 'charging';

                const nameEl = card.querySelector('[data-dev-name]');
                const roleEl = card.querySelector('[data-dev-role]');
                const targetName = card.dataset.name || '';
                const targetRole = card.dataset.role || '';
                const accent = card.dataset.accent || '#22d3ee';

                card.classList.add('charge');
                roleEl.textContent = 'Decrypting...';

                const delay = calm ? 0 : 850;
                window.setTimeout(() => {
                    card.classList.remove('charge');
                    card.classList.add('open');
                    card.dataset.state = 'open';
                    card.setAttribute('aria-pressed', 'true');

                    triggerFlash();
                    const rect = card.getBoundingClientRect();
                    burstAt(rect.left + rect.width / 2, rect.top + rect.height * 0.38, 120, accent);

                    if (calm) {
                        nameEl.textContent = targetName;
                        roleEl.textContent = targetRole;
                        unlockedCount++;
                        updateCounter();
                        return;
                    }

                    let step = 0;
                    const chars = Array.from(targetName);
                    const totalSteps = chars.length * 2;
                    const timer = window.setInterval(() => {
                        step++;
                        nameEl.textContent = chars
                            .map((ch, idx) => (ch === ' ' || idx < step / 2 ? ch : cipher[Math.floor(Math.random() * cipher.length)]))
                            .join('');

                        if (step >= totalSteps) {
                            window.clearInterval(timer);
                            nameEl.textContent = targetName;
                            roleEl.textContent = targetRole;
                            unlockedCount++;
                            updateCounter();
                        }
                    }, 36);
                }, delay);
            }

            cards.forEach((card) => {
                card.addEventListener('click', () => unlockCard(card));

                card.addEventListener('mousemove', (e) => {
                    if (calm || card.dataset.state === 'charging') return;
                    const r = card.getBoundingClientRect();
                    const rx = -((e.clientY - r.top) / r.height - 0.5) * 14;
                    const ry = ((e.clientX - r.left) / r.width - 0.5) * 18;
                    card.style.transform = `perspective(720px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
                });

                card.addEventListener('mouseleave', () => {
                    card.style.transform = '';
                });
            });

            unlockAllBtn.addEventListener('click', () => {
                cards.forEach((card, idx) => {
                    if (card.dataset.state !== 'open' && card.dataset.state !== 'charging') {
                        window.setTimeout(() => unlockCard(card), calm ? 0 : idx * 240);
                    }
                });
            });

            replayBtn.addEventListener('click', () => {
                unlockedCount = 0;
                cards.forEach((card) => {
                    card.classList.remove('open', 'charge');
                    card.dataset.state = '';
                    card.setAttribute('aria-pressed', 'false');
                    card.style.transform = '';
                    card.querySelector('[data-dev-name]').textContent = 'LOCKED';
                    card.querySelector('[data-dev-role]').textContent = 'Tap to decrypt';
                });
                replayBtn.hidden = true;
                unlockAllBtn.hidden = false;
                updateCounter();
            });
        })();
    </script>
</body>
</html>
