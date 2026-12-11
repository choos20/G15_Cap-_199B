@once
<style>
    .evaluation-review-actions { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
    .er-review-pending { display:inline-block; max-width:100%; color:#64756d; font-size:14px; white-space:normal; line-height:1.5; }
    .er-review-state { display:inline-flex; align-items:center; gap:5px; width:fit-content; max-width:100%; padding:4px 8px; border:1px solid #e1e7e3; border-radius:6px; background:#f6f8f7; color:#37473e; font-size:13px; line-height:1.45; white-space:normal; }
    .er-review-state--completed { background:#f0f8f3; border-color:#d2e7d9; color:#18543b; }
    .er-review-state--waiting { background:#fff9ef; border-color:#eadfc9; color:#78511d; }
    .er-review-state svg { flex:none; }
    .er-reopen-confirm { display:flex; align-items:flex-start; gap:8px; margin-top:14px; color:#37473e; font-size:14px; line-height:1.5; }
    .er-reopen-confirm[hidden] { display:none; }
    .er-reopen-confirm input { flex:none; margin-top:4px; accent-color:#0b6a4a; }
    .er-reopen-confirm label { margin:0; font-weight:400; }
    .er-review-button { display:inline-flex; align-items:center; justify-content:center; box-sizing:border-box; min-height:40px; padding:8px 12px; border:1px solid #b9d8c8; border-radius:9px; background:#fff; color:#0b6a4a; font:inherit; font-size:14px; font-weight:600; line-height:1.4; white-space:normal; text-align:center; cursor:pointer; transition:background-color 180ms ease,border-color 180ms ease; }
    .er-review-button:hover { background:#eff8f2; }
    .er-review-button--complete { background:#0b6a4a; border-color:#0b6a4a; color:#fff; }
    .er-review-button--complete:hover { background:#075239; }
    .er-revision-dialog { width:min(520px,calc(100vw - 32px)); max-height:calc(100dvh - 40px); overflow-y:auto; box-sizing:border-box; padding:24px; border:1px solid #dce8e1; border-radius:16px; color:#183b31; }
    .er-revision-dialog::backdrop { background:rgba(11,42,42,.5); }
    .er-revision-dialog h2 { margin:0 0 10px; font-size:20px; }
    .er-revision-dialog p { overflow-wrap:anywhere; line-height:1.65; text-align:justify; text-align-last:left; }
    .er-revision-dialog label { display:block; margin-bottom:7px; font-weight:600; }
    .er-revision-dialog textarea { box-sizing:border-box; width:100%; min-height:120px; padding:10px; border:1px solid #bbcfc4; border-radius:9px; font:inherit; resize:vertical; }
    .er-revision-dialog footer { display:flex; justify-content:flex-end; flex-wrap:wrap; gap:10px; margin-top:16px; }
    .er-review-button:focus-visible, .er-revision-dialog textarea:focus-visible { outline:3px solid #6bb697; outline-offset:2px; }
    @media(max-width:480px) { .er-revision-dialog { padding:20px; border-radius:12px; } .er-revision-dialog footer { display:grid; grid-template-columns:minmax(0,1fr); } .er-revision-dialog footer button { width:100%; } }
</style>
<dialog class="er-revision-dialog" id="evaluation-revision-dialog" aria-labelledby="revision-dialog-title">
    <h2 id="revision-dialog-title">Request evaluation revision</h2>
    <p id="revision-activity-title"></p>
    <p id="revision-dialog-description">The initiator will receive your comments and can correct the existing forms and attachments before resubmitting.</p>
    <form method="POST" id="evaluation-revision-form" data-confirm-handled>
        @csrf
        <label for="revision-reason">What needs to be corrected? *</label>
        <textarea id="revision-reason" name="reason" required maxlength="500" placeholder="Form 1: attach the missing proof. Form 2: correct the encoded rating to match the paper form."></textarea>
        <div class="er-reopen-confirm" id="reopen-completed-confirm" hidden>
            <input id="confirm-completed-reopen" type="checkbox" name="confirm_reopen" value="1" disabled>
            <label for="confirm-completed-reopen">I confirm that this evaluation must return to revision and be resubmitted for review.</label>
        </div>
        <footer>
            <button type="button" class="er-review-button" id="revision-cancel">Cancel</button>
            <button type="submit" class="er-review-button er-review-button--complete">Send revision request</button>
        </footer>
    </form>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('evaluation-revision-dialog');
    const form = document.getElementById('evaluation-revision-form');
    const reason = document.getElementById('revision-reason');
    let trigger = null;
    document.querySelectorAll('[data-revision-url]').forEach(button => button.addEventListener('click', () => {
        trigger = button;
        form.action = button.dataset.revisionUrl;
        document.getElementById('revision-activity-title').textContent = button.dataset.revisionTitle;
        form.reset();
        const reopening = button.dataset.revisionMode === 'reopen-completed';
        document.getElementById('revision-dialog-title').textContent = reopening ? 'Reopen completed evaluation?' : 'Request evaluation revision';
        document.getElementById('revision-dialog-description').textContent = reopening
            ? 'This removes the current completion approval and lets the initiator correct counts, forms, or attachments. Previous acceptance stays in the history. The PI and CELP reviewers will be notified.'
            : 'The initiator will receive your comments and can correct the existing forms and attachments before resubmitting.';
        document.querySelector('label[for="revision-reason"]').textContent = reopening ? 'Why must this evaluation be reopened? *' : 'What needs to be corrected? *';
        reason.placeholder = reopening ? 'Explain the discrepancy and the corrections needed, such as verifying eligible beneficiaries or removing a duplicate form.' : 'Form 1: attach the missing proof. Form 2: correct the encoded rating to match the paper form.';
        document.getElementById('reopen-completed-confirm').hidden = !reopening;
        const confirmation = document.getElementById('confirm-completed-reopen');
        confirmation.disabled = !reopening;
        confirmation.required = reopening;
        form.querySelector('[type="submit"]').textContent = reopening ? 'Reopen for editing' : 'Send revision request';
        reason.setCustomValidity('');
        form.querySelector('[type="submit"]').disabled = false;
        dialog.showModal();
        reason.focus();
    }));
    document.getElementById('revision-cancel').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => trigger?.focus());
    reason.addEventListener('input', () => reason.setCustomValidity(''));
    form.addEventListener('submit', event => {
        if (!reason.value.trim()) {
            event.preventDefault();
            reason.setCustomValidity('Enter the corrections needed.');
            reason.reportValidity();
            return;
        }
        form.querySelector('[type="submit"]').disabled = true;
    });
    window.addEventListener('pageshow', () => { form.querySelector('[type="submit"]').disabled = false; });
});
</script>
@endonce
