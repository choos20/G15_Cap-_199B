const MAX_PREVIEW_BYTES = 10 * 1024 * 1024;
const PREVIEWABLE_TYPES = new Set(['pdf', 'doc', 'docx', 'xls', 'xlsx']);

const extensionOf = (file) => {
    const name = String(file?.name || '');
    const dot = name.lastIndexOf('.');
    return dot > -1 ? name.slice(dot + 1).toLowerCase() : '';
};

const displayName = (name) => {
    try { return decodeURIComponent(String(name || '')); } catch (_) { return String(name || ''); }
};

const formatBytes = (bytes) => {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 KB';
    return bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toFixed(2)} MB`;
};

const typeLabel = (file) => {
    const extension = extensionOf(file).toUpperCase();
    return extension || 'FILE';
};

const safeText = (value) => String(value ?? '');

const createModal = () => {
    const modal = document.createElement('div');
    modal.className = 'tpl-upload-preview-modal';
    modal.hidden = true;
    modal.innerHTML = `
        <div class="tpl-upload-preview-modal__backdrop" data-template-preview-close></div>
        <section class="tpl-upload-preview-modal__panel" role="dialog" aria-modal="true" aria-labelledby="tpl-upload-preview-title" aria-describedby="tpl-upload-preview-meta">
            <header class="tpl-upload-preview-modal__header">
                <div class="tpl-upload-preview-modal__heading">
                    <span class="tpl-upload-preview-modal__type" data-template-preview-type></span>
                    <div class="tpl-upload-preview-modal__title-wrap">
                        <h2 class="tpl-upload-preview-modal__title" id="tpl-upload-preview-title" data-template-preview-title></h2>
                        <p class="tpl-upload-preview-modal__meta" id="tpl-upload-preview-meta">Preview before upload · Not uploaded yet</p>
                    </div>
                </div>
                <button type="button" class="tpl-upload-preview-modal__close" data-template-preview-close aria-label="Close preview">×</button>
            </header>
            <div class="tpl-upload-preview-modal__body">
                <div class="tpl-upload-preview-loading" data-template-preview-loading role="status" aria-live="polite">
                    <div class="tpl-upload-preview-skeleton" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
                    <span>Preparing preview…</span>
                </div>
                <div class="tpl-upload-preview-stage" data-template-preview-stage hidden></div>
            </div>
            <footer class="tpl-upload-preview-modal__footer">
                <span class="tpl-upload-preview-modal__footer-note">Preview may differ slightly from the original layout.</span>
                <div class="tpl-upload-preview-modal__footer-actions">
                    <a href="#" class="tpl-upload-preview-download" data-template-preview-download hidden>Download file</a>
                    <button type="button" data-template-preview-close>Close</button>
                    <button type="button" class="tpl-upload-preview-upload" data-template-preview-upload hidden>Upload template</button>
                </div>
            </footer>
        </section>
    `;
    document.body.appendChild(modal);
    return modal;
};

(() => {
    const uploadInput = document.getElementById('tpl-file-input');
    const uploadForm = uploadInput?.closest('form');
    const localTrigger = document.getElementById('tpl-upload-preview');
    const previewTriggers = Array.from(document.querySelectorAll('[data-template-preview]'));
    if (!uploadInput && !previewTriggers.length) return;

    const modal = createModal();
    const stage = modal.querySelector('[data-template-preview-stage]');
    const loading = modal.querySelector('[data-template-preview-loading]');
    const title = modal.querySelector('[data-template-preview-title]');
    const type = modal.querySelector('[data-template-preview-type]');
    const download = modal.querySelector('[data-template-preview-download]');
    const uploadButton = modal.querySelector('[data-template-preview-upload]');
    let objectUrl = null;
    let remoteRequest = null;
    let lastFocused = null;
    let currentFile = null;

    const revokeObjectUrl = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    };

    const close = (restoreFocus = true) => {
        if (modal.hidden) return;
        remoteRequest?.abort();
        remoteRequest = null;
        revokeObjectUrl();
        modal.hidden = true;
        document.body.style.overflow = '';
        const target = lastFocused;
        lastFocused = null;
        if (restoreFocus && target?.isConnected) target.focus({preventScroll: true});
    };

    const setLoading = (isLoading) => {
        loading.hidden = !isLoading;
        stage.hidden = isLoading;
    };

    const clearStage = () => stage.replaceChildren();

    const showFallback = (message = "Preview isn't available for this file type. You can still upload it.") => {
        clearStage();
        const box = document.createElement('div');
        box.className = 'tpl-upload-preview-error';
        const heading = document.createElement('strong');
        heading.textContent = message;
        const info = document.createElement('span');
        info.textContent = currentFile ? `${typeLabel(currentFile)} · ${formatBytes(currentFile.size)}` : '';
        box.append(heading, info);
        stage.appendChild(box);
        setLoading(false);
    };

    const showPdf = (file) => {
        revokeObjectUrl();
        objectUrl = URL.createObjectURL(file);
        const frame = document.createElement('iframe');
        frame.className = 'tpl-upload-preview-pdf';
        frame.title = displayName(file.name);
        frame.setAttribute('sandbox', 'allow-same-origin');
        frame.src = objectUrl;
        clearStage();
        stage.appendChild(frame);
        setLoading(false);
    };

    const showDocx = async (file) => {
        const [{default: mammothModule}, {default: purifyModule}] = await Promise.all([
            import('mammoth'),
            import('dompurify'),
        ]);
        const mammoth = mammothModule || (await import('mammoth'));
        const DOMPurify = purifyModule || (await import('dompurify'));
        const result = await mammoth.convertToHtml({arrayBuffer: await file.arrayBuffer()});
        const body = document.createElement('article');
        body.className = 'tpl-upload-preview-docx';
        body.innerHTML = DOMPurify.sanitize(result.value, {USE_PROFILES: {html: true}});
        clearStage();
        stage.appendChild(body);
        setLoading(false);
    };

    const showSpreadsheet = async (file) => {
        const XLSX = await import('xlsx');
        const workbook = XLSX.read(await file.arrayBuffer(), {type: 'array', cellDates: true, cellNF: false, cellStyles: false});
        if (!workbook.SheetNames.length) throw new Error('This workbook does not contain any sheets.');

        const tabs = document.createElement('div');
        tabs.className = 'tpl-upload-preview-sheet-tabs';
        tabs.setAttribute('role', 'tablist');
        tabs.setAttribute('aria-label', 'Workbook sheets');
        const renderArea = document.createElement('div');
        renderArea.className = 'tpl-upload-preview-sheet-wrap';
        const renderSheet = (sheetName, activeTab) => {
            tabs.querySelectorAll('[role="tab"]').forEach((tab) => tab.setAttribute('aria-selected', String(tab === activeTab)));
            renderArea.replaceChildren();
            const rows = XLSX.utils.sheet_to_json(workbook.Sheets[sheetName], {header: 1, raw: false, defval: ''});
            const limitedRows = rows.slice(0, 50).map((row) => row.slice(0, 15));
            const table = document.createElement('table');
            table.className = 'tpl-upload-preview-table';
            const columnCount = Math.min(15, Math.max(0, ...limitedRows.map((row) => row.length)));
            limitedRows.forEach((row, rowIndex) => {
                const tableRow = document.createElement('tr');
                for (let index = 0; index < columnCount; index += 1) {
                    const cell = document.createElement(rowIndex === 0 ? 'th' : 'td');
                    cell.textContent = safeText(row[index]);
                    if (rowIndex === 0) cell.scope = 'col';
                    tableRow.appendChild(cell);
                }
                table.appendChild(tableRow);
            });
            const note = document.createElement('p');
            note.className = 'tpl-upload-preview-note';
            note.textContent = rows.length > 50 || rows.some((row) => row.length > 15)
                ? 'Showing first 50 rows and 15 columns.'
                : `${rows.length} row${rows.length === 1 ? '' : 's'} displayed.`;
            renderArea.append(table, note);
        };

        workbook.SheetNames.forEach((sheetName, index) => {
            const tab = document.createElement('button');
            tab.type = 'button';
            tab.className = 'tpl-upload-preview-sheet-tab';
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-selected', String(index === 0));
            tab.textContent = sheetName;
            tab.addEventListener('click', () => renderSheet(sheetName, tab));
            tabs.appendChild(tab);
        });
        clearStage();
        stage.append(tabs, renderArea);
        renderSheet(workbook.SheetNames[0], tabs.firstElementChild);
        setLoading(false);
    };

    const render = async (file) => {
        currentFile = file;
        setLoading(true);
        clearStage();
        if (!file || file.size > MAX_PREVIEW_BYTES) {
            showFallback();
            return;
        }

        const extension = extensionOf(file);
        try {
            if (extension === 'pdf') showPdf(file);
            else if (extension === 'docx') await showDocx(file);
            else if (extension === 'xls' || extension === 'xlsx') await showSpreadsheet(file);
            else showFallback();
        } catch (error) {
            console.warn('Template preview failed:', error);
            showFallback();
        }
    };

    const open = (file, trigger, remoteUrl = '', downloadUrl = '') => {
        if (!file && !remoteUrl) return;
        close(false);
        lastFocused = trigger instanceof HTMLElement ? trigger : document.activeElement;
        currentFile = file;
        const shownName = displayName(file?.name || trigger?.dataset.previewName || 'Template');
        title.textContent = shownName;
        type.textContent = typeLabel(file || {name: shownName});
        uploadButton.hidden = !file;
        download.hidden = !downloadUrl;
        if (downloadUrl) {
            download.href = downloadUrl;
            download.setAttribute('download', shownName);
        } else download.removeAttribute('href');
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        setLoading(true);
        if (file) void render(file);
        else {
            const controller = new AbortController();
            remoteRequest = controller;
            fetch(remoteUrl, {credentials: 'same-origin', signal: controller.signal, headers: {Accept: 'application/octet-stream'}})
                .then((response) => { if (!response.ok) throw new Error('The file could not be loaded.'); return response.blob(); })
                .then((blob) => render(new File([blob], shownName, {type: blob.type})))
                .catch((error) => { if (error.name !== 'AbortError') showFallback(); })
                .finally(() => { if (remoteRequest === controller) remoteRequest = null; });
        }
        modal.querySelector('.tpl-upload-preview-modal__close')?.focus();
    };

    modal.querySelectorAll('[data-template-preview-close]').forEach((element) => element.addEventListener('click', () => close()));
    uploadButton.addEventListener('click', () => {
        close(false);
        uploadForm?.requestSubmit(document.getElementById('tpl-upload-btn'));
    });
    modal.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') { event.preventDefault(); close(); return; }
        if (event.key !== 'Tab') return;
        const focusable = Array.from(modal.querySelectorAll('button:not(:disabled), a[href], iframe')).filter((element) => !element.hidden);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    });

    document.addEventListener('click', (event) => {
        const local = event.target.closest?.('[data-template-upload-preview]');
        if (local) {
            event.preventDefault();
            const file = uploadInput?.files?.[0];
            if (file) open(file, local);
            return;
        }
        const remote = event.target.closest?.('[data-template-preview]');
        if (remote) {
            event.preventDefault();
            open(null, remote, remote.dataset.previewUrl || remote.href, remote.dataset.downloadUrl || '');
        }
    }, {capture: true});

    window.ProjectLinkTemplatePreview = {
        clearUpload: () => {
            if (!modal.hidden && currentFile === uploadInput?.files?.[0]) close();
            currentFile = null;
            revokeObjectUrl();
        },
    };
})();
