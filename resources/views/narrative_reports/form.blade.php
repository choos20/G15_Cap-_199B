@extends('layouts.admin')

@section('title', 'Narrative report')
@section('subtitle', $announcement->title)

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/narrative-reports.css')">

    <div class="nr-page nr-form-page">
        <a class="nr-back" href="{{ route('narrative_reports.index', ['ay' => $academicYear]) }}"><x-ui-icon name="arrow-left" :size="17" /> Back to Narrative Reports &amp; Certification</a>
        <header class="nr-header nr-header--compact">
            <div>
                <span class="nr-eyebrow"><x-ui-icon name="file" :size="16" /> Narrative report</span>
                <h1>{{ $announcement->title }}</h1>
                <p>{{ $announcement->event_date?->format('M j, Y g:i A') }} · {{ $announcement->event_location ?: 'Location not recorded' }} · A.Y. {{ $academicYear }}</p>
            </div>
            <span class="nr-status nr-status--complete"><x-ui-icon name="check-circle" :size="15" /> Activity completed</span>
        </header>

        <form method="POST" action="{{ route('narrative_reports.store', $announcement) }}" class="nr-form" enctype="multipart/form-data">
            @csrf
            @if($errors->any())
                <div class="nr-alert" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif

            @if($report?->review_comments)
                <section class="nr-form-card nr-form-card--returned">
                    <div class="nr-section__heading"><div><h2>Reviewer feedback</h2><p>{{ $report->statusLabel() }}. Address these comments before resubmitting the report.</p></div></div>
                    <div class="nr-review-comment">{{ $report->review_comments }}</div>
                </section>
            @endif

            <section class="nr-form-card">
                <div class="nr-section__heading"><div><h2>Supporting documents</h2><p>Upload the completed narrative report template and any evidence CELP should review. The uploaded files are the official narrative submission.</p></div><span class="nr-count">Up to 5 files</span></div>
                <div class="nr-upload-dropzone" data-nr-upload-dropzone tabindex="0" role="button" aria-label="Choose supporting documents">
                    <input id="attachments" class="nr-upload-input" name="attachments[]" type="file" multiple accept="{{ \App\Support\NarrativeReportUploadLimits::ACCEPT }}" data-nr-upload-input>
                    <span class="nr-upload-dropzone__icon"><x-ui-icon name="cloud-upload" :size="30" /></span>
                    <strong>Choose supporting documents</strong>
                    <span>PDF, DOC, DOCX, Excel, image, or ZIP files · Max 10 MB each</span>
                    <label class="nr-upload-browse" for="attachments"><x-ui-icon name="paperclip" :size="15" /> Browse files</label>
                </div>
                <div class="nr-upload-status" aria-live="polite"><span data-nr-upload-count>0 new files</span><span>Up to 5 files total</span></div>
                <div class="nr-upload-queue" data-nr-upload-queue></div>
                <p class="nr-upload-error" data-nr-upload-error role="alert" hidden></p>
                @if($report?->attachments?->isNotEmpty())
                    <div class="nr-existing-files">
                        @foreach($report->attachments as $attachment)
                            <label class="nr-existing-file">
                                <input type="checkbox" name="remove_attachments[]" value="{{ $attachment->id }}">
                                <x-document-type-icon :file-name="$attachment->original_name" :size="34" />
                                <span><strong>{{ $attachment->original_name }}</strong><small>{{ number_format($attachment->size / 1024, 1) }} KB · Remove</small></span>
                                <span class="nr-existing-file__actions">
                                    <a href="{{ route('narrative_reports.attachments.preview', $attachment) }}" target="_blank" rel="noopener"><x-ui-icon name="eye" :size="15" /> Preview</a>
                                    <a href="{{ route('narrative_reports.attachments.download', $attachment) }}"><x-ui-icon name="download" :size="15" /> Download</a>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="nr-form-actions">
                <button class="nr-button nr-button--secondary" type="submit" name="action" value="draft">Save draft</button>
                <button class="nr-button nr-button--primary" type="submit" name="action" value="submit" data-confirm
                        data-confirm-title="Submit narrative report?"
                        data-confirm-body="After submission, CELP will review the uploaded narrative report documents."
                        data-confirm-ok="Submit report" data-confirm-cancel="Keep editing">Submit to CELP Secretary</button>
            </div>
        </form>
    </div>
    <script>
        (() => {
            const input = document.querySelector('[data-nr-upload-input]');
            const dropzone = document.querySelector('[data-nr-upload-dropzone]');
            const queueElement = document.querySelector('[data-nr-upload-queue]');
            const errorElement = document.querySelector('[data-nr-upload-error]');
            const countElement = document.querySelector('[data-nr-upload-count]');
            if (!input || !queueElement) return;

            const maxFiles = {{ \App\Support\NarrativeReportUploadLimits::MAX_FILES }};
            const maxBytes = {{ \App\Support\NarrativeReportUploadLimits::MAX_FILE_KIB }} * 1024;
            const extensions = new Set(@json(explode(',', \App\Support\NarrativeReportUploadLimits::EXTENSIONS)));
            let queuedFiles = [];

            const existingCheckboxes = () => [...document.querySelectorAll('input[name="remove_attachments[]"]')];
            const activeExistingCount = () => existingCheckboxes().filter((checkbox) => !checkbox.checked).length;
            const formatSize = (bytes) => `${(bytes / 1048576).toFixed(2).replace(/\.00$/, '')} MB`;
            const fileExtension = (file) => file.name.split('.').pop().toLowerCase();
            const iconLabel = (file) => {
                const extension = fileExtension(file);
                if (extension === 'pdf') return 'PDF';
                if (['doc', 'docx'].includes(extension)) return 'DOC';
                if (['xls', 'xlsx'].includes(extension)) return 'XLS';
                if (['png', 'jpg', 'jpeg', 'webp'].includes(extension)) return 'IMG';
                return 'ZIP';
            };
            const showError = (message) => { errorElement.textContent = message; errorElement.hidden = !message; };
            const syncInput = () => {
                const transfer = new DataTransfer();
                queuedFiles.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;
            };
            const previewFile = (file) => { if (file) window.open(URL.createObjectURL(file), '_blank', 'noopener'); };
            const render = () => {
                queueElement.replaceChildren();
                queuedFiles.forEach((file, index) => {
                    const row = document.createElement('div');
                    row.className = 'nr-upload-file';
                    const icon = document.createElement('span');
                    icon.className = `nr-upload-file__icon nr-upload-file__icon--${fileExtension(file)}`;
                    icon.textContent = iconLabel(file);
                    const copy = document.createElement('span');
                    copy.className = 'nr-upload-file__copy';
                    const name = document.createElement('strong');
                    name.textContent = file.name;
                    const size = document.createElement('small');
                    size.textContent = formatSize(file.size);
                    copy.append(name, size);
                    const actions = document.createElement('span');
                    actions.className = 'nr-upload-file__actions';
                    const preview = document.createElement('button');
                    preview.type = 'button'; preview.className = 'nr-upload-icon-button'; preview.title = 'Preview file'; preview.setAttribute('aria-label', `Preview ${file.name}`); preview.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.5 12s3.5-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>'; preview.addEventListener('click', () => previewFile(file));
                    const remove = document.createElement('button');
                    remove.type = 'button'; remove.className = 'nr-upload-icon-button nr-upload-icon-button--danger'; remove.title = 'Remove file'; remove.setAttribute('aria-label', `Remove ${file.name}`); remove.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18"/></svg>'; remove.addEventListener('click', () => { queuedFiles.splice(index, 1); syncInput(); render(); });
                    actions.append(preview, remove); row.append(icon, copy, actions); queueElement.append(row);
                });
                const total = activeExistingCount() + queuedFiles.length;
                countElement.textContent = `${queuedFiles.length} new file${queuedFiles.length === 1 ? '' : 's'} · ${total} of ${maxFiles} total`;
            };
            const addFiles = (files) => {
                showError('');
                const available = maxFiles - activeExistingCount() - queuedFiles.length;
                if (available <= 0) { showError(`You may attach up to ${maxFiles} files total. Remove an existing file before adding another.`); return; }
                [...files].slice(0, available).forEach((file) => {
                    const duplicate = queuedFiles.some((queued) => queued.name === file.name && queued.size === file.size && queued.lastModified === file.lastModified);
                    if (duplicate) return;
                    const extension = fileExtension(file);
                    if (!extensions.has(extension)) { showError('This file type is not supported. Choose PDF, DOC, DOCX, Excel, an image, or ZIP.'); return; }
                    if (file.size > maxBytes) { showError(`${file.name} is larger than 10 MB.`); return; }
                    queuedFiles.push(file);
                });
                if ([...files].length > available) showError(`Only ${available} more file${available === 1 ? '' : 's'} can be added. The maximum is ${maxFiles}.`);
                syncInput(); render();
            };
            input.addEventListener('change', () => { addFiles(input.files); });
            dropzone.addEventListener('click', (event) => { if (!event.target.closest('label')) input.click(); });
            dropzone.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); input.click(); } });
            ['dragenter', 'dragover'].forEach((name) => dropzone.addEventListener(name, (event) => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
            ['dragleave', 'drop'].forEach((name) => dropzone.addEventListener(name, (event) => { event.preventDefault(); dropzone.classList.remove('is-dragging'); }));
            dropzone.addEventListener('drop', (event) => addFiles(event.dataTransfer.files));
            existingCheckboxes().forEach((checkbox) => checkbox.addEventListener('change', () => { checkbox.closest('.nr-existing-file')?.classList.toggle('is-removed', checkbox.checked); render(); }));
            render();
        })();
    </script>
@endsection
