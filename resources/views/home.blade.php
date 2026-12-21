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
    $campusBgUrl = asset('images/projectlink-campus-bg.png');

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

    $pillars = [
        [
            'icon' => 'archive',
            'title' => 'Centralized Extension Records',
            'description' => 'Maintains project proposals, compliance requirements, attendance logs, narrative reports, and participation certificates in one organized institutional repository.',
        ],
        [
            'icon' => 'check-circle',
            'title' => 'Transparent Monitoring Workflow',
            'description' => 'Provides clear, role-based visibility into proposal submissions, review feedback, revisions, approvals, and project milestones across CELP and CSA.',
        ],
        [
            'icon' => 'users-group',
            'title' => 'Streamlined Volunteer Coordination',
            'description' => 'Connects university initiatives with students, employees, and alumni through structured activity announcements, applications, attendance checks, and certificates.',
        ],
    ];

    $workflowSteps = [
        [
            'step' => '01',
            'icon' => 'file',
            'title' => 'Proposal & Review',
            'description' => 'Student organizations, colleges, and departments submit proposals for multi-stage CELP and CSA evaluation.',
        ],
        [
            'step' => '02',
            'icon' => 'users-group',
            'title' => 'Volunteer Participation',
            'description' => 'Students, employees, and alumni browse approved activities, apply online, and track application status.',
        ],
        [
            'step' => '03',
            'icon' => 'qr',
            'title' => 'Attendance & Evaluation',
            'description' => 'Project initiators verify session attendance and encode beneficiary evaluations for completed outreach events.',
        ],
        [
            'step' => '04',
            'icon' => 'shield',
            'title' => 'Reports & Certificates',
            'description' => 'Narrative reports, accomplishment summaries, and participation certificates are reviewed, issued, and archived.',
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
            'description' => 'Enable students, employees, and alumni to browse extension activities, apply online, and monitor application updates.',
        ],
        [
            'icon' => 'qr',
            'title' => 'Attendance Monitoring',
            'description' => 'Record and manage activity attendance through session-based QR check-ins, signature sheets, and verified logs.',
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

    $roles = [
        [
            'icon' => 'shield',
            'title' => 'CELP Personnel',
            'subtitle' => 'Head, Coordinator & Secretary',
            'description' => 'Oversee extension proposals, coordinate reviews, manage accounts, validate reports, and monitor university-wide programs.',
        ],
        [
            'icon' => 'check-circle',
            'title' => 'CSA Director',
            'subtitle' => 'Center for Student Affairs',
            'description' => 'Review student organization proposals, verify compliance requirements, and monitor co-curricular extension activities.',
        ],
        [
            'icon' => 'building',
            'title' => 'Student Organizations & Colleges',
            'subtitle' => 'Project Initiators',
            'description' => 'Propose community extension projects, publish approved activities, manage volunteers, track attendance, and submit reports.',
        ],
        [
            'icon' => 'user',
            'title' => 'University Participants',
            'subtitle' => 'Students, Employees & Alumni',
            'description' => 'Discover approved community initiatives, submit volunteer applications, record attendance, and access certificates.',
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
            --pl-forest: #063b27;
            --pl-brand: #0f5132;
            --pl-action: #087c5b;
            --pl-action-hover: #065f46;
            --pl-mint: #e8f5ee;
            --pl-mint-border: #bfe0cd;
            --pl-gold: #c9a24b;
            --pl-gold-soft: #f3e8ce;
            --pl-surface: #ffffff;
            --pl-surface-alt: #f4f8f6;
            --pl-border: #d8e4de;
            --pl-border-strong: #bccfc6;
            --pl-text: #0f172a;
            --pl-text-body: #334155;
            --pl-text-muted: #475569;
            --pl-shadow-sm: 0 2px 8px rgba(6, 59, 39, 0.05);
            --pl-shadow-md: 0 10px 28px rgba(6, 59, 39, 0.09);
            --pl-shadow-lg: 0 18px 42px rgba(4, 34, 22, 0.22);
            --pl-max-width: 1180px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            overflow-x: clip;
        }

        body {
            margin: 0;
            background: var(--pl-surface);
            color: var(--pl-text);
            font-family: var(--font-sans);
            font-size: 16px;
            line-height: 1.65;
            overflow-x: clip;
        }

        a {
            color: var(--pl-action);
        }

        a:focus-visible,
        button:focus-visible {
            outline: 3px solid rgba(8, 124, 91, 0.45);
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
            background: var(--pl-forest);
            color: #ffffff;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
        }

        .skip-link:focus {
            top: 12px;
        }

        .prose-justify {
            text-align: left;
        }

        @media (min-width: 640px) {
            .prose-justify {
                text-align: justify;
                hyphens: auto;
            }
        }

        /* Header */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.97);
            border-bottom: 1px solid var(--pl-border);
            box-shadow: 0 2px 10px rgba(6, 59, 39, 0.05);
            backdrop-filter: blur(8px);
        }

        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            min-height: 74px;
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
            width: 46px;
            height: 37px;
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
            font-size: 1.22rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--pl-brand);
        }

        .brand-institution {
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: var(--pl-text-muted);
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .site-nav {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .site-nav .nav-link {
            padding: 8px 13px;
            border-radius: 7px;
            color: var(--pl-text-body);
            font-size: 0.9375rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 140ms ease, color 140ms ease;
        }

        .site-nav .nav-link:hover {
            background: var(--pl-mint);
            color: var(--pl-brand);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 0 0 auto;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 9px 20px;
            border-radius: 8px;
            border: 1px solid transparent;
            font-size: 0.95rem;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease, transform 150ms ease, box-shadow 150ms ease;
        }

        .btn-primary {
            background: var(--pl-action);
            border-color: var(--pl-action);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(8, 124, 91, 0.22);
        }

        .btn-primary:hover {
            background: var(--pl-action-hover);
            border-color: var(--pl-action-hover);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(6, 95, 70, 0.28);
        }

        .btn-outline {
            background: var(--pl-surface);
            border-color: var(--pl-border-strong);
            color: var(--pl-text);
        }

        .btn-outline:hover {
            background: var(--pl-mint);
            border-color: var(--pl-action);
            color: var(--pl-brand);
        }

        .btn-hero-primary {
            background: #ffffff;
            border-color: #ffffff;
            color: var(--pl-forest);
            box-shadow: 0 8px 20px rgba(3, 27, 17, 0.24);
        }

        .btn-hero-primary:hover {
            background: var(--pl-mint);
            border-color: var(--pl-mint);
            color: var(--pl-forest);
            transform: translateY(-1px);
        }

        .btn-hero-secondary {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.48);
            color: #ffffff;
        }

        .btn-hero-secondary:hover {
            background: rgba(255, 255, 255, 0.22);
            border-color: #ffffff;
            color: #ffffff;
        }

        .btn-lg {
            min-height: 48px;
            padding: 12px 24px;
            font-size: 1rem;
        }

        /* Hero Banner */
        .hero {
            position: relative;
            isolation: isolate;
            padding: 60px 0 64px;
            background: var(--pl-forest) url('{{ $campusBgUrl }}') center / cover no-repeat;
            border-bottom: 4px solid var(--pl-gold);
            color: #ffffff;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            background: linear-gradient(125deg, rgba(4, 44, 29, 0.94) 0%, rgba(11, 74, 49, 0.87) 58%, rgba(8, 92, 62, 0.78) 100%);
        }

        .hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.9fr);
            gap: 44px;
            align-items: center;
        }

        .institution-badge {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0 0 16px;
            padding: 6px 14px;
            border: 1px solid rgba(201, 162, 75, 0.55);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.09);
            color: var(--pl-gold-soft);
            font-size: 0.84rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        .institution-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--pl-gold);
            flex: 0 0 8px;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(2.4rem, 4.8vw, 3.35rem);
            font-weight: 800;
            line-height: 1.08;
            letter-spacing: -0.025em;
            color: #ffffff;
        }

        .hero-subtitle {
            margin: 12px 0 0;
            font-size: clamp(1.15rem, 2vw, 1.38rem);
            font-weight: 600;
            line-height: 1.35;
            color: #d1fae5;
        }

        .hero-rule {
            width: 64px;
            height: 3px;
            margin: 20px 0 18px;
            border-radius: 999px;
            background: var(--pl-gold);
        }

        .hero-description {
            margin: 0;
            max-width: 60ch;
            font-size: 1.04rem;
            line-height: 1.7;
            color: rgba(241, 249, 245, 0.94);
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-top: 28px;
        }

        .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 0.875rem;
            color: rgba(230, 247, 238, 0.9);
        }

        .hero-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-weight: 600;
        }

        .hero-meta-item svg {
            color: var(--pl-gold);
        }

        /* Hero Portal Snapshot Card */
        .portal-card {
            background: #ffffff;
            color: var(--pl-text);
            border: 1px solid rgba(255, 255, 255, 0.65);
            border-radius: 14px;
            padding: 26px;
            box-shadow: var(--pl-shadow-lg);
        }

        .portal-card-head {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--pl-border);
        }

        .portal-logo-wrap {
            display: grid;
            place-items: center;
            width: 64px;
            height: 64px;
            flex: 0 0 64px;
            border-radius: 12px;
            background: var(--pl-mint);
            border: 1px solid var(--pl-mint-border);
            padding: 6px;
        }

        .portal-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .portal-card-title {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--pl-brand);
            line-height: 1.25;
        }

        .portal-card-sub {
            margin: 3px 0 0;
            font-size: 0.875rem;
            color: var(--pl-text-muted);
            font-weight: 500;
        }

        .scope-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-top: 18px;
        }

        .scope-item {
            padding: 14px;
            border-radius: 10px;
            background: var(--pl-surface-alt);
            border: 1px solid var(--pl-border);
        }

        .scope-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: var(--pl-mint);
            color: var(--pl-action);
            margin-bottom: 8px;
        }

        .scope-item strong {
            display: block;
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--pl-text);
            line-height: 1.3;
        }

        .scope-item span {
            display: block;
            margin-top: 3px;
            font-size: 0.82rem;
            color: var(--pl-text-muted);
            line-height: 1.4;
        }

        .portal-card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid var(--pl-border);
            font-size: 0.84rem;
            color: var(--pl-text-muted);
        }

        .portal-card-foot a {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 700;
            color: var(--pl-action);
            text-decoration: none;
        }

        .portal-card-foot a:hover {
            color: var(--pl-forest);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        /* Shared Sections */
        .section {
            padding: 64px 0;
            border-bottom: 1px solid var(--pl-border);
        }

        .section-alt {
            background: var(--pl-surface-alt);
        }

        .section-header {
            max-width: 72ch;
            margin-bottom: 34px;
        }

        .section-header.is-centered {
            margin-left: auto;
            margin-right: auto;
            text-align: center;
        }

        .section-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 10px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: var(--pl-action);
        }

        .section-eyebrow::before {
            content: '';
            display: inline-block;
            width: 22px;
            height: 2px;
            border-radius: 999px;
            background: var(--pl-gold);
        }

        .section-header h2 {
            margin: 0;
            font-size: clamp(1.65rem, 2.8vw, 2.05rem);
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: var(--pl-text);
        }

        .section-header p {
            margin: 12px 0 0;
            font-size: 1.02rem;
            color: var(--pl-text-body);
            line-height: 1.7;
        }

        /* Purpose Pillars */
        .pillars-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }

        .pillar-card {
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-top: 3px solid var(--pl-action);
            border-radius: 12px;
            padding: 26px 24px;
            box-shadow: var(--pl-shadow-sm);
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }

        .pillar-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--pl-shadow-md);
            border-color: var(--pl-mint-border);
            border-top-color: var(--pl-forest);
        }

        .icon-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 11px;
            background: var(--pl-mint);
            border: 1px solid var(--pl-mint-border);
            color: var(--pl-brand);
            margin-bottom: 16px;
        }

        .pillar-card h3 {
            margin: 0 0 10px;
            font-size: 1.12rem;
            font-weight: 700;
            color: var(--pl-text);
            line-height: 1.3;
        }

        .pillar-card p {
            margin: 0;
            font-size: 0.96rem;
            color: var(--pl-text-body);
            line-height: 1.65;
        }

        /* 4-Step Workflow */
        .workflow-grid {
            position: relative;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }

        .workflow-card {
            position: relative;
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-radius: 12px;
            padding: 24px 20px;
            box-shadow: var(--pl-shadow-sm);
        }

        .workflow-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .workflow-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 10px;
            border-radius: 999px;
            background: var(--pl-forest);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .workflow-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--pl-mint);
            border: 1px solid var(--pl-mint-border);
            color: var(--pl-action);
        }

        .workflow-card h3 {
            margin: 0 0 8px;
            font-size: 1.04rem;
            font-weight: 700;
            color: var(--pl-text);
            line-height: 1.3;
        }

        .workflow-card p {
            margin: 0;
            font-size: 0.93rem;
            color: var(--pl-text-body);
            line-height: 1.6;
        }

        /* 8 Features Grid */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }

        .feature-card {
            display: flex;
            flex-direction: column;
            padding: 24px 22px;
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-radius: 12px;
            box-shadow: var(--pl-shadow-sm);
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }

        .feature-card:hover {
            transform: translateY(-2px);
            border-color: var(--pl-action);
            box-shadow: var(--pl-shadow-md);
        }

        .feature-card .icon-badge {
            width: 46px;
            height: 46px;
            margin-bottom: 14px;
            background: linear-gradient(135deg, #ecf9f2 0%, #dcf2e6 100%);
        }

        .feature-card h3 {
            margin: 0 0 8px;
            font-size: 1.02rem;
            font-weight: 700;
            line-height: 1.35;
            color: var(--pl-text);
        }

        .feature-card p {
            margin: 0;
            font-size: 0.93rem;
            color: var(--pl-text-body);
            line-height: 1.6;
        }

        /* Authorized User Roles */
        .roles-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .role-card {
            background: var(--pl-surface);
            border: 1px solid var(--pl-border);
            border-radius: 12px;
            padding: 22px 20px;
            box-shadow: var(--pl-shadow-sm);
        }

        .role-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--pl-mint);
            border: 1px solid var(--pl-mint-border);
            color: var(--pl-brand);
            margin-bottom: 14px;
        }

        .role-card h3 {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--pl-text);
            line-height: 1.3;
        }

        .role-sub {
            margin: 3px 0 10px;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--pl-action);
        }

        .role-card p {
            margin: 0;
            font-size: 0.92rem;
            color: var(--pl-text-body);
            line-height: 1.6;
        }

        /* Access Callout */
        .access-section {
            padding: 56px 0;
            background: var(--pl-surface);
        }

        .access-card {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) auto;
            gap: 32px;
            align-items: center;
            padding: 36px 40px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--pl-forest) 0%, var(--pl-brand) 62%, #0a6e4c 100%);
            border: 1px solid rgba(201, 162, 75, 0.45);
            color: #ffffff;
            box-shadow: var(--pl-shadow-lg);
        }

        .access-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin: 0 0 8px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--pl-gold-soft);
        }

        .access-copy h2 {
            margin: 0;
            font-size: clamp(1.4rem, 2.5vw, 1.8rem);
            font-weight: 800;
            color: #ffffff;
            line-height: 1.25;
        }

        .access-copy p {
            margin: 10px 0 0;
            max-width: 64ch;
            font-size: 0.98rem;
            line-height: 1.65;
            color: rgba(235, 249, 241, 0.92);
        }

        .access-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 220px;
        }

        /* Footer */
        .site-footer {
            background: #07261a;
            color: rgba(226, 240, 232, 0.9);
            border-top: 3px solid var(--pl-gold);
            padding: 44px 0 28px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) minmax(0, 0.85fr) minmax(0, 1fr);
            gap: 36px;
            padding-bottom: 28px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }

        .footer-brand {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }

        .footer-logo-wrap {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            border-radius: 10px;
            background: #ffffff;
            padding: 5px;
        }

        .footer-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .footer-title {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            color: #ffffff;
        }

        .footer-desc {
            margin: 6px 0 0;
            font-size: 0.9rem;
            line-height: 1.6;
            color: rgba(214, 232, 222, 0.85);
            max-width: 46ch;
        }

        .footer-heading {
            margin: 0 0 12px;
            font-size: 0.84rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--pl-gold-soft);
        }

        .footer-links {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 8px;
        }

        .footer-links a {
            color: rgba(226, 240, 232, 0.9);
            font-size: 0.92rem;
            font-weight: 500;
            text-decoration: none;
        }

        .footer-links a:hover {
            color: #ffffff;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .footer-office {
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.65;
            color: rgba(214, 232, 222, 0.85);
        }

        .footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding-top: 20px;
            font-size: 0.84rem;
            color: rgba(196, 218, 206, 0.82);
        }

        @media (max-width: 1060px) {
            .features-grid,
            .workflow-grid,
            .roles-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .hero-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }

            .access-card {
                grid-template-columns: 1fr;
                padding: 30px;
            }

            .access-actions {
                flex-direction: row;
                flex-wrap: wrap;
                min-width: 0;
            }

            .footer-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 820px) {
            .site-nav {
                display: none;
            }

            .pillars-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 580px) {
            .container {
                padding: 0 16px;
            }

            .header-inner {
                min-height: 64px;
                gap: 10px;
            }

            .brand img {
                width: 40px;
                height: 32px;
            }

            .brand-name {
                font-size: 1.08rem;
            }

            .brand-institution {
                font-size: 0.68rem;
            }

            .header-actions .btn-dashboard {
                display: none;
            }

            .hero {
                padding: 40px 0 44px;
            }

            .section {
                padding: 44px 0;
            }

            .scope-grid,
            .features-grid,
            .workflow-grid,
            .roles-grid,
            .footer-grid {
                grid-template-columns: 1fr;
            }

            .hero-actions .btn,
            .access-actions .btn {
                width: 100%;
            }

            .portal-card {
                padding: 20px;
            }

            .access-card {
                padding: 24px 20px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .btn,
            .pillar-card,
            .feature-card {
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
                <img src="{{ $localLogoUrl }}" width="46" height="37" alt="ProjectLink logo">
                <span class="brand-text">
                    <span class="brand-name">ProjectLink</span>
                    <span class="brand-institution">Holy Name University</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="Primary navigation">
                <a href="#purpose" class="nav-link">Purpose</a>
                <a href="#workflow" class="nav-link">Workflow</a>
                <a href="#features" class="nav-link">Features</a>
                <a href="#users" class="nav-link">Users</a>
                <a href="#access" class="nav-link">Access</a>
            </nav>

            <div class="header-actions">
                @auth
                    <a href="{{ route(dashboard_route_for(auth()->user())) }}" class="btn btn-outline btn-dashboard">Dashboard</a>
                @endauth
                <a href="{{ route('login') }}" class="btn btn-primary">Sign In</a>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="hero" aria-labelledby="hero-title">
            <div class="container hero-grid">
                <div>
                    <p class="institution-badge">
                        <span class="institution-dot" aria-hidden="true"></span>
                        <span>Holy Name University &middot; Community Extension and Linkages Program</span>
                    </p>
                    <h1 id="hero-title">ProjectLink</h1>
                    <p class="hero-subtitle">Community Extension Project Monitoring &amp; Volunteer Management System</p>
                    <div class="hero-rule" aria-hidden="true"></div>
                    <p class="hero-description prose-justify">
                        ProjectLink is the official web-based information system of Holy Name University (HNU) for managing community extension initiatives. It centralizes project proposal submissions, multi-stage review monitoring, volunteer participation, attendance tracking, narrative reports, evaluations, and certificate management within one organized institutional platform.
                    </p>

                    <div class="hero-actions">
                        <a href="{{ route('login') }}" class="btn btn-hero-primary btn-lg">
                            <span>Sign In to Portal</span>
                            <x-ui-icon name="arrow-right" :size="18" />
                        </a>
                        @auth
                            <a href="{{ route(dashboard_route_for(auth()->user())) }}" class="btn btn-hero-secondary btn-lg">Go to Dashboard</a>
                        @else
                            <a href="#features" class="btn btn-hero-secondary btn-lg">Explore System Features</a>
                        @endauth
                    </div>

                    <div class="hero-meta" aria-label="Platform highlights">
                        <span class="hero-meta-item">
                            <x-ui-icon name="check-circle" :size="16" />
                            <span>CELP &amp; CSA Integrated Workflow</span>
                        </span>
                        <span class="hero-meta-item">
                            <x-ui-icon name="lock" :size="16" />
                            <span>Role-Based University Access</span>
                        </span>
                        <span class="hero-meta-item">
                            <x-ui-icon name="qr" :size="16" />
                            <span>QR Attendance &amp; Certificates</span>
                        </span>
                    </div>
                </div>

                <aside class="portal-card" aria-label="ProjectLink system scope">
                    <div class="portal-card-head">
                        <div class="portal-logo-wrap">
                            <img src="{{ $localLogoUrl }}" width="52" height="42" alt="ProjectLink official emblem">
                        </div>
                        <div>
                            <h2 class="portal-card-title">HNU ProjectLink Portal</h2>
                            <p class="portal-card-sub">Unified Community Extension System</p>
                        </div>
                    </div>

                    <div class="scope-grid">
                        <div class="scope-item">
                            <span class="scope-icon" aria-hidden="true">
                                <x-ui-icon name="file" :size="18" />
                            </span>
                            <strong>Proposals</strong>
                            <span>Structured routing &amp; review tracking</span>
                        </div>
                        <div class="scope-item">
                            <span class="scope-icon" aria-hidden="true">
                                <x-ui-icon name="users-group" :size="18" />
                            </span>
                            <strong>Volunteers</strong>
                            <span>Applications &amp; participant rosters</span>
                        </div>
                        <div class="scope-item">
                            <span class="scope-icon" aria-hidden="true">
                                <x-ui-icon name="qr" :size="18" />
                            </span>
                            <strong>Attendance</strong>
                            <span>QR check-ins &amp; verified logs</span>
                        </div>
                        <div class="scope-item">
                            <span class="scope-icon" aria-hidden="true">
                                <x-ui-icon name="shield" :size="18" />
                            </span>
                            <strong>Certificates</strong>
                            <span>Issuance &amp; correction tracking</span>
                        </div>
                    </div>

                    <div class="portal-card-foot">
                        <span>Authorized HNU accounts only</span>
                        <a href="{{ route('login') }}">
                            <span>Sign in</span>
                            <x-ui-icon name="arrow-right" :size="15" />
                        </a>
                    </div>
                </aside>
            </div>
        </section>

        <section id="purpose" class="section" aria-labelledby="purpose-title">
            <div class="container">
                <div class="section-header">
                    <p class="section-eyebrow">Platform Purpose</p>
                    <h2 id="purpose-title">Purpose of the Platform</h2>
                    <p class="prose-justify">
                        Built specifically as a university information system, ProjectLink streamlines coordination between the Community Extension and Linkages Program (CELP), the Center for Student Affairs (CSA), project proponents, and HNU participants. It replaces fragmented manual tracking with reliable digital workflows and clear documentation standards.
                    </p>
                </div>

                <div class="pillars-grid">
                    @foreach($pillars as $pillar)
                        <article class="pillar-card">
                            <span class="icon-badge" aria-hidden="true">
                                <x-ui-icon :name="$pillar['icon']" :size="22" />
                            </span>
                            <h3>{{ $pillar['title'] }}</h3>
                            <p class="prose-justify">{{ $pillar['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="workflow" class="section section-alt" aria-labelledby="workflow-title">
            <div class="container">
                <div class="section-header is-centered">
                    <p class="section-eyebrow">End-to-End Process</p>
                    <h2 id="workflow-title">Extension Project Workflow</h2>
                    <p>Every community extension initiative follows a clear, documented lifecycle from proposal submission to final reporting.</p>
                </div>

                <div class="workflow-grid">
                    @foreach($workflowSteps as $item)
                        <article class="workflow-card">
                            <div class="workflow-top">
                                <span class="workflow-num">Step {{ $item['step'] }}</span>
                                <span class="workflow-icon" aria-hidden="true">
                                    <x-ui-icon :name="$item['icon']" :size="19" />
                                </span>
                            </div>
                            <h3>{{ $item['title'] }}</h3>
                            <p class="prose-justify">{{ $item['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="features" class="section" aria-labelledby="features-title">
            <div class="container">
                <div class="section-header">
                    <p class="section-eyebrow">System Modules</p>
                    <h2 id="features-title">Main System Features</h2>
                    <p class="prose-justify">
                        ProjectLink provides eight integrated modules designed to support proposal management, real-time monitoring, volunteer coordination, documentation, and institutional reporting for Holy Name University community extension programs.
                    </p>
                </div>

                <div class="features-grid">
                    @foreach($features as $feature)
                        <article class="feature-card">
                            <span class="icon-badge" aria-hidden="true">
                                <x-ui-icon :name="$feature['icon']" :size="22" />
                            </span>
                            <h3>{{ $feature['title'] }}</h3>
                            <p class="prose-justify">{{ $feature['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="users" class="section section-alt" aria-labelledby="users-title">
            <div class="container">
                <div class="section-header is-centered">
                    <p class="section-eyebrow">University Users</p>
                    <h2 id="users-title">Who Uses ProjectLink</h2>
                    <p>Role-specific workspaces ensure every office, organization, and participant sees only the tools and records assigned to them.</p>
                </div>

                <div class="roles-grid">
                    @foreach($roles as $role)
                        <article class="role-card">
                            <span class="role-icon" aria-hidden="true">
                                <x-ui-icon :name="$role['icon']" :size="20" />
                            </span>
                            <h3>{{ $role['title'] }}</h3>
                            <p class="role-sub">{{ $role['subtitle'] }}</p>
                            <p class="prose-justify">{{ $role['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="access" class="access-section" aria-labelledby="access-title">
            <div class="container">
                <div class="access-card">
                    <div class="access-copy">
                        <p class="access-eyebrow">
                            <x-ui-icon name="lock" :size="15" />
                            <span>Authorized Portal Access</span>
                        </p>
                        <h2 id="access-title">Sign In to Access Your ProjectLink Workspace</h2>
                        <p class="prose-justify">
                            ProjectLink is restricted to authorized Holy Name University personnel, student organizations, colleges/departments, and registered participants. Accounts are provisioned by the CELP Office and CSA Director. Use your registered credentials to continue to your role-specific dashboard.
                        </p>
                    </div>
                    <div class="access-actions">
                        <a href="{{ route('login') }}" class="btn btn-hero-primary btn-lg">
                            <span>Sign In to ProjectLink</span>
                            <x-ui-icon name="arrow-right" :size="18" />
                        </a>
                        @if($hasApk)
                            <a href="{{ route('mobile.download') }}" class="btn btn-hero-secondary btn-lg">
                                <x-ui-icon name="download" :size="18" />
                                <span>Android App (APK)</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">
                        <div class="footer-logo-wrap">
                            <img src="{{ $localLogoUrl }}" width="38" height="30" alt="ProjectLink logo">
                        </div>
                        <div>
                            <p class="footer-title">ProjectLink &middot; HNU</p>
                            <p class="footer-desc prose-justify">
                                Community Extension Project Monitoring and Volunteer Management System of Holy Name University. Supporting organized outreach planning, participation tracking, and institutional reporting.
                            </p>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="footer-heading">Navigation</h3>
                    <ul class="footer-links">
                        <li><a href="{{ url('/') }}">Home</a></li>
                        <li><a href="#purpose">Purpose</a></li>
                        <li><a href="#workflow">Workflow</a></li>
                        <li><a href="#features">System Features</a></li>
                        <li><a href="#users">Who Uses ProjectLink</a></li>
                        <li><a href="{{ route('login') }}">Sign In</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="footer-heading">Institution</h3>
                    <p class="footer-office">
                        <strong>Holy Name University (HNU)</strong><br>
                        Community Extension and Linkages Program (CELP)<br>
                        Center for Student Affairs (CSA)
                    </p>
                </div>
            </div>

            <div class="footer-bottom">
                <span>ProjectLink &mdash; Community Extension Project Monitoring &amp; Volunteer Management System</span>
                <span>Holy Name University</span>
            </div>
        </div>
    </footer>
</body>
</html>
