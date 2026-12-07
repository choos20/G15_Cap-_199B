export function initializeCsaUploads() {
    document.querySelectorAll('[data-cc-upload-form]').forEach(form => {
        let busy = false;
        const inputs = [...form.querySelectorAll('[data-cc-file]')];
        const summary = document.querySelector('[data-cc-error-summary]');
        const list = summary.querySelector('[data-cc-error-list]');
        const selectionNote = summary.querySelector('[data-cc-reselect-note]');
        const rows = new Map([...form.querySelectorAll('[data-cc-error]')].map(row => [row.dataset.ccError, row]));
        const selected = () => inputs.filter(input => input.files?.length).map(input => ({input, file: input.files[0]}));
        const clearErrors = () => {
            summary.hidden = true;
            list.replaceChildren();
            selectionNote.replaceChildren();
            for (const row of rows.values()) { row.hidden = true; row.textContent = ''; }
            inputs.forEach(input => input.removeAttribute('aria-invalid'));
            document.querySelectorAll('[data-cc-feedback], [data-cc-reselect]').forEach(notice => { notice.hidden = true; });
        };
        const showErrors = errors => {
            for (const [field, messages] of Object.entries(errors)) {
                const values = Array.isArray(messages) ? messages : [messages];
                const row = rows.get(field);
                if (row) {
                    row.hidden = false;
                    row.textContent = values.join(' ');
                    inputs.find(input => input.name === field.replace(/^documents\.(\d+)$/, 'documents[$1]'))?.setAttribute('aria-invalid', 'true');
                }
                for (const message of values) {
                    const item = document.createElement('li');
                    const text = row ? document.createElement('a') : document.createElement('span');
                    if (row) text.href = `#${row.closest('tr').id}`;
                    text.textContent = String(message);
                    item.append(text); list.append(item);
                }
            }
            if (selected().length) {
                const note = document.createElement('p');
                note.textContent = 'Your file selections are still available here. If you reload or leave this page, select these new files again:';
                const files = document.createElement('ul');
                for (const {input, file} of selected()) {
                    const item = document.createElement('li');
                    item.textContent = `${input.dataset.documentTitle} — ${file.name}`;
                    files.append(item);
                }
                selectionNote.append(note, files);
            }
            summary.hidden = false;
            summary.focus();
        };

        for (const input of inputs) {
            const manifest = form.querySelector(`[data-cc-selected="${input.dataset.requirementId}"]`);
            const sync = () => {
                manifest.disabled = !input.files?.length;
                manifest.value = input.files?.[0]?.name || '';
            };
            input.addEventListener('change', sync);
            sync();
        }

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy || !form.reportValidity()) return;
            clearErrors();
            const action = event.submitter?.value || 'save';
            const files = selected();
            const errors = {};
            const maximumFile = Number(form.dataset.maxFileBytes);
            const maximumPost = Number(form.dataset.maxPostBytes);
            const maximumFiles = Number(form.dataset.maxFiles);
            for (const {input, file} of files) {
                if (file.size > maximumFile) errors[`documents.${input.dataset.requirementId}`] = [`${input.dataset.documentTitle} — The selected file exceeds the current ${Math.round(maximumFile / 1048576 * 100) / 100} MB per-file limit.`];
            }
            if (files.length > maximumFiles) errors.compliance = [`The server accepts ${maximumFiles} files in one request. Save fewer files per draft; your current selections have been kept.`];
            if (maximumPost && files.reduce((total, {file}) => total + file.size, 0) > maximumPost) errors.compliance = ['The selected files exceed the server total request limit. Save smaller batches as drafts, then submit when the required documents are attached.'];
            if (Object.keys(errors).length) { showErrors(errors); return; }

            busy = true;
            const buttons = [...form.elements].filter(control => control.type === 'submit');
            const states = buttons.map(button => ({button, disabled: button.disabled, html: button.innerHTML}));
            try {
                if (!await window.ProjectLinkConfirm.ask({
                    title: action === 'submit' ? 'Submit documents to CSA?' : 'Save this compliance draft?',
                    body: action === 'submit' ? 'Are you sure you want to submit these documents for CSA review? Every required document must be attached.' : 'Are you sure you want to save your selected documents as a draft? You can complete the remaining required rows later.',
                    ok: action === 'submit' ? 'Submit documents' : 'Save draft', cancel: 'Keep editing',
                })) return;
                const data = new FormData(form);
                data.set('action', action);
                for (const {input, file} of files) data.set(`selected_documents[${input.dataset.requirementId}]`, file.name);
                buttons.forEach(button => { button.disabled = true; });
                form.setAttribute('aria-busy', 'true');
                if (event.submitter) event.submitter.textContent = action === 'submit' ? 'Submitting…' : 'Saving…';
                // Buttons named "action" shadow HTMLFormElement.action.
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST', credentials: 'same-origin',
                    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body: data,
                });
                const payload = response.headers.get('content-type')?.includes('application/json') ? await response.json().catch(() => null) : null;
                if (!response.ok) {
                    showErrors(payload?.errors || {compliance: [response.status === 413
                        ? 'The server rejected the entire request as too large. No uploads were saved. Try fewer files per draft or contact an administrator.'
                        : response.status === 419 || response.status === 401
                            ? 'Your session has expired. Sign in again before retrying. New files must be selected again after reloading.'
                            : 'The server could not accept this upload request. Your selections are still here. Check the checklist before retrying.']});
                    return;
                }
                if (!payload?.redirect) {
                    showErrors({compliance: ['The server did not confirm that the documents were saved. Your file selections are still here. Reload the checklist to check its current state before retrying.']});
                    return;
                }
                form.reset();
                window.location.assign(payload.redirect);
            } catch (_) {
                showErrors({compliance: ['The server response could not be confirmed. Your file selections remain here. Check what was saved before retrying; select new files again if you reload.']});
            } finally {
                busy = false;
                form.removeAttribute('aria-busy');
                for (const {button, disabled, html} of states) { button.disabled = disabled; button.innerHTML = html; }
            }
        });
    });
}
