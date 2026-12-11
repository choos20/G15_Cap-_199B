document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-saved-forms]');
    if (!root) return;
    const list = root.querySelector('[data-form-list]');
    const responseForm = document.querySelector('[data-evaluation-response-form]');
    const dialog = root.querySelector('[data-remove-dialog]');
    const removeForm = dialog.querySelector('form');
    const reason = removeForm.elements.namedItem('reason');
    const chips = () => [...list.querySelectorAll('[data-response-id]')];
    const order = () => chips().map(chip => chip.dataset.responseId);
    const initialOrder = order();
    const originalChips = chips();
    const snapshot = () => JSON.stringify([...responseForm.elements]
        .filter(el => el.name && !['submit', 'button', 'hidden'].includes(el.type))
        .map(el => [el.name, el.type === 'file' ? [...el.files].map(file => [file.name, file.size, file.lastModified])
            : ['checkbox', 'radio'].includes(el.type) ? el.checked : el.value]));
    let initialValues;
    setTimeout(() => { initialValues = snapshot(); }, 0);
    let busy = false;
    let dragChip = null;
    let discardApproved = false;
    let removeTrigger = null;
    const ask = options => window.ProjectLinkConfirm?.ask(options) ?? Promise.resolve(false);
    const guardEdits = async () => initialValues === undefined || snapshot() === initialValues || await ask({
        title: 'Discard unsaved form edits?', body: 'Save the response first to keep your changes, or discard them to continue managing saved forms.',
        ok: 'Discard edits and continue', cancel: 'Keep editing', tone: 'warning',
    });
    const changed = () => JSON.stringify(order()) !== JSON.stringify(initialOrder);
    const refresh = () => {
        chips().forEach((chip, i, all) => {
            chip.querySelector('[data-form-label]').textContent = `Form ${i + 1}`;
            chip.querySelector('[data-drag-handle]').setAttribute('aria-label', `Drag Form ${i + 1} to reorder`);
            chip.querySelector('[data-form-remove]').setAttribute('aria-label', `Remove Form ${i + 1}`);
            chip.querySelectorAll('[data-form-move]').forEach(button => {
                const left = button.dataset.formMove === '-1';
                button.disabled = left ? i === 0 : i === all.length - 1;
                button.setAttribute('aria-label', `Move Form ${i + 1} ${left ? 'left' : 'right'}`);
            });
        });
        root.querySelector('[data-order-toolbar]').hidden = !changed();
        root.querySelector('[data-order-message]').textContent = changed() ? 'Order changed. Save to apply the new form numbers.' : '';
    };
    const send = form => {
        if (busy) return;
        busy = true;
        root.querySelectorAll('button').forEach(button => { button.disabled = true; });
        HTMLFormElement.prototype.submit.call(form);
    };
    root.querySelectorAll('[data-form-operation]').forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        if (form === removeForm) {
            reason.setCustomValidity(reason.value.trim() ? '' : 'Enter a reason for removing this form.');
        }
        if (!form.reportValidity()) return;
        if (!discardApproved && !await guardEdits()) return;
        send(form);
    }));
    reason.addEventListener('input', () => reason.setCustomValidity(''));
    root.querySelector('[data-remove-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { discardApproved = false; removeTrigger?.focus(); });
    list.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button || busy) return;
        const chip = button.closest('[data-response-id]');
        if (button.hasAttribute('data-form-remove')) {
            if (!await guardEdits()) return;
            if (changed() && !await ask({title:'Discard unsaved form order?', body:'Remove this form using the last saved order. Your unsaved reorder will be discarded.', ok:'Continue', cancel:'Keep reordering', tone:'warning'})) return;
            discardApproved = true;
            removeTrigger = button;
            removeForm.reset();
            reason.setCustomValidity('');
            removeForm.elements.namedItem('response_id').value = chip.dataset.responseId;
            dialog.querySelector('[data-remove-label]').textContent = chip.querySelector('[data-form-label]').textContent;
            dialog.showModal();
            reason.focus();
        } else if (button.hasAttribute('data-form-move')) {
            const direction = Number(button.dataset.formMove);
            const sibling = direction < 0 ? chip.previousElementSibling : chip.nextElementSibling;
            if (!sibling) return;
            if (direction < 0) list.insertBefore(chip, sibling);
            else list.insertBefore(sibling, chip);
            refresh();
            button.focus();
        }
    });
    list.addEventListener('dragstart', event => {
        const handle = event.target.closest('[data-drag-handle]');
        if (!handle || busy) { event.preventDefault(); return; }
        dragChip = handle.closest('[data-response-id]');
        dragChip.classList.add('is-dragging');
        event.dataTransfer.setData('text/plain', dragChip.dataset.responseId);
        event.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragover', event => {
        if (dragChip) { event.preventDefault(); event.dataTransfer.dropEffect = 'move'; }
    });
    list.addEventListener('drop', event => {
        if (!dragChip) return;
        event.preventDefault();
        const target = event.target.closest('[data-response-id]');
        if (target && target !== dragChip) {
            const before = chips().indexOf(dragChip) > chips().indexOf(target);
            list.insertBefore(dragChip, before ? target : target.nextElementSibling);
        }
        refresh();
    });
    list.addEventListener('dragend', () => { dragChip?.classList.remove('is-dragging'); dragChip = null; });
    root.querySelector('[data-reset-order]').addEventListener('click', () => { originalChips.forEach(chip => list.append(chip)); refresh(); });
    root.querySelector('[data-save-order]').addEventListener('click', async () => {
        if (busy || !changed() || !await guardEdits()) return;
        const form = document.createElement('form');
        form.method = 'POST'; form.action = root.dataset.manageUrl;
        const fields = [['_token', root.querySelector('[name="_token"]').value], ['operation', 'reorder'], ['respondent_type', root.dataset.respondentType], ...order().map(id => ['order[]', id])];
        fields.forEach(([name, value]) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; form.append(input); });
        document.body.append(form); send(form);
    });
    refresh();
});
