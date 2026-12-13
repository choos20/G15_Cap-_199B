@extends('layouts.admin')

@section('title', 'Submit proposal')
@section('subtitle', 'Submit a proposal to CELP')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/csa-compliance.css')">
    <style>
        .upload-page {
            min-height:calc(100vh - 100px);
            background:#f7f7f1;
            padding:4px 0 28px;
        }
        .upload-card {
            width:100%;
            max-width:680px;
            margin:0 auto;
            box-sizing:border-box;
            background:#ffffff;
            border:1px solid #e2e8f0;
            border-radius:var(--page-card-radius, 15px);
            box-shadow:none;
            padding:28px;
        }
        .upload-card h3 {
            margin:0 0 8px;
            font-size:1.9rem;
            font-family:Georgia,'Times New Roman',serif;
            letter-spacing:-0.02em;
            color:#0f172a;
        }
        .proposal-content { width:100%; max-width:none; margin-inline:auto; }
        .upload-card > form { width:100%; max-width:none; margin:0; }
        .upload-card .intro {
            margin:0 0 24px;
            color:#475569;
            font-size:1rem;
            line-height:1.75;
            max-width:700px;
        }
        .upload-field {
            margin-bottom:22px;
        }
        .upload-field label {
            display:block;
            margin-bottom:10px;
            font-weight:700;
            color:#0f172a;
        }
        .text-input,
        .textarea-field {
            width:100%;
            padding:16px 18px;
            border-radius:6px;
            border:1px solid #d1d5db;
            background:#fffefb;
            color:#0f172a;
            font-size:1rem;
            transition:all 180ms ease;
        }
        .text-input:focus,
        .textarea-field:focus,
        .dropzone:focus {
            border-color:#4a8060;
            outline:none;
            box-shadow:0 0 0 3px rgba(7,83,60,0.1);
        }
        .textarea-field {
            min-height:150px;
            resize:vertical;
        }
        .field-helper {
            margin-top:8px;
            color:#52665d;
            font-size:0.9rem;
        }
        .dropzone {
            position:relative;
            min-height:180px;
            border:2px dashed #cbd5e1;
            border-radius:22px;
            background:#f8fbff;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:28px;
            text-align:center;
            transition:all 180ms ease;
            cursor:pointer;
        }
        .dropzone.active,
        .dropzone:hover {
            border-color:#20b978;
            background:#ecfdf5;
        }
        .dropzone-inner {
            display:flex;
            flex-direction:column;
            align-items:center;
            gap:16px;
            max-width:540px;
        }
        .dropzone-icon {
            width:56px;
            height:56px;
            border-radius:18px;
            background:#e5f8ed;
            color:#087c5b;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.45rem;
            box-shadow:0 10px 30px rgba(59,130,246,0.12);
        }
        .dropzone strong {
            display:block;
            font-size:1rem;
            color:#0f172a;
            margin-bottom:6px;
        }
        .dropzone-text {
            margin:0;
            color:#475569;
            font-size:0.96rem;
            line-height:1.7;
        }
        .hidden-input { display:none; }
        .file-note {
            font-size:0.9rem;
            color:#475569;
            margin-top:16px;
            line-height:1.6;
        }
        .attachment-list {
            margin-top:20px;
            display:grid;
            gap:14px;
        }
        .attachment-item {
            display:grid;
            grid-template-columns:auto 1fr auto;
            gap:14px;
            align-items:center;
            padding:16px 18px;
            border-radius:20px;
            background:#ffffff;
            border:1px solid #e5e7eb;
            box-shadow:0 12px 28px rgba(15, 23, 42, 0.06);
        }
        .attachment-icon {
            width:50px;
            height:50px;
            border-radius:16px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.3rem;
            color:#1e3a8a;
            flex-shrink:0;
            background:#eff6ff;
        }
        .attachment-info strong {
            display:block;
            font-size:1rem;
            color:#0f172a;
            overflow:hidden;
            text-overflow:ellipsis;
            white-space:nowrap;
        }
        .attachment-info span {
            display:block;
            color:#52665d;
            margin-top:4px;
            font-size:0.92rem;
        }
        .attachment-remove {
            border:1px solid #cbd5e1;
            background:#ffffff;
            color:#0f172a;
            border-radius:14px;
            padding:10px 16px;
            cursor:pointer;
            font-weight:600;
            transition:all 150ms ease;
        }
        .attachment-remove:hover {
            transform:translateY(-1px);
            background:#f8fafc;
        }
        .attachment-meta {
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:12px;
            color:#475569;
            font-size:0.95rem;
            margin-top:12px;
        }
        .upload-actions {
            display:flex;
            flex-wrap:wrap;
            gap:14px;
            align-items:center;
            justify-content:flex-end;
            margin-top:28px;
        }
        .button-secondary,
        .button-primary {
            display:inline-flex;
            align-items:center;
            justify-content:center;
            padding:14px 22px;
            border-radius:14px;
            font-weight:700;
            min-width:160px;
            border:none;
            transition:all 180ms ease;
            text-decoration:none;
        }
        .button-secondary {
            border:1px solid #cbd5e1;
            background:#f8fafc;
            color:#0f172a;
        }
        .button-secondary:hover {
            background:#eef2ff;
        }
        .button-primary {
            background:#07533c;
            color:#ffffff;
            box-shadow:none;
        }
        .button-primary:hover {
            background:#043f2b;
        }
        .error-text {
            color:#b91c1c;
            margin-top:10px;
            font-size:0.93rem;
        }
        /* Compact proposal form: keep the primary submission workflow visible at a glance. */
        .main:has(.upload-page) { min-height:auto; }
        .upload-page { min-height:auto; padding:0 0 12px; }
        .upload-card { max-width:900px; padding:14px 24px 16px; border-radius:16px; box-shadow:0 8px 28px rgba(15,23,42,.05); }
        .proposal-form-header { margin-bottom:6px; }
        .proposal-form-header .pl-back-button { min-height:34px; margin-bottom:0; padding:6px 6px; font-size:.82rem; }
        .upload-card h3 { margin-bottom:5px; font-family:inherit; font-size:1.55rem; letter-spacing:-.025em; color:#102e2a; }
        .upload-card .intro { margin-bottom:14px; font-size:.86rem; line-height:1.5; }
        .upload-field { margin-bottom:14px; }
        .upload-field label { margin-bottom:5px; font-size:.84rem; }
        .field-label-row { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:5px; }
        .field-label-row label { margin:0; }
        .required-mark { color:#dc2626; font-weight:800; }
        .required-legend { margin:0 0 14px; color:#64748b; font-size:.75rem; line-height:1.4; }
        .field-counter { color:#64748b; font-size:.72rem; font-variant-numeric:tabular-nums; white-space:nowrap; }
        .text-input,.textarea-field { min-height:42px; padding:10px 12px; border-radius:9px; font-size:.9rem; }
        .textarea-field { min-height:86px; padding-top:10px; }
        .field-helper { margin-top:5px; font-size:.72rem; }
        .csa-applicability { margin-bottom:14px; padding:12px 14px; border-radius:11px; }
        .csa-applicability__heading { gap:10px; margin-bottom:4px; }
        .csa-applicability__heading h4 { font-size:.88rem; }
        .csa-applicability__heading p { font-size:.75rem; }
        .csa-applicability__tag { padding:4px 8px; font-size:.66rem; }
        .csa-applicability__question { padding:10px 130px 10px 0; }
        .csa-applicability__question legend { font-size:.78rem; }
        .csa-applicability__question>p { font-size:.7rem; }
        .csa-applicability__choices { gap:5px; }
        .csa-applicability__choices label { min-width:58px; min-height:31px; }
        .csa-applicability__choices span { padding:6px 10px; font-size:.7rem; }
        .dropzone { min-height:108px; padding:12px 16px; border:1.5px dashed #b8d8c6; border-radius:13px; }
        .dropzone-inner { display:grid; grid-template-columns:auto minmax(0,1fr) auto; align-items:center; gap:12px; max-width:none; text-align:left; }
        .dropzone-icon { width:42px; height:42px; border-radius:12px; font-size:1.1rem; box-shadow:none; }
        .dropzone strong { margin-bottom:2px; font-size:.85rem; }
        .dropzone-text { font-size:.75rem; line-height:1.4; }
        .dropzone-select-button { min-height:34px; padding:7px 11px; border-radius:8px; font-size:.76rem; white-space:nowrap; }
        .file-note { margin-top:9px; font-size:.75rem; line-height:1.4; }
        .attachment-list { margin-top:10px; gap:7px; }
        .attachment-item { gap:10px; padding:9px 11px; border-radius:10px; box-shadow:none; }
        .attachment-icon { width:38px; height:38px; border-radius:10px; font-size:1rem; }
        .attachment-info strong { font-size:.82rem; }
        .attachment-info span { margin-top:2px; font-size:.72rem; }
        .attachment-remove { padding:7px 10px; border-radius:8px; }
        .attachment-meta { margin-top:8px; font-size:.76rem; }
        .upload-actions { gap:9px; margin-top:14px; padding-top:12px; border-top:1px solid #e7eee9; }
        .button-secondary,.button-primary { min-width:130px; padding:10px 17px; border-radius:9px; }
        @media (max-width:720px) {
            .upload-card { padding:18px 16px 14px; }
            .dropzone-inner { grid-template-columns:auto minmax(0,1fr); }
            .dropzone-select-button { grid-column:2; justify-self:start; }
            .csa-applicability__question { padding:10px 0; }
            .attachment-item { grid-template-columns:auto minmax(0,1fr) auto; }
            .attachment-icon { width:38px; height:38px; }
            .upload-actions { justify-content:stretch; }
            .button-secondary, .button-primary { width:100%; min-width:0; }
        }
    </style>
    <div class="upload-page cc-page">
        <div class="upload-card">
            <div class="proposal-content">
            <div class="proposal-form-header">
                <x-back-button href="{{ route('student_org.dashboard') }}">Back to dashboard</x-back-button>
            </div>
            <h3>Submit a proposal to CELP</h3>
            <p class="intro">Provide the proposal and supporting documents for CELP review. After CELP Head endorsement, submit CSA requirements from the same activity in My Proposals.</p>
            <p class="required-legend"><span class="required-mark" aria-hidden="true">*</span> Required field</p>
            <form method="post" action="{{ route('projects.store') }}" enctype="multipart/form-data"
                  data-proposal-upload-form
                  data-max-files="{{ \App\Http\Controllers\ProjectController::MAX_ATTACHMENTS }}"
                  data-existing-count="0"
                  data-confirm-navigation
                  data-confirm-title="Leave proposal submission?"
                  data-confirm-body="You have unsaved changes. If you leave now, they will be lost."
                  data-confirm-tone="danger"
                  data-confirm-ok="Leave page"
                  data-confirm-cancel="Keep editing">
                @csrf
                <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
                <div class="upload-field">
                    <div class="field-label-row"><label for="title">Title <span class="required-mark" aria-label="required">*</span></label><span class="field-counter" data-character-counter="title">0 / 120</span></div>
                    <input id="title" name="title" class="text-input" maxlength="120" required value="{{ old('title') }}" placeholder="Enter proposal title">
                    <div class="field-helper">Maximum 120 characters.</div>
                    @error('title')<div class="error-text">{{ $message }}</div>@enderror
                </div>
                <div class="upload-field">
                    <div class="field-label-row"><label for="description">Description <span class="required-mark" aria-label="required">*</span></label><span class="field-counter" data-character-counter="description">0 / 300</span></div>
                    <textarea id="description" name="description" class="textarea-field" maxlength="300" rows="4" required placeholder="Write a short description for your project">{{ old('description') }}</textarea>
                    <div class="field-helper">Maximum 300 characters.</div>
                    @error('description')<div class="error-text">{{ $message }}</div>@enderror
                </div>
                @include('projects.partials.csa-activity-fields')
                <div class="upload-field">
                    <div class="field-label-row"><label for="attachments">Upload files <span class="required-mark" aria-label="required">*</span></label><span class="field-counter">Accepted files · up to 5 MB each</span></div>
                    <input id="attachments" class="hidden-input" type="file" name="attachments[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip">
                    <div id="dropzone" class="dropzone" tabindex="0">
                        <div class="dropzone-inner">
                            <div class="dropzone-icon"><x-ui-icon name="cloud-upload" :size="30" /></div>
                            <div>
                                <strong>Drag and drop files here</strong>
                                <p class="dropzone-text">or click to browse. Upload up to {{ \App\Http\Controllers\ProjectController::MAX_ATTACHMENTS }} files, 5MB each.</p>
                            </div>
                            <span class="dropzone-select-button">Choose files</span>
                        </div>
                    </div>
                    <div class="attachment-meta">
                        <span id="attachment-count">No files selected.</span>
                        <span>Max {{ \App\Http\Controllers\ProjectController::MAX_ATTACHMENTS }} files, 5MB each.</span>
                    </div>
                    <div id="attachment-error" class="error-text" role="alert" style="display:none"></div>
                    <div id="attachment-list" class="attachment-list" style="display:none"></div>
                    <div class="file-note">Upload 1-{{ \App\Http\Controllers\ProjectController::MAX_ATTACHMENTS }} files only. Allowed types: PDF, DOC, DOCX, XLS, XLSX, PNG, JPG, JPEG, WEBP, ZIP.</div>
                    @error('attachments')<div class="error-text">{{ $message }}</div>@enderror
                    @error('attachments.*')<div class="error-text">{{ $message }}</div>@enderror
                </div>
                <div class="upload-actions">
                    <button type="submit" class="button-primary" data-confirm data-confirm-title="Submit this proposal?" data-confirm-body="Are you sure you want to submit this proposal to the CELP Secretary? Review the details and selected attachments before confirming." data-confirm-ok="Yes, submit proposal" data-confirm-cancel="Keep editing">Submit to CELP Secretary</button>
                </div>
            </form>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const fileInput = document.getElementById('attachments');
                    const dropzone = document.getElementById('dropzone');
                    const attachmentCount = document.getElementById('attachment-count');
                    const attachmentList = document.getElementById('attachment-list');
                    const attachmentError = document.getElementById('attachment-error');
                    const form = fileInput.closest('form');
                    const maxFiles = Number(form?.dataset.maxFiles || {{ \App\Http\Controllers\ProjectController::MAX_ATTACHMENTS }});
                    const maxFileSize = 5 * 1024 * 1024;
                    const allowedExtensions = new Set(['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'webp', 'zip']);
                    const selectedFiles = [];

                    const iconAssets = {
                        pdf: @json(asset('images/document-icons/pdf.png')),
                        word: @json(asset('images/document-icons/word.png')),
                        excel: @json(asset('images/document-icons/excel.svg')),
                    };

                    const getFileExtension = (name) => name.split('.').pop().toLowerCase();

                    const getFileIconAsset = (name) => {
                        const extension = getFileExtension(name);
                        if (extension === 'pdf') return iconAssets.pdf;
                        if (['doc', 'docx'].includes(extension)) return iconAssets.word;
                        if (['xls', 'xlsx'].includes(extension)) return iconAssets.excel;
                        return null;
                    };

                    const updateInputFiles = (files) => {
                        const dt = new DataTransfer();
                        files.forEach((file) => dt.items.add(file));
                        fileInput.files = dt.files;
                    };

                    const clearError = () => {
                        attachmentError.style.display = 'none';
                        attachmentError.textContent = '';
                    };

                    const showError = (message) => {
                        attachmentError.style.display = 'block';
                        attachmentError.textContent = message;
                    };

                    const renderFileList = (files) => {
                        if (!files.length) {
                            attachmentList.style.display = 'none';
                            attachmentCount.textContent = 'No files selected.';
                            return;
                        }

                        attachmentList.innerHTML = '';
                        attachmentList.style.display = 'grid';
                        attachmentCount.textContent = `${files.length} file${files.length === 1 ? '' : 's'} selected.`;

                        files.forEach((file, index) => {
                            const item = document.createElement('div');
                            item.className = 'attachment-item';

                            const icon = document.createElement('div');
                            icon.className = 'attachment-icon';
                            const extension = getFileExtension(file.name);
                            const iconAsset = getFileIconAsset(file.name);
                            if (iconAsset) {
                                const iconImage = document.createElement('img');
                                iconImage.className = 'attachment-file-icon';
                                iconImage.src = iconAsset;
                                iconImage.alt = `${extension.toUpperCase()} file`;
                                icon.appendChild(iconImage);
                            } else {
                                icon.classList.add('attachment-icon--text');
                                icon.textContent = extension ? extension.toUpperCase().slice(0, 4) : 'FILE';
                            }

                            const info = document.createElement('div');
                            info.className = 'attachment-info';
                            const nameEl = document.createElement('strong');
                            nameEl.textContent = file.name;
                            const metaEl = document.createElement('span');
                            metaEl.textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB`;
                            info.appendChild(nameEl);
                            info.appendChild(metaEl);

                            const actions = document.createElement('div');
                            actions.className = 'attachment-actions';

                            const previewButton = document.createElement('button');
                            previewButton.type = 'button';
                            previewButton.className = 'attachment-action';
                            previewButton.textContent = 'Preview';
                            previewButton.addEventListener('click', () => {
                                if (window.ProjectLinkFilePreview?.open) {
                                    window.ProjectLinkFilePreview.open(file);
                                } else {
                                    showError('The preview viewer is still loading. Please try again.');
                                }
                            });

                            const removeButton = document.createElement('button');
                            removeButton.type = 'button';
                            removeButton.className = 'attachment-action attachment-action--remove';
                            removeButton.textContent = 'Remove';
                            removeButton.addEventListener('click', () => {
                                clearError();
                                selectedFiles.splice(index, 1);
                                updateInputFiles(selectedFiles);
                                renderFileList(selectedFiles);
                            });

                            actions.appendChild(previewButton);
                            actions.appendChild(removeButton);
                            item.appendChild(icon);
                            item.appendChild(info);
                            item.appendChild(actions);
                            attachmentList.appendChild(item);
                        });
                    };

                    const handleFiles = (incomingFiles) => {
                        clearError();
                        const fileArray = Array.from(incomingFiles);
                        const duplicateNames = [];
                        const invalidNames = [];
                        const oversizedNames = [];
                        let overflow = false;

                        fileArray.forEach((file) => {
                            const extension = file.name.split('.').pop().toLowerCase();
                            if (!allowedExtensions.has(extension)) {
                                invalidNames.push(file.name);
                                return;
                            }
                            if (file.size > maxFileSize) {
                                oversizedNames.push(file.name);
                                return;
                            }
                            const duplicate = selectedFiles.some((existing) =>
                                existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified
                            );
                            if (duplicate) {
                                duplicateNames.push(file.name);
                                return;
                            }
                            if (selectedFiles.length < maxFiles) {
                                selectedFiles.push(file);
                            } else {
                                overflow = true;
                            }
                        });

                        updateInputFiles(selectedFiles);
                        renderFileList(selectedFiles);

                        const messages = [];
                        if (overflow) messages.push(`Only ${maxFiles} files are allowed. Remove one before adding another.`);
                        if (duplicateNames.length) messages.push(`Duplicate files skipped: ${duplicateNames.join(', ')}`);
                        if (invalidNames.length) messages.push(`Unsupported file type skipped: ${invalidNames.join(', ')}`);
                        if (oversizedNames.length) messages.push(`Files over 5MB skipped: ${oversizedNames.join(', ')}`);
                        if (messages.length) showError(messages.join(' '));
                    };

                    const onDrop = (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        dropzone.classList.remove('active');
                        const files = event.dataTransfer.files;
                        if (files.length) {
                            handleFiles(files);
                        }
                    };

                    dropzone.addEventListener('click', () => fileInput.click());
                    dropzone.addEventListener('keydown', (event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            fileInput.click();
                        }
                    });
                    dropzone.addEventListener('dragenter', (event) => {
                        event.preventDefault();
                        dropzone.classList.add('active');
                    });
                    dropzone.addEventListener('dragover', (event) => {
                        event.preventDefault();
                        dropzone.classList.add('active');
                    });
                    dropzone.addEventListener('dragleave', () => {
                        dropzone.classList.remove('active');
                    });
                    dropzone.addEventListener('drop', onDrop);

                    fileInput.addEventListener('change', () => {
                        if (fileInput.files.length) {
                            handleFiles(fileInput.files);
                        }
                    });

                    const submitButton = form.querySelector('button[type="submit"]');
                    const originalSubmitText = submitButton?.textContent;
                    document.querySelectorAll('[data-character-counter]').forEach((counter) => {
                        const field = document.getElementById(counter.dataset.characterCounter);
                        if (!field) return;
                        const update = () => {
                            counter.textContent = `${field.value.length} / ${field.maxLength}`;
                        };
                        field.addEventListener('input', update);
                        update();
                    });
                    window.addEventListener('pageshow', (event) => {
                        if (event.persisted && submitButton) {
                            submitButton.disabled = false;
                            submitButton.textContent = originalSubmitText;
                        }
                    });
                    form.addEventListener('submit', (event) => {
                        if (!selectedFiles.length) {
                            event.preventDefault();
                            showError('Please upload at least one attachment.');
                            dropzone.focus();
                            return;
                        }
                        if (event.defaultPrevented || !window.ProjectLinkConfirm?.isConfirmed(form)) return;
                        if (submitButton) {
                            submitButton.disabled = true;
                            submitButton.textContent = 'Submitting...';
                        }
                    });
                });
            </script>
    </div>
@endsection
