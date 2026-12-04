document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-cc-dismiss]').forEach(button => {
        button.addEventListener('click', () => button.closest('[data-cc-feedback]')?.remove());
    });
    document.querySelectorAll('[data-cc-file]').forEach(input => {
        input.addEventListener('change', () => {
            const output = document.getElementById(input.dataset.ccFile);
            if (output) output.textContent = input.files?.[0]?.name || '';
        });
    });
});
