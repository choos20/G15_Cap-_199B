<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        try {
            if (sessionStorage.getItem('projectlink.mobile-navigation-pending') === '1') {
                sessionStorage.removeItem('projectlink.mobile-navigation-pending');
                if (window.matchMedia('(max-width:1023px)').matches) {
                    document.documentElement.classList.add('app-navigation-pending');
                }
            }
        } catch { /* Navigation feedback is optional when storage is restricted. */ }
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', config('app.name', 'ProjectLink'))</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo_nobg.png') }}">
    @include('partials.typography')
    <link rel="stylesheet" href="@versionedAsset('css/personal-calendar.css')">
    <script src="@versionedAsset('js/personal-calendar.js')" defer></script>
    <link rel="stylesheet" href="@versionedAsset('css/notifications.css')">
    <link rel="stylesheet" href="@versionedAsset('css/announcement-center.css')">
    <link rel="stylesheet" href="@versionedAsset('css/support-center.css')">
    <script src="@versionedAsset('js/support-center.js')" defer></script>
    <link rel="stylesheet" href="@versionedAsset('css/date-range-filters.css')">
    <link rel="stylesheet" href="@versionedAsset('css/password-policy.css')">
    <link rel="stylesheet" href="@versionedAsset('css/proposal-upload-preview.css')">
    <link rel="stylesheet" href="@versionedAsset('css/rating-stars.css')">
    <link rel="stylesheet" href="@versionedAsset('css/holocity-ui.css')">
    <link rel="stylesheet" href="@versionedAsset('css/mobile-responsive.css')">
    <script src="@versionedAsset('js/holocity-ui.js')" defer></script>
    @if(session()->has('proposal_success'))
        <link rel="stylesheet" href="@versionedAsset('css/proposal-success-modal.css')">
    @endif
    @vite('resources/js/proposal-upload-preview.js')
    @vite('resources/js/count-up.js')
    <style>
        :root{--sidebar-width:260px;--content-max-width:none;--sidebar:#0b2926;--sidebar-deep:#08211f;--accent:#13b886;--muted:var(--ui-text-secondary);--text-secondary:var(--ui-text-secondary);--text-muted:var(--ui-text-secondary);--card:#ffffff;--text:var(--ui-text-primary)}
        *{box-sizing:border-box}
        html{min-width:0; overflow-x:hidden; scrollbar-gutter:stable}
        body{font-family:var(--font-sans); margin:0; background:#f6f7fb; color:var(--text); font-size:16px; line-height:1.5; min-width:0; overflow-x:hidden}
        body.nav-open{overflow:hidden}
        .app-shell{min-height:100vh}
        .sidebar{position:fixed; inset:0 auto 0 0; z-index:100; width:var(--sidebar-width); height:auto; overflow:visible; background:var(--sidebar); color:#e6f7f2; padding:22px 16px 16px; display:flex; flex-direction:column; border-right:1px solid rgba(255,255,255,0.06); transition:width 250ms ease,transform 250ms ease;}
        .brand{display:flex; align-items:center; gap:12px; margin-bottom:18px; padding:0 4px}
        .brand .logo{width:44px; height:44px; background:#10b981; border-radius:10px; display:flex; align-items:center; justify-content:center; font-weight:800; color:#05201f}
        .nav{flex:1 1 auto; margin-top:10px; padding:0 2px 8px; display:flex; flex-direction:column; gap:5px; min-height:0; overflow-y:auto; scrollbar-width:thin; scrollbar-color:rgba(148,163,184,0.35) transparent}
        .nav a{position:relative; min-height:44px; color:#d5e8e2; text-decoration:none; padding:10px 12px; border:1px solid transparent; border-radius:11px; display:flex; align-items:center; gap:12px; font-weight:600; font-size:0.9rem; line-height:1.3; transition:background 160ms ease,color 160ms ease,border-color 160ms ease,transform 160ms ease}
        .nav a svg{width:19px; height:19px; flex-shrink:0; opacity:0.86; color:#a8c9bd; transition:color 160ms ease,opacity 160ms ease}
        .nav a:hover{background:rgba(255,255,255,0.07); color:#fff; border-color:rgba(255,255,255,0.06); transform:translateX(2px)}
        .nav a:hover svg{color:#d1fae5; opacity:1}
        .nav a.active{background:#087c5b; color:#fff; border-color:rgba(110,231,183,0.26); box-shadow:0 3px 9px rgba(2,8,8,0.16)}
        .nav a.active svg{color:#d1fae5; opacity:1}
        .nav a.active::before{content:''; position:absolute; left:-1px; top:9px; bottom:9px; width:3px; background:#6ee7b7; border-radius:0 4px 4px 0}
        .nav .nav-group{min-width:0}
        .nav .nav-group summary{position:relative; min-height:44px; color:#d5e8e2; text-decoration:none; padding:10px 32px 10px 12px; border:1px solid transparent; border-radius:11px; display:flex; align-items:center; gap:12px; font-weight:600; font-size:0.9rem; line-height:1.3; cursor:pointer; list-style:none; transition:background 160ms ease,color 160ms ease,border-color 160ms ease}
        .nav .nav-group summary::-webkit-details-marker{display:none}
        .nav .nav-group summary::after{content:''; position:absolute; right:14px; width:7px; height:7px; border-right:1.5px solid #a8c9bd; border-bottom:1.5px solid #a8c9bd; transform:rotate(45deg) translateY(-2px); transition:transform 160ms ease}
        .nav .nav-group[open] summary::after{transform:rotate(225deg) translate(-1px,-1px)}
        .nav .nav-group summary svg{width:19px; height:19px; flex-shrink:0; opacity:0.86; color:#a8c9bd}
        .nav .nav-group summary:hover{background:rgba(255,255,255,0.07); color:#fff; border-color:rgba(255,255,255,0.06)}
        .nav .nav-group summary:hover svg{color:#d1fae5; opacity:1}
        .nav .nav-group-links{display:grid; gap:3px; margin:4px 0 7px 18px; padding-left:10px; border-left:1px solid rgba(168,201,189,0.28)}
        .nav .nav-group-links a{min-height:36px; padding:8px 10px; color:#bcd3cb; font-size:0.82rem; font-weight:550; border-radius:8px}
        .nav .nav-group-links a svg{width:16px; height:16px; flex:0 0 16px; color:#9ab9ae; opacity:0.9}
        .nav .nav-group-links a:hover svg,.nav .nav-group-links a.active svg{color:#d1fae5; opacity:1}
        .nav .nav-group-links a:hover{transform:none}
        .nav .nav-group-links a.proposal-tracking-link:hover{transform:translateX(2px)}
        .nav .nav-group-links a.active{background:rgba(8,124,91,0.4); border-color:rgba(110,231,183,0.2); color:#fff; box-shadow:none}
        .nav .nav-group-links a.active::before{top:7px; bottom:7px}
        .sidebar-footer{margin-top:auto; padding-top:14px; border-top:1px solid rgba(255,255,255,0.1); font-size:0.9rem; color:#e6f7f2}
        .profile-photo-trigger{position:relative; display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; margin:0; padding:0; border:0; border-radius:50%; background:transparent; color:inherit; cursor:zoom-in; line-height:0}
        .profile-photo-trigger:focus-visible{outline:3px solid #6ee7b7; outline-offset:3px}
        .profile-photo-expand{display:inline-flex; align-items:center; justify-content:center; width:19px; height:19px; border:2px solid #fff; border-radius:50%; background:#eaf4ef; color:#164e3d; box-shadow:0 2px 7px rgba(0,0,0,.22)}
        .profile-photo-expand{position:absolute; right:-3px; bottom:-3px; pointer-events:none}
        .profile-photo-expand svg{width:11px; height:11px}
        .profile-photo-trigger:hover .profile-photo-expand{background:#c9f0dc; transform:scale(1.08)}
        .profile-photo-viewer{width:min(720px,calc(100vw - 32px)); max-width:none; padding:0; border:0; border-radius:20px; background:#0b1714; color:#fff; box-shadow:0 24px 80px rgba(0,0,0,.45); overflow:visible}
        .profile-photo-viewer::backdrop{background:rgba(3,12,10,.82); backdrop-filter:blur(4px)}
        .profile-photo-viewer__close{position:absolute; top:12px; right:12px; z-index:2; display:inline-flex; align-items:center; justify-content:center; width:40px; height:40px; border:1px solid rgba(255,255,255,.35); border-radius:50%; background:rgba(0,0,0,.48); color:#fff; font:inherit; font-size:1.35rem; line-height:1; cursor:pointer}
        .profile-photo-viewer__close:hover{background:rgba(255,255,255,.18)}
        .profile-photo-viewer__close:focus-visible{outline:3px solid #a7f3d0; outline-offset:3px}
        .profile-photo-viewer__body{display:grid; justify-items:center; gap:14px; padding:22px}
        .profile-photo-viewer__image{display:block; width:min(100%,620px); max-height:76vh; object-fit:contain; border:1px solid rgba(255,255,255,.2); border-radius:16px; background:#fff}
        .profile-photo-viewer__hint{margin:0; color:rgba(255,255,255,.72); font-size:.78rem; line-height:1.45; text-align:center}
        .profile-photo-viewer__sr-only{position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0}
        .main{width:calc(100% - var(--sidebar-width)); min-width:0; min-height:100vh; margin-left:var(--sidebar-width); padding:28px; overflow-x:clip; transition:width 250ms ease,margin-left 250ms ease}
        .main{--page-section-gap:20px;--page-card-padding:22px;--page-card-radius:15px}
        .content{width:100%; min-width:0; max-width:var(--content-max-width); margin-inline:auto; color:var(--text); font-size:1rem; overflow-wrap:break-word}
        .main > .topbar{width:100%;max-width:var(--content-max-width);margin-inline:auto}
        .app-navigation-loading{position:fixed;inset:0;z-index:2000;display:none;place-items:center;padding:24px;background:rgba(246,247,251,.9);color:#123b33}
        .app-navigation-loading__card{display:flex;align-items:center;gap:12px;padding:14px 18px;border:1px solid #dce8e1;border-radius:14px;background:#fff;box-shadow:0 12px 30px rgba(15,42,34,.12);font-weight:700}
        .app-navigation-loading__spinner{width:24px;height:24px;flex:0 0 24px;border:3px solid #d5eee3;border-top-color:#087c5b;border-radius:50%;animation:app-navigation-spin .8s linear infinite}
        @keyframes app-navigation-spin{to{transform:rotate(360deg)}}
        @media(max-width:640px){html.app-navigation-pending .app-navigation-loading{display:grid}}
        @media(prefers-reduced-motion:reduce){.app-navigation-loading__spinner{animation:none;border-top-color:#087c5b}}
        .content :where(input,select,textarea){min-width:0; max-width:100%}
        .content fieldset{min-inline-size:0}
        .content :where(img,video,canvas,iframe){max-width:100%}
        .content :where(p,li,dd,dt,small,time,figcaption){line-height:1.55}
        .content :where(input,select,textarea)::placeholder{color:var(--text-secondary);opacity:1}
        .content :where(a,button,input,select,textarea,summary):focus-visible{outline:3px solid rgba(4,120,87,.34);outline-offset:3px}
        /* Keep navigation and account guidance comfortable to read. */
        .sidebar :where(.nav a,.nav .nav-group summary,.sidebar-toggle){font-size:1rem!important;line-height:1.4}
        .sidebar .nav .nav-group-links a{min-height:44px;color:#e2f2ec;font-size:.9375rem!important}
        .sidebar :where(a,button,summary,input):focus-visible,.topbar :where(a,button,input,summary):focus-visible{outline:3px solid #6ee7b7;outline-offset:3px}
        .profile-photo-viewer__hint{color:#fff;font-size:1rem}
        .topbar .search-hint{color:#374151;font-size:.9375rem;opacity:1}
        #notif-dropdown :where(.notification-preview-source,.notification-preview-time){color:#374151;font-size:.9375rem;line-height:1.45}
        #notif-dropdown .notification-preview-title{font-size:1rem;line-height:1.45;white-space:normal}
        #notif-dropdown .notification-preview-body{color:#374151;font-size:.9375rem;line-height:1.5}
        #notif-dropdown .notification-preview-source{white-space:normal}
        @media (prefers-contrast: more){
            body{color:#0f2b23}
            .content :where(p,li,dd,dt,small,time,figcaption){color:#304b40 !important}
            .content :where(a,button,input,select,textarea,summary):focus-visible{outline-color:#047857;outline-width:4px}
        }
        .topbar{display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; gap:14px; flex-wrap:nowrap}
        .topbar .title-group{min-width:0; max-width:none; flex:1 1 auto; flex-wrap:nowrap; overflow:hidden; overflow-wrap:normal}
        .topbar .title-group > *{min-width:0}
        .topbar .title-group h2{flex:0 1 auto; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap}
        .topbar .title-group > div{min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap}
        .topbar input{padding:10px 12px; border-radius:10px; border:1px solid #e6e9ef; min-width:180px; transition:border-color 180ms ease, box-shadow 180ms ease}
        .topbar-actions{display:flex; align-items:center; gap:12px; flex:0 0 auto; flex-wrap:nowrap; min-width:0; margin-left:auto}
        .topbar .header-icon-button{position:relative;width:48px;height:48px}
        .topbar-overflow{display:flex;align-items:center;gap:12px;flex:0 0 auto;order:3}
        .topbar-overflow > summary{display:none}
        .topbar-overflow-menu{display:flex;align-items:center;gap:12px}
        .topbar-overflow-label{display:none}
        .search-wrapper{position:relative; max-width:360px; width:100%; min-width:0}
        .topbar a.logout{display:inline-flex; align-items:center; gap:8px; color:#0b2a2a; background:#fff; padding:9px 13px; border:1px solid #dce5e2; border-radius:11px; text-decoration:none; font-size:.86rem; font-weight:700; line-height:1; transition:background 180ms ease, border-color 180ms ease, color 180ms ease, box-shadow 180ms ease, transform 180ms ease}
        .topbar a.logout svg{width:18px; height:18px; flex:0 0 18px; color:#087c5b; transition:transform 180ms ease}
        .topbar a.logout:hover{background:#ecfdf5; border-color:#6ee7b7; color:#064134; box-shadow:0 8px 20px rgba(18,184,134,0.16); transform:translateY(-1px)}
        .topbar a.logout:hover svg{transform:translateX(2px)}
        .topbar input:focus{border-color:#12b886; box-shadow:0 0 0 4px rgba(18,184,134,0.12)}
        .cards{display:grid; grid-template-columns:repeat(5,1fr); gap:18px; margin-bottom:22px}
        .card{min-width:0; background:var(--card); padding:18px; border-radius:12px; box-shadow:0 6px 18px rgba(11,42,42,0.06); transition:box-shadow 180ms ease, border-color 180ms ease}
        .card:hover{box-shadow:0 10px 22px rgba(11,42,42,0.1)}
        .chart-row{display:grid; grid-template-columns:2fr 1fr; gap:18px}
        .two-col-panel{display:grid; grid-template-columns:1fr 320px; gap:18px}
        .responsive-grid-2{display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px}
        .button-row{display:flex; flex-wrap:wrap; gap:12px}
        .button-row a{flex:1 1 auto; min-width:180px; transition:box-shadow 180ms ease, border-color 180ms ease, background 180ms ease}
        .button-row a:hover{box-shadow:0 10px 24px rgba(0,0,0,0.08); border-color:#d1f7e0; background:#f8fffa}
        .quick-action-card{display:flex; align-items:center; gap:16px; padding:18px; border-radius:18px; background:#ffffff; color:#0f172a; text-decoration:none; border:1px solid #e5e7eb; box-shadow:0 10px 30px rgba(15,23,42,0.06); transition:transform 180ms ease, box-shadow 180ms ease, border-color 180ms ease, background 180ms ease; min-height:120px;}
        .quick-action-card:hover{transform:translateY(-1px); background:#f8fffa; border-color:#d1fae1; box-shadow:0 14px 32px rgba(18,184,134,0.12)}
        .quick-action-card span{flex-shrink:0;}
        .pl-interactive-card,.quick-action-card,.csa-stat,.csd-stat,.org-stat,.org-action,.ph-stat,.ph-action,.rh-card,.cr-card,.csr-card,.or-card,.er-card,.pt-stat,.tpl-summary-card{position:relative; transition:transform 190ms ease,box-shadow 190ms ease,border-color 190ms ease !important; will-change:transform;}
        .pl-interactive-card{overflow:hidden;}
        .pl-interactive-card{--tile-accent:#0a8f4e;--tile-accent-strong:#34d985;--tile-tint:#effaf4;--tile-edge:#cdeedb;--tile-link:#066b38;--tile-ink:#123326;--tile-soft:#4a5f55;background:linear-gradient(135deg,var(--tile-tint) 0%,#fff 62%) !important;border:1.5px solid var(--tile-edge) !important;border-radius:18px !important;}
        .pl-interactive-card:nth-child(4n + 1){--tile-accent:#dc2626;--tile-accent-strong:#f87171;--tile-tint:#fff0ee;--tile-edge:#f6c4be;--tile-link:#b42318;}
        .pl-interactive-card:nth-child(4n + 2){--tile-accent:#0a8f4e;--tile-accent-strong:#34d985;--tile-tint:#effaf4;--tile-edge:#cdeedb;--tile-link:#066b38;}
        .pl-interactive-card:nth-child(4n + 3){--tile-accent:#2563eb;--tile-accent-strong:#60a5fa;--tile-tint:#eef4ff;--tile-edge:#cddcfb;--tile-link:#1d4ed8;}
        .pl-interactive-card:nth-child(4n + 4){--tile-accent:#7c3aed;--tile-accent-strong:#c084fc;--tile-tint:#f5efff;--tile-edge:#dccbfa;--tile-link:#6d28d9;}
        .pl-interactive-card::after{content:''; position:absolute; z-index:0; right:-34px; bottom:-44px; width:130px; height:130px; border-radius:50%; background:var(--tile-accent); opacity:.08; pointer-events:none; transition:transform 350ms ease,opacity 350ms ease;}
        .pl-interactive-card > *{position:relative; z-index:1;}
        .pl-interactive-card:hover,.quick-action-card:hover,.csa-stat:hover,.csd-stat:hover,.org-stat:hover,.org-action:hover,.ph-stat:hover,.ph-action:hover,.rh-card:hover,.cr-card:hover,.csr-card:hover,.or-card:hover,.er-card:hover,.pt-stat:hover,.tpl-summary-card:hover{transform:translateY(-3px) !important; border-color:var(--tile-accent,#b9d8c8) !important; box-shadow:0 14px 30px color-mix(in srgb,var(--tile-accent,#087c5b) 34%,transparent) !important;}
        .pl-interactive-card:hover::after{transform:scale(1.25); opacity:.11;}
        .pl-interactive-card [class*="-stat-icon"]{width:52px !important;height:52px !important;flex:0 0 52px !important;border:0 !important;border-radius:15px !important;background:linear-gradient(135deg,var(--tile-accent-strong),var(--tile-accent)) !important;color:#fff !important;box-shadow:0 8px 16px -6px color-mix(in srgb,var(--tile-accent) 60%,transparent) !important;transition:transform 300ms cubic-bezier(.3,1.5,.5,1);}
        .pl-interactive-card [class*="-stat-icon"] svg{color:inherit !important;}
        .pl-interactive-card:hover [class*="-stat-icon"]{transform:scale(1.08) rotate(-4deg);}
        .pl-interactive-card [class*="-stat-label"]{color:var(--tile-soft) !important;}
        .pl-interactive-card [class*="-stat-value"],.pl-interactive-card [data-count-up]{color:var(--tile-ink) !important;font-size:38px !important;font-weight:700 !important;line-height:1.1 !important;letter-spacing:-.02em;font-variant-numeric:tabular-nums;}
        .pl-interactive-card [class*="-stat-detail"],.pl-interactive-card [class*="-stat-link"],.pl-interactive-card [class*="-stat-copy"] small{color:var(--tile-link) !important;}
        .pl-interactive-card [class*="-stat-arrow"]{color:var(--tile-accent) !important;transition:transform 190ms ease,opacity 190ms ease;}
        .pl-interactive-card:hover [class*="-stat-arrow"]{transform:translateX(4px);opacity:1;}
        .pl-interactive-card:focus-visible,.quick-action-card:focus-visible,.rh-card:focus-visible,.cr-card:focus-visible,.csr-card:focus-visible,.or-card:focus-visible{outline:3px solid rgba(8,124,91,.28); outline-offset:3px;}
        @media(max-width:700px){.pl-interactive-card [class*="-stat-icon"]{width:44px !important;height:44px !important;flex-basis:44px !important;border-radius:13px !important;}.pl-interactive-card [class*="-stat-value"],.pl-interactive-card [data-count-up]{font-size:32px !important;}}
        @media(prefers-reduced-motion:reduce){.pl-interactive-card,.pl-interactive-card:hover,.pl-interactive-card::after,.quick-action-card,.quick-action-card:hover,.csa-stat,.csa-stat:hover,.csd-stat,.csd-stat:hover,.org-stat,.org-stat:hover,.org-action,.org-action:hover,.ph-stat,.ph-stat:hover,.ph-action,.ph-action:hover,.rh-card,.rh-card:hover,.cr-card,.cr-card:hover,.csr-card,.csr-card:hover,.or-card,.or-card:hover,.er-card,.er-card:hover,.pt-stat,.pt-stat:hover,.tpl-summary-card,.tpl-summary-card:hover,[class*="-stat-icon"],[class*="-stat-arrow"]{transition:none !important; transform:none !important;}}
        .search-wrapper{position:relative; width:100%; max-width:360px}
        .search-input{width:100%; padding:10px 12px; border-radius:10px; border:1px solid #e6e9ef; outline:none}
        .search-input:focus{border-color:#2563eb; box-shadow:0 0 0 4px rgba(37,99,235,0.08)}
        .search-dropdown{position:absolute; top:100%; left:0; right:0; z-index:30; background:#fff; border:1px solid #e5e7eb; border-radius:14px; box-shadow:0 18px 40px rgba(15,23,42,0.12); margin-top:10px; display:none; max-height:420px; overflow:auto}
        .search-dropdown.active{display:block}
        .search-dropdown .group{padding:14px 0}
        .search-dropdown .group-label{padding:0 16px; font-size:0.88rem; font-weight:700; color:#0f172a; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center}
        .search-dropdown .group-item{padding:12px 16px; display:flex; flex-direction:column; gap:4px; text-decoration:none; color:#0f172a; border-top:1px solid #f1f5f9}
        .search-dropdown .group-item:hover, .search-dropdown .group-item.active{background:#f8fafc}
        .search-dropdown .item-title{font-weight:700}
        .search-dropdown .item-subtitle{font-size:0.9rem; color:#52665d}
        .search-empty{padding:18px 16px; color:#52665d; font-size:0.95rem}
        .search-hint{font-size:0.82rem; color:#475569; opacity:0.85; margin-top:4px}
        .notif-wrapper{position:relative}
        #notif-dropdown{right:0; left:auto; width:340px}
        .mobile-menu-toggle,.mobile-nav-backdrop{display:none}
        .sidebar-toggle-wrap{padding:0 2px 12px;margin:0 0 10px;border-bottom:1px solid rgba(255,255,255,.12)}
        .sidebar-toggle{display:flex;align-items:center;justify-content:flex-start;gap:12px;width:100%;min-height:44px;padding:10px 12px;border:1px solid transparent;border-radius:11px;background:transparent;color:#d5e8e2;font:600 .9rem/1.3 inherit;cursor:pointer;transition:background 160ms ease,color 160ms ease,border-color 160ms ease}
        .sidebar-toggle svg{width:19px;height:19px;flex:0 0 19px;color:#a8c9bd}
        .sidebar-toggle:hover,.sidebar-toggle:focus-visible{background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.06);color:#fff}
        .sidebar-toggle:hover svg,.sidebar-toggle:focus-visible svg{color:#d1fae5}
        .app-shell.is-sidebar-collapsed{--sidebar-width:72px}
        .app-shell.is-sidebar-collapsed .brand{justify-content:center;padding-inline:0}
        .app-shell.is-sidebar-collapsed .brand>div,.app-shell.is-sidebar-collapsed .sidebar-toggle span,.app-shell.is-sidebar-collapsed .nav a span,.app-shell.is-sidebar-collapsed .nav .nav-group summary span{display:none}
        .app-shell.is-sidebar-collapsed .sidebar-toggle{justify-content:center;padding-inline:0}
        .app-shell.is-sidebar-collapsed .nav a,.app-shell.is-sidebar-collapsed .nav .nav-group summary{justify-content:center;gap:0;padding-inline:0}
        .app-shell.is-sidebar-collapsed .nav .nav-group summary::after,.app-shell.is-sidebar-collapsed .nav .nav-group-links{display:none}
        @media (min-width:641px) and (max-width:1100px){
            .sidebar{width:var(--sidebar-width);height:100dvh;min-width:0;overflow:visible;padding:18px 12px;transform:none;pointer-events:auto;box-shadow:14px 0 34px rgba(2,8,8,.12)}
            .main{width:calc(100% - var(--sidebar-width));margin-left:var(--sidebar-width);padding:18px 16px}
            .topbar a.logout{min-height:44px}
            .mobile-menu-toggle{display:none}
            .cards{grid-template-columns:repeat(2,minmax(0,1fr))}
            .chart-row,.two-col-panel{grid-template-columns:1fr}
        }
        @media (max-width:640px){
            html{scrollbar-gutter:auto}
            .sidebar{width:min(86vw,320px); height:100dvh; min-width:0; overflow:visible; padding:18px 16px; transform:translateX(-105%); transition:transform 180ms ease; box-shadow:14px 0 34px rgba(2,8,8,0.22); pointer-events:none}
            .sidebar.is-open{transform:translateX(0); pointer-events:auto}
            .sidebar-toggle-wrap{display:none}
            .sidebar-footer{order:1; margin:0 0 10px; padding:12px 0; border-top:0; border-bottom:1px solid rgba(255,255,255,0.1)}
            .sidebar-footer .account-profile{margin-top:0}
            .nav{order:2; overflow:visible}
            .nav .nav-group-links a{min-height:44px}
            .main{width:100%; margin-left:0; padding:18px 16px; overflow-x:clip}
            .mobile-menu-toggle{display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; width:44px; height:44px; padding:0; border:1px solid #dce5e2; border-radius:11px; background:#fff; color:#0b2a2a; cursor:pointer}
            .mobile-menu-toggle svg{width:21px; height:21px}
            .mobile-nav-backdrop{position:fixed; inset:0; z-index:90; background:rgba(2,8,8,0.42)}
            .mobile-nav-backdrop.is-visible{display:block}
            .topbar{position:sticky; top:0; z-index:50; align-items:center; padding:6px 0 12px; background:#f6f7fb; gap:10px; flex-wrap:nowrap}
            .topbar .title-group{display:flex; align-items:center; min-width:0; max-width:none; flex:1 1 auto; flex-wrap:nowrap}
            .topbar .title-group h2{min-width:0; flex:1 1 auto; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:clamp(1.05rem,4vw,1.35rem)}
            .topbar .title-group > div{display:none}
            .topbar-actions{margin-left:auto; flex:0 0 auto; gap:8px}
            .topbar-overflow{gap:8px}
            .topbar-overflow-menu{gap:8px}
            .topbar-actions .notif-wrapper,.topbar-actions .logout{flex:0 0 auto}
            .topbar a.logout{padding:8px 10px; font-size:.82rem}
            .topbar > div{min-width:0}
            .topbar .notif-wrapper{position:static}
            #notif-dropdown{left:0; right:0; width:min(340px,100%); margin-left:auto; max-height:min(420px,calc(100dvh - 110px))}
            .topbar input{min-width:0; width:100%}
            .cards{grid-template-columns:repeat(2,minmax(0,1fr))}
            .chart-row, .two-col-panel{grid-template-columns:1fr}
        }
        @media (min-width:641px) and (max-width:1023px){
            .sidebar{width:min(86vw,340px);height:100dvh;min-width:0;overflow:visible;padding:18px 16px;transform:translateX(-105%);pointer-events:none;box-shadow:14px 0 34px rgba(2,8,8,.22)}
            .sidebar.is-open{transform:translateX(0);pointer-events:auto}
            .sidebar-toggle-wrap{display:none}
            .main{width:100%;margin-left:0;padding:22px 20px;overflow-x:clip}
            .mobile-menu-toggle{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:44px;height:44px;padding:0;border:1px solid #dce5e2;border-radius:11px;background:#fff;color:#0b2a2a;cursor:pointer}
            .mobile-menu-toggle svg{width:21px;height:21px}
            .mobile-nav-backdrop{position:fixed;inset:0;z-index:90;background:rgba(2,8,8,.42)}
            .mobile-nav-backdrop.is-visible{display:block}
            .topbar{align-items:center;gap:12px}
            .topbar .title-group{min-width:0;flex:1 1 auto;overflow:hidden}
            .topbar .title-group h2{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:clamp(1.1rem,2.3vw,1.35rem)}
            .topbar-actions{margin-left:auto;flex:0 0 auto;gap:8px}
            .topbar .title-group > div{display:none}
        }
        @media (max-width:640px){
            .cards{grid-template-columns:1fr}
            .main{padding:16px}
            .sidebar{padding:14px 12px}
            .card{padding:14px}
            .button-row a{min-width:0; width:100%}
            .topbar-actions a.logout{font-size:0; width:44px; height:44px; padding:0; display:inline-flex; align-items:center; justify-content:center}
            .topbar-actions .logout span{display:none}
            .topbar-actions .logout svg{width:20px; height:20px; flex-basis:20px}
            .responsive-grid-2{grid-template-columns:1fr}
            .content :is(input,select,textarea){font-size:1rem}
            .quick-action-card{min-height:88px; padding:14px}
        }
        @media (max-width:420px){
            .topbar{gap:6px}
            .topbar .title-group{gap:6px!important}
            .topbar-actions{gap:6px}
            .topbar-overflow,.topbar-overflow-menu{gap:6px}
            .topbar-actions > *{flex:0 0 auto}
            .mobile-menu-toggle,.topbar-actions .header-icon-button{width:44px; height:44px}
            .topbar-actions button[aria-label="Notifications"]{width:44px!important;height:44px!important}
        }
        @media (max-width:520px){
            .topbar .announcement-dropdown{position:absolute; top:calc(100% + 8px); left:0; right:0; width:auto; max-height:calc(100dvh - 150px)}
        }
        @media (max-width:640px){
            .topbar{flex-wrap:nowrap; gap:8px}
            .topbar .title-group{flex:1 1 auto; overflow:hidden}
            .topbar .title-group h2{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;overflow-wrap:normal;line-height:1.2}
            .topbar-actions{max-width:none}
        }
        @media (max-width:640px){
            .topbar .title-group{gap:6px!important}
            .topbar-actions{gap:6px}
            .topbar-overflow{position:relative;display:block;flex:0 0 44px;width:44px;height:44px}
            .topbar-overflow > summary{display:flex;align-items:center;justify-content:center;width:44px;height:44px;padding:0;border:1px solid #dce5e2;border-radius:12px;background:#fff;color:#123b3a;box-shadow:0 2px 8px rgba(18,59,58,.06);cursor:pointer;list-style:none}
            .topbar-overflow > summary::-webkit-details-marker{display:none}
            .topbar-overflow > summary:focus-visible{outline:3px solid rgba(4,120,87,.34);outline-offset:3px}
            .topbar-overflow > summary svg{width:21px;height:21px}
            .topbar-overflow[open] > .topbar-overflow-menu{position:absolute;top:calc(100% + 8px);right:0;z-index:75;display:grid;grid-template-columns:minmax(0,1fr);gap:6px;width:min(230px,calc(100vw - 24px));padding:8px;border:1px solid #dce8e1;border-radius:14px;background:#fff;box-shadow:0 14px 34px rgba(15,42,34,.16)}
            .topbar-overflow:not([open]) > .topbar-overflow-menu{display:none}
            .topbar-overflow-menu .announcement-wrapper{width:100%}
            .topbar-overflow-menu #announcement-trigger{display:flex;justify-content:flex-start;gap:10px;width:100%;height:44px;padding:0 12px;border-color:transparent;border-radius:10px;box-shadow:none}
            .topbar-overflow-label{display:inline;font-size:.9rem;font-weight:650}
            .topbar-overflow-menu a.logout{display:flex;width:100%;height:44px;align-items:center;justify-content:flex-start;gap:10px;padding:0 12px;border-radius:10px;font-size:.9rem}
            .topbar-overflow-menu .logout span{display:inline}
            .topbar .topbar-overflow-menu .announcement-dropdown{top:calc(100% + 8px);right:-8px;left:auto;width:min(390px,calc(100vw - 24px));max-height:min(620px,calc(100dvh - 110px))}
        }
    </style>
    <link rel="stylesheet" href="@versionedAsset('css/sidebar-navigation.css')">
    @vite('resources/js/account-profile.js')
</head>
<body data-confirm-submissions @class(['announcement-center-page' => \Illuminate\Support\Facades\Route::is('announcement_center.*'), 'personal-calendar-page' => \Illuminate\Support\Facades\Route::is('calendar.index'), 'pl-holocity-shell' => auth()->check()])>
<div class="app-navigation-loading" data-app-navigation-loading role="status" aria-live="polite" aria-hidden="true">
    <div class="app-navigation-loading__card"><span class="app-navigation-loading__spinner" aria-hidden="true"></span><span>Opening page…</span></div>
</div>
<div class="app-shell">
    <aside class="sidebar" id="mobile-sidebar">
        <div class="brand">
            <img src="{{ asset('images/Logo_nobg.png') }}" alt="ProjectLink logo" style="width:44px; height:44px; border-radius:10px; object-fit:contain; background:#ffffff; padding:6px" />
            <div>
                <div style="font-weight:700">ProjectLink</div>
                <div style="font-size:0.875rem; color:#e6f7f2">HOLY NAME UNIVERSITY</div>
            </div>
        </div>
        <div class="sidebar-toggle-wrap">
            <button type="button" class="sidebar-toggle" id="sidebar-toggle" aria-controls="mobile-sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span>Collapse sidebar</span>
            </button>
        </div>

        <nav class="nav">
            @php
                $userRole = auth()->user()->role ?? null;
                $dashboardRoute = route(dashboard_route_for(auth()->user()));
                if ($userRole === 'student_org' || $userRole === 'college_department') {
                    $dashboardRoute = route('student_org.dashboard');
                } elseif ($userRole === 'celp_secretary') {
                    $dashboardRoute = route('celp.secretary.dashboard');
                } elseif ($userRole === 'coordinator') {
                    $dashboardRoute = route('celp.coordinator.dashboard');
                } elseif ($userRole === 'csa_director') {
                    $dashboardRoute = route('csa.director.dashboard');
                } elseif ($userRole === 'celp_head') {
                    $dashboardRoute = route('celp.head.dashboard');
                } elseif ($userRole === 'participant') {
                    $dashboardRoute = route('participant.dashboard');
                }
            @endphp

            @unless(in_array($userRole, ['student_org', 'college_department'], true))
                <a href="{{ $dashboardRoute }}" title="Dashboard" aria-label="Dashboard" class="{{ \Illuminate\Support\Facades\Route::is('*dashboard') ? 'active' : '' }}" @if(\Illuminate\Support\Facades\Route::is('*dashboard')) aria-current="page" @endif>
                    @if($userRole === 'participant')
                        <x-ui-icon name="home" :size="19" />
                    @else
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                    @endif
                    <span>Dashboard</span>
                </a>
            @endunless

                @if($userRole === 'participant')
                    @include('PARTICIPANT.sidebar')
                @elseif(in_array($userRole, ['student_org', 'college_department'], true))
                    @include('STUDENT_ORGANIZATION_PRESIDENT.sidebar')
                @elseif($userRole === 'celp_secretary')
                    @include('CELP.secretary.sidebar')
                @elseif($userRole === 'coordinator')
                    @include('CELP.coordinator.sidebar')
                @elseif($userRole === 'celp_head')
                    @include('CELP.head.sidebar')
                @elseif($userRole === 'csa_director')
                    @include('CSA_DIRECTOR.sidebar')
                @else
                    <a href="{{ route('activities.index') }}" class="{{ \Illuminate\Support\Facades\Route::is('activities.index') || \Illuminate\Support\Facades\Route::is('activities.show') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 0 0 5z" fill="currentColor"/></svg>
                        <span>Browse Activities</span>
                    </a>
                    @include('partials.nav_organizations')
                    @include('partials.nav_templates')
                    <a href="#">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5 17h3v-6H5v6zm5 0h3v-10h-3v10zm5 0h3v-4h-3v4z" fill="currentColor"/></svg>
                        <span>Reports</span>
                    </a>
                @endif

                <x-sidebar-link route="account.security" icon="user-lock"
                    label="Security"
                    :patterns="['account.*', 'login-audit.*', 'security.audit_center', 'audit.index']" />
        </nav>

        <div class="sidebar-footer">
            @include('partials.account-profile')
        </div>
    </aside>

    <style>
        @media (max-width:640px) {
            .topbar { flex-wrap:wrap; }
            .topbar .title-group { display:contents !important; }
            .topbar .mobile-menu-toggle { order:0; }
            .topbar .title-group h2 { order:1; flex:1 1 0; }
            .topbar .title-group > div { display:none; }
            .topbar-actions { order:2; }
            .topbar.title-below .title-group h2 { order:3; flex:0 0 100%; white-space:normal; overflow:visible; overflow-wrap:anywhere; padding-top:4px; }
        }
    </style>
    <div class="mobile-nav-backdrop" id="mobile-nav-backdrop"></div>

    <main class="main">
        <div class="topbar @yield('topbar-class')">
            <div class="title-group" style="display:flex; align-items:center; gap:14px">
                <button type="button" class="mobile-menu-toggle" id="mobile-menu-toggle" aria-label="Open navigation" aria-controls="mobile-sidebar" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
                <h2 style="margin:0">
                    @hasSection('topbar-title')
                        @yield('topbar-title')
                    @else
                        @yield('title')
                    @endif
                </h2>
                @hasSection('subtitle')<div style="color:var(--muted)">@yield('subtitle')</div>@endif
                @yield('topbar-meta')
            </div>
            <div class="topbar-actions">
                @include('partials.calendar-header')

                <div class="notif-wrapper">
                    <button type="button" id="notif-bell" class="header-icon-button" aria-label="Notifications" title="Notifications" aria-controls="notif-dropdown" aria-expanded="false">
                        <x-ui-icon name="bell-filled" :size="20" />
                        @if($navUnreadCount > 0)
                            <span class="notification-badge header-unread-badge" data-notification-badge>{{ $navUnreadCount > 99 ? '99+' : $navUnreadCount }}</span>
                        @endif
                    </button>
                    <div id="notif-dropdown" class="search-dropdown">
                        <div style="padding:14px 16px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9;">
                            <strong style="font-size:0.95rem; color:#0f172a;">Notifications</strong>
                            <a href="{{ route('notifications.index') }}" style="font-size:0.85rem; color:#2563eb; text-decoration:none; font-weight:600;">View all</a>
                        </div>
                        @if($navRecentNotifications->isEmpty())
                            <div class="search-empty" data-notification-empty>No notifications yet.</div>
                        @else
                            @foreach($navRecentNotifications as $notification)
                                @php
                                    $notificationSource = ($notificationSources ?? [])[(string) $notification->id] ?? [
                                        'label' => 'ProjectLink',
                                        'detail' => null,
                                        'initials' => 'PL',
                                        'avatar_url' => null,
                                        'fallback' => true,
                                    ];
                                    $notificationTitle = $notification->data['title'] ?? 'Notification';
                                    $notificationBody = $notification->data['body'] ?? '';
                                    $notificationUnread = $notification->read_at === null;
                                @endphp
                                <div class="notification-preview-item" data-notification-item data-notification-id="{{ $notification->id }}" data-notification-unread="{{ $notificationUnread ? '1' : '0' }}">
                                <form action="{{ route('notifications.read', $notification->id) }}" method="POST" class="notification-preview-form" data-confirm-skip>
                                    @csrf
                                    <button type="submit" class="notification-preview{{ $notificationUnread ? ' is-unread' : '' }}" aria-label="{{ $notificationUnread ? 'Open unread notification: ' : 'Open notification: ' }}{{ $notificationTitle }}">
                                        <x-notification-avatar :source="$notificationSource" :size="44" />
                                        <span class="notification-preview-copy">
                                            <span class="notification-preview-source">{{ $notificationSource['label'] }}@if(!empty($notificationSource['detail'])) · {{ $notificationSource['detail'] }}@endif</span>
                                            <span class="notification-preview-title">{{ $notificationTitle }}</span>
                                            <span class="notification-preview-body">{{ \Illuminate\Support\Str::limit($notificationBody, 70) }}</span>
                                            <span class="notification-preview-time">{{ $notification->created_at->diffForHumans() }}</span>
                                        </span>
                                        @if($notificationUnread)<span class="notification-unread-dot"><span class="notification-sr-only">Unread</span></span>@endif
                                    </button>
                                </form>
                                <div class="notification-menu">
                                    <button type="button" class="notification-menu-trigger" data-notification-menu-toggle aria-haspopup="menu" aria-expanded="false" aria-label="Notification actions" title="Notification actions">
                                        <x-ui-icon name="more-horizontal" :size="18" />
                                    </button>
                                    <div class="notification-menu-panel" data-notification-menu role="menu" hidden>
                                        <form action="{{ route('notifications.toggle_read', $notification->id) }}" method="POST" data-notification-action="toggle-read" data-confirm-skip>
                                            @csrf
                                            <button type="submit" role="menuitem" class="notification-menu-item" data-read-action-label>
                                                <x-ui-icon name="{{ $notificationUnread ? 'mail-open' : 'mail' }}" :size="16" />
                                                <span>{{ $notificationUnread ? 'Mark as read' : 'Mark as unread' }}</span>
                                            </button>
                                        </form>
                                        @if(\App\Support\NotificationVisibility::isDismissible($notification))
                                            <form action="{{ route('notifications.dismiss', $notification->id) }}" method="POST" data-notification-action="dismiss" data-restore-action="{{ route('notifications.restore', $notification->id) }}" data-confirm-skip>
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" role="menuitem" class="notification-menu-item is-danger">
                                                    <x-ui-icon name="trash" :size="16" />
                                                    <span>Remove notification</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                <div class="announcement-wrapper" data-announcement-summary-url="{{ route('announcement_center.summary') }}">
                    <button type="button" id="announcement-trigger" class="header-icon-button" aria-label="Announcements{{ $navAnnouncementUnreadCount > 0 ? ', '.$navAnnouncementUnreadCount.' unread' : '' }}" title="Announcements" aria-controls="announcement-dropdown" aria-expanded="false">
                        <x-ui-icon name="megaphone" :size="20" />
                        @if($navAnnouncementUnreadCount > 0)
                            <span class="announcement-badge header-unread-badge" data-announcement-badge>{{ $navAnnouncementUnreadCount > 99 ? '99+' : $navAnnouncementUnreadCount }}</span>
                        @endif
                    </button>
                    <div id="announcement-dropdown" class="announcement-dropdown" hidden>
                        <div class="announcement-dropdown__header">
                            <strong>Announcements</strong>
                            <a href="{{ route('announcement_center.index') }}">View All</a>
                        </div>
                        <div class="announcement-dropdown__tabs" role="tablist" aria-label="Announcement views">
                            <button type="button" role="tab" aria-selected="true" data-announcement-tab="received">Received</button>
                            @if($navCanPublishAnnouncements)
                                <button type="button" role="tab" aria-selected="false" data-announcement-tab="mine">My Announcements</button>
                            @endif
                        </div>
                        <div class="announcement-dropdown__actions">
                            @if($navCanPublishAnnouncements)
                                <a class="announcement-dropdown__action announcement-dropdown__action--primary" href="{{ route('announcement_center.create') }}">Create Announcement</a>
                            @endif
                            <form method="POST" action="{{ route('announcement_center.read_all') }}" data-announcement-mark-all data-confirm-skip>
                                @csrf
                                <button type="submit" class="announcement-dropdown__action">Mark all as read</button>
                            </form>
                        </div>
                        <div class="announcement-dropdown__panel" data-announcement-panel="received">
                        <div class="announcement-dropdown__list" data-announcement-list>
                            @forelse($navRecentAnnouncements as $navAnnouncement)
                                @php $navAnnouncementUnread = in_array((int) $navAnnouncement->id, $navAnnouncementUnreadIds, true); @endphp
                                <a class="announcement-dropdown__item{{ $navAnnouncementUnread ? ' is-unread' : '' }}" href="{{ route('announcement_center.show', $navAnnouncement) }}" data-announcement-item data-announcement-unread="{{ $navAnnouncementUnread ? '1' : '0' }}">
                                    <span class="announcement-dropdown__item-icon"><x-ui-icon name="megaphone" :size="17" /></span>
                                    <span class="announcement-dropdown__item-copy">
                                        <span class="announcement-dropdown__item-title">{{ $navAnnouncement->title }}</span>
                                        <span class="announcement-dropdown__item-meta">{{ $navAnnouncement->creator?->organization_name ?: $navAnnouncement->creator?->name ?: 'ProjectLink' }} · {{ $navAnnouncement->published_at?->diffForHumans() ?? 'Published' }}</span>
                                    </span>
                                    @if($navAnnouncementUnread)<span class="announcement-dropdown__unread-dot" aria-label="Unread"></span>@endif
                                </a>
                            @empty
                                <div class="announcement-dropdown__empty" data-announcement-empty>No announcements yet.</div>
                            @endforelse
                        </div>
                        </div>
                        @if($navCanPublishAnnouncements)
                            <div class="announcement-dropdown__panel" data-announcement-panel="mine" hidden>
                                <div class="announcement-dropdown__list">
                                    @forelse($navMyRecentAnnouncements as $navMyAnnouncement)
                                        @php $navMyAudienceLabels = app(\App\Services\AnnouncementCenterService::class)->audienceLabels($navMyAnnouncement); @endphp
                                        <a class="announcement-dropdown__item" href="{{ route('announcement_center.show', $navMyAnnouncement) }}">
                                            <span class="announcement-dropdown__item-icon"><x-ui-icon name="send" :size="16" /></span>
                                            <span class="announcement-dropdown__item-copy">
                                                <span class="announcement-dropdown__item-title">{{ $navMyAnnouncement->title }}</span>
                                                <span class="announcement-dropdown__item-meta">{{ ucfirst($navMyAnnouncement->status) }} · {{ \Illuminate\Support\Str::limit(implode(', ', $navMyAudienceLabels), 70) }}</span>
                                                <span class="announcement-dropdown__item-meta">{{ (int) ($navMyAnnouncement->recipient_count ?? 0) }} recipients · {{ (int) ($navMyAnnouncement->readership_count ?? 0) }} read</span>
                                            </span>
                                        </a>
                                    @empty
                                        <div class="announcement-dropdown__empty">You have not published an announcement yet.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                        @if($navCanManageAllAnnouncements || $navCanPublishAnnouncements)
                            <div class="announcement-dropdown__footer">
                                <a href="{{ route('announcement_center.manage') }}">Manage all announcements</a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="support-wrapper">
                    <button
                        type="button"
                        id="support-trigger"
                        class="header-icon-button{{ \Illuminate\Support\Facades\Route::is('support.*') ? ' is-active' : '' }}"
                        aria-label="Help & Support"
                        title="Help & Support"
                        aria-controls="support-dropdown"
                        aria-expanded="false"
                        aria-haspopup="true"
                    >
                        <x-ui-icon name="circle-help" :size="21" />
                        @if(($navSupportOpenCount ?? 0) > 0)
                            <span class="support-badge" title="{{ $navSupportOpenCount }} active support tickets">{{ $navSupportOpenCount > 99 ? '99+' : $navSupportOpenCount }}</span>
                        @endif
                    </button>
                    <div id="support-dropdown" class="support-dropdown" role="menu" aria-label="Help and Support menu" hidden>
                        <div class="support-dropdown__header">
                            <div>
                                <div class="support-dropdown__title">Help &amp; Support</div>
                                <div class="support-dropdown__subtitle">Guides, FAQs, and ticket tracking</div>
                            </div>
                        </div>
                        <div class="support-dropdown__list">
                            <a href="{{ route('support.index') }}" role="menuitem" class="support-dropdown__item{{ \Illuminate\Support\Facades\Route::is('support.index') ? ' is-active' : '' }}">
                                <span class="support-dropdown__icon" aria-hidden="true"><x-ui-icon name="circle-help" :size="19" /></span>
                                <span class="support-dropdown__copy">
                                    <span class="support-dropdown__item-title">Help Center</span>
                                    <span class="support-dropdown__item-desc">Browse FAQs, guides, and tutorials.</span>
                                </span>
                            </a>
                            <a href="{{ route('support.create') }}" role="menuitem" class="support-dropdown__item{{ \Illuminate\Support\Facades\Route::is('support.create') ? ' is-active' : '' }}">
                                <span class="support-dropdown__icon support-dropdown__icon--blue" aria-hidden="true"><x-ui-icon name="send" :size="18" /></span>
                                <span class="support-dropdown__copy">
                                    <span class="support-dropdown__item-title">Contact Support</span>
                                    <span class="support-dropdown__item-desc">Submit a new support ticket.</span>
                                </span>
                            </a>
                            <a href="{{ route('support.my_tickets') }}" role="menuitem" class="support-dropdown__item{{ \Illuminate\Support\Facades\Route::is('support.my_tickets') ? ' is-active' : '' }}">
                                <span class="support-dropdown__icon support-dropdown__icon--amber" aria-hidden="true"><x-ui-icon name="clipboard" :size="18" /></span>
                                <span class="support-dropdown__copy">
                                    <span class="support-dropdown__item-title">My Support Requests</span>
                                    <span class="support-dropdown__item-desc">View and track previously submitted tickets.</span>
                                </span>
                            </a>
                        </div>

                        @if($navCanManageSupport ?? false)
                            <div class="support-dropdown__divider"></div>
                            <div class="support-dropdown__section-label">Support Staff</div>
                            <div class="support-dropdown__list">
                                <a href="{{ route('support.manage') }}" role="menuitem" class="support-dropdown__item{{ \Illuminate\Support\Facades\Route::is('support.manage') ? ' is-active' : '' }}">
                                    <span class="support-dropdown__icon support-dropdown__icon--slate" aria-hidden="true"><x-ui-icon name="inbox" :size="18" /></span>
                                    <span class="support-dropdown__copy">
                                        <span class="support-dropdown__item-title">
                                            <span>Support Ticket Queue</span>
                                            @if(($navSupportOpenCount ?? 0) > 0)
                                                <span class="support-dropdown__pill">{{ $navSupportOpenCount }}</span>
                                            @endif
                                        </span>
                                        <span class="support-dropdown__item-desc">Review, reply, and escalate assigned tickets.</span>
                                    </span>
                                </a>
                                @if($navCanManageSupportRouting ?? false)
                                    <a href="{{ route('support.routing') }}" role="menuitem" class="support-dropdown__item{{ \Illuminate\Support\Facades\Route::is('support.routing') ? ' is-active' : '' }}">
                                        <span class="support-dropdown__icon support-dropdown__icon--slate" aria-hidden="true"><x-ui-icon name="settings" :size="18" /></span>
                                        <span class="support-dropdown__copy">
                                            <span class="support-dropdown__item-title">Support Routing</span>
                                            <span class="support-dropdown__item-desc">Configure category offices &amp; escalations.</span>
                                        </span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="content @yield('content-class')">
            @yield('content')
        </div>
    </main>
</div>
<style id="readability-overrides">
    /* Apply a consistent, high-readability baseline after page-specific styles. */
    .content {
        color:#0f172a;
        font-size:1.0625rem;
        line-height:1.6;
    }
    .content :where(p,li,dd,dt,time,figcaption) {
        color:#1f2937;
        font-size:1rem;
        line-height:1.6;
    }
    .content :where(small) {
        color:#334155;
        font-size:.9rem;
        line-height:1.5;
    }
    .content :where(label) {
        color:#1f2937;
        font-size:.95rem;
        line-height:1.5;
    }
    .content :where(input,select,textarea) {
        font-family:inherit;
        font-size:1rem;
        line-height:1.5;
    }
    .content :where(table th) {
        color:#1e293b;
        font-size:.82rem;
        line-height:1.45;
    }
    .content :where(table td) {
        color:#1f2937;
        font-size:.95rem;
        line-height:1.55;
    }
    .content :where([class*="muted"],[class*="subtitle"],[class*="hint"],[class*="help"],[class*="note"],[class*="detail"],[class*="time"]) {
        color:#475569;
    }
</style>
<script>
    (() => {
        const topbar = document.querySelector('.topbar');
        const topbarTitle = topbar && topbar.querySelector('.title-group h2');
        function fitMobileTitle() {
            if (!topbarTitle) return;
            topbar.classList.remove('title-below');
            if (window.innerWidth <= 640 && topbarTitle.scrollWidth > topbarTitle.clientWidth + 1) topbar.classList.add('title-below');
        }
        fitMobileTitle();
        window.addEventListener('resize', fitMobileTitle);
        const overflowMenu = document.querySelector('.topbar-overflow');
        if (overflowMenu) {
            const compactActions = window.matchMedia('(max-width:385px)');
            const syncOverflowMenu = () => overflowMenu.toggleAttribute('open', !compactActions.matches);
            syncOverflowMenu();
            compactActions.addEventListener('change', syncOverflowMenu);
            document.addEventListener('click', (event) => {
                if (compactActions.matches && overflowMenu.open && !overflowMenu.contains(event.target)) overflowMenu.open = false;
            });
            const closeOverflowOnPageChange = () => {
                if (compactActions.matches) overflowMenu.open = false;
            };
            document.addEventListener('click', (event) => {
                if (compactActions.matches && overflowMenu.open && event.target.closest?.('a[href]')) {
                    overflowMenu.open = false;
                }
            });
            window.addEventListener('pagehide', closeOverflowOnPageChange);
            window.addEventListener('pageshow', closeOverflowOnPageChange);
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && compactActions.matches && overflowMenu.open) {
                    overflowMenu.open = false;
                    overflowMenu.querySelector('summary')?.focus();
                }
            });
        }
        const menuButton = document.getElementById('mobile-menu-toggle');
        const sidebar = document.getElementById('mobile-sidebar');
        const backdrop = document.getElementById('mobile-nav-backdrop');
        if (!menuButton || !sidebar || !backdrop) return;
        const mobileViewport = window.matchMedia('(max-width:1023px)');
        const phoneViewport = window.matchMedia('(max-width:640px)');
        const navigationOverlay = document.querySelector('[data-app-navigation-loading]');
        const navigationPendingClass = 'app-navigation-pending';
        const navigationStorageKey = 'projectlink.mobile-navigation-pending';
        const clearNavigationFeedback = () => {
            document.documentElement.classList.remove(navigationPendingClass);
            navigationOverlay?.setAttribute('aria-hidden', 'true');
        };

        if (document.documentElement.classList.contains(navigationPendingClass)) {
            navigationOverlay?.setAttribute('aria-hidden', 'false');
            const clearAfterReady = () => window.setTimeout(clearNavigationFeedback, 180);
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', clearAfterReady, { once: true });
            } else {
                clearAfterReady();
            }
            window.setTimeout(clearNavigationFeedback, 12000);
        }

        sidebar.inert = mobileViewport.matches;

        const closeMenu = (restoreFocus = false) => {
            sidebar.classList.remove('is-open');
            backdrop.classList.remove('is-visible');
            document.body.classList.remove('nav-open');
            menuButton.setAttribute('aria-expanded', 'false');
            sidebar.inert = mobileViewport.matches;
            if (restoreFocus) menuButton.focus();
        };

        menuButton.addEventListener('click', () => {
            if (sidebar.classList.contains('is-open')) {
                closeMenu();
                return;
            }
            sidebar.inert = false;
            sidebar.classList.add('is-open');
            backdrop.classList.add('is-visible');
            document.body.classList.add('nav-open');
            menuButton.setAttribute('aria-expanded', 'true');
            sidebar.querySelector('a')?.focus();
        });
        backdrop.addEventListener('click', () => closeMenu(true));
        sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => closeMenu()));
        sidebar.querySelectorAll('.nav a').forEach((link) => link.addEventListener('click', (event) => {
            if (!phoneViewport.matches || event.defaultPrevented || event.button !== 0
                || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
                || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

            const destination = new URL(link.href, window.location.href);
            if (destination.origin !== window.location.origin
                || (destination.pathname === window.location.pathname
                    && destination.search === window.location.search)) return;

            event.preventDefault();
            try { window.sessionStorage.setItem(navigationStorageKey, '1'); } catch { /* Navigation still works without storage. */ }
            document.documentElement.classList.add(navigationPendingClass);
            navigationOverlay?.setAttribute('aria-hidden', 'false');
            closeMenu();
            window.setTimeout(() => window.location.assign(destination.href), 80);
        }));
        mobileViewport.addEventListener('change', () => closeMenu());
        phoneViewport.addEventListener('change', () => closeMenu());
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) closeMenu(true);
        });
    })();

</script>

<script>
    (() => {
        const shell = document.querySelector('.app-shell');
        const toggle = document.getElementById('sidebar-toggle');
        if (!shell || !toggle) return;
        shell.querySelectorAll('.nav a,.nav summary').forEach(item => {
            const label = item.querySelector('span')?.textContent.trim();
            if (label && !item.title) {
                item.title = label;
                item.setAttribute('aria-label', label);
            }
        });

        const preferenceKey = 'projectlink.sidebar.collapsed';
        const desktopViewport = window.matchMedia('(min-width: 641px)');
        const tabletViewport = window.matchMedia('(min-width: 641px) and (max-width: 1023px)');
        const storedPreference = () => {
            try { return localStorage.getItem(preferenceKey); } catch { return null; }
        };
        const savePreference = collapsed => {
            try { localStorage.setItem(preferenceKey, collapsed ? '1' : '0'); } catch { /* Preference storage is optional. */ }
        };
        const apply = collapsed => {
            const active = desktopViewport.matches && collapsed;
            shell.classList.toggle('is-sidebar-collapsed', active);
            toggle.setAttribute('aria-expanded', String(!active));
            toggle.setAttribute('aria-label', active ? 'Expand sidebar' : 'Collapse sidebar');
            toggle.title = active ? 'Expand sidebar' : 'Collapse sidebar';
            window.setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
        };
        const initial = storedPreference();
        apply(initial === null ? tabletViewport.matches : initial === '1');
        toggle.addEventListener('click', () => {
            const collapsed = !shell.classList.contains('is-sidebar-collapsed');
            savePreference(collapsed);
            apply(collapsed);
        });
        // A collapsed sidebar hides submenu links and narrows the profile menu.
        // Expand it before opening either control so its contents remain usable.
        shell.querySelectorAll('.nav .nav-group > summary, .account-profile-chip').forEach(summary => {
            summary.addEventListener('click', event => {
                if (!shell.classList.contains('is-sidebar-collapsed')) return;
                event.preventDefault();
                savePreference(false);
                apply(false);
                summary.parentElement.open = true;
            });
        });
        const onViewportChange = () => {
            const preference = storedPreference();
            apply(preference === null ? tabletViewport.matches : preference === '1');
        };
        desktopViewport.addEventListener?.('change', onViewportChange);
        tabletViewport.addEventListener?.('change', onViewportChange);
    })();
</script>

<dialog class="profile-photo-viewer" data-profile-photo-viewer aria-labelledby="profile-photo-viewer-title">
    <button type="button" class="profile-photo-viewer__close" data-profile-photo-close aria-label="Close photo viewer">×</button>
    <div class="profile-photo-viewer__body" data-profile-photo-surface>
        <h2 id="profile-photo-viewer-title" class="profile-photo-viewer__sr-only">Profile photo</h2>
        <img class="profile-photo-viewer__image" data-profile-photo-image src="" alt="">
        <p class="profile-photo-viewer__hint">Press Esc or click outside the photo to close.</p>
    </div>
</dialog>

<script>
    (() => {
        const viewer = document.querySelector('[data-profile-photo-viewer]');
        const image = viewer?.querySelector('[data-profile-photo-image]');
        const closeButton = viewer?.querySelector('[data-profile-photo-close]');
        let lastTrigger = null;

        if (!viewer || !image || !closeButton) return;

        const close = () => {
            if (viewer.open) viewer.close();
        };

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-profile-photo-trigger]');
            if (!trigger) return;

            event.preventDefault();
            event.stopPropagation();
            const url = trigger.getAttribute('data-profile-photo-url');
            if (!url) return;

            lastTrigger = trigger;
            image.src = url;
            image.alt = `Full profile photo of ${trigger.getAttribute('data-profile-photo-name') || 'user'}`;
            viewer.showModal();
            closeButton.focus();
        });

        closeButton.addEventListener('click', close);
        viewer.addEventListener('click', (event) => {
            if (event.target === viewer) close();
        });
        viewer.addEventListener('close', () => {
            image.removeAttribute('src');
            image.alt = '';
            lastTrigger?.focus();
            lastTrigger = null;
        });
    })();
</script>

@include('partials.confirm_modal')
    @include('partials.session-timeout')
    <script src="@versionedAsset('js/notifications.js')" defer></script>
    <script src="@versionedAsset('js/announcement-center.js')" defer></script>
    <script src="@versionedAsset('js/password-policy.js')"></script>
    @include('partials.app-update')
</body>
</html>
