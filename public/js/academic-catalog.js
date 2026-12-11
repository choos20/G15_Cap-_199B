document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-academic-catalog]');
    if (!root) return;

    const data = JSON.parse(root.querySelector('[data-catalog-data]').textContent);
    const find = selector => root.querySelector(selector);
    const form = find('[data-catalog-form]');
    const field = name => form.elements.namedItem(name);
    const tabs = Array.from(root.querySelectorAll('[data-catalog-tab]'));
    const viewButtons = Array.from(root.querySelectorAll('[data-catalog-view]'));
    const search = find('[data-catalog-search]');
    const sort = find('[data-catalog-sort]');
    const toolbar = find('.ac-toolbar');
    const sortFilter = sort.closest('.ac-filter');
    const viewToggle = find('.ac-view-toggle');
    const departmentFilter = find('[data-catalog-department]');
    const departmentFilterWrap = find('[data-catalog-department-filter]');
    const state = { kind: 'departments', view: data.initialView === 'archived' ? 'archived' : 'active', page: 1, editing: null };
    const pageSize = 10;
    const normalize = value => String(value ?? '').trim().toLocaleLowerCase();
    const isOn = value => value === true || value === 1 || value === '1';
    const isAvailable = entry => isOn(entry.is_active) && (state.kind === 'departments' || isOn(entry.department_active));
    const isProgram = () => state.kind === 'programs';

    function updateSelection() {
        root.querySelectorAll('[data-catalog-row]').forEach(row => {
            const selected = row.dataset.kind === state.kind && row.dataset.id === String(state.editing?.id);
            row.classList.toggle('is-selected', selected);
            row.querySelector('[data-catalog-edit]').setAttribute('aria-pressed', String(selected));
        });
    }

    function updateViewCounts() {
        const entries = data[state.kind];
        const currentCount = entries.filter(isAvailable).length;
        const archivedCount = entries.length - currentCount;
        find('[data-catalog-view-count="active"]').textContent = String(currentCount);
        find('[data-catalog-view-count="archived"]').textContent = String(archivedCount);
    }

    function renderRows() {
        const panel = find(`[data-catalog-panel="${state.kind}"]`);
        const query = normalize(search.value);
        const viewingCurrent = state.view === 'active';
        const entries = data[state.kind].filter(entry => {
            const text = [entry.code, entry.name, entry.department, entry.department_name].map(normalize).join(' ');
            const matchesDepartment = !isProgram() || !departmentFilter.value
                || normalize(entry.department) === normalize(departmentFilter.value);
            return text.includes(query) && matchesDepartment && isAvailable(entry) === viewingCurrent;
        }).sort((a, b) => {
            if (sort.value === 'newest') return (Date.parse(b.created_at) || 0) - (Date.parse(a.created_at) || 0) || b.id - a.id;
            const key = sort.value === 'name' ? 'name' : 'code';
            return a[key].localeCompare(b[key], undefined, { numeric: true, sensitivity: 'base' }) || a.id - b.id;
        });
        const pageCount = Math.max(1, Math.ceil(entries.length / pageSize));
        state.page = Math.min(state.page, pageCount);
        const start = (state.page - 1) * pageSize;
        const visible = new Set(entries.slice(start, start + pageSize).map(entry => String(entry.id)));
        const rows = new Map(Array.from(panel.querySelectorAll('[data-catalog-row]')).map(row => [row.dataset.id, row]));
        rows.forEach(row => { row.hidden = !visible.has(row.dataset.id); });
        const tbody = panel.querySelector('tbody');
        entries.forEach(entry => tbody.append(rows.get(String(entry.id))));

        const empty = panel.querySelector('[data-catalog-empty]');
        empty.hidden = entries.length > 0;
        const hasEntries = data[state.kind].length > 0;
        const archived = state.view === 'archived';
        empty.querySelector('[data-catalog-empty-title]').textContent = hasEntries
            ? (archived ? 'No archived entries' : 'No current entries')
            : (isProgram() ? 'No programs yet' : 'No colleges or departments yet');
        empty.querySelector('[data-catalog-empty-note]').textContent = hasEntries
            ? (archived ? 'Archived records will appear here and can be reactivated from Edit.' : 'Choose Archived to review entries that are no longer available.')
            : (isProgram() ? 'Add an official program and link it to its college or department.' : 'Add a college or department to start building your program list.');
        empty.querySelector('[data-catalog-clear]').hidden = !query;

        const noun = isProgram() ? 'programs' : 'colleges / departments';
        const shownTo = Math.min(start + pageSize, entries.length);
        find('[data-catalog-range]').textContent = `Showing ${entries.length ? start + 1 : 0} to ${shownTo} of ${entries.length} ${archived ? 'archived ' : ''}${noun}`;
        find('[data-catalog-page]').textContent = String(state.page);
        find('[data-catalog-page]').setAttribute('aria-label', `Page ${state.page} of ${pageCount}`);
        find('[data-catalog-prev]').disabled = state.page <= 1;
        find('[data-catalog-next]').disabled = state.page >= pageCount;
        viewButtons.forEach(link => {
            const selected = link.dataset.catalogView === state.view;
            if (selected) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
            link.href = data.viewUrls[link.dataset.catalogView].replace('__TAB__', state.kind);
        });
        updateViewCounts();
        updateSelection();
    }

    function updateAvailabilityNote() {
        const department = data.departments.find(entry => String(entry.id) === field('department_id').value);
        const collegeInactive = isProgram() && department && !isOn(department.is_active);
        find('[data-catalog-availability-note]').textContent = collegeInactive
            ? 'This college or department is inactive. Its programs cannot be assigned to new participants until it is active again.'
            : field('is_active').value === '0'
                ? 'Archived entries stay on existing participant records. They are unavailable for new assignments.'
                : 'Current entries can be selected when assigning participant details. Archived entries stay on existing records.';
        if (isProgram() && !state.editing) {
            find('[data-catalog-department-help]').textContent = department?.name
                || (data.departments.some(entry => isOn(entry.is_active)) ? 'Choose the college or department offering this program.' : 'Add an active college or department before adding a program.');
        }
    }

    function updateReassignmentConfirmation() {
        const entry = state.editing;
        const destination = data.departments.find(item => String(item.id) === field('department_id').value);
        const moving = isProgram() && entry && destination && String(entry.department_id) !== String(destination.id) && data.canReassignPrograms;
        field('confirm_reassignment').value = moving ? '1' : '0';
        field('original_department_id').value = entry?.department_id ?? '';
        field('affected_participants').value = entry?.affected_participants ?? 0;
        ['confirm', 'confirmTitle', 'confirmBody', 'confirmNote', 'confirmOk', 'confirmCancel', 'confirmTone', 'confirmVariant'].forEach(key => delete form.dataset[key]);
        if (!moving) return;
        const previous = data.departments.find(item => String(item.id) === String(entry.department_id));
        const count = Number(entry.affected_participants || 0);
        form.dataset.confirm = '';
        form.dataset.confirmVariant = 'program-reassignment';
        form.dataset.confirmTitle = `Move ${entry.code} to ${destination.code}?`;
        const participantMessage = count === 0
            ? 'No participant records need updating.'
            : `${count} matching participant ${count === 1 ? 'record will be updated' : 'records will be updated'} to use ${destination.code}.`;
        form.dataset.confirmBody = `Change this program's college from ${previous?.code || entry.department} to ${destination.code}. ${participantMessage}`;
        form.dataset.confirmNote = 'The program code and history stay unchanged. This reassignment will be recorded in the audit trail.';
        form.dataset.confirmOk = 'Move program';
        form.dataset.confirmCancel = 'Cancel';
        form.dataset.confirmTone = 'warning';
    }

    function setEditor(entry = null, { focus = false, recovered = null } = {}) {
        state.editing = entry;
        const program = isProgram();
        const editing = Boolean(entry);
        const noun = program ? 'program' : 'college / department';
        form.action = editing ? data.updateUrls[state.kind][entry.id] : data.storeUrls[state.kind];
        field('_method').disabled = !editing;
        field('_catalog_kind').value = state.kind;
        field('_catalog_id').value = entry?.id ?? '';
        field('code').value = entry?.code ?? recovered?.code ?? '';
        field('code').readOnly = editing;
        field('code').placeholder = program ? 'e.g. BSIT' : 'e.g. COECS';
        field('name').value = recovered?.name ?? entry?.name ?? '';
        field('name').placeholder = program ? 'e.g. Bachelor of Science in Information Technology' : 'e.g. College of Engineering and Computer Studies';
        field('is_active').value = recovered?.is_active ?? (entry ? (isOn(entry.is_active) ? '1' : '0') : '1');
        const department = field('department_id');
        Array.from(department.options).forEach(option => {
            const entryDepartment = data.departments.find(item => String(item.id) === String(entry?.department_id));
            option.disabled = Boolean(option.value) && !isOn(option.dataset.active) && (!editing || option.value !== String(entryDepartment?.id));
        });
        department.value = String(recovered?.department_id ?? entry?.department_id ?? '');
        department.disabled = !program || (editing && !data.canReassignPrograms);
        department.required = program && (!editing || data.canReassignPrograms);
        find('[data-catalog-department-field]').hidden = !program;
        find('[data-catalog-department-help]').textContent = editing
            ? (data.canReassignPrograms ? 'CELP Head may correct the college assignment. Moving a program requires confirmation of affected participant records.' : 'Only CELP Head can change the college assignment.')
            : 'Choose the college or department offering this program.';
        find('[data-catalog-editor-mode]').textContent = editing ? `EDITING ${entry.code}` : 'NEW ENTRY';
        find('[data-catalog-editor-title]').textContent = `${editing ? 'Edit' : 'Add'} ${noun}`;
        find('[data-catalog-editor-description]').textContent = editing ? 'Update the full name or availability, then save your changes.' : 'Add the short code and the full official name.';
        find('[data-catalog-code-label]').textContent = program ? 'Program code' : 'College code';
        find('[data-catalog-name-label]').textContent = program ? 'Program name' : 'College name';
        find('[data-catalog-code-lock]').hidden = !editing;
        find('[data-catalog-code-help]').textContent = editing ? 'The code is fixed to keep existing participant records consistent.' : `Use a short, recognizable code, such as ${program ? 'BSIT' : 'COECS'}.`;
        find('[data-catalog-cancel]').textContent = editing ? 'Cancel' : 'Clear form';
        find('[data-catalog-save]').textContent = editing ? 'Save changes' : `Add ${noun}`;
        find('[data-catalog-save]').disabled = program && !editing && !data.departments.some(item => isOn(item.is_active));
        form.querySelectorAll('.ac-field-error').forEach(error => {
            error.hidden = !recovered;
            if (recovered) error.closest('.ac-field').querySelector('input, select, textarea')?.setAttribute('aria-invalid', 'true');
        });
        form.querySelectorAll('[aria-invalid]').forEach(input => {
            if (!recovered) input.removeAttribute('aria-invalid');
        });
        updateAvailabilityNote();
        updateReassignmentConfirmation();
        updateSelection();
        if (focus) {
            const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
            find('#ac-editor').scrollIntoView({ behavior: reducedMotion ? 'instant' : 'smooth', block: 'nearest' });
            field(editing ? 'name' : 'code').focus({ preventScroll: true });
        }
    }

    function setTab(kind, { focus = false } = {}) {
        state.kind = kind === 'programs' ? 'programs' : 'departments';
        state.page = 1;
        state.view = data.initialView === 'archived' ? 'archived' : 'active';
        search.value = '';
        departmentFilter.value = '';
        departmentFilterWrap.hidden = !isProgram();
        toolbar.classList.toggle('is-departments-view', !isProgram());
        if (isProgram()) toolbar.insertBefore(viewToggle, sortFilter);
        else toolbar.insertBefore(sortFilter, viewToggle);
        tabs.forEach(tab => {
            const selected = tab.dataset.catalogTab === state.kind;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            if (selected && focus) tab.focus();
        });
        root.querySelectorAll('[data-catalog-panel]').forEach(panel => { panel.hidden = panel.dataset.catalogPanel !== state.kind; });
        find('[data-catalog-add-label]').textContent = isProgram() ? 'Add program' : 'Add college / department';
        setEditor();
        renderRows();
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => setTab(tab.dataset.catalogTab));
        tab.addEventListener('keydown', event => {
            const offset = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
            if (!offset && !['Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + offset + tabs.length) % tabs.length;
            setTab(tabs[next].dataset.catalogTab, { focus: true });
        });
    });
    root.querySelectorAll('[data-catalog-edit]').forEach(button => button.addEventListener('click', () => {
        const entry = data[button.dataset.kind].find(item => String(item.id) === button.dataset.id);
        if (entry) {
            setTab(button.dataset.kind);
            setEditor(entry, { focus: true });
        }
    }));
    find('[data-catalog-add]').addEventListener('click', () => setEditor(null, { focus: true }));
    find('[data-catalog-cancel]').addEventListener('click', () => setEditor(null, { focus: true }));
    search.addEventListener('input', () => { state.page = 1; renderRows(); });
    sort.addEventListener('change', () => { state.page = 1; renderRows(); });
    departmentFilter.addEventListener('change', () => { state.page = 1; renderRows(); });
    root.querySelectorAll('[data-catalog-clear]').forEach(button => button.addEventListener('click', () => { search.value = ''; state.page = 1; renderRows(); search.focus(); }));
    find('[data-catalog-prev]').addEventListener('click', () => { state.page -= 1; renderRows(); });
    find('[data-catalog-next]').addEventListener('click', () => { state.page += 1; renderRows(); });
    field('is_active').addEventListener('change', updateAvailabilityNote);
    field('department_id').addEventListener('change', updateAvailabilityNote);
    field('department_id').addEventListener('change', updateReassignmentConfirmation);
    field('code').addEventListener('blur', () => { field('code').value = field('code').value.trim().toLocaleUpperCase(); });
    form.addEventListener('submit', () => {
        if (!window.ProjectLinkConfirm?.isConfirmed(form)) return;
        find('[data-catalog-save]').disabled = true;
        find('[data-catalog-save]').textContent = 'Saving...';
    });

    const logoDialog = find('[data-catalog-logo-dialog]');
    if (logoDialog) {
        const canvas = find('[data-catalog-logo-canvas]');
        const context = canvas.getContext('2d');
        const emptyPreview = find('[data-catalog-logo-empty]');
        const logoTitle = find('[data-catalog-logo-title]');
        const logoFeedback = find('[data-catalog-logo-feedback]');
        const zoomInput = find('[data-catalog-logo-zoom]');
        const zoomValue = find('[data-catalog-zoom-value]');
        const fileInput = find('[data-catalog-logo-file]');
        const uploadForm = find('[data-catalog-logo-upload]');
        const removeForm = find('[data-catalog-logo-remove]');
        const removeButton = find('[data-catalog-logo-remove-button]');
        const saveButton = find('[data-catalog-logo-save]');
        const activePointer = { id: null, x: 0, y: 0 };
        let activeEntry = null;
        let savedImage = null;
        let cropImage = null;
        let cropZoom = 1;
        let offsetX = 0;
        let offsetY = 0;
        let objectUrl = null;
        let preparedSubmit = false;
        let returnFocus = null;

        function clampOffset(image, zoom, x, y) {
            const scale = Math.max(canvas.width / image.naturalWidth, canvas.height / image.naturalHeight) * zoom;
            const maxX = Math.max(0, (image.naturalWidth * scale - canvas.width) / 2);
            const maxY = Math.max(0, (image.naturalHeight * scale - canvas.height) / 2);
            return { x: Math.max(-maxX, Math.min(maxX, x)), y: Math.max(-maxY, Math.min(maxY, y)) };
        }

        function drawCrop(image) {
            context.clearRect(0, 0, canvas.width, canvas.height);
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            if (!image) {
                canvas.hidden = true;
                emptyPreview.hidden = false;
                return;
            }
            canvas.hidden = false;
            emptyPreview.hidden = true;
            const scale = Math.max(canvas.width / image.naturalWidth, canvas.height / image.naturalHeight) * cropZoom;
            const width = image.naturalWidth * scale;
            const height = image.naturalHeight * scale;
            const offset = clampOffset(image, cropZoom, offsetX, offsetY);
            offsetX = offset.x;
            offsetY = offset.y;
            context.drawImage(image, (canvas.width - width) / 2 + offsetX, (canvas.height - height) / 2 + offsetY, width, height);
        }

        function setZoom(value) {
            const nextZoom = Math.max(1, Math.min(3, Number(value) || 1));
            if (cropImage) {
                const ratio = nextZoom / cropZoom;
                offsetX *= ratio;
                offsetY *= ratio;
            }
            cropZoom = nextZoom;
            zoomInput.value = cropZoom.toFixed(2);
            zoomValue.value = `${Math.round(cropZoom * 100)}%`;
            zoomValue.textContent = `${Math.round(cropZoom * 100)}%`;
            drawCrop(cropImage || savedImage);
        }

        function loadSavedPreview(entry) {
            savedImage = null;
            if (!entry.logo_url) {
                drawCrop(null);
                return;
            }
            const image = new Image();
            image.onload = () => {
                savedImage = image;
                if (!cropImage) drawCrop(savedImage);
            };
            image.onerror = () => drawCrop(null);
            image.src = entry.logo_url;
        }

        root.querySelectorAll('[data-catalog-logo-open]').forEach(button => button.addEventListener('click', () => {
            activeEntry = data.departments.find(entry => String(entry.id) === button.dataset.id);
            if (!activeEntry) return;
            returnFocus = button;
            logoTitle.textContent = `${activeEntry.code} - ${activeEntry.name}`;
            uploadForm.action = data.logoUpdateUrls[activeEntry.id];
            removeForm.action = data.logoRemoveUrls[activeEntry.id];
            removeButton.hidden = !activeEntry.logo_url;
            fileInput.value = '';
            cropImage = null;
            saveButton.disabled = true;
            saveButton.textContent = 'Save cropped logo';
            zoomInput.value = '1';
            setZoom(1);
            logoFeedback.textContent = activeEntry.logo_url ? 'Current logo preview. Choose an image to replace it.' : 'No logo is set. Choose an image to add one.';
            loadSavedPreview(activeEntry);
            logoDialog.showModal();
        }));

        root.querySelectorAll('[data-catalog-logo-close]').forEach(button => button.addEventListener('click', () => logoDialog.close()));
        logoDialog.addEventListener('close', () => returnFocus?.focus());

        fileInput.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                fileInput.value = '';
                cropImage = null;
                saveButton.disabled = true;
                drawCrop(savedImage);
                logoFeedback.textContent = 'Choose a PNG, JPG or WebP image that is 2 MB or smaller.';
                return;
            }
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            const image = new Image();
            image.onload = () => {
                if (image.naturalWidth < 256 || image.naturalHeight < 256) {
                    fileInput.value = '';
                    saveButton.disabled = true;
                    logoFeedback.textContent = 'Choose an image at least 256 pixels wide and tall for a clear logo.';
                    return;
                }
                cropImage = image;
                cropZoom = 1;
                offsetX = 0;
                offsetY = 0;
                setZoom(1);
                saveButton.disabled = false;
                logoFeedback.textContent = 'Drag the image to position it. Adjust Zoom, then save the preview.';
            };
            image.onerror = () => {
                cropImage = null;
                fileInput.value = '';
                saveButton.disabled = true;
                drawCrop(savedImage);
                logoFeedback.textContent = 'This image could not be opened. Try another PNG, JPG or WebP file.';
            };
            image.src = objectUrl;
        });

        zoomInput.addEventListener('input', () => setZoom(zoomInput.value));
        find('[data-catalog-logo-center]').addEventListener('click', () => {
            offsetX = 0;
            offsetY = 0;
            drawCrop(cropImage || savedImage);
        });
        canvas.addEventListener('pointerdown', event => {
            if (!cropImage) return;
            activePointer.id = event.pointerId;
            activePointer.x = event.clientX;
            activePointer.y = event.clientY;
            canvas.setPointerCapture(event.pointerId);
            canvas.classList.add('is-dragging');
        });
        canvas.addEventListener('pointermove', event => {
            if (activePointer.id !== event.pointerId || !cropImage) return;
            const rect = canvas.getBoundingClientRect();
            offsetX += (event.clientX - activePointer.x) * (canvas.width / rect.width);
            offsetY += (event.clientY - activePointer.y) * (canvas.height / rect.height);
            activePointer.x = event.clientX;
            activePointer.y = event.clientY;
            drawCrop(cropImage);
        });
        const endDrag = event => {
            if (activePointer.id !== event.pointerId) return;
            activePointer.id = null;
            canvas.classList.remove('is-dragging');
        };
        canvas.addEventListener('pointerup', endDrag);
        canvas.addEventListener('pointercancel', endDrag);
        canvas.addEventListener('keydown', event => {
            if (!cropImage || !['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            const distance = event.shiftKey ? 24 : 8;
            if (event.key === 'ArrowLeft') offsetX += distance;
            if (event.key === 'ArrowRight') offsetX -= distance;
            if (event.key === 'ArrowUp') offsetY += distance;
            if (event.key === 'ArrowDown') offsetY -= distance;
            drawCrop(cropImage);
        });

        uploadForm.addEventListener('submit', event => {
            if (preparedSubmit) {
                preparedSubmit = false;
                return;
            }
            event.preventDefault();
            if (!cropImage || !fileInput.files?.length) return;
            saveButton.disabled = true;
            saveButton.textContent = 'Preparing image...';
            canvas.toBlob(blob => {
                if (!blob) {
                    saveButton.disabled = false;
                    saveButton.textContent = 'Save cropped logo';
                    logoFeedback.textContent = 'The cropped preview could not be prepared. Please try again.';
                    return;
                }
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], `${activeEntry.code.toLowerCase()}-logo.png`, { type: 'image/png' }));
                fileInput.files = transfer.files;
                preparedSubmit = true;
                saveButton.textContent = 'Saving logo...';
                uploadForm.requestSubmit(saveButton);
            }, 'image/png');
        });

        logoDialog.addEventListener('close', () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            cropImage = null;
        });
    }

    setTab(data.oldInput?.kind ?? data.initialTab);
    if (data.oldInput) {
        const entry = data[state.kind].find(item => String(item.id) === data.oldInput.id);
        setEditor(entry ?? null, { recovered: data.oldInput });
    }
});
