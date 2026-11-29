(() => {
    const ignoredNames = new Set(['_token', '_method', 'academic_details', 'email_confirmation']);

    const normalize = (value) => String(value ?? '').trim();

    const fieldName = (control) => control.name.replace(/\[\]$/, '');

    const readOriginals = (form) => {
        const encoded = form.dataset.changeOriginals;
        if (!encoded) return {};

        try {
            return JSON.parse(atob(encoded));
        } catch (_error) {
            return {};
        }
    };

    const normalizedOriginals = (originals) => Object.fromEntries(
        Object.entries(originals).map(([name, value]) => [
            name,
            Array.isArray(value)
                ? value.map(normalize).sort()
                : normalize(value),
        ])
    );

    const snapshot = (form) => {
        const values = {};
        const controls = Array.from(form.elements).filter((control) => {
            if (!control.name || ignoredNames.has(control.name) || control.dataset.changeIgnore !== undefined) {
                return false;
            }
            return control instanceof HTMLInputElement
                || control instanceof HTMLSelectElement
                || control instanceof HTMLTextAreaElement;
        });

        controls.forEach((control) => {
            const name = fieldName(control);
            if (control instanceof HTMLInputElement && control.type === 'file') {
                values[name] = Array.from(control.files || []).map((file) => file.name).sort();
                return;
            }
            if (control instanceof HTMLInputElement && (control.type === 'checkbox' || control.type === 'radio')) {
                if (!Array.isArray(values[name])) values[name] = [];
                if (control.checked) values[name].push(normalize(control.value));
                return;
            }
            if (control instanceof HTMLSelectElement && control.multiple) {
                values[name] = Array.from(control.selectedOptions).map((option) => normalize(option.value)).sort();
                return;
            }
            values[name] = normalize(control.value);
        });

        return Object.fromEntries(Object.entries(values).map(([name, value]) => [
            name,
            Array.isArray(value) ? value.map(normalize).sort() : normalize(value),
        ]));
    };

    const equal = (left, right) => {
        if (Array.isArray(left) || Array.isArray(right)) {
            const leftArray = Array.isArray(left) ? left.map(normalize).sort() : [normalize(left)];
            const rightArray = Array.isArray(right) ? right.map(normalize).sort() : [normalize(right)];
            return leftArray.length === rightArray.length
                && leftArray.every((value, index) => value === rightArray[index]);
        }

        return normalize(left) === normalize(right);
    };

    const isDirty = (current, originals) => Object.keys(current).some((name) =>
        !equal(current[name], originals[name] ?? (Array.isArray(current[name]) ? [] : ''))
    );

    const initialize = (form) => {
        const submit = form.querySelector('[data-change-submit]');
        const indicator = form.querySelector('[data-change-indicator]');
        if (!submit) return;

        const originals = normalizedOriginals(readOriginals(form));
        let submitting = false;
        let dirty = false;
        const originalLabel = submit.textContent;

        const refresh = () => {
            dirty = isDirty(snapshot(form), originals);
            submit.disabled = submitting || !dirty;
            if (indicator) {
                indicator.hidden = !dirty && !submitting;
                indicator.textContent = submitting ? 'Saving…' : 'You have unsaved changes';
            }
            form.dataset.changeDirty = dirty ? '1' : '0';
        };

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('submit', (event) => {
            if (submitting || !dirty) {
                event.preventDefault();
                return;
            }

            submitting = true;
            submit.disabled = true;
            submit.textContent = 'Saving…';
            if (indicator) {
                indicator.hidden = false;
                indicator.textContent = 'Saving…';
            }
        });

        form.dataset.changeOriginalsLoaded = '1';
        submit.dataset.changeOriginalLabel = originalLabel;
        refresh();
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-change-detection]').forEach(initialize);
    });
})();
