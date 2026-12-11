@once
<style>
    .evaluation-review-actions { display:flex; align-items:center; flex-wrap:wrap; gap:8px; }
    .er-review-pending { display:inline-block; max-width:100%; color:#64756d; font-size:14px; white-space:normal; line-height:1.5; }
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
</style>
<dialog class="er-revision-dialog" id="evaluation-revision-dialog" aria-labelledby="revision-dialog-title">
    <h2 id="revision-dialog-title">Request evaluation revision</h2>
    <p id="revision-activity-title"></p>
    <p>The initiator will receive your comments and can correct the existing forms and attachments before resubmitting.</p>
    <form method="POST" id="evaluation-revision-form" data-confirm-handled>
        @csrf
        <label for="revision-reason">What needs to be corrected? *</label>
        <textarea id="revision-reason" name="reason" required maxlength="500" placeholder="Form 1: attach the missing proof. Form 2: correct the encoded rating to match the paper form."></textarea>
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
