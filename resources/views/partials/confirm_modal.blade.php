{{--
    App-wide confirmation dialog.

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
    optional. data-confirm-tone="warning" switches the accent from red to amber.
--}}
<div id="cfm" class="cfm-overlay" role="dialog" aria-modal="true" aria-labelledby="cfm-title" hidden>
    <div class="cfm-box">
        <div class="cfm-heading">
            <div class="cfm-icon" id="cfm-icon" aria-hidden="true">
                <svg class="cfm-icon-warning" width="21" height="21" viewBox="0 0 24 24" fill="none"><path d="M12 9v4.5m0 3.2v.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <svg class="cfm-icon-success" width="21" height="21" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="m8 12 2.5 2.5L16 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h3 class="cfm-title" id="cfm-title"></h3>
        </div>
        <p class="cfm-body" id="cfm-body"></p>
        <div class="cfm-summary" id="cfm-summary" hidden>
            <div class="cfm-summary-title">Summary of changes</div>
            <div class="cfm-summary-list" id="cfm-summary-list"></div>
        </div>
        <p class="cfm-note" id="cfm-note" hidden></p>
        <div class="cfm-actions">
            <button type="button" class="cfm-cancel" id="cfm-cancel"></button>
            <button type="button" class="cfm-ok" id="cfm-ok"></button>
        </div>
    </div>
</div>

<style>
    .cfm-overlay { position:fixed; inset:0; z-index:1200; background:rgba(15,23,42,0.62);
                   backdrop-filter:blur(4px); -webkit-backdrop-filter:blur(4px);
                   display:flex; align-items:center; justify-content:center; padding:20px;
                   animation:cfm-fade-in .16s ease-out; }
    .cfm-overlay[hidden] { display:none; }
    .cfm-box { background:#fff; border:1px solid rgba(226,232,240,.9); border-radius:20px;
               padding:28px; max-width:440px; width:100%; max-height:calc(100dvh - 40px); overflow-y:auto; overflow-wrap:anywhere;
               box-shadow:0 24px 70px rgba(15,23,42,.28), 0 4px 12px rgba(15,23,42,.08);
               animation:cfm-rise-in .2s cubic-bezier(.2,.8,.2,1); }
    .cfm-heading { display:flex; align-items:center; gap:14px; margin-bottom:16px; }
    .cfm-icon { width:46px; height:46px; flex:0 0 46px; border-radius:15px;
                display:flex; align-items:center; justify-content:center;
                background:#fff7ed; color:#c2410c; box-shadow:inset 0 0 0 1px #ffedd5; }
    .cfm-icon.is-warning { background:#fffbeb; color:#b45309; }
    .cfm-icon.is-warning { box-shadow:inset 0 0 0 1px #fef3c7; }
    .cfm-icon.is-success { background:#ecfdf5; color:#047857; box-shadow:inset 0 0 0 1px #a7f3d0; }
    .cfm-icon-success, .cfm-icon.is-success .cfm-icon-warning { display:none; }
    .cfm-icon.is-success .cfm-icon-success { display:block; }
    .cfm-title { margin:0; font-size:1.18rem; font-weight:750; letter-spacing:-.02em;
                 color:#0f172a; line-height:1.35; }
    .cfm-body { margin:0; color:#52665d; font-size:.95rem; line-height:1.65; }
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
    .cfm-note { margin:10px 0 0; padding:10px 12px; border-radius:10px;
                background:#f8fafc; color:#52665d; font-size:.9rem; line-height:1.55; }
    .cfm-actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:10px; margin-top:24px;
                   padding-top:18px; border-top:1px solid #f1f5f9; }
    .cfm-cancel, .cfm-ok { min-height:44px; padding:10px 18px; border-radius:10px;
                           font:inherit; font-weight:700; font-size:.9rem; cursor:pointer;
                           transition:background-color .15s ease, border-color .15s ease,
                                      box-shadow .15s ease, transform .15s ease; }
    .cfm-cancel { background:#fff; color:#334155; border:1px solid #cbd5e1; }
    .cfm-cancel:hover { background:#f8fafc; border-color:#5b7067; }
    .cfm-ok { background:#c2410c; color:#fff; border:1px solid #c2410c; }
    .cfm-ok:hover { background:#9a3412; border-color:#9a3412; }
    .cfm-ok:disabled { opacity:.65; cursor:wait; }
    .cfm-ok.is-warning { background:#b45309; border-color:#b45309; }
    .cfm-ok.is-warning:hover { background:#92400e; border-color:#92400e; }
    .cfm-ok.is-success { background:#0b6a4a; border-color:#0b6a4a; }
    .cfm-ok.is-success:hover { background:#095a3e; border-color:#095a3e; }
    .cfm-cancel:focus-visible, .cfm-ok:focus-visible {
        outline:3px solid rgba(59,130,246,.35); outline-offset:2px;
    }
    .cfm-cancel:active, .cfm-ok:active { transform:translateY(1px); }
    @keyframes cfm-fade-in { from { opacity:0; } to { opacity:1; } }
    @keyframes cfm-rise-in { from { opacity:0; transform:translateY(8px) scale(.985); }
                             to { opacity:1; transform:translateY(0) scale(1); } }
    @media (max-width:480px) {
        .cfm-overlay { padding:16px; }
        .cfm-box { padding:22px; border-radius:18px; }
        .cfm-heading { gap:12px; }
        .cfm-actions { gap:8px; }
        .cfm-cancel, .cfm-ok { flex:1; padding-inline:12px; }
        .cfm-summary-values { grid-template-columns:1fr; gap:3px; }
        .cfm-summary-arrow { transform:rotate(90deg); }
    }
    @media (prefers-reduced-motion:reduce) {
        .cfm-overlay, .cfm-box { animation:none; }
        .cfm-cancel, .cfm-ok { transition:none; }
    }
</style>

<script>
    (() => {
        const overlay = document.getElementById('cfm');
        if (!overlay) return;

        const iconEl = document.getElementById('cfm-icon');
        const titleEl = document.getElementById('cfm-title');
        const bodyEl = document.getElementById('cfm-body');
        const summaryEl = document.getElementById('cfm-summary');
        const summaryListEl = document.getElementById('cfm-summary-list');
        const noteEl = document.getElementById('cfm-note');
        const okBtn = document.getElementById('cfm-ok');
        const cancelBtn = document.getElementById('cfm-cancel');

        let pendingForm = null;
        let pendingSubmitter = null;
        let pendingHref = null;
        let lastFocused = null;
        let allowUnload = false;

        /**
         * Build the body text, bolding the {name} placeholder. Names come from
         * user data, so they are inserted as text nodes — never as HTML.
         */
        const renderBody = (template, name) => {
            bodyEl.replaceChildren();
            const parts = String(template).split('{name}');
            parts.forEach((part, i) => {
                if (part) bodyEl.appendChild(document.createTextNode(part));
                if (i < parts.length - 1 && name) {
                    const strong = document.createElement('strong');
                    strong.textContent = name;
                    bodyEl.appendChild(strong);
                }
            });
        };

        const renderSummary = (form) => {
            if (!summaryEl || !summaryListEl) return;
            summaryListEl.replaceChildren();
            summaryEl.hidden = true;
            if (!form?.matches('[data-profile-confirm]')) return;

            const changes = window.ProjectLinkProfileChangeDetection?.getChanges(form) || [];
            if (!changes.length) return;

            changes.forEach((change) => {
                const row = document.createElement('div');
                row.className = 'cfm-summary-row';

                const field = document.createElement('div');
                field.className = 'cfm-summary-field';
                field.textContent = change.label;

                const values = document.createElement('div');
                values.className = 'cfm-summary-values';
                const previous = document.createElement('span');
                previous.className = 'cfm-summary-old';
                previous.textContent = change.previous;
                const arrow = document.createElement('span');
                arrow.className = 'cfm-summary-arrow';
                arrow.setAttribute('aria-hidden', 'true');
                arrow.textContent = '→';
                const updated = document.createElement('span');
                updated.className = 'cfm-summary-new';
                updated.textContent = change.updated;

                values.append(previous, arrow, updated);
                row.append(field, values);
                summaryListEl.appendChild(row);
            });
            summaryEl.hidden = false;
        };

        const close = () => {
            if (pendingForm?.matches('[data-confirm-processing]') && okBtn.disabled) return;
            overlay.hidden = true;
            okBtn.disabled = false;
            cancelBtn.disabled = false;
            okBtn.removeAttribute('aria-busy');
            pendingForm = null;
            pendingSubmitter = null;
            pendingHref = null;
            if (lastFocused) lastFocused.focus();
        };

        const open = (form, data, href = null, submitter = null, navigation = false) => {
            pendingForm = form;
            pendingSubmitter = submitter;
            pendingHref = href;
            lastFocused = document.activeElement;
            const config = navigation ? {
                confirmTone: data.confirmNavigationTone || data.confirmTone,
                confirmTitle: data.confirmNavigationTitle || data.confirmTitle,
                confirmBody: data.confirmNavigationBody || data.confirmBody,
                confirmNote: data.confirmNavigationNote,
                confirmOk: data.confirmNavigationOk || data.confirmOk,
                confirmCancel: data.confirmNavigationCancel || data.confirmCancel,
            } : data;

            const warning = config.confirmTone === 'warning';
            const success = config.confirmTone === 'success';
            iconEl.classList.toggle('is-warning', warning);
            iconEl.classList.toggle('is-success', success);
            okBtn.classList.toggle('is-warning', warning);
            okBtn.classList.toggle('is-success', success);

            titleEl.textContent = config.confirmTitle || 'Are you sure?';
            renderBody(config.confirmBody || 'This action cannot be undone.', data.confirmName);
            renderSummary(navigation ? null : form);

            if (config.confirmNote) {
                noteEl.textContent = config.confirmNote;
                noteEl.hidden = false;
            } else {
                noteEl.hidden = true;
            }

            okBtn.textContent = config.confirmOk || 'Confirm';
            cancelBtn.textContent = config.confirmCancel || 'Cancel';
            okBtn.disabled = false;

            overlay.hidden = false;
            okBtn.focus();
        };

        const isDirty = (form) => {
            if (form?.matches('form[data-change-detection]') && window.ProjectLinkProfileChangeDetection?.isDirty) {
                return window.ProjectLinkProfileChangeDetection.isDirty(form);
            }

            return Array.from(form.elements).some((control) => {
            if (control.hasAttribute('data-confirm-ignore')) return false;

            if (control instanceof HTMLInputElement) {
                if (control.type === 'file') return control.files.length > 0;
                if (control.type === 'checkbox' || control.type === 'radio') {
                    return control.checked !== control.defaultChecked;
                }
                return control.value !== control.defaultValue;
            }

            if (control instanceof HTMLTextAreaElement) {
                return control.value !== control.defaultValue;
            }

            if (control instanceof HTMLSelectElement) {
                const defaultOptions = Array.from(control.options).filter((option) => option.defaultSelected);
                if (!control.multiple && defaultOptions.length === 0 && control.options.length > 0) {
                    defaultOptions.push(control.options[0]);
                }

                return Array.from(control.options).some((option) =>
                    option.selected !== defaultOptions.includes(option)
                );
            }

                return false;
            });
        };

        // Controls opt in individually; otherwise the whole form does.
        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element) || event.defaultPrevented) return;

            const trigger = event.target.closest('[data-confirm]');
            if (trigger?.tagName === 'A') {
                event.preventDefault();
                open(null, trigger.dataset, trigger.href);
                return;
            }

            if (trigger?.tagName === 'BUTTON' && trigger.form) {
                if (!trigger.form.reportValidity()) return;
                event.preventDefault();
                open(trigger.form, trigger.dataset, null, trigger);
                return;
            }

            const link = event.target.closest('a[href]');
            const form = document.querySelector('form[data-confirm-navigation]');
            if (!link || !form || !isDirty(form)
                || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
                || link.hasAttribute('download') || (link.target && link.target !== '_self')) {
                return;
            }

            const destination = new URL(link.href, window.location.href);
            if (destination.origin === window.location.origin
                && destination.pathname === window.location.pathname
                && destination.search === window.location.search) {
                return;
            }

            event.preventDefault();
            open(null, form.dataset, link.href, null, true);
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if ((form.matches('form[data-confirm]') || event.submitter?.matches('[data-confirm]')) && form !== pendingForm) {
                if (!form.reportValidity()) {
                    event.preventDefault();
                    return;
                }
                if (form.matches('form[data-profile-confirm]')
                    && !window.ProjectLinkProfileChangeDetection?.getChanges(form).length) {
                    event.preventDefault();
                    return;
                }
                event.preventDefault();
                open(form, event.submitter?.matches('[data-confirm]') ? event.submitter.dataset : form.dataset, null, event.submitter);
                return;
            }

            if (form.matches('form[data-confirm-navigation]')) {
                allowUnload = true;
            }
        });

        window.addEventListener('beforeunload', (event) => {
            const form = document.querySelector('form[data-confirm-navigation]');
            if (allowUnload || !form || !isDirty(form)) return;

            event.preventDefault();
            event.returnValue = '';
        });

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                allowUnload = false;
                okBtn.disabled = false;
                cancelBtn.disabled = false;
                close();
            }
        });

        okBtn.addEventListener('click', () => {
            if (okBtn.disabled) return;
            const form = pendingForm;
            const submitter = pendingSubmitter;
            const href = pendingHref;
            const processing = form?.matches('[data-confirm-processing]');
            if (processing) {
                okBtn.disabled = true;
                okBtn.textContent = 'Processing...';
                okBtn.setAttribute('aria-busy', 'true');
                cancelBtn.disabled = true;
            }
            if (form?.matches('form[data-profile-confirm]')) {
                okBtn.disabled = true;
                okBtn.textContent = 'Saving changes...';
                okBtn.setAttribute('aria-busy', 'true');
                form.dataset.confirmedSubmit = '1';
            }
            if (!processing) overlay.hidden = true;
            if (href) {
                pendingForm = null;
                pendingSubmitter = null;
                pendingHref = null;
                allowUnload = true;
                window.location.assign(href);
            } else if (form) {
                // Keep the original submit button's name/value (for example,
                // the evaluation form's "action=finish") when confirming.
                if (submitter && typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter);
                } else {
                    form.submit();
                }
                pendingForm = null;
                pendingSubmitter = null;
                pendingHref = null;
                if (!processing) okBtn.removeAttribute('aria-busy');
            }
        });

        cancelBtn.addEventListener('click', close);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) close(); });
        document.addEventListener('keydown', (e) => {
            if (overlay.hidden) return;
            if (e.key === 'Escape') {
                close();
                return;
            }
            if (e.key !== 'Tab') return;
            const focusable = Array.from(overlay.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'));
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });
    })();
</script>
