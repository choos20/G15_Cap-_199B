import { renderPreviewBlob } from './document-preview-renderer';
import { initializeCsaUploads } from './csa-compliance-upload';

const previewKind = (name) => {
    switch (name.toLowerCase().split('.').pop()) {
        case 'docx': return 'docx';
        case 'pdf': return 'pdf';
        case 'png':
        case 'jpg':
        case 'jpeg':
        case 'webp': return 'image';
        case 'xls':
        case 'xlsx': return 'spreadsheet';
        default: return 'unsupported';
    }
};

document.addEventListener('DOMContentLoaded', () => {
    initializeCsaUploads();
    document.querySelectorAll('[data-cc-standard-form]').forEach((form) => {
        const required = form.querySelector('input[type="checkbox"][name="is_required"]');
        const scope = form.querySelector('[name="update_scope"]');
        const impact = form.querySelector('[data-cc-impact]');
        const updateImpact = () => {
            if (scope.value === 'future') {
                impact.textContent = 'Existing activity checklists will keep their current Required/Optional setting.';
                return;
            }
            const count = Number(required.checked ? form.dataset.requiredCount : form.dataset.optionalCount);
            impact.textContent = `${count} open activity ${count === 1 ? 'checklist will' : 'checklists will'} be updated. Cleared, archived, and previous review cycles are excluded.`;
        };
        required.addEventListener('change', updateImpact);
        scope.addEventListener('change', updateImpact);
        updateImpact();
    });

    const requirementFilters = document.querySelector('[data-cc-requirement-filters]');
    if (requirementFilters) {
        const locationFilter = requirementFilters.querySelector('[data-cc-location-filter]');
        const showInactive = requirementFilters.querySelector('[data-cc-show-inactive]');
        const requirementCards = [...document.querySelectorAll('[data-cc-standard]')];
        const count = requirementFilters.querySelector('[data-cc-requirement-count]');
        const empty = document.querySelector('[data-cc-requirement-empty]');
        const locationLabels = {
            all: 'All activities',
            in_campus: 'In-campus',
            within_province: 'Out-campus · within province',
            outside_province: 'Out-campus · outside province',
        };
        const applyRequirementFilters = (animateEntries = false) => {
            const location = locationFilter?.value || 'all';
            const includeInactive = Boolean(showInactive?.checked);
            let visible = 0;
            requirementCards.forEach((card) => {
                const scope = card.dataset.locationScope || 'all';
                const isInactive = card.dataset.requirementState === 'inactive';
                const matchesLocation = location === 'all' || scope === 'all' || scope === 'classified' || scope === location;
                const matches = matchesLocation && (includeInactive || !isInactive);
                const wasHidden = card.hidden;
                const details = card.querySelector('.cc-standard');
                card.hidden = !matches;
                if (matches && wasHidden && animateEntries && details) {
                    details.classList.remove('cc-standard--filter-enter');
                    void details.offsetWidth;
                    details.classList.add('cc-standard--filter-enter');
                } else if (!matches) {
                    details?.classList.remove('cc-standard--filter-enter');
                }
                if (matches) visible += 1;
            });

            if (count) {
                count.textContent = `Showing ${visible} ${visible === 1 ? 'requirement' : 'requirements'} · ${locationLabels[location] || locationLabels.all}`;
            }
            if (empty) empty.hidden = visible > 0 || requirementCards.length === 0;
        };

        locationFilter?.addEventListener('change', () => applyRequirementFilters(true));
        showInactive?.addEventListener('change', () => applyRequirementFilters(true));
        applyRequirementFilters();
    }

    document.querySelectorAll('[data-cc-dismiss]').forEach((button) => {
        button.addEventListener('click', () => button.closest('[data-cc-feedback]')?.remove());
    });

    const dialog = document.querySelector('[data-cc-preview-dialog]');
    if (!dialog) return;

    const title = dialog.querySelector('[data-cc-preview-title]');
    const kindLabel = dialog.querySelector('[data-cc-preview-kind]');
    const requirement = dialog.querySelector('[data-cc-preview-requirement]');
    const loading = dialog.querySelector('[data-cc-preview-loading]');
    const stage = dialog.querySelector('[data-cc-preview-stage]');
    const error = dialog.querySelector('[data-cc-preview-error]');
    const errorMessage = dialog.querySelector('[data-cc-preview-error-message]');
    const docxStyles = dialog.querySelector('[data-cc-preview-docx-styles]');
    const docxBody = dialog.querySelector('[data-cc-preview-docx-body]');
    const pdfPreview = dialog.querySelector('[data-cc-preview-pdf]');
    const imagePreview = dialog.querySelector('[data-cc-preview-image]');
    const spreadsheetBody = dialog.querySelector('[data-cc-preview-spreadsheet]');
    let objectUrl = null;

    const resetContent = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        docxStyles?.replaceChildren();
        docxBody?.replaceChildren();
        spreadsheetBody?.replaceChildren();
        if (pdfPreview) {
            pdfPreview.removeAttribute('src');
            pdfPreview.hidden = true;
        }
        if (imagePreview) {
            imagePreview.removeAttribute('src');
            imagePreview.hidden = true;
        }
        if (docxBody) docxBody.hidden = true;
        if (spreadsheetBody) spreadsheetBody.hidden = true;
        if (stage) stage.hidden = true;
        if (error) error.hidden = true;
        if (loading) loading.hidden = true;
    };

    const closePreview = () => {
        if (dialog.open) dialog.close();
        resetContent();
    };

    const openPreview = async (file, requirementTitle) => {
        resetContent();
        if (title) title.textContent = `Preview: ${file.name}`;
        if (requirement) requirement.textContent = requirementTitle || 'New attachment';

        const kind = previewKind(file.name);
        if (kindLabel) kindLabel.textContent = file.name.split('.').pop()?.toUpperCase() || 'FILE';
        if (loading) loading.hidden = false;
        dialog.showModal();

        try {
            objectUrl = await renderPreviewBlob({
                kind,
                blob: file,
                docxBody,
                docxStyles,
                spreadsheetBody,
                nativePreview: kind === 'image' ? imagePreview : pdfPreview,
            });

            if (kind === 'docx' && docxBody) docxBody.hidden = false;
            if (kind === 'spreadsheet' && spreadsheetBody) spreadsheetBody.hidden = false;
            if (loading) loading.hidden = true;
            if (stage) stage.hidden = false;
        } catch (renderError) {
            if (loading) loading.hidden = true;
            if (errorMessage) {
                errorMessage.textContent = renderError instanceof Error
                    ? renderError.message
                    : 'The file could not be rendered in the browser.';
            }
            if (error) error.hidden = false;
        }
    };

    dialog.querySelector('[data-cc-preview-close]')?.addEventListener('click', closePreview);
    dialog.addEventListener('close', resetContent);
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) closePreview();
    });

    document.querySelectorAll('[data-cc-file]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0] || null;
            const output = document.getElementById(input.dataset.ccFile);
            const trigger = document.querySelector(`[data-cc-preview-trigger="${input.id}"]`);

            if (output) output.textContent = file ? `New file: ${file.name}` : '';
            if (output && file) {
                output.classList.remove('cc-selected-file--updated');
                void output.offsetWidth;
                output.classList.add('cc-selected-file--updated');
            } else {
                output?.classList.remove('cc-selected-file--updated');
            }
            if (trigger) trigger.hidden = !file;
        });
    });

    document.querySelectorAll('[data-cc-preview-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const input = document.getElementById(trigger.dataset.ccPreviewTrigger);
            const file = input?.files?.[0];
            if (file) openPreview(file, trigger.dataset.ccPreviewRequirement);
        });
    });
});
