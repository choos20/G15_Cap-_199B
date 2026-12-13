{{--
    App-wide confirmation dialog.

    All state-changing forms within data-confirm-submissions use this dialog.
    Keep explicit data-confirm copy for decisions with specific consequences.
    Use data-confirm-skip for background read-state actions, and
    data-confirm-handled only for forms already inside a confirmation dialog.
    JavaScript saves use ProjectLinkConfirm.ask(); an existing feature-specific
    confirmation uses ProjectLinkConfirm.submit(form, submitter) to commit once.

    Replaces the browser's native confirm(), which renders as an OS alert titled
    with the host ("127.0.0.1:8000 says") and can't be styled.

    Usage — put the attributes on the form (or on a button inside one):

        <form method="POST" action="..."
              data-confirm
              data-confirm-title="Withdraw application?"
              data-confirm-body="You'll be removed from {name}, and your slot will be released."
              data-confirm-name="{{ $activity->title }}"
              data-confirm-note="You can apply again while slots remain."
              data-confirm-ok="Withdraw"
              data-confirm-cancel="Keep application">

    {name} in the body is replaced by data-confirm-name, rendered bold. Only
    title/ok/cancel are required to have sensible defaults; everything else is
    optional. Use data-confirm-tone="warning" for amber or "danger" for a
    destructive confirmation with a red treatment.
--}}
<dialog id="cfm" class="cfm-overlay" aria-labelledby="cfm-title" aria-describedby="cfm-body" hidden>
    <div class="cfm-box">
        <svg class="cfm-flight-sky" viewBox="0 0 440 300" preserveAspectRatio="xMinYMin slice" aria-hidden="true">
            <path class="cfm-flight-trail cfm-flight-trail--soft" pathLength="1" d="M58 58 C132 65 220 76 286 42 S414 -66 560 -132" />
            <path class="cfm-flight-trail cfm-flight-trail--sharp" pathLength="1" d="M58 58 C132 65 220 76 286 42 S414 -66 560 -132" />
        </svg>
        <svg width="0" height="0" class="cfm-flight-symbols" aria-hidden="true">
            <symbol id="cfm-jet" viewBox="165 355 650 270">
                <g fill="currentColor">
                    <path d="M172 480 L180 476 L470 487 L482 520 L450 533 L385 518Z"/>
                    <path d="M640 495 L806 553 L790 558 L585 551 L600 520Z"/>
                    <path d="M742 372 C735 360 710 366 690 376 C640 400 590 450 530 490 L440 562 C430 572 420 590 400 600 L388 606 C385 612 395 616 410 612 C480 600 540 575 585 548 C640 515 700 460 738 410 C748 395 748 380 742 372Z"/>
                    <path d="M378 518 L392 520 L412 592 L398 598Z"/>
                    <path d="M285 592 L400 598 L400 606 L340 600Z"/>
                    <path d="M440 606 L488 610 L470 616Z"/>
                    <circle cx="490" cy="500" r="27"/><circle cx="698" cy="526" r="25"/>
                </g>
                <g fill="none" stroke="var(--cfm-flight-ring)" stroke-linecap="round">
                    <path d="M714 376 C650 412 590 462 540 497 L452 562" stroke-width="6"/>
                    <circle cx="490" cy="500" r="27" stroke-width="4"/><circle cx="698" cy="526" r="25" stroke-width="4"/>
                    <circle cx="497" cy="496" r="12" stroke-width="3"/><circle cx="705" cy="522" r="11" stroke-width="3"/>
                </g>
            </symbol>
        </svg>
        <div class="cfm-flight-flyer" aria-hidden="true"><svg><use href="#cfm-jet"></use></svg></div>
        <div class="cfm-heading">
            <div class="cfm-icon" id="cfm-icon" aria-hidden="true">
                <svg class="cfm-icon-warning" width="21" height="21" viewBox="0 0 24 24" fill="none"><path d="M12 9v4.5m0 3.2v.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <svg class="cfm-icon-success" width="21" height="21" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="m8 12 2.5 2.5L16 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <svg class="cfm-icon-archive" width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M4 7h16v13H4zM3 4h18v3H3zm6 7h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <svg class="cfm-icon-leave" width="21" height="21" viewBox="0 0 24 24" fill="none"><path d="M9 4H5v16h4m5-12 4 4-4 4m-5-4h13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h3 class="cfm-title" id="cfm-title"></h3>
        </div>
        <div class="cfm-item" id="cfm-item" hidden><strong id="cfm-item-name"></strong><span id="cfm-item-caption"></span></div>
        <p class="cfm-body" id="cfm-body"></p>
        <div class="cfm-summary" id="cfm-summary" hidden>
            <div class="cfm-summary-title">Summary of changes</div>
            <div class="cfm-summary-list" id="cfm-summary-list"></div>
        </div>
        <div class="cfm-note" id="cfm-note" hidden><svg class="cfm-note-alert-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8v5m0 3h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><svg class="cfm-note-info-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span id="cfm-note-text"></span></div>
        <div class="cfm-actions">
            <button type="button" class="cfm-cancel" id="cfm-cancel"></button>
            <button type="button" class="cfm-ok" id="cfm-ok"></button>
        </div>
        <div class="cfm-goodbye" id="cfm-goodbye" aria-live="polite" aria-hidden="true"><strong>See you soon!</strong><span>Signing you out safely...</span></div>
        <div class="cfm-flight-bar" aria-hidden="true"></div>
    </div>
</dialog>

<style>
    .cfm-overlay { position:fixed; inset:0; z-index:1200; margin:0; border:0; box-sizing:border-box;
                   width:100%; height:100%; max-width:none; max-height:none; background:transparent;
                   display:flex; align-items:center; justify-content:center; padding:20px;
                   animation:cfm-fade-in .16s ease-out; }
    .cfm-overlay::backdrop { background:rgba(15,23,42,0.62); backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px); }
    .cfm-overlay[hidden] { display:none; }
    .cfm-overlay.is-danger::backdrop { background:rgba(17,24,39,.55); backdrop-filter:blur(3px); -webkit-backdrop-filter:blur(3px); }
    form[data-submitting] :is(button[type="submit"], button:not([type]), input[type="submit"]) { cursor:wait; opacity:.65; }
    .cfm-box { background:#fff; border:1px solid rgba(226,232,240,.9); border-radius:20px;
               padding:28px; max-width:440px; width:100%; max-height:calc(100dvh - 40px); overflow-y:auto; overflow-wrap:anywhere;
               box-shadow:0 24px 70px rgba(15,23,42,.28), 0 4px 12px rgba(15,23,42,.08);
               animation:cfm-rise-in .2s cubic-bezier(.2,.8,.2,1); }
    .cfm-overlay.is-danger .cfm-box { max-width:440px; padding:28px; border:0; border-radius:16px; color:#111827; box-shadow:0 20px 48px rgba(17,24,39,.24); }
    .cfm-heading { display:flex; align-items:center; gap:14px; margin-bottom:16px; }
    .cfm-icon { width:46px; height:46px; flex:0 0 46px; border-radius:15px;
                display:flex; align-items:center; justify-content:center;
                background:#fff7ed; color:#c2410c; box-shadow:inset 0 0 0 1px #ffedd5; }
    .cfm-icon.is-warning { background:#fffbeb; color:#b45309; }
    .cfm-icon.is-warning { box-shadow:inset 0 0 0 1px #fef3c7; }
    .cfm-icon.is-danger { width:48px; height:48px; flex-basis:48px; border-radius:50%; background:#FEE2E2; color:#B91C1C; box-shadow:none; }
    .cfm-icon.is-success { background:#ecfdf5; color:#047857; box-shadow:inset 0 0 0 1px #a7f3d0; }
    .cfm-icon-success, .cfm-icon-archive, .cfm-icon-leave, .cfm-icon.is-success .cfm-icon-warning { display:none; }
    .cfm-icon.is-success .cfm-icon-success { display:block; }
    .cfm-icon.is-archive .cfm-icon-warning { display:none; }
    .cfm-icon.is-archive .cfm-icon-archive { display:block; }
    .cfm-title { margin:0; font-size:1.18rem; font-weight:750; letter-spacing:-.02em;
                 color:#0f172a; line-height:1.35; }
    .cfm-overlay.is-danger .cfm-title { color:#111827; font-size:20px; font-weight:700; letter-spacing:0; line-height:1.35; }
    .cfm-body { margin:0; color:#52665d; font-size:.95rem; line-height:1.65; }
    .cfm-overlay.is-danger .cfm-body { color:#374151; font-size:16px; line-height:1.5; }
    .cfm-item { display:grid; gap:3px; margin:0 0 16px; padding:12px; border:1px solid #D1D5DB; border-radius:12px; background:#F3F4F6; }
    .cfm-item[hidden] { display:none; }
    .cfm-item strong { color:#111827; font-size:16px; font-weight:600; line-height:1.4; }
    .cfm-item span { color:#374151; font-size:14px; line-height:1.4; }
    .cfm-body strong { color:#0f172a; font-weight:700; }
    .cfm-summary { margin-top:18px; padding:14px; border:1px solid #dcefe3; border-radius:12px; background:#f7fcf9; }
    .cfm-summary[hidden] { display:none; }
    .cfm-summary-title { margin-bottom:10px; color:#145c43; font-size:.8rem; font-weight:750; letter-spacing:.02em; text-transform:uppercase; }
    .cfm-summary-list { display:grid; gap:8px; }
    .cfm-summary-row { padding:9px 0; border-top:1px solid #e7f2eb; }
    .cfm-summary-row:first-child { padding-top:0; border-top:0; }
    .cfm-summary-field { margin-bottom:5px; color:#334155; font-size:.8rem; font-weight:700; }
    .cfm-summary-values { display:grid; grid-template-columns:minmax(0,1fr) auto minmax(0,1fr); align-items:center; gap:8px; color:#52665d; font-size:.84rem; line-height:1.4; }
    .cfm-summary-old, .cfm-summary-new { min-width:0; overflow-wrap:anywhere; }
    .cfm-summary-old { color:#64748b; }
    .cfm-summary-new { color:#145c43; font-weight:700; }
    .cfm-summary-arrow { color:#0b956c; font-size:1rem; text-align:center; }
    .cfm-note { display:flex; align-items:flex-start; gap:9px; margin:10px 0 0; padding:10px 12px; border-radius:10px;
                background:#f8fafc; color:#52665d; font-size:.9rem; line-height:1.55; }
    .cfm-note[hidden] { display:none; }
    .cfm-note svg { flex:0 0 18px; margin-top:1px; }
    .cfm-note-alert-icon, .cfm-note-info-icon { display:none; }
    .cfm-note.is-alert { background:#FEF2F2; border:1px solid #FCA5A5; color:#7F1D1D; font-size:15px; line-height:1.5; }
    .cfm-note.is-alert .cfm-note-alert-icon { display:block; color:#B91C1C; }
    .cfm-note.is-info { padding:0; background:transparent; color:#374151; font-size:15px; line-height:1.5; }
    .cfm-note.is-info .cfm-note-info-icon { display:block; color:#374151; }
    .cfm-actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:10px; margin-top:24px;
                   padding-top:18px; border-top:1px solid #f1f5f9; }
    .cfm-overlay.is-danger .cfm-actions { gap:12px; margin-top:24px; border-top-color:#D1D5DB; }
    .cfm-cancel, .cfm-ok { min-height:44px; padding:10px 18px; border-radius:10px;
                           font:inherit; font-weight:700; font-size:.9rem; cursor:pointer;
                           transition:background-color .15s ease, border-color .15s ease,
                                      box-shadow .15s ease, transform .15s ease; }
    .cfm-cancel { background:#fff; color:#334155; border:1px solid #cbd5e1; }
    .cfm-cancel:hover { background:#f8fafc; border-color:#5b7067; }
    .cfm-ok { background:#c2410c; color:#fff; border:1px solid #c2410c; }
    .cfm-ok:hover { background:#9a3412; border-color:#9a3412; }
    .cfm-ok:disabled, .cfm-cancel:disabled { opacity:.65; cursor:wait; }
    .cfm-ok.is-warning { background:#b45309; border-color:#b45309; }
    .cfm-ok.is-warning:hover { background:#92400e; border-color:#92400e; }
    .cfm-ok.is-success { background:#0b6a4a; border-color:#0b6a4a; color:#fff; }
    .cfm-ok.is-success:hover { background:#095a3e; border-color:#095a3e; }
    .cfm-overlay.is-danger .cfm-cancel,
    .cfm-overlay.is-danger .cfm-ok { min-height:44px; border-radius:10px; font-size:16px; font-weight:600; }
    .cfm-overlay.is-danger .cfm-cancel { order:0; border:2px solid #374151; background:#fff; color:#111827; }
    .cfm-overlay.is-danger .cfm-cancel:hover { background:#F3F4F6; border-color:#374151; }
    .cfm-overlay.is-danger .cfm-ok { order:1; border:0; background:#B91C1C; color:#fff; }
    .cfm-overlay.is-danger .cfm-ok:hover { background:#991B1B; }
    .cfm-overlay.is-danger .cfm-ok:active { background:#7F1D1D; }
    .cfm-overlay.is-danger .cfm-cancel:focus-visible { outline:3px solid #1D4ED8; outline-offset:2px; }
    .cfm-overlay.is-danger .cfm-ok:focus-visible { outline:3px solid #FCA5A5; outline-offset:2px; }
    .cfm-overlay.is-leave-page .cfm-box { box-sizing:border-box; max-width:440px; padding:24px; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 12px 36px rgba(15,23,42,.18); text-align:left; }
    .cfm-overlay.is-leave-page .cfm-heading { gap:12px; margin-bottom:14px; }
    .cfm-overlay.is-leave-page .cfm-icon { width:40px; height:40px; flex-basis:40px; border-radius:10px; background:#fef2f2; color:#b91c1c; }
    .cfm-overlay.is-leave-page .cfm-icon-warning { display:none; }
    .cfm-overlay.is-leave-page .cfm-icon-leave { display:block; }
    .cfm-overlay.is-leave-page .cfm-title { font-size:19px; line-height:1.35; color:#111827; }
    .cfm-overlay.is-leave-page .cfm-body { color:#374151; font-size:15px; line-height:1.6; text-align:left; }
    .cfm-overlay.is-leave-page .cfm-actions { margin-top:20px; padding-top:16px; border-top-color:#e5e7eb; gap:10px; }
    .cfm-overlay.is-leave-page .cfm-cancel, .cfm-overlay.is-leave-page .cfm-ok { padding:10px 16px; border-radius:7px; font-size:14px; font-weight:600; }
    .cfm-overlay.is-leave-page .cfm-cancel { border:1px solid #cbd5e1; color:#1f2937; }
    .cfm-overlay.is-withdrawal .cfm-box { max-width:458px; padding:28px 30px 24px; border:0; border-radius:20px; color:#0f172a; box-shadow:0 22px 60px rgba(15,23,42,.24), 0 4px 12px rgba(15,23,42,.08); }
    .cfm-overlay.is-withdrawal .cfm-heading { gap:16px; margin-bottom:18px; }
    .cfm-overlay.is-withdrawal .cfm-icon.is-danger { width:50px; height:50px; flex-basis:50px; border-radius:12px; background:#fff1f2; color:#dc2626; box-shadow:inset 0 0 0 1px #fca5a5; }
    .cfm-overlay.is-withdrawal .cfm-title { color:#0f172a; font-size:20px; font-weight:750; letter-spacing:-.02em; line-height:1.35; }
    .cfm-overlay.is-withdrawal .cfm-body { color:#1f4a72; font-size:16px; line-height:1.6; }
    .cfm-overlay.is-withdrawal .cfm-body strong { color:#0f172a; }
    .cfm-overlay.is-withdrawal .cfm-note { display:block; margin-top:16px; padding:14px; border:0; border-radius:10px; background:#f5f8fa; color:#42566a; font-size:14px; line-height:1.6; }
    .cfm-overlay.is-withdrawal .cfm-note svg { display:none; }
    .cfm-overlay.is-withdrawal .cfm-actions { gap:10px; margin-top:24px; padding-top:18px; border-top-color:#dbe4eb; }
    .cfm-overlay.is-withdrawal .cfm-cancel,
    .cfm-overlay.is-withdrawal .cfm-ok { min-height:44px; border-radius:10px; padding:10px 20px; font-size:14px; font-weight:700; }
    .cfm-overlay.is-withdrawal .cfm-cancel { border:1px solid #cbd5e1; background:#fff; color:#0f172a; }
    .cfm-overlay.is-withdrawal .cfm-cancel:hover { border-color:#94a3b8; background:#f8fafc; }
    .cfm-overlay.is-withdrawal .cfm-ok { border:1px solid #dc2626; background:#dc2626; color:#fff; }
    .cfm-overlay.is-withdrawal .cfm-ok:hover { border-color:#b91c1c; background:#b91c1c; }
    .cfm-overlay.is-withdrawal .cfm-cancel:focus-visible { outline:3px solid #bfdbfe; outline-offset:2px; }
    .cfm-overlay.is-withdrawal .cfm-ok:focus-visible { outline:3px solid #fca5a5; outline-offset:2px; }
    .cfm-cancel:focus-visible, .cfm-ok:focus-visible {
        outline:3px solid rgba(59,130,246,.35); outline-offset:2px;
    }
    .cfm-cancel:active, .cfm-ok:active { transform:translateY(1px); }
    /* Branded logout flight. The path is sized for the 440px leave-page card. */
    .cfm-overlay.is-leave-page .cfm-box { position:relative; overflow:hidden; }
    .cfm-flight-sky { position:absolute; inset:0; z-index:0; width:100%; height:100%; pointer-events:none; }
    .cfm-flight-trail { fill:none; stroke:#b91c1c; stroke-linecap:round; opacity:0; }
    .cfm-flight-trail--soft { stroke-width:9; stroke-dasharray:.2 3; filter:blur(3px); }
    .cfm-flight-trail--sharp { stroke-width:3; stroke-dasharray:.28 3; }
    .cfm-flight-symbols { position:absolute; width:0; height:0; }
    .cfm-flight-flyer { position:absolute; left:0; top:0; z-index:1; width:36px; height:15px; color:#b91c1c; --cfm-flight-ring:#fff; offset-path:path("M58 58 C132 65 220 76 286 42 S414 -66 560 -132"); offset-rotate:auto 30deg; offset-anchor:50% 50%; offset-distance:0%; opacity:0; pointer-events:none; }
    .cfm-flight-flyer svg { display:block; width:100%; height:100%; filter:drop-shadow(0 0 6px rgba(185,28,28,.45)); }
    .cfm-goodbye { position:absolute; inset:0; z-index:2; display:grid; place-content:center; gap:6px; text-align:center; opacity:0; pointer-events:none; }
    .cfm-goodbye strong { color:#111827; font-size:20px; }
    .cfm-goodbye span { color:#52665d; font-size:14px; }
    .cfm-flight-bar { position:absolute; right:0; bottom:0; left:0; z-index:3; height:3px; width:0; background:linear-gradient(90deg,#b91c1c,#f87171); }
    .cfm-overlay.is-logging-out .cfm-heading,
    .cfm-overlay.is-logging-out .cfm-item,
    .cfm-overlay.is-logging-out .cfm-body,
    .cfm-overlay.is-logging-out .cfm-summary,
    .cfm-overlay.is-logging-out .cfm-note,
    .cfm-overlay.is-logging-out .cfm-actions { position:relative; z-index:2; animation:cfm-logout-fade .45s .35s ease forwards; }
    .cfm-overlay.is-logging-out .cfm-flight-flyer { opacity:1; animation:cfm-flight 1.7s .22s cubic-bezier(.65,.02,.85,.45) forwards; }
    .cfm-overlay.is-logging-out .cfm-flight-trail--sharp { opacity:.9; animation:cfm-comet 1.7s .22s cubic-bezier(.65,.02,.85,.45) forwards; }
    .cfm-overlay.is-logging-out .cfm-flight-trail--soft { opacity:.25; animation:cfm-comet-soft 1.7s .22s cubic-bezier(.65,.02,.85,.45) forwards; }
    .cfm-overlay.is-logging-out .cfm-goodbye { animation:cfm-goodbye-in .55s 1.05s ease forwards; }
    .cfm-overlay.is-logging-out .cfm-flight-bar { animation:cfm-flight-load 2.2s cubic-bezier(.4,0,.2,1) forwards; }
    .cfm-overlay.is-logging-out .cfm-icon { visibility:hidden; }
    @keyframes cfm-flight { 0% { offset-distance:0%; scale:1; } 18% { offset-distance:3%; scale:1; } 100% { offset-distance:100%; scale:1.9; } }
    @keyframes cfm-comet { from { stroke-dashoffset:.28; } to { stroke-dashoffset:-.8; } }
    @keyframes cfm-comet-soft { from { stroke-dashoffset:.2; } to { stroke-dashoffset:-.8; } }
    @keyframes cfm-logout-fade { to { opacity:0; transform:translateY(-8px) scale(.98); } }
    @keyframes cfm-goodbye-in { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
    @keyframes cfm-flight-load { to { width:100%; } }
    @keyframes cfm-fade-in { from { opacity:0; } to { opacity:1; } }
    @keyframes cfm-rise-in { from { opacity:0; transform:translateY(8px) scale(.985); }
                             to { opacity:1; transform:translateY(0) scale(1); } }
    @media (max-width:480px) {
        .cfm-overlay { padding:16px; }
        .cfm-box { padding:22px; border-radius:18px; }
        .cfm-heading { gap:12px; }
        .cfm-actions { gap:8px; }
        .cfm-cancel, .cfm-ok { flex:1; padding-inline:12px; }
        .cfm-overlay.is-danger .cfm-actions { flex-direction:column; }
        .cfm-overlay.is-danger .cfm-cancel, .cfm-overlay.is-danger .cfm-ok { width:100%; flex:0 0 auto; }
        .cfm-summary-values { grid-template-columns:1fr; gap:3px; }
        .cfm-summary-arrow { transform:rotate(90deg); }
    }
    .cfm-overlay.is-program-reassignment .cfm-box { max-width:520px; padding:26px; border-radius:14px; }
    .cfm-overlay.is-program-reassignment .cfm-title { color:#111827; font-size:20px; font-weight:700; line-height:1.4; }
    .cfm-overlay.is-program-reassignment .cfm-body { color:#25342d; font-size:15px; line-height:1.65; text-align:justify; text-align-last:left; overflow-wrap:anywhere; }
    .cfm-overlay.is-program-reassignment .cfm-note { display:block; margin-top:14px; padding:12px 14px; border:1px solid #e2e8e4; border-radius:7px; background:#f7f9f8; color:#37473e; font-size:14px; line-height:1.6; text-align:justify; text-align-last:left; }
    .cfm-overlay.is-program-reassignment .cfm-actions { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:10px; margin-top:20px; padding-top:18px; }
    .cfm-overlay.is-program-reassignment .cfm-cancel, .cfm-overlay.is-program-reassignment .cfm-ok { min-width:0; min-height:44px; margin:0; padding:10px 14px; border-radius:7px; font-size:14px; font-weight:600; }
    @media(max-width:480px) { .cfm-overlay.is-program-reassignment .cfm-box { padding:20px; } }
    .cfm-overlay.is-evaluation-completion .cfm-box { max-width:520px; padding:28px; border-radius:18px; }
    .cfm-overlay.is-evaluation-completion .cfm-title { font-size:20px; line-height:1.4; font-weight:700; }
    .cfm-overlay.is-evaluation-completion .cfm-body { color:#374151; font-size:15px; line-height:1.7; text-align:justify; text-align-last:left; }
    .cfm-overlay.is-evaluation-completion .cfm-item { margin:0 0 18px; padding:13px 15px; border:1px solid #d6e9dd; border-radius:10px; background:#f5faf7; }
    .cfm-overlay.is-evaluation-completion .cfm-note { margin-top:16px; color:#52665d; font-size:14px; line-height:1.6; text-align:justify; text-align-last:left; }
    .cfm-overlay.is-evaluation-completion .cfm-actions { gap:10px; margin-top:22px; }
    .cfm-overlay.is-evaluation-completion .cfm-cancel, .cfm-overlay.is-evaluation-completion .cfm-ok { min-height:44px; padding:10px 16px; border-radius:9px; font-size:14px; font-weight:600; }
    @media(max-width:480px) {
        .cfm-overlay.is-evaluation-completion .cfm-box { padding:20px; }
        .cfm-overlay.is-evaluation-completion .cfm-actions { flex-direction:column-reverse; }
    }
    @media (prefers-reduced-motion:reduce) {
        .cfm-overlay, .cfm-box { animation:none; }
        .cfm-cancel, .cfm-ok { transition:none; }
        .cfm-overlay.is-logging-out .cfm-heading,
        .cfm-overlay.is-logging-out .cfm-item,
        .cfm-overlay.is-logging-out .cfm-body,
        .cfm-overlay.is-logging-out .cfm-summary,
        .cfm-overlay.is-logging-out .cfm-note,
        .cfm-overlay.is-logging-out .cfm-actions { opacity:0; transform:none; animation:none; }
        .cfm-overlay.is-logging-out .cfm-flight-flyer,
        .cfm-overlay.is-logging-out .cfm-flight-sky { display:none; }
        .cfm-overlay.is-logging-out .cfm-goodbye { opacity:1; animation:none; }
        .cfm-overlay.is-logging-out .cfm-flight-bar { width:100%; animation:none; }
    }
</style>

<script src="@versionedAsset('js/submission-confirmation.js')"></script>
