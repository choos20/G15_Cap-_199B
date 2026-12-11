(() => {
    const ignoredNames = new Set(['_token', '_method', '_profile_version', 'academic_details', 'email_confirmation']);
    const sensitiveNames = new Set(['email', 'id_number', 'password', 'password_confirmation', 'remember_token', 'mfa_secret', 'email_verified_at', 'org_logo', 'org_logo_data', 'org_logo_mime', 'profile_photo_path', 'profile_photo_data', 'profile_photo_mime', 'remove_org_logo']);
    const fieldLabels = {
        first_name: 'First name',
        middle_name: 'Middle name',
        last_name: 'Last name',
        suffix: 'Suffix',
        participant_type: 'Participant type',
        affiliation: 'College / Department',
        program: 'Program',
        employment_type: 'Employment type',
        year_graduated: 'Year graduated',
        organization_name: 'Organization / department name',
        org_description: 'Description',
    };
    const initialSnapshots = new WeakMap();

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

    const displayValue = (value) => {
        if (Array.isArray(value)) value = value.join(', ');
        const text = normalize(value);
        return text || '—';
    };

    const getChanges = (form) => {
        const originals = initialSnapshots.get(form) || normalizedOriginals(readOriginals(form));
        const current = snapshot(form);

        return Object.keys(current)
            .filter((name) => !sensitiveNames.has(name))
            .filter((name) => !equal(current[name], originals[name] ?? (Array.isArray(current[name]) ? [] : '')))
            .map((name) => ({
                name,
                label: fieldLabels[name] || name.replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()),
                previous: displayValue(originals[name]),
                updated: displayValue(current[name]),
            }));
    };

    window.ProjectLinkProfileChangeDetection = {
        getChanges,
        isDirty: (form) => isDirty(
            snapshot(form),
            initialSnapshots.get(form) || normalizedOriginals(readOriginals(form))
        ),
    };

    const initialize = (form) => {
        const submit = form.querySelector('[data-change-submit]');
        const indicator = form.querySelector('[data-change-indicator]');
        const indicatorLabel = indicator?.querySelector('[data-change-indicator-label]');
        const submitSpinner = submit?.querySelector('[data-change-submit-spinner]');
        const submitLabel = submit?.querySelector('[data-change-submit-label]');
        const savingLabel = submit?.dataset.changeSubmitSavingLabel || 'Saving changes...';
        if (!submit) return;

        const originals = form.dataset.changeBaseline === 'rendered'
            ? snapshot(form)
            : normalizedOriginals(readOriginals(form));
        initialSnapshots.set(form, originals);
        let submitting = false;
        let dirty = false;
        const originalLabel = (submitLabel || submit).textContent.trim();

        const setSavingState = (saving) => {
            submit.classList.toggle('is-saving', saving);
            submit.setAttribute('aria-busy', saving ? 'true' : 'false');
            if (submitSpinner) submitSpinner.hidden = !saving;
            if (submitLabel) {
                submitLabel.textContent = saving ? savingLabel : originalLabel;
            } else {
                submit.textContent = saving ? savingLabel : originalLabel;
            }
        };

        const refresh = () => {
            dirty = isDirty(snapshot(form), originals);
            submit.disabled = submitting || !dirty;
            if (indicator) {
                indicator.hidden = !dirty || submitting;
                if (indicatorLabel) indicatorLabel.textContent = 'Unsaved changes';
                else indicator.textContent = 'Unsaved changes';
            }
            form.dataset.changeDirty = dirty ? '1' : '0';
        };

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('submit', (event) => {
            if (window.ProjectLinkConfirm && !window.ProjectLinkConfirm.isConfirmed(form)) {
                if (submitting || !dirty) event.preventDefault();
                return;
            }
            if (submitting || !dirty) {
                event.preventDefault();
                return;
            }

            submitting = true;
            submit.disabled = true;
            setSavingState(true);
            refresh();
        });

        // A failed/cancelled navigation or a browser back-forward cache restore
        // must not leave the form permanently disabled.
        window.addEventListener('pageshow', () => {
            if (!submitting) return;
            submitting = false;
            setSavingState(false);
            refresh();
        });

        form.dataset.changeOriginalsLoaded = '1';
        submit.dataset.changeOriginalLabel = originalLabel;
        refresh();
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-change-detection]').forEach(initialize);
    });
})();
