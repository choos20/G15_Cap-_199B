<style>
    .audit-nav-shell { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:16px; }
    .audit-back { color:#0b6a4a; font-size:.85rem; font-weight:750; text-decoration:none; }
    .audit-back:hover { text-decoration:underline; }
    .audit-nav { display:flex; gap:8px; max-width:100%; overflow-x:auto; }
    .audit-nav a { display:inline-flex; align-items:center; justify-content:center; flex-shrink:0; min-height:40px; padding:8px 13px; border:1px solid #dce5e0; border-radius:9px; background:#fff; color:#315247; font-size:.82rem; font-weight:750; text-decoration:none; }
    .audit-nav a:hover { border-color:#9ed7bf; background:#f0fdf7; color:#0b6a4a; }
    .audit-nav a[aria-current="page"] { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
    .audit-nav a:focus-visible, .audit-back:focus-visible { outline:3px solid #0b6a4a; outline-offset:2px; }
</style>
<div class="audit-nav-shell">
    <a class="audit-back" href="{{ route('account.security') }}">&larr; Back to Security</a>
    <nav class="audit-nav" aria-label="Audit views">
        <a href="{{ route('login-audit.index') }}" @if(request()->routeIs('login-audit.*')) aria-current="page" @endif>Login &amp; Security Activity</a>
        @if(auth()->user()?->role === 'celp_head')
            <a href="{{ route('audit.index') }}" @if(request()->routeIs('audit.index')) aria-current="page" @endif>System Audit Trail</a>
        @endif
    </nav>
</div>
