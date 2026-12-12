@extends('layouts.admin')

@php
    $editing = isset($announcement) && $announcement;
    $isInitiator = $isProjectInitiator ?? in_array(auth()->user()->role, \App\Services\AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true);
    $selectedProjectId = old('project_id', $announcement?->project_id);
    $selectedCategory = old('category', $announcement?->category ?: 'General');
    $selectedStatus = old('status', $announcement?->status ?: 'draft');
    $selectedPriority = old('priority', $announcement?->priority ?: 'normal');
    $selectedAudiences = old('audiences', $announcement?->audiences?->map(function ($audience) {
        return $audience->audience_key === 'specific_organization'
            ? 'specific_organization:'.$audience->target_id
            : $audience->audience_key;
    })->all() ?: ($isInitiator && $selectedCategory === 'Volunteer recruitment' ? ['activity_everyone'] : []));
@endphp

@section('title', $editing ? 'Edit Announcement' : 'Create Announcement')
@section('subtitle', 'Write an update or recruit volunteers for a CELP-approved activity')

@section('content')
    <div class="announcement-center-shell">
        @if($errors->any())
            <div class="alert-error" role="alert">
                <strong>Check the announcement details.</strong>
                <ul style="margin:5px 0 0 18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <header class="announcement-center-header">
            <div class="announcement-center-heading">
                <span class="announcement-center-heading__icon"><x-ui-icon name="pencil" :size="25" /></span>
                <div>
                    <span class="announcement-center-eyebrow">{{ $editing ? 'Refine your message' : 'Share an update' }}</span>
                    <h3>{{ $editing ? 'Edit your post' : 'Create an announcement or recruitment' }}</h3>
                    <p>Share a plain update or invite participants to apply for a volunteer opportunity.</p>
                </div>
            </div>
            <a class="announcement-center-button" href="{{ route('announcement_center.manage') }}"><x-ui-icon name="arrow-left" :size="17" /> Back to announcements</a>
        </header>

        <form id="announcement-center-form" class="announcement-center-form" method="POST" action="{{ $editing ? route('announcement_center.update', $announcement) : route('announcement_center.store') }}" enctype="multipart/form-data">
            @csrf
            @if($editing) @method('PUT') @endif
            <input type="hidden" name="status" id="announcement-center-status" value="{{ $selectedStatus }}">
            <input type="hidden" name="confirm_publish" id="announcement-center-confirm" value="0">
            <input type="hidden" name="recipient_count" id="announcement-center-recipient-count" value="">

            <section class="form-panel">
                <div class="announcement-form-heading">
                    <x-ui-icon name="file" :size="22" />
                    <div><h3>Post details</h3><p>Give your update or volunteer opportunity a clear title and description.</p></div>
                </div>
                <div class="announcement-center-form-grid">
                    @if($isInitiator && ! ($editing && $announcement->category === 'Volunteer recruitment'))
                        <label class="field-span-2">Post type
                            <select name="category" id="announcement-center-category">
                                <option value="General" @selected($selectedCategory === 'General')>Plain announcement</option>
                                <option value="Volunteer recruitment" @selected($selectedCategory === 'Volunteer recruitment')>Volunteer recruitment</option>
                            </select>
                            <small class="announcement-field-help">Recruitments appear in Browse Activities and accept participant applications.</small>
                        </label>
                    @elseif($editing && $announcement->category === 'Volunteer recruitment')
                        <input type="hidden" name="category" value="Volunteer recruitment">
                        <div class="field-span-2 announcement-center-note"><x-ui-icon name="users" :size="19" /><p>This post is a volunteer recruitment. Its type and linked activity stay fixed so existing applications remain attached.</p></div>
                    @endif
                    <label class="field-span-2">Title
                        <input type="text" name="title" maxlength="255" required placeholder="Give your post a clear title" value="{{ old('title', $announcement?->title) }}" autocomplete="off">
                    </label>
                    <label class="field-span-2 announcement-message-field">Message
                        <textarea name="description" rows="5" maxlength="10000" required placeholder="Write your message, including any key dates or next steps...">{{ old('description', $announcement?->description) }}</textarea>
                    </label>
                    <label class="announcement-priority-field"><span>Priority</span>
                        <select name="priority" aria-label="Priority">
                            @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $key => $label)
                                <option value="{{ $key }}" @selected($selectedPriority === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="announcement-attachment-field">
                        <label for="announcement-attachments" class="announcement-attachment-label">Attachments (optional)</label>
                        <div class="announcement-attachment-picker" id="announcement-attachment-picker">
                            <input id="announcement-attachments" type="file" name="attachments[]" multiple accept="image/jpeg,image/png,application/pdf" aria-labelledby="announcement-attachments-label">
                            <span id="announcement-attachments-label" class="sr-only">Attachments (optional)</span>
                            <button type="button" class="announcement-browse-files" id="announcement-browse-files">Browse files</button>
                            <span class="announcement-attachment-empty" id="announcement-attachment-empty">No files selected</span>
                        </div>
                        <ul class="announcement-attachment-list" id="announcement-attachment-list" aria-label="Selected files"></ul>
                        <small class="announcement-field-help">Up to 5 files. JPG, PNG, or PDF, up to 5 MB each.</small>
                    </div>
                </div>
                @if($editing && $announcement->attachments->isNotEmpty())
                    @include('partials.announcement_existing_attachments')
                @endif
            </section>

            @if($isInitiator)
                <section class="form-panel" id="announcement-recruitment-fields" @if($selectedCategory !== 'Volunteer recruitment') hidden @endif>
                    <div class="announcement-form-heading">
                        <x-ui-icon name="calendar" :size="22" />
                        <div><h3>Recruitment details</h3><p>Set the volunteer capacity and application deadline. Participants can find open recruitments in Browse Activities.</p></div>
                    </div>
                    <div class="announcement-center-form-grid">
                        <label>Volunteer slots
                            <input type="number" name="slots_needed" min="1" step="1" value="{{ old('slots_needed', $announcement?->slots_needed) }}" @required($selectedCategory === 'Volunteer recruitment')>
                        </label>
                        <label>Location
                            <input type="text" name="event_location" maxlength="255" value="{{ old('event_location', $announcement?->event_location) }}" placeholder="Where the activity will take place">
                        </label>
                        <label>Application date and time
                        <input type="datetime-local" name="event_date" value="{{ old('event_date', $announcement?->event_date?->timezone('Asia/Manila')->format('Y-m-d\\TH:i')) }}">
                        </label>
                        <label>Activity deadline
                            <input type="datetime-local" name="application_deadline" value="{{ old('application_deadline', $announcement?->application_deadline?->timezone('Asia/Manila')->format('Y-m-d\\TH:i')) }}">
                        </label>
                        
                    </div>
                </section>
            @endif

            <section class="form-panel">
                <div class="announcement-form-heading">
                    <x-ui-icon name="users" :size="22" />
                    <div><h3>Target audience</h3><p>{{ $isInitiator ? 'Choose an activity you manage, then select who should receive your update.' : 'Choose one or more audiences. Each person receives the announcement only once.' }}</p></div>
                </div>

                <div class="announcement-center-form-grid">
                    <label class="{{ $isInitiator ? 'field-span-2' : '' }}">Related activity{{ $isInitiator ? ' (required)' : ' (optional)' }}
                        <select name="project_id" id="announcement-center-project" {{ $isInitiator ? 'required' : '' }} @disabled($editing && $announcement->category === 'Volunteer recruitment')>
                            <option value="">{{ $isInitiator ? 'Select an activity you manage' : 'No related activity' }}</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) $selectedProjectId === (string) $project->id)>{{ $project->title }} · {{ \App\Models\Project::statusLabel($project->status) }}</option>
                            @endforeach
                        </select>
                        @if($isInitiator)
                            <small>Only your CELP-approved activities are listed, including those already CSA cleared.</small>
                            @if($projects->isEmpty())
                                <small>No eligible activities yet. Your proposal must be approved by the CELP Head before you can recruit.</small>
                            @endif
                        @endif
                        @if($editing && $announcement->category === 'Volunteer recruitment')
                            <input type="hidden" name="project_id" value="{{ $announcement->project_id }}">
                        @endif
                    </label>
                </div>

                <div class="announcement-audience-grid">
                    @if($isInitiator)
                        @foreach([
                            'activity_everyone' => ['Everyone in This Activity', 'Participants, registered people, and the activity organizer.'],
                            'activity_registered' => ['Registered Participants Only', 'People registered or applied for this activity.'],
                            'activity_approved_volunteers' => ['Approved Volunteers Only', 'Volunteers whose application was approved.'],
                            'activity_organizers' => ['Activity Organizers Only', 'The owner/organizer of the selected activity.'],
                        ] as $key => [$label, $help])
                            <label class="announcement-audience-option">
                                <input type="checkbox" name="audiences[]" value="{{ $key }}" @checked(in_array($key, $selectedAudiences, true))>
                                <span><strong>{{ $label }}</strong><small>{{ $help }}</small></span>
                            </label>
                        @endforeach
                    @else
                        @foreach([
                            'everyone' => ['Everyone — All System Users', 'All active ProjectLink accounts.'],
                            'all_participants' => ['All Participants', 'Participant accounts only.'],
                            'all_student_organizations' => ['All Student Organizations', 'Student organization accounts only.'],
                            'all_project_initiators' => ['All Project Initiators', 'Student organizations and colleges/departments.'],
                            'staff_roles' => ['Authorized role groups', 'CELP and CSA officer accounts.'],
                            'activity_participants' => ['Participants of a Specific Activity', 'Use the related activity selector above.'],
                        ] as $key => [$label, $help])
                            <label class="announcement-audience-option">
                                <input type="checkbox" name="audiences[]" value="{{ $key }}" @checked(in_array($key, $selectedAudiences, true))>
                                <span><strong>{{ $label }}</strong><small>{{ $help }}</small></span>
                            </label>
                        @endforeach
                    @endif
                </div>

                @if(! $isInitiator)
                    <div>
                        <div class="announcement-field-group-label">Specific Student Organizations</div>
                        <div class="announcement-organization-toolbar">
                            <label class="announcement-toolbar-field announcement-organization-search-field" for="announcement-organization-search">
                                <span>Search organizations</span>
                                <span class="announcement-search-control">
                                    <x-ui-icon name="search" :size="19" />
                                    <input id="announcement-organization-search" type="search" placeholder="Search organizations" aria-label="Search organizations" autocomplete="off">
                                </span>
                            </label>
                            <label class="announcement-toolbar-field announcement-organization-sort-field" for="announcement-organization-sort">
                                <span>Sort organizations</span>
                                <select id="announcement-organization-sort" aria-label="Sort organizations">
                                    <option value="asc">Name: A to Z</option>
                                    <option value="desc">Name: Z to A</option>
                                </select>
                            </label>
                            <div class="announcement-organization-toolbar__actions">
                                <button type="button" class="announcement-center-button" id="announcement-select-shown">Select all shown</button>
                                <button type="button" class="announcement-center-button" id="announcement-clear-organizations">Clear</button>
                            </div>
                        </div>
                        <p class="announcement-organization-count" id="announcement-organization-count" aria-live="polite">Showing 0 of 0 · 0 selected</p>
                        <p class="announcement-organization-empty" id="announcement-organization-empty" hidden>No organizations match your search.</p>
                        <div class="announcement-audience-grid announcement-organization-grid" id="announcement-organization-grid">
                            @foreach($organizationTargets as $organization)
                                @php $specificValue = 'specific_organization:'.$organization->id; @endphp
                                <label class="announcement-audience-option announcement-organization-option" data-organization-name="{{ $organization->organization_name ?: $organization->name }}">
                                    <input type="checkbox" name="audiences[]" value="{{ $specificValue }}" @checked(in_array($specificValue, $selectedAudiences, true))>
                                    <span><strong>{{ $organization->organization_name ?: $organization->name }}</strong><small>Only this organization’s account.</small></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div id="announcement-center-recipient-preview" class="announcement-recipient-preview" role="status" aria-live="polite">
                    <x-ui-icon name="users" :size="20" />
                    <span id="announcement-center-recipient-message">Choose an audience to preview the unique recipient count.</span>
                    <span class="announcement-recipient-skeleton" data-recipient-skeleton hidden aria-hidden="true">
                        <span class="announcement-recipient-skeleton__icon"></span>
                        <span class="announcement-recipient-skeleton__copy">
                            <span class="announcement-recipient-skeleton__line announcement-recipient-skeleton__line--wide"></span>
                            <span class="announcement-recipient-skeleton__line announcement-recipient-skeleton__line--short"></span>
                        </span>
                    </span>
                    <span class="sr-only" data-recipient-loading-message hidden>Calculating unique recipients...</span>
                </div>
            </section>

            <div class="announcement-center-form__footer">
                <a class="announcement-center-button is-quiet" href="{{ route('announcement_center.index') }}"><x-ui-icon name="arrow-left" :size="17" /> Cancel</a>
                <button class="announcement-center-button" type="submit" data-announcement-submit-status="draft"><x-ui-icon name="file" :size="17" /> Save draft</button>
                <button class="announcement-center-button is-primary" type="submit" data-announcement-submit-status="published"><x-ui-icon name="send" :size="17" /> {{ $editing ? 'Publish changes' : 'Publish announcement' }}</button>
            </div>
        </form>

        <dialog id="announcement-center-confirm-dialog" class="announcement-confirm-dialog" aria-labelledby="announcement-confirm-heading">
            <div class="announcement-confirm-dialog__body">
                <h3 id="announcement-confirm-heading">Publish to recipients?</h3>
                <dl>
                    <dt>Title</dt><dd id="announcement-confirm-title">—</dd>
                    <dt>Audience</dt><dd id="announcement-confirm-audience">—</dd>
                    <dt>Activity</dt><dd id="announcement-confirm-activity">—</dd>
                    <dt>Unique recipients</dt><dd id="announcement-confirm-count">—</dd>
                </dl>
                <div class="announcement-confirm-dialog__actions">
                    <button type="button" class="announcement-center-button" data-announcement-confirm-cancel>Cancel</button>
                    <button type="button" class="announcement-center-button is-primary" data-announcement-confirm-publish><x-ui-icon name="send" :size="17" /> Publish</button>
                </div>
            </div>
        </dialog>
    </div>

    <script>
        (() => {
            const form = document.getElementById('announcement-center-form');
            if (!form) return;

            const project = document.getElementById('announcement-center-project');
            const preview = document.getElementById('announcement-center-recipient-preview');
            const previewMessage = document.getElementById('announcement-center-recipient-message');
            const recipientSkeleton = preview?.querySelector('[data-recipient-skeleton]');
            const recipientLoadingMessage = preview?.querySelector('[data-recipient-loading-message]');
            const countInput = document.getElementById('announcement-center-recipient-count');
            const confirmInput = document.getElementById('announcement-center-confirm');
            const dialog = document.getElementById('announcement-center-confirm-dialog');
            const publishConfirmButton = dialog?.querySelector('[data-announcement-confirm-publish]');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let pendingPublish = false;
            let previewTimer;
            let recipientRequest = 0;

            const selectedAudiences = () => Array.from(form.querySelectorAll('input[name="audiences[]"]:checked')).map((input) => input.value);

            const setRecipientLoading = (isLoading) => {
                preview?.classList.toggle('is-loading', isLoading);
                if (recipientSkeleton) recipientSkeleton.hidden = !isLoading;
                if (recipientLoadingMessage) recipientLoadingMessage.hidden = !isLoading;
                if (previewMessage) previewMessage.hidden = isLoading;
                preview?.setAttribute('aria-busy', isLoading ? 'true' : 'false');
            };

            const syncAudienceOverlap = () => {
                const inputs = Array.from(form.querySelectorAll('input[name="audiences[]"]'));
                const everyone = inputs.find((input) => input.value === 'everyone');
                const allOrganizations = inputs.find((input) => input.value === 'all_student_organizations');
                if (everyone?.checked) {
                    inputs.filter((input) => input !== everyone).forEach((input) => { input.checked = false; });
                } else if (allOrganizations?.checked) {
                    inputs.filter((input) => input.value.startsWith('specific_organization:')).forEach((input) => { input.checked = false; });
                }
                inputs.forEach((input) => {
                    const isSpecificOrganization = input.value.startsWith('specific_organization:');
                    input.disabled = Boolean((everyone?.checked && input !== everyone)
                        || (isSpecificOrganization && allOrganizations?.checked));
                    input.closest('.announcement-organization-option')?.classList.toggle('is-disabled', input.disabled);
                });
            };

            const organizationSearch = document.getElementById('announcement-organization-search');
            const organizationSort = document.getElementById('announcement-organization-sort');
            const organizationGrid = document.getElementById('announcement-organization-grid');
            const organizationCount = document.getElementById('announcement-organization-count');
            const organizationEmpty = document.getElementById('announcement-organization-empty');
            const organizationCards = organizationGrid ? Array.from(organizationGrid.querySelectorAll('.announcement-organization-option')) : [];
            const updateOrganizations = () => {
                if (!organizationGrid) return;
                const normalize = (value) => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase();
                const query = normalize(organizationSearch?.value || '');
                const direction = organizationSort?.value === 'desc' ? -1 : 1;
                organizationCards.sort((first, second) => first.dataset.organizationName.localeCompare(second.dataset.organizationName, undefined, { sensitivity: 'base' }) * direction);
                organizationCards.forEach((card) => {
                    card.hidden = !normalize(card.dataset.organizationName).includes(query);
                    organizationGrid.appendChild(card);
                });
                const selected = organizationCards.filter((card) => card.querySelector('input')?.checked).length;
                const shown = organizationCards.filter((card) => !card.hidden).length;
                organizationCount.textContent = `Showing ${shown} of ${organizationCards.length} · ${selected} selected`;
                organizationEmpty.hidden = shown > 0;
            };

            organizationSearch?.addEventListener('input', updateOrganizations);
            organizationSort?.addEventListener('change', updateOrganizations);
            document.getElementById('announcement-select-shown')?.addEventListener('click', () => {
                organizationCards.filter((card) => !card.hidden).forEach((card) => {
                    const checkbox = card.querySelector('input[name="audiences[]"]');
                    if (checkbox && !checkbox.disabled) checkbox.checked = true;
                });
                syncAudienceOverlap();
                updateOrganizations();
                previewRecipients();
            });
            document.getElementById('announcement-clear-organizations')?.addEventListener('click', () => {
                organizationCards.forEach((card) => {
                    const checkbox = card.querySelector('input[name="audiences[]"]');
                    if (checkbox) checkbox.checked = false;
                });
                syncAudienceOverlap();
                updateOrganizations();
                previewRecipients();
            });

            const fileInput = document.getElementById('announcement-attachments');
            const fileList = document.getElementById('announcement-attachment-list');
            const fileEmpty = document.getElementById('announcement-attachment-empty');
            document.getElementById('announcement-browse-files')?.addEventListener('click', () => fileInput?.click());
            const renderFiles = () => {
                if (!fileInput || !fileList || !fileEmpty) return;
                fileList.replaceChildren();
                const files = Array.from(fileInput.files || []);
                fileEmpty.hidden = files.length > 0;
                files.forEach((file, index) => {
                    const item = document.createElement('li');
                    const name = document.createElement('span');
                    const remove = document.createElement('button');
                    name.textContent = file.name;
                    remove.type = 'button';
                    remove.className = 'announcement-file-remove';
                    remove.textContent = '×';
                    remove.setAttribute('aria-label', `Remove ${file.name}`);
                    remove.addEventListener('click', () => {
                        const transfer = new DataTransfer();
                        Array.from(fileInput.files).forEach((currentFile, currentIndex) => {
                            if (currentIndex !== index) transfer.items.add(currentFile);
                        });
                        fileInput.files = transfer.files;
                        fileInput.dispatchEvent(new Event('change', {bubbles: true}));
                    });
                    item.append(name, remove);
                    fileList.appendChild(item);
                });
            };
            fileInput?.addEventListener('change', renderFiles);

            const previewRecipients = async () => {
                window.clearTimeout(previewTimer);
                const requestId = ++recipientRequest;
                countInput.value = '';
                const hasAudiences = selectedAudiences().length > 0;
                setRecipientLoading(hasAudiences);
                preview.classList.remove('is-error');
                previewMessage.textContent = hasAudiences ? 'Calculating unique recipients...' : 'Choose an audience to preview the unique recipient count.';
                if (dialog.open) {
                    document.getElementById('announcement-confirm-heading').textContent = 'Calculating recipients...';
                    if (publishConfirmButton) publishConfirmButton.disabled = true;
                }
                previewTimer = window.setTimeout(async () => {
                    if (requestId !== recipientRequest) return;
                    const audiences = selectedAudiences();
                    if (!audiences.length) {
                        setRecipientLoading(false);
                        delete preview.dataset.audienceLabels;
                        previewMessage.textContent = 'Choose an audience to preview the unique recipient count.';
                        countInput.value = '';
                        if (dialog.open) document.getElementById('announcement-confirm-heading').textContent = 'Choose an audience first';
                        return;
                    }
                    const data = new FormData();
                    audiences.forEach((audience) => data.append('audiences[]', audience));
                    if (project?.value) data.append('project_id', project.value);
                    previewMessage.textContent = 'Calculating unique recipients…';
                    delete preview.dataset.audienceLabels;
                    preview.classList.remove('is-error');
                    try {
                        const response = await fetch(@json(route('announcement_center.preview_recipients')), {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                            body: data,
                        });
                        const payload = await response.json();
                        if (!response.ok) throw new Error(payload.message || 'Unable to calculate recipients.');
                        if (requestId !== recipientRequest) return;
                        setRecipientLoading(false);
                        countInput.value = payload.count;
                        preview.dataset.audienceLabels = JSON.stringify(payload.audiences || []);
                        previewMessage.textContent = `${payload.count} unique recipient${payload.count === 1 ? '' : 's'} will receive this announcement.`;
                        if (dialog.open) {
                            document.getElementById('announcement-confirm-heading').textContent = `Publish to ${payload.count} recipient${payload.count === 1 ? '' : 's'}?`;
                            if (publishConfirmButton) publishConfirmButton.disabled = false;
                        }
                    } catch (error) {
                        if (requestId !== recipientRequest) return;
                        setRecipientLoading(false);
                        countInput.value = '';
                        previewMessage.textContent = error.message || 'Unable to calculate recipients.';
                        preview.classList.add('is-error');
                        if (dialog.open) {
                            document.getElementById('announcement-confirm-heading').textContent = 'Unable to calculate recipients';
                            if (publishConfirmButton) publishConfirmButton.disabled = true;
                        }
                    }
                }, 180);
            };

            const fillConfirmation = () => {
                document.getElementById('announcement-confirm-title').textContent = form.querySelector('[name="title"]').value || 'Untitled announcement';
                let audienceLabels = selectedAudiences();
                try { audienceLabels = JSON.parse(preview.dataset.audienceLabels || '[]'); } catch (_) { /* use selected keys */ }
                document.getElementById('announcement-confirm-audience').textContent = audienceLabels.join(', ') || 'No audience selected';
                document.getElementById('announcement-confirm-activity').textContent = project?.selectedOptions?.[0]?.textContent?.trim() || 'None';
                const count = Number.parseInt(countInput.value, 10);
                document.getElementById('announcement-confirm-count').textContent = Number.isFinite(count) ? String(count) : 'Not available';
                document.getElementById('announcement-confirm-heading').textContent = Number.isFinite(count)
                    ? `Publish to ${count} recipient${count === 1 ? '' : 's'}?`
                    : 'Publish announcement?';
                if (publishConfirmButton) publishConfirmButton.disabled = !Number.isFinite(count);
            };

            form.querySelectorAll('input[name="audiences[]"]').forEach((input) => input.addEventListener('change', () => { syncAudienceOverlap(); updateOrganizations(); previewRecipients(); }));
            project?.addEventListener('change', previewRecipients);
            const category = document.getElementById('announcement-center-category');
            const recruitmentFields = document.getElementById('announcement-recruitment-fields');
            const syncRecruitmentFields = () => {
                if (!category || !recruitmentFields) return;
                const active = category.value === 'Volunteer recruitment';
                recruitmentFields.hidden = !active;
                recruitmentFields.querySelectorAll('input').forEach((input) => {
                    input.disabled = !active;
                    if (input.name === 'slots_needed') input.required = active;
                });
            };
            category?.addEventListener('change', syncRecruitmentFields);
            syncRecruitmentFields();
            syncAudienceOverlap();
            updateOrganizations();
            previewRecipients();

            form.addEventListener('submit', (event) => {
                const submitter = event.submitter;
                const status = submitter?.dataset.announcementSubmitStatus || 'draft';
                document.getElementById('announcement-center-status').value = status;
                if (status !== 'published' || pendingPublish) return;
                event.preventDefault();
                fillConfirmation();
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                    if (!countInput.value) previewRecipients();
                }
                else if (Number.isFinite(Number.parseInt(countInput.value, 10)) && window.confirm(`Publish to ${countInput.value} recipient${countInput.value === '1' ? '' : 's'}?`)) {
                    confirmInput.value = '1';
                    pendingPublish = true;
                    window.ProjectLinkConfirm.submit(form, submitter);
                }
            });

            dialog?.querySelector('[data-announcement-confirm-cancel]')?.addEventListener('click', () => dialog.close());
            dialog?.querySelector('[data-announcement-confirm-publish]')?.addEventListener('click', () => {
                confirmInput.value = '1';
                pendingPublish = true;
                dialog.close();
                window.ProjectLinkConfirm.submit(form, form.querySelector('[data-announcement-submit-status="published"]'));
            });
        })();
    </script>
@endsection
