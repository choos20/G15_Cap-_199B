import { previewBlob } from './document-preview-response';
import { renderPreviewBlob } from './document-preview-renderer';

const viewer = document.querySelector('[data-document-viewer]');

if (viewer) {
    const kind = viewer.dataset.previewKind;
    const contentUrl = viewer.dataset.contentUrl;
    const loading = viewer.querySelector('[data-preview-loading]');
    const stage = viewer.querySelector('[data-preview-stage]');
    const error = viewer.querySelector('[data-preview-error]');
    const errorMessage = viewer.querySelector('[data-preview-error-message]');
    const zoomTarget = viewer.querySelector('[data-preview-zoom-target]');
    const zoomValue = viewer.querySelector('[data-preview-zoom-value]');
    const zoomIn = viewer.querySelector('[data-preview-zoom-in]');
    const zoomOut = viewer.querySelector('[data-preview-zoom-out]');
    const zoomReset = viewer.querySelector('[data-preview-zoom-reset]');
    const docxBody = viewer.querySelector('[data-docx-body]');
    const docxStyles = viewer.querySelector('[data-docx-styles]');
    const spreadsheetBody = viewer.querySelector('[data-spreadsheet-body]');
    const nativePreview = viewer.querySelector('[data-native-preview]');

    let zoom = 1;
    let objectUrl = null;
    let ready = false;

    const setLoading = (isLoading) => {
        if (loading) loading.hidden = !isLoading;
    };

    const setError = (message) => {
        ready = false;
        viewer.setAttribute('aria-busy', 'false');
        updateZoom();
        setLoading(false);
        if (stage) stage.hidden = true;
        if (errorMessage) errorMessage.textContent = message;
        if (error) error.hidden = false;
    };

    const setReady = () => {
        ready = true;
        viewer.setAttribute('aria-busy', 'false');
        updateZoom();
        setLoading(false);
        if (error) error.hidden = true;
        if (stage) stage.hidden = false;
    };

    const updateZoom = () => {
        if (zoomTarget) {
            zoomTarget.style.setProperty('--preview-zoom', String(zoom));
            zoomTarget.style.zoom = String(zoom);
        }
        if (zoomValue) zoomValue.textContent = `${Math.round(zoom * 100)}%`;
        if (zoomIn) zoomIn.disabled = !ready || zoom >= 2;
        if (zoomOut) zoomOut.disabled = !ready || zoom <= 0.65;
        if (zoomReset) zoomReset.disabled = !ready || zoom === 1;
    };

    const changeZoom = (amount) => {
        if (!ready) return;
        zoom = Math.max(0.65, Math.min(2, Number((zoom + amount).toFixed(2))));
        updateZoom();
    };

    zoomIn?.addEventListener('click', () => changeZoom(0.1));
    zoomOut?.addEventListener('click', () => changeZoom(-0.1));
    zoomReset?.addEventListener('click', () => {
        if (!ready) return;
        zoom = 1;
        updateZoom();
    });

    document.addEventListener('keydown', (event) => {
        if (!ready || !viewer.contains(document.activeElement)) return;
        if (event.key === '+' || event.key === '=') changeZoom(0.1);
        if (event.key === '-') changeZoom(-0.1);
        if (event.key === '0') {
            zoom = 1;
            updateZoom();
        }
    });

    const fetchPreview = async () => {
        if (!contentUrl) throw new Error('The preview URL is unavailable.');

        const response = await fetch(contentUrl, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        return previewBlob(response);
    };

    const renderDocument = async () => {
        if (kind === 'unsupported') {
            setError('This file type cannot be rendered in the browser. Use Download to open it.');
            return;
        }

        try {
            const blob = await fetchPreview();

            objectUrl = await renderPreviewBlob({ kind, blob, docxBody, docxStyles, spreadsheetBody, nativePreview });

            setReady();
        } catch (renderError) {
            console.error('Document preview failed:', renderError);
            const message = renderError instanceof Error
                ? renderError.message
                : 'The document could not be rendered.';
            setError(/corrupted zip|central directory/i.test(message)
                ? 'The browser could not render this document. Download the original, or ask an administrator to check it.'
                : message);
        }
    };

    updateZoom();
    renderDocument();

    window.addEventListener('beforeunload', () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
    });
}
