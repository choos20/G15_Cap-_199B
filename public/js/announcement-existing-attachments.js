document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-existing-files]');
    if (!root) return;
    const fileInput = document.getElementById('announcement-attachments');
    const rows = [...root.querySelectorAll('[data-existing-file]')];
    let confirming = false;
    const refresh = () => {
        let retained = 0;
        rows.forEach(row => {
            const pending = row.querySelector('[data-remove-existing-input]').checked;
            if (!pending) retained++;
            row.classList.toggle('is-pending', pending);
            row.querySelector('[data-removal-label]').hidden = !pending;
            row.querySelector('[data-remove-existing]').hidden = pending;
            row.querySelector('[data-undo-existing]').hidden = !pending;
        });
        const added = fileInput.files.length;
        const total = retained + added;
        root.querySelector('[data-attachment-total]').textContent = `${retained} saved + ${added} new = ${total} of 5 attachments${total > 5 ? '. Mark a saved file for removal or remove a new file.' : '.'}`;
        fileInput.setCustomValidity(total > 5 ? 'Keep no more than 5 saved and new attachments in total.' : '');
    };
    root.addEventListener('click', async event => {
        const button = event.target.closest('button');
        if (!button || confirming) return;
        const row = button.closest('[data-existing-file]');
        if (!row) return;
        const input = row.querySelector('[data-remove-existing-input]');
        if (button.hasAttribute('data-remove-existing')) {
            confirming = true;
            try {
                const accepted = await window.ProjectLinkConfirm?.ask({
                    title: 'Remove this attachment?', item: row.dataset.fileName,
                    body: 'Mark this saved file for removal from the announcement?',
                    note: 'Removal takes effect when you save. You can undo it while editing.',
                    ok: 'Mark for removal', cancel: 'Keep attachment', tone: 'warning',
                });
                if (!accepted) return;
                input.checked = true;
            } finally { confirming = false; }
        } else if (button.hasAttribute('data-undo-existing')) {
            input.checked = false;
        } else return;
        input.dispatchEvent(new Event('change', {bubbles: true}));
        refresh();
        row.querySelector(input.checked ? '[data-undo-existing]' : '[data-remove-existing]').focus();
    });
    fileInput.addEventListener('change', refresh);
    refresh();
});
