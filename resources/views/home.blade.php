@php
    $pageTitle = 'ProjectLink – HNU Community Extension Project Management System';
    $metaDescription = 'ProjectLink is a Community Extension Project Monitoring and Volunteer Management System of Holy Name University (HNU). It centralizes project proposals, monitoring, volunteer participation, attendance, narrative reports, and certificate management.';

    $configuredUrl = rtrim((string) config('app.url'), '/');
    $isLocalHost = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$#i', $configuredUrl);
    $siteUrl = (! $isLocalHost && str_starts_with($configuredUrl, 'https://'))
        ? $configuredUrl
        : 'https://hnuprojectlink.com';
    $canonicalUrl = $siteUrl.'/';
    $ogLogoUrl = $siteUrl.'/images/Logo_nobg.png';
    $localLogoUrl = asset('images/Logo_nobg.png');

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'CollegeOrUniversity',
                '@id' => $siteUrl.'/#organization',
                'name' => 'Holy Name University',
                'department' => [
                    '@type' => 'Organization',
                    'name' => 'Community Extension and Linkages Program',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl.'/#website',
                'name' => 'ProjectLink | HNU',
                'alternateName' => ['ProjectLink', 'HNU ProjectLink'],
                'url' => $canonicalUrl,
                'description' => 'Community Extension Project Monitoring and Volunteer Management System.',
                'inLanguage' => 'en',
                'image' => [
                    '@type' => 'ImageObject',
                    'url' => $ogLogoUrl,
                    'width' => 422,
                    'height' => 337,
                ],
                'publisher' => [
                    '@id' => $siteUrl.'/#organization',
                ],
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $siteUrl.'/#application',
                'name' => 'ProjectLink',
                'alternateName' => 'HNU ProjectLink',
                'url' => $canonicalUrl,
                'applicationCategory' => 'Project Management Software',
                'operatingSystem' => 'Web, Android',
                'description' => 'Community Extension Project Monitoring and Volunteer Management System.',
                'image' => $ogLogoUrl,
                'provider' => [
                    '@id' => $siteUrl.'/#organization',
                ],
            ],
        ],
    ];

    $features = [
        [
            'icon' => 'file',
            'title' => 'Community Extension Proposal Management',
            'description' => 'Submit, organize, and route community extension project proposals through structured institutional review stages.',
        ],
        [
            'icon' => 'chart',
            'title' => 'Project Monitoring and Tracking',
            'description' => 'Track proposal statuses, review progress, compliance requirements, and active extension activities in one place.',
        ],
        [
            'icon' => 'users-group',
            'title' => 'Volunteer Management',
            'description' => 'Coordinate volunteer recruitment, review applicants, and maintain organized participation records across initiatives.',
        ],
        [
            'icon' => 'clipboard',
            'title' => 'Participant Applications',
            'description' => 'Enable students, employees, and alumni to browse extension activities, apply online, and track application status.',
        ],
        [
            'icon' => 'qr',
            'title' => 'Attendance Monitoring',
            'description' => 'Record and manage activity attendance through session-based QR check-ins, signature sheets, and structured logs.',
        ],
        [
            'icon' => 'inbox',
            'title' => 'Narrative Report Submission',
            'description' => 'Submit post-activity narrative reports and supporting attachments for timely institutional review and archiving.',
        ],
        [
            'icon' => 'shield',
            'title' => 'Certificate Management',
            'description' => 'Issue, access, and manage participation certificates with support for versioned updates and correction requests.',
        ],
        [
            'icon' => 'star',
            'title' => 'Evaluation and Reporting',
            'description' => 'Encode beneficiary evaluations, review activity outcomes, and generate summary reports for CELP and university offices.',
        ],
    ];

    $hasApk = is_file(public_path('downloads/projectlink.apk'));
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
    <meta property="og:locale" content="en_PH">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogLogoUrl }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="422">
    <meta property="og:image:height" content="337">
    <meta property="og:image:alt" content="ProjectLink logo – Holy Name University">

    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogLogoUrl }}">
    <meta name="twitter:image:alt" content="ProjectLink logo – Holy Name University">

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ $localLogoUrl }}">
    <link rel="apple-touch-icon" href="{{ $localLogoUrl }}">

    @include('partials.typography')

    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT) !!}</script>

    <style>
        :root {
            --pl-brand: #0f5132;
            --pl-brand-action: #087c5b;
            --pl-brand-hover: #065f46;
            --pl-brand-tint: #f2f8f5;
            --pl-brand-border: #cfe2d8;
            --pl-surface: #ffffff;
            --pl-surface-alt: #f7f9f8;
            --pl-border: #dce4e0;
            --pl-border-strong: #c5d1cb;
            --pl-text: #111827;
            --pl-text-secondary: #374151;
            --pl-text-muted: #4b5563;
            --pl-max-width: 1120px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: var(--pl-surface);
            color: var(--pl-text);
            font-family: var(--font-sans);
            font-size: 16px;
            line-height: 1.6;
        }

        a {
            color: var(--pl-brand-action);
        }

        a:focus-visible,
        button:focus-visible {
            outline: 3px solid rgba(8, 124, 91, 0.38);
            outline-offset: 2px;
        }

        .container {
            width: 100%;
            max-width: var(--pl-max-width);
            margin: 0 auto;
            padding: 0 24px;
        }

        .skip-link {
            position: absolute;
            top: -100%;
            left: 16px;
            z-index: 100;
            padding: 10px 16px;
            background: var(--pl-brand);
            color: #ffffff;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
        }

        .skip-link:focus {
            top: 12px;
        }

        /* Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid var(--pl-border);
            backdrop-filter: blur(6px);
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            min-height: 68px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--pl-text);
            text-decoration: none;
            min-width: 0;
        }

        .brand img {
            width: 42px;
            height: 34px;
            object-fit: contain;
            flex: 0 0 auto;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
            min-width: 0;
        }

        .brand-name {
            font-size: 1.125rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--pl-brand);
        }

        .brand-institution {
            font-size: 0.78rem;
            font-weight: 500;
            color: var(--pl-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .site-nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .site-nav .nav-link {
            color: var(--pl-text-secondary);
            font-size: 0.9375rem;
            font-weight: 600;
            text-decoration: none;
        }

        .site-nav .nav-link:hover {
            color: var(--pl-brand);
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 8px 18px;
            border-radius: 8px;
            border: 1px solid transparent;
            font-size: 0.9375rem;
            font-weight: 650;
            line-height: 1.25;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--pl-brand-action);
            border-color: var(--pl-brand-action);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--pl-brand-hover);
            border-color: var(--pl-brand-hover);
            color: #ffffff;
        }

        .btn-secondary {
            background: var(--pl-surface);
            border-color: var(--pl-border-strong);
            color: var(--pl-text);
        }

        .btn-secondary:hover {
            background: var(--pl-surface-alt);
            border-color: var(--pl-brand-action);
            color: var(--pl-brand);
        }

        .btn-lg {
            min-height: 46px;
            padding: 11px 22px;
            font-size: 1rem;
        }

        /* Hero / Introduction */
        .hero {
            padding: 48px 0 44px;
            border-bottom: 1px solid var(--pl-border);
            background: var(--pl-surface);
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 0.85fr);
            gap: 36px;
            align-items: center;
        }

        .institution-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 12px;
            padding: 4px 10px;
            border: 1px solid var(--pl-brand-border);
            border-radius: 6px;
            background: var(--pl-brand-tint);
            color: var(--pl-brand);
            font-size: 0.8125rem;
            font-weight: 600;
            letter-spacing: 0.01em;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(2rem, 4vw, 2.75rem);
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.025em;
            color: var(--pl-text);
        }

        .hero-subtitle {
            margin: 8px 0 0;
            font-size: clamp(1.1rem, 2vw, 1.3rem);
            font-weight: 600;
            line-height: 1.35;
            color: var(--pl-brand);
        }

        .hero-description {
            margin: 16px 0 0;
            max-width: 62ch;
            font-size: 1.02rem;
            color: var(--pl-text-secondary);
            line-height: 1.65;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-top: 24px;
        }

        .overview-panel {
            border: 1px solid var(--pl-border);
            border-radius: 10px;
            background: var(--pl-surface-alt);
            padding: 22px 24px;
        }

        .overview-panel-head {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--pl-border);
        }

        .overview-panel-head img {
            width: 64px;
            height: 51px;
            object-fit: contain;
            flex: 0 0 auto;
        }

        .overview-panel-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: var(--pl-text);
            line-height: 1.3;
        }

        .overview-panel-meta {
            margin: 2px 0 0;
            font-size: 0.875rem;
            color: var(--pl-text-muted);
        }

        .workflow-list {
            list-style: none;
            margin: 16px 0 0;
            padding: 0;
            display: grid;
            gap: 10px;
        }

        .workflow-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.9375rem;
            color: var(--pl-text-secondary);
            line-height: 1.45;
        }

        .workflow-step {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 24px;
            width: 24px;
            height: 24px;
            margin-top: 1px;
            border-radius: 6px;
            background: var(--pl-brand-tint);
            border: 1px solid var(--pl-brand-border);
            color: var(--pl-brand);
            font-size: 0.8125rem;
            font-weight: 700;
        }

        /* Section base */
        .section {
            padding: 44px 0;
            border-bottom: 1px solid var(--pl-border);
        }

        .section-alt {
            background: var(--pl-surface-alt);
        }

        .section-header {
            max-width: 68ch;
            margin-bottom: 26px;
        }

        .section-header h2 {
            margin: 0;
            font-size: 1.55rem;
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -0.02em;
            color: var(--pl-text);
        }

        .section-header p {
            margin: 8px 0 0;
            color: var(--pl-text-secondary);
            font-size: 1rem;
        }

        /* Purpose */
        .purpose-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .purpose-item {
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-radius: 8px;
            padding: 18px 20px;
        }

        .purpose-item h3 {
            margin: 0 0 6px;
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--pl-text);
        }

        .purpose-item p {
            margin: 0;
            font-size: 0.9375rem;
            color: var(--pl-text-secondary);
            line-height: 1.55;
        }

        /* Features */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .feature-card {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 18px;
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-radius: 8px;
        }

        .feature-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 8px;
            background: var(--pl-brand-tint);
            border: 1px solid var(--pl-brand-border);
            color: var(--pl-brand-action);
            flex: 0 0 auto;
        }

        .feature-card h3 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.3;
            color: var(--pl-text);
        }

        .feature-card p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--pl-text-secondary);
            line-height: 1.5;
        }

        /* Access strip */
        .access-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 24px 28px;
            border: 1px solid var(--pl-brand-border);
            border-radius: 10px;
            background: var(--pl-brand-tint);
        }

        .access-copy {
            max-width: 66ch;
        }

        .access-copy h2 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--pl-brand);
        }

        .access-copy p {
            margin: 6px 0 0;
            font-size: 0.95rem;
            color: var(--pl-text-secondary);
        }

        .access-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            flex: 0 0 auto;
        }

        /* Footer */
        .site-footer {
            background: var(--pl-surface);
            padding: 28px 0 32px;
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .footer-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .footer-brand img {
            width: 36px;
            height: 29px;
            object-fit: contain;
            flex: 0 0 auto;
        }

        .footer-title {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--pl-text);
        }

        .footer-meta {
            margin: 2px 0 0;
            font-size: 0.875rem;
            color: var(--pl-text-muted);
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
        }

        .footer-links a {
            color: var(--pl-text-secondary);
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
        }

        .footer-links a:hover {
            color: var(--pl-brand);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        @media (max-width: 980px) {
            .features-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .hero-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }
        }

        @media (max-width: 760px) {
            .site-nav {
                display: none;
            }

            .purpose-grid {
                grid-template-columns: 1fr;
            }

            .access-box {
                flex-direction: column;
                align-items: flex-start;
                padding: 20px;
            }
        }

        @media (max-width: 560px) {
            .container {
                padding: 0 16px;
            }

            .header-inner {
                min-height: 62px;
                gap: 12px;
            }

            .brand-institution {
                font-size: 0.72rem;
            }

            .header-actions .btn-dashboard {
                display: none;
            }

            .hero {
                padding: 32px 0 28px;
            }

            .section {
                padding: 32px 0;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .hero-actions .btn,
            .access-actions .btn {
                width: 100%;
            }

            .overview-panel {
                padding: 18px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .btn {
                transition: none;
            }
        }
    </style>
</head>
<body>
    <a href="#main-content" class="skip-link">Skip to main content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ url('/') }}" class="brand" aria-label="ProjectLink home">
                <img src="{{ $localLogoUrl }}" width="42" height="34" alt="ProjectLink logo">
                <span class="brand-text">
                    <span class="brand-name">ProjectLink</span>
                    <span class="brand-institution">Holy Name University</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="Primary navigation">
                <a href="#purpose" class="nav-link">Purpose</a>
                <a href="#features" class="nav-link">Features</a>
                <a href="#access" class="nav-link">Access</a>
            </nav>

            <div class="header-actions">
                @auth
                    <a href="{{ route(dashboard_route_for(auth()->user())) }}" class="btn btn-secondary btn-dashboard">Dashboard</a>
                @endauth
                <a href="{{ route('login') }}" class="btn btn-primary">Sign In</a>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="hero" aria-labelledby="hero-title">
            <div class="container hero-grid">
                <div>
                    <p class="institution-tag">Holy Name University &middot; Community Extension and Linkages Program</p>
                    <h1 id="hero-title">ProjectLink</h1>
                    <p class="hero-subtitle">Community Extension Project Monitoring &amp; Volunteer Management System</p>
                    <p class="hero-description">
                        ProjectLink is the official web-based information system used at Holy Name University (HNU) to manage community extension initiatives. It brings together project proposal submissions, review monitoring, volunteer participation, attendance tracking, narrative reports, evaluations, and certificate management in a single organized platform.
                    </p>
                    <div class="hero-actions">
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg">
                            <span>Sign In</span>
                            <x-ui-icon name="arrow-right" :size="18" />
                        </a>
                        @auth
                            <a href="{{ route(dashboard_route_for(auth()->user())) }}" class="btn btn-secondary btn-lg">Go to Dashboard</a>
                        @else
                            <a href="#features" class="btn btn-secondary btn-lg">View System Features</a>
                        @endauth
                    </div>
                </div>

                <aside class="overview-panel" aria-label="Platform lifecycle overview">
                    <div class="overview-panel-head">
                        <img src="{{ $localLogoUrl }}" width="64" height="51" alt="ProjectLink official logo">
                        <div>
                            <h2 class="overview-panel-title">HNU ProjectLink Portal</h2>
                            <p class="overview-panel-meta">End-to-end extension project workflow</p>
                        </div>
                    </div>
                    <ol class="workflow-list">
                        <li>
                            <span class="workflow-step" aria-hidden="true">1</span>
                            <span><strong>Proposal &amp; Review</strong> &mdash; Student organizations, colleges, and departments submit proposals for multi-stage CELP and CSA review.</span>
                        </li>
                        <li>
                            <span class="workflow-step" aria-hidden="true">2</span>
                            <span><strong>Volunteer Participation</strong> &mdash; Students, employees, and alumni browse approved activities and submit volunteer applications.</span>
                        </li>
                        <li>
                            <span class="workflow-step" aria-hidden="true">3</span>
                            <span><strong>Attendance &amp; Evaluation</strong> &mdash; Initiators record session attendance and encode beneficiary evaluations for completed outreach activities.</span>
                        </li>
                        <li>
                            <span class="workflow-step" aria-hidden="true">4</span>
                            <span><strong>Reports &amp; Certificates</strong> &mdash; Narrative reports, accomplishment summaries, and participation certificates are reviewed and archived.</span>
                        </li>
                    </ol>
                </aside>
            </div>
        </section>

        <section id="purpose" class="section section-alt" aria-labelledby="purpose-title">
            <div class="container">
                <div class="section-header">
                    <h2 id="purpose-title">Purpose of the Platform</h2>
                    <p>
                        Designed as a unified university information system, ProjectLink streamlines coordination between the Community Extension and Linkages Program (CELP), the Center for Student Affairs (CSA), project proponents, and HNU participants.
                    </p>
                </div>

                <div class="purpose-grid">
                    <article class="purpose-item">
                        <h3>Centralized Extension Records</h3>
                        <p>Maintains project proposals, compliance documents, attendance logs, narrative reports, and certificates in one structured repository.</p>
                    </article>
                    <article class="purpose-item">
                        <h3>Transparent Monitoring Workflow</h3>
                        <p>Provides role-based visibility into proposal reviews, revisions, approvals, and activity milestones across involved university offices.</p>
                    </article>
                    <article class="purpose-item">
                        <h3>Streamlined Volunteer Coordination</h3>
                        <p>Simplifies activity announcements, participant applications, attendance verification, and certificate issuance for community outreach events.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="features" class="section" aria-labelledby="features-title">
            <div class="container">
                <div class="section-header">
                    <h2 id="features-title">Main System Features</h2>
                    <p>Core modules supporting the full lifecycle of Holy Name University community extension programs.</p>
                </div>

                <div class="features-grid">
                    @foreach($features as $feature)
                        <article class="feature-card">
                            <span class="feature-icon" aria-hidden="true">
                                <x-ui-icon :name="$feature['icon']" :size="20" />
                            </span>
                            <h3>{{ $feature['title'] }}</h3>
                            <p>{{ $feature['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="access" class="section section-alt" aria-labelledby="access-title">
            <div class="container">
                <div class="access-box">
                    <div class="access-copy">
                        <h2 id="access-title">Authorized Portal Access</h2>
                        <p>
                            ProjectLink is restricted to authorized Holy Name University personnel, student organizations, colleges/departments, and registered participants. Accounts are provisioned by the CELP Office and CSA Director. Sign in with your registered credentials to access your role-specific dashboard.
                        </p>
                    </div>
                    <div class="access-actions">
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Sign In to ProjectLink</a>
                        @if($hasApk)
                            <a href="{{ route('mobile.download') }}" class="btn btn-secondary btn-lg">Android App (APK)</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div class="footer-brand">
                <img src="{{ $localLogoUrl }}" width="36" height="29" alt="ProjectLink logo">
                <div>
                    <p class="footer-title">ProjectLink &middot; Holy Name University (HNU)</p>
                    <p class="footer-meta">Community Extension Project Monitoring &amp; Volunteer Management System &middot; Community Extension and Linkages Program</p>
                </div>
            </div>

            <nav class="footer-links" aria-label="Footer navigation">
                <a href="{{ url('/') }}">Home</a>
                <a href="#purpose">Purpose</a>
                <a href="#features">Features</a>
                <a href="{{ route('login') }}">Sign In</a>
            </nav>
        </div>
    </footer>
</body>
</html>
