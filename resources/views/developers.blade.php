@php
    $pageTitle = 'Developers of ProjectLink (HNU) | Ritchie Bob B. Napiñas & BSIT-4 Capstone Team';
    $metaDescription = 'ProjectLink (hnuprojectlink.com) was developed by BSIT-4 students of Holy Name University: Ritchie Bob B. Napiñas (Lead Programmer, age 20), Crizzabelle M. Alcala, Marc Dominic S. Cairel, and Christian James B. Chatto.';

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
            'name' => 'Ritchie Bob B. Napiñas',
            'alternate_name' => 'Ritchie Bob Napinas',
            'role' => 'Lead Programmer',
            'program' => 'BSIT-4 · Holy Name University',
            'age' => '20 years old',
            'is_lead' => true,
            'initials' => 'RN',
            'summary' => 'Lead system architect and full-stack developer of ProjectLink, responsible for core backend workflows, role-based security, proposal routing, attendance tracking, and deployment.',
        ],
        [
            'name' => 'Crizzabelle M. Alcala',
            'alternate_name' => null,
            'role' => 'Co-Developer',
            'program' => 'BSIT-4 · Holy Name University',
            'age' => null,
            'is_lead' => false,
            'initials' => 'CA',
            'summary' => 'Capstone co-developer contributing to system design, requirements analysis, module testing, and institutional workflow validation.',
        ],
        [
            'name' => 'Marc Dominic S. Cairel',
            'alternate_name' => null,
            'role' => 'Co-Developer',
            'program' => 'BSIT-4 · Holy Name University',
            'age' => null,
            'is_lead' => false,
            'initials' => 'MC',
            'summary' => 'Capstone co-developer contributing to system development, interface refinement, quality assurance, and project documentation.',
        ],
        [
            'name' => 'Christian James B. Chatto',
            'alternate_name' => null,
            'role' => 'Co-Developer',
            'program' => 'BSIT-4 · Holy Name University',
            'age' => null,
            'is_lead' => false,
            'initials' => 'CC',
            'summary' => 'Capstone co-developer contributing to feature implementation, user testing, and capstone system delivery.',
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
                        'jobTitle' => 'Lead Programmer',
                        'description' => '20-year-old BSIT-4 student at Holy Name University and Lead Programmer of ProjectLink.',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                    [
                        '@type' => 'Person',
                        'name' => 'Crizzabelle M. Alcala',
                        'alternateName' => 'Alcala, Crizzabelle M.',
                        'jobTitle' => 'Co-Developer',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                    [
                        '@type' => 'Person',
                        'name' => 'Marc Dominic S. Cairel',
                        'alternateName' => 'Cairel, Marc Dominic S.',
                        'jobTitle' => 'Co-Developer',
                        'affiliation' => [
                            '@type' => 'CollegeOrUniversity',
                            'name' => 'Holy Name University',
                        ],
                    ],
                    [
                        '@type' => 'Person',
                        'name' => 'Christian James B. Chatto',
                        'alternateName' => 'Chatto, Christian James B.',
                        'jobTitle' => 'Co-Developer',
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
        :root {
            --bg: #f6f8f7;
            --surface: #ffffff;
            --ink: #0f241c;
            --muted: #4b6158;
            --border: #dce7e1;
            --primary: #0f5132;
            --accent: #087c5b;
            --soft: #ecfdf5;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--font-sans, system-ui, -apple-system, Segoe UI, Roboto, sans-serif);
            background: var(--bg);
            color: var(--ink);
            line-height: 1.6;
        }
        .dev-header {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255, 255, 255, .94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
        }
        .dev-header__inner,
        .dev-container {
            width: 100%;
            max-width: 1080px;
            margin: 0 auto;
            padding: 0 24px;
        }
        .dev-header__inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 70px;
        }
        .dev-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--ink);
            text-decoration: none;
        }
        .dev-brand img {
            width: 40px;
            height: 40px;
            object-fit: contain;
        }
        .dev-brand strong {
            display: block;
            font-size: 1.05rem;
            line-height: 1.2;
            color: var(--primary);
        }
        .dev-brand span {
            display: block;
            font-size: .72rem;
            letter-spacing: .06em;
            color: var(--muted);
            text-transform: uppercase;
        }
        .dev-nav {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .dev-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 16px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: #fff;
            color: var(--ink);
            font-size: .9rem;
            font-weight: 700;
            text-decoration: none;
            transition: background 150ms ease, border-color 150ms ease, transform 150ms ease;
        }
        .dev-btn:hover {
            background: #f1f5f3;
            transform: translateY(-1px);
        }
        .dev-btn--primary {
            border-color: var(--accent);
            background: var(--accent);
            color: #fff;
        }
        .dev-btn--primary:hover {
            background: #066348;
            border-color: #066348;
            color: #fff;
        }
        .dev-hero {
            padding: 56px 0 36px;
        }
        .dev-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border: 1px solid #bbf7d0;
            border-radius: 999px;
            background: var(--soft);
            color: var(--primary);
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .02em;
        }
        .dev-hero h1 {
            margin: 14px 0 12px;
            font-size: clamp(1.85rem, 3.6vw, 2.6rem);
            line-height: 1.18;
            letter-spacing: -.025em;
            color: var(--ink);
        }
        .dev-hero p {
            margin: 0;
            max-width: 740px;
            font-size: 1.05rem;
            color: var(--muted);
        }
        .dev-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            padding-bottom: 48px;
        }
        .dev-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 24px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
            box-shadow: 0 6px 20px rgba(15, 36, 28, .05);
            transition: transform 180ms ease, box-shadow 180ms ease, border-color 180ms ease;
        }
        .dev-card:hover {
            transform: translateY(-3px);
            border-color: #a7f3d0;
            box-shadow: 0 14px 30px rgba(8, 124, 91, .1);
        }
        .dev-card--lead {
            grid-column: 1 / -1;
            border-color: #86efac;
            background: linear-gradient(135deg, #f3fcf7 0%, #ffffff 65%);
        }
        .dev-card__top {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .dev-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 54px;
            height: 54px;
            flex: 0 0 54px;
            border-radius: 14px;
            background: var(--primary);
            color: #fff;
            font-size: 1.1rem;
            font-weight: 800;
            letter-spacing: .02em;
        }
        .dev-card__name {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--ink);
        }
        .dev-card__meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 6px;
        }
        .dev-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #334155;
        }
        .dev-pill--lead {
            background: #087c5b;
            color: #fff;
        }
        .dev-pill--age {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #bbf7d0;
        }
        .dev-card__summary {
            margin: 0;
            font-size: .95rem;
            color: var(--muted);
        }
        .dev-about {
            margin-bottom: 56px;
            padding: 26px 28px;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
        }
        .dev-about h2 {
            margin: 0 0 10px;
            font-size: 1.25rem;
            color: var(--ink);
        }
        .dev-about p {
            margin: 0;
            color: var(--muted);
        }
        .dev-footer {
            border-top: 1px solid var(--border);
            background: #fff;
            padding: 22px 0;
            font-size: .88rem;
            color: var(--muted);
        }
        .dev-footer__inner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        @media (max-width: 680px) {
            .dev-grid {
                grid-template-columns: 1fr;
            }
            .dev-card--lead {
                grid-column: auto;
            }
            .dev-hero {
                padding: 36px 0 26px;
            }
        }
    </style>
</head>
<body>
    <header class="dev-header">
        <div class="dev-header__inner">
            <a href="{{ route('home') }}" class="dev-brand">
                <img src="{{ $localLogoUrl }}" alt="ProjectLink Logo">
                <div>
                    <strong>ProjectLink</strong>
                    <span>Holy Name University</span>
                </div>
            </a>
            <nav class="dev-nav" aria-label="Primary navigation">
                <a href="{{ route('home') }}" class="dev-btn">Home</a>
                <a href="{{ route('login') }}" class="dev-btn dev-btn--primary">Sign In</a>
            </nav>
        </div>
    </header>

    <main class="dev-container">
        <section class="dev-hero">
            <span class="dev-badge">Holy Name University · BSIT-4 Capstone Project</span>
            <h1>Who Developed ProjectLink?</h1>
            <p>
                <strong>ProjectLink</strong> (<code>hnuprojectlink.com</code>) is the Community Extension Project Monitoring and Volunteer Management System of <strong>Holy Name University (HNU)</strong>. It was developed by <strong>BSIT-4</strong> students of Holy Name University, led by Lead Programmer <strong>Ritchie Bob B. Napiñas</strong> (age 20) together with co-developers <strong>Crizzabelle M. Alcala</strong>, <strong>Marc Dominic S. Cairel</strong>, and <strong>Christian James B. Chatto</strong>.
            </p>
        </section>

        <section class="dev-grid" aria-label="ProjectLink Development Team">
            @foreach($developers as $dev)
                <article class="dev-card{{ $dev['is_lead'] ? ' dev-card--lead' : '' }}">
                    <div class="dev-card__top">
                        <div class="dev-avatar" aria-hidden="true">{{ $dev['initials'] }}</div>
                        <div>
                            <h2 class="dev-card__name">{{ $dev['name'] }}</h2>
                            <div class="dev-card__meta">
                                <span class="dev-pill{{ $dev['is_lead'] ? ' dev-pill--lead' : '' }}">{{ $dev['role'] }}</span>
                                <span class="dev-pill">{{ $dev['program'] }}</span>
                                @if($dev['age'])
                                    <span class="dev-pill dev-pill--age">Age: {{ $dev['age'] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <p class="dev-card__summary">{{ $dev['summary'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="dev-about">
            <h2>About the Capstone System</h2>
            <p>
                Built for the Community Extension and Linkages Program (CELP) and Center for Student Affairs (CSA) of Holy Name University, ProjectLink streamlines proposal submissions, multi-stage approvals, CSA compliance clearance, volunteer recruitment, QR attendance tracking, post-activity evaluations, narrative reports, and certificate issuance in one unified web and mobile platform.
            </p>
        </section>
    </main>

    <footer class="dev-footer">
        <div class="dev-container dev-footer__inner">
            <span>ProjectLink — Developed by HNU BSIT-4 Capstone Team (Ritchie Bob B. Napiñas, Crizzabelle M. Alcala, Marc Dominic S. Cairel, Christian James B. Chatto)</span>
            <a href="{{ route('home') }}" style="color:#087c5b; font-weight:700; text-decoration:none;">Back to Landing Page</a>
        </div>
    </footer>
</body>
</html>
