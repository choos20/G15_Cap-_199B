(() => {
    const dialog = document.getElementById('cfm');
    if (!dialog) return;

    const title = document.getElementById('cfm-title');
    const body = document.getElementById('cfm-body');
    const note = document.getElementById('cfm-note');
    const icon = document.getElementById('cfm-icon');
    const item = document.getElementById('cfm-item');
    const itemName = document.getElementById('cfm-item-name');
    const itemCaption = document.getElementById('cfm-item-caption');
    const noteText = document.getElementById('cfm-note-text');
    const summary = document.getElementById('cfm-summary');
    const summaryList = document.getElementById('cfm-summary-list');
    const confirm = document.getElementById('cfm-ok');
    const cancel = document.getElementById('cfm-cancel');
    const goodbye = dialog.querySelector('.cfm-goodbye');
    const approved = new WeakSet();
    const submitting = new Map();
    let pending = null;
    let lastFocused = null;
    let allowUnload = false;

    const renderBody = (template, name) => {
        body.replaceChildren();
        String(template).split('{name}').forEach((part, index) => {
            if (index && name) {
                const strong = document.createElement('strong');
                strong.textContent = name;
                body.append(strong);
            }
            body.append(document.createTextNode(part));
        });
    };

    const renderSummary = (form) => {
        summaryList.replaceChildren();
        summary.hidden = true;
        if (!form?.matches('[data-profile-confirm]')) return;
        const changes = window.ProjectLinkProfileChangeDetection?.getChanges(form) || [];
        for (const change of changes) {
            const row = document.createElement('div');
            row.className = 'cfm-summary-row';
            const field = document.createElement('div');
            field.className = 'cfm-summary-field';
            field.textContent = change.label;
            const values = document.createElement('div');
            values.className = 'cfm-summary-values';
            for (const [className, value] of [
                ['cfm-summary-old', change.previous], ['cfm-summary-arrow', '→'], ['cfm-summary-new', change.updated],
            ]) {
                const span = document.createElement('span');
                span.className = className;
                span.textContent = value;
                if (className === 'cfm-summary-arrow') span.setAttribute('aria-hidden', 'true');
                values.append(span);
            }
            row.append(field, values);
            summaryList.append(row);
        }
        summary.hidden = !changes.length;
    };

    const dismiss = (accepted = false, force = false) => {
        if (pending?.processing && !force) return null;
        const previous = pending;
        pending = null;
        dialog.close();
        dialog.hidden = true;
        if (lastFocused?.isConnected) lastFocused.focus({preventScroll: true});
        previous?.resolve?.(accepted);
        return previous;
    };

    const open = (request, config) => {
        // A repeated click must never replace the action currently being reviewed.
        if (pending) return false;
        pending = request;
        request.config = config;
        lastFocused = document.activeElement;
        const tone = config.confirmTone || 'success';
        for (const element of [icon, confirm]) {
            element.classList.toggle('is-warning', tone === 'warning');
            element.classList.toggle('is-success', tone === 'success');
            element.classList.toggle('is-danger', tone === 'danger');
        }
        icon.classList.toggle('is-archive', config.confirmIcon === 'archive');
        dialog.classList.toggle('is-danger', tone === 'danger');
        dialog.classList.toggle('is-withdrawal', config.confirmVariant === 'withdrawal');
        dialog.classList.toggle('is-evaluation-completion', config.confirmVariant === 'evaluation-completion');
        dialog.classList.toggle('is-program-reassignment', config.confirmVariant === 'program-reassignment');
        dialog.classList.toggle('is-leave-page', config.confirmVariant === 'leave-page');
        dialog.classList.remove('is-logging-out');
        goodbye?.setAttribute('aria-hidden', 'true');
        dialog.setAttribute('role', tone === 'danger' ? 'alertdialog' : 'dialog');
        title.textContent = config.confirmTitle || 'Confirm submission';
        renderBody(config.confirmBody || 'Are you sure you want to submit? Please review your information before confirming.', config.confirmName);
        item.hidden = !config.confirmItem;
        itemName.textContent = config.confirmItem || '';
        itemCaption.textContent = config.confirmItemCaption || '';
        renderSummary(request.form);
        note.hidden = !config.confirmNote;
        note.classList.toggle('is-alert', config.confirmNoteTone === 'alert');
        note.classList.toggle('is-info', config.confirmNoteTone === 'info');
        noteText.textContent = config.confirmNote || '';
        dialog.setAttribute('aria-describedby', ['cfm-body', config.confirmNote ? 'cfm-note' : null].filter(Boolean).join(' '));
        confirm.textContent = config.confirmOk || 'Yes, submit';
        cancel.textContent = config.confirmCancel || 'Cancel';
        confirm.disabled = false;
        cancel.disabled = false;
        confirm.removeAttribute('aria-busy');
        dialog.removeAttribute('aria-busy');
        dialog.hidden = false;
        dialog.showModal();
        // An extra Enter key should not accidentally approve the submission.
        cancel.focus();
        return true;
    };

    const animateLogout = (request) => {
        allowUnload = true;
        const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
        if (reducedMotion) {
            dismiss(true);
            window.location.assign(request.href);
            return;
        }

        request.processing = true;
        confirm.disabled = true;
        cancel.disabled = true;
        confirm.textContent = 'Signing out...';
        confirm.setAttribute('aria-busy', 'true');
        dialog.setAttribute('aria-busy', 'true');
        dialog.setAttribute('aria-describedby', 'cfm-goodbye');
        dialog.classList.add('is-logging-out');
        goodbye?.setAttribute('aria-hidden', 'false');

        window.setTimeout(() => {
            dismiss(true, true);
            window.location.assign(request.href);
        }, 2300);
    };

    const needsConfirmation = (form, submitter) => {
        if (form.closest('[data-confirm-skip], [data-confirm-handled]')) return false;
        if (form.matches('[data-confirm]') || submitter?.matches('[data-confirm]')) return true;
        const method = (submitter?.getAttribute('formmethod') || form.method).toLowerCase();
        return method !== 'get' && method !== 'dialog' && !!form.closest('[data-confirm-submissions]');
    };

    const submissionConfig = (form, submitter) => {
        const action = (submitter?.getAttribute('aria-label')
            || (submitter instanceof HTMLInputElement ? submitter.value : submitter?.textContent)
            || 'Submit').replace(/\s+/g, ' ').trim().replace(/[.?!…]+$/, '');
        const defaults = {
            confirmTitle: `${action}?`,
            confirmBody: `Are you sure you want to ${action.charAt(0).toLowerCase() + action.slice(1)}? Please review your information before confirming.`,
            confirmOk: 'Yes, continue',
            confirmCancel: 'Cancel',
            confirmTone: /\b(remove|delete|archive|withdraw|deactivate|return|close|disable)\b/i.test(action) ? 'warning' : 'success',
        };
        // Leave-page copy belongs to navigation only. Explicit submission copy
        // on a button or form takes precedence over the automatic wording.
        const source = submitter?.matches('[data-confirm]') ? submitter : form.matches('[data-confirm]') ? form : null;
        return {...defaults, ...source?.dataset};
    };

    const snapshotButtons = (form) => Array.from(form.elements)
        .filter(control => control.type === 'submit')
        .map(control => ({
            control, disabled: control.disabled,
            html: control instanceof HTMLButtonElement ? control.innerHTML : null,
            value: control.value,
            busy: control.getAttribute('aria-busy'),
            ariaDisabled: control.getAttribute('aria-disabled'),
        }));

    const restoreButtons = (states) => {
        for (const state of states) {
            const {control} = state;
            control.disabled = state.disabled;
            if (state.html !== null && control.innerHTML !== state.html) control.innerHTML = state.html;
            else if (control instanceof HTMLInputElement) control.value = state.value;
            for (const [attribute, value] of [['aria-busy', state.busy], ['aria-disabled', state.ariaDisabled]]) {
                if (value === null) control.removeAttribute(attribute);
                else control.setAttribute(attribute, value);
            }
        }
    };

    let approvedButtonStates = null;
    const submitConfirmed = (form, submitter = null) => {
        if (!form?.isConnected || submitting.has(form)) return false;
        if (submitter && (submitter.form !== form || submitter.disabled)) return false;
        if (!form.reportValidity()) return false;
        const states = snapshotButtons(form);
        approvedButtonStates = states;
        approved.add(form);
        try {
            // requestSubmit preserves action/name/value, browser validation,
            // and the form's own validation handlers, including Enter submits.
            if (submitter) form.requestSubmit(submitter);
            else form.requestSubmit();
        } finally {
            approved.delete(form);
            approvedButtonStates = null;
        }
        if (!submitting.has(form)) restoreButtons(states);
        return submitting.has(form);
    };

    window.ProjectLinkConfirm = {
        isConfirmed: (form) => approved.has(form),
        // Existing feature-specific confirmation dialogs use the same commit
        // and duplicate-submission protection without asking a second time.
        submit: submitConfirmed,
        ask: (options) => new Promise(resolve => {
            const config = Object.fromEntries(Object.entries(options)
                .map(([key, value]) => [`confirm${key.charAt(0).toUpperCase()}${key.slice(1)}`, value]));
            if (!open({resolve}, config)) resolve(false);
        }),
    };

    // Opt-in forms compare values after their synchronous setup has finished.
    // Dynamic defaults and option labels are presentation, not user edits.
    const initialStates = new WeakMap();
    const readState = (form) => JSON.stringify(Array.from(form.elements)
        .filter(control => control.name && !control.hasAttribute('data-confirm-ignore')
            && !['submit', 'button', 'reset'].includes(control.type))
        .map(control => {
            if (control.type === 'file') return [control.name, Array.from(control.files)
                .map(file => [file.name, file.size, file.lastModified, file.type])];
            if (control.type === 'checkbox' || control.type === 'radio') return [control.name, control.value, control.checked];
            if (control instanceof HTMLSelectElement && control.multiple) return [control.name, Array.from(control.selectedOptions).map(option => option.value)];
            return [control.name, control.value];
        }));
    const captureInitialStates = () => {
        document.querySelectorAll('form[data-confirm-initial-state]').forEach(form => {
            initialStates.set(form, readState(form));
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => setTimeout(captureInitialStates, 0));
    } else {
        setTimeout(captureInitialStates, 0);
    }

    const isDirty = (form) => {
        if (initialStates.has(form)) return readState(form) !== initialStates.get(form);
        if (form.matches('[data-change-detection]') && window.ProjectLinkProfileChangeDetection?.isDirty) {
            return window.ProjectLinkProfileChangeDetection.isDirty(form);
        }
        return Array.from(form.elements).some(control => {
            if (control.hasAttribute('data-confirm-ignore')) return false;
            if (control instanceof HTMLInputElement) {
                if (control.type === 'file') return control.files.length > 0;
                if (control.type === 'checkbox' || control.type === 'radio') return control.checked !== control.defaultChecked;
                return control.value !== control.defaultValue;
            }
            if (control instanceof HTMLTextAreaElement) return control.value !== control.defaultValue;
            if (control instanceof HTMLSelectElement) {
                const defaults = Array.from(control.options).filter(option => option.defaultSelected);
                if (!control.multiple && !defaults.length && control.options.length) defaults.push(control.options[0]);
                return Array.from(control.options).some(option => option.selected !== defaults.includes(option));
            }
            return false;
        });
    };

    // Browser Back does not produce a click event, so it used to bypass the
    // branded leave dialog and fall through to the unstyleable beforeunload
    // prompt. Add a same-URL history guard only after this form becomes dirty.
    const navigationForm = document.querySelector('form[data-confirm-navigation]');
    const navigationGuardKey = 'projectLinkNavigationGuard';
    const navigationBaseKey = 'projectLinkNavigationBase';
    let navigationGuardActive = false;

    const historyState = () => history.state && typeof history.state === 'object' ? history.state : {};
    const isNavigationGuardState = (state) => Boolean(state?.[navigationGuardKey]);
    const isNavigationBaseState = (state) => Boolean(state?.[navigationBaseKey]);

    const navigationConfig = (form) => {
        const data = form.dataset;
        return {
            confirmTitle: data.confirmNavigationTitle || data.confirmTitle || 'Leave this page?',
            confirmBody: data.confirmNavigationBody || data.confirmBody || 'Your changes have not been saved. Leaving this page will discard them.',
            confirmTone: 'danger',
            confirmVariant: 'leave-page',
            confirmNote: data.confirmNavigationNote,
            confirmOk: data.confirmNavigationOk || data.confirmOk || 'Leave page',
            confirmCancel: data.confirmNavigationCancel || data.confirmCancel || 'Keep editing',
        };
    };

    const armNavigationHistoryGuard = () => {
        if (!navigationForm || navigationGuardActive || allowUnload || !isDirty(navigationForm)) return;

        history.replaceState({...historyState(), [navigationBaseKey]: true}, '', location.href);
        history.pushState({...historyState(), [navigationGuardKey]: true}, '', location.href);
        navigationGuardActive = true;
    };

    const restoreNavigationHistoryGuard = () => {
        if (!navigationForm || !navigationGuardActive || isNavigationGuardState(history.state)) return;

        history.pushState({...historyState(), [navigationGuardKey]: true}, '', location.href);
    };

    if (navigationForm) {
        navigationForm.addEventListener('input', armNavigationHistoryGuard);
        navigationForm.addEventListener('change', armNavigationHistoryGuard);
        window.addEventListener('popstate', event => {
            if (!navigationGuardActive || allowUnload || !isNavigationBaseState(event.state)) return;

            if (!isDirty(navigationForm)) {
                navigationGuardActive = false;
                history.back();
                return;
            }

            open({historyBack: true}, navigationConfig(navigationForm));
        });
    }

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element) || event.defaultPrevented) return;
        const trigger = event.target.closest('a[data-confirm]');
        if (trigger) {
            event.preventDefault();
            const config = {...trigger.dataset};
            if (trigger.hasAttribute('data-confirm-logout')) {
                const form = document.querySelector('form[data-confirm-navigation]');
                if (form && isDirty(form)) {
                    config.confirmNote = 'Unsaved changes on this page will be lost if you log out.';
                    config.confirmNoteTone = 'alert';
                }
            }
            open({href: trigger.href}, config);
            return;
        }
        const link = event.target.closest('a[href]');
        const form = document.querySelector('form[data-confirm-navigation]');
        if (!link || !form || !isDirty(form) || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
            || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const destination = new URL(link.href, window.location.href);
        if (destination.origin === window.location.origin && destination.pathname === window.location.pathname
            && destination.search === window.location.search) return;
        event.preventDefault();
        open({href: link.href}, navigationConfig(form));
    });

    // Block duplicate events before any feature's submit handler can send a
    // request or change its button state. The first event still validates first.
    document.addEventListener('submit', event => {
        if (submitting.has(event.target) || (pending?.form === event.target && !approved.has(event.target))) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        const protectedSubmission = needsConfirmation(form, event.submitter);
        if (protectedSubmission && !approved.has(form)) {
            event.preventDefault();
            if (!form.reportValidity()) return;
            if (form.matches('[data-profile-confirm]')
                && !window.ProjectLinkProfileChangeDetection?.getChanges(form)?.length) return;
            open({form, submitter: event.submitter}, submissionConfig(form, event.submitter));
            return;
        }
        const method = (event.submitter?.getAttribute('formmethod') || form.method).toLowerCase();
        if (method !== 'get' && method !== 'dialog' && !form.closest('[data-confirm-skip]')) {
            submitting.set(form, approvedButtonStates || snapshotButtons(form));
            form.dataset.submitting = 'true';
            form.setAttribute('aria-busy', 'true');
            if (event.submitter) {
                // Disabling a named button would drop its action from the POST.
                event.submitter.setAttribute('aria-disabled', 'true');
                event.submitter.setAttribute('aria-busy', 'true');
            }
        }
        if (approved.has(form) || form.matches('[data-confirm-navigation]')) allowUnload = true;
    });

    confirm.addEventListener('click', () => {
        if (!pending || pending.processing || confirm.disabled) return;
        const request = pending;
        if (request.historyBack) {
            dismiss(true);
            allowUnload = true;
            navigationGuardActive = false;
            window.history.back();
        } else if (request.href) {
            if (request.config?.confirmLogout) {
                animateLogout(request);
            } else {
                dismiss(true);
                allowUnload = true;
                window.location.assign(request.href);
            }
        } else if (request.form) {
            dismiss(true);
            if (submitConfirmed(request.form, request.submitter) && request.form.matches('[data-confirm-processing]')) {
                open({...request, processing: true}, request.config);
                confirm.disabled = true;
                cancel.disabled = true;
                confirm.textContent = 'Processing...';
                confirm.setAttribute('aria-busy', 'true');
                dialog.setAttribute('aria-busy', 'true');
            }
        } else {
            // Feature-level confirmations opened with ProjectLinkConfirm.ask()
            // resolve a promise instead of submitting a form. Without this
            // branch, Save theme and Save schedule dialogs remain open and
            // their actions never continue.
            dismiss(true);
        }
    });
    const cancelPending = () => {
        const request = pending;
        dismiss();
        if (request?.historyBack || (navigationGuardActive && !isNavigationGuardState(history.state) && isDirty(navigationForm))) {
            restoreNavigationHistoryGuard();
        }
    };
    cancel.addEventListener('click', cancelPending);
    dialog.addEventListener('click', event => {
        if (event.target === dialog && !dialog.classList.contains('is-danger')) dismiss();
    });
    dialog.addEventListener('cancel', event => { event.preventDefault(); cancelPending(); });
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            cancelPending();
            return;
        }
        if (event.key === 'Tab' && dialog.classList.contains('is-danger')) {
            const controls = [cancel, confirm].filter(button => !button.disabled);
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    });

    window.addEventListener('beforeunload', event => {
        const form = document.querySelector('form[data-confirm-navigation]');
        if (allowUnload || !form || !isDirty(form)) return;
        event.preventDefault();
        event.returnValue = '';
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        allowUnload = false;
        if (pending) dismiss(false, true);
        for (const [form, states] of submitting) {
            restoreButtons(states);
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
        }
        submitting.clear();
    });
})();
