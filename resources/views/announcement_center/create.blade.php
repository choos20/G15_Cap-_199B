@extends('layouts.admin')

@php
    $editing = isset($announcement) && $announcement;
    $selectedProjectId = old('project_id', $announcement?->project_id);
    $selectedStatus = old('status', $announcement?->status ?: 'draft');
    $selectedPriority = old('priority', $announcement?->priority ?: 'normal');
    $selectedAudiences = old('audiences', $announcement?->audiences?->map(function ($audience) {
        return $audience->audience_key === 'specific_organization'
            ? 'specific_organization:'.$audience->target_id
            : $audience->audience_key;
    })->all() ?: []);
    $isInitiator = in_array(auth()->user()->role, \App\Services\AnnouncementCenterService::PROJECT_INITIATOR_ROLES, true);
@endphp

@section('title', $editing ? 'Edit Announcement' : 'Create Announcement')
@section('subtitle', 'Set the audience, confirm the unique recipient count, and publish safely')

@section('content')
    <div class="announcement-center-shell">
        @if($errors->any())
            <div class="alert-error" role="alert">
                <strong>Check the announcement details.</strong>
                <ul style="margin:5px 0 0 18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form id="announcement-center-form" class="announcement-center-form" method="POST" action="{{ $editing ? route('announcement_center.update', $announcement) : route('announcement_center.store') }}" enctype="multipart/form-data">
            @csrf
            @if($editing) @method('PUT') @endif
            <input type="hidden" name="status" id="announcement-center-status" value="{{ $selectedStatus }}">
            <input type="hidden" name="confirm_publish" id="announcement-center-confirm" value="0">
            <input type="hidden" name="recipient_count" id="announcement-center-recipient-count" value="">

            <section class="form-panel">
                <h3>Announcement content</h3>
                <p>Keep the message clear and readable. Human-published announcements appear under the megaphone icon only.</p>
                <div class="announcement-center-form-grid">
                    <label class="field-span-2">Title
                        <input type="text" name="title" maxlength="255" required value="{{ old('title', $announcement?->title) }}" autocomplete="off">
                    </label>
                    <label class="field-span-2">Message
                        <textarea name="description" maxlength="10000" required>{{ old('description', $announcement?->description) }}</textarea>
                    </label>
                    <label>Priority
                        <select name="priority">
                            @foreach(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $key => $label)
                                <option value="{{ $key }}" @selected($selectedPriority === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Optional attachment
                        <input type="file" name="attachments[]" multiple accept="image/jpeg,image/png,application/pdf">
                    </label>
                </div>
                @if($editing && $announcement->attachments->isNotEmpty())
                    <div style="margin-top:12px; color:#52665d; font-size:.82rem"><strong>Existing attachments:</strong> {{ $announcement->attachments->pluck('original_name')->join(', ') }}</div>
                @endif
            </section>

            <section class="form-panel">
                <h3>Target audience</h3>
                <p>{{ $isInitiator ? 'Choose an activity you own, then address only people connected to that activity.' : 'Select one or more audiences. Overlapping selections are deduplicated before publishing.' }}</p>

                <div class="announcement-center-form-grid">
                    <label class="{{ $isInitiator ? 'field-span-2' : '' }}">Related activity{{ $isInitiator ? ' (required)' : ' (optional)' }}
                        <select name="project_id" id="announcement-center-project" {{ $isInitiator ? 'required' : '' }}>
                            <option value="">{{ $isInitiator ? 'Select an activity you manage' : 'No related activity' }}</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}" @selected((string) $selectedProjectId === (string) $project->id)>{{ $project->title }} · {{ ucfirst(str_replace('_', ' ', $project->status)) }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="announcement-audience-grid" style="margin-top:14px">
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
                    <div style="margin-top:14px">
                        <div style="margin-bottom:7px; color:#1f3f32; font-size:.86rem; font-weight:800">Specific Student Organizations</div>
                        <div class="announcement-audience-grid">
                            @foreach($organizationTargets as $organization)
                                @php $specificValue = 'specific_organization:'.$organization->id; @endphp
                                <label class="announcement-audience-option">
                                    <input type="checkbox" name="audiences[]" value="{{ $specificValue }}" @checked(in_array($specificValue, $selectedAudiences, true))>
                                    <span><strong>{{ $organization->organization_name ?: $organization->name }}</strong><small>Only this organization’s account.</small></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div id="announcement-center-recipient-preview" class="announcement-recipient-preview" role="status" aria-live="polite">Choose an audience to preview the unique recipient count.</div>
            </section>

            <div class="announcement-center-actions">
                <a class="announcement-center-button" href="{{ route('announcement_center.index') }}">Cancel</a>
                <button class="announcement-center-button" type="submit" data-announcement-submit-status="draft">Save Draft</button>
                <button class="announcement-center-button is-primary" type="submit" data-announcement-submit-status="published">{{ $editing ? 'Publish Changes' : 'Publish Announcement' }}</button>
            </div>
        </form>

        <dialog id="announcement-center-confirm-dialog" class="announcement-confirm-dialog" aria-labelledby="announcement-confirm-heading">
            <div class="announcement-confirm-dialog__body">
                <h3 id="announcement-confirm-heading">Confirm publication</h3>
                <p style="color:#52665d; font-size:.88rem">This is the final check before the announcement is published.</p>
                <dl>
                    <dt>Title</dt><dd id="announcement-confirm-title">—</dd>
                    <dt>Audience</dt><dd id="announcement-confirm-audience">—</dd>
                    <dt>Activity</dt><dd id="announcement-confirm-activity">—</dd>
                    <dt>Unique recipients</dt><dd id="announcement-confirm-count">—</dd>
                </dl>
                <div class="announcement-confirm-dialog__actions">
                    <button type="button" class="announcement-center-button" data-announcement-confirm-cancel>Cancel</button>
                    <button type="button" class="announcement-center-button is-primary" data-announcement-confirm-publish>Publish</button>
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
            const countInput = document.getElementById('announcement-center-recipient-count');
            const confirmInput = document.getElementById('announcement-center-confirm');
            const dialog = document.getElementById('announcement-center-confirm-dialog');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            let pendingPublish = false;
            let previewTimer;

            const selectedAudiences = () => Array.from(form.querySelectorAll('input[name="audiences[]"]:checked')).map((input) => input.value);

            const syncEveryone = () => {
                const inputs = Array.from(form.querySelectorAll('input[name="audiences[]"]'));
                const everyone = inputs.find((input) => input.value === 'everyone');
                if (!everyone) return;
                inputs.filter((input) => input !== everyone).forEach((input) => { input.disabled = everyone.checked; });
            };

            const previewRecipients = async () => {
                window.clearTimeout(previewTimer);
                previewTimer = window.setTimeout(async () => {
                    const audiences = selectedAudiences();
                    if (!audiences.length) {
                        delete preview.dataset.audienceLabels;
                        preview.textContent = 'Choose an audience to preview the unique recipient count.';
                        countInput.value = '';
                        return;
                    }
                    const data = new FormData();
                    audiences.forEach((audience) => data.append('audiences[]', audience));
                    if (project?.value) data.append('project_id', project.value);
                    preview.textContent = 'Calculating unique recipients…';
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
                        countInput.value = payload.count;
                        preview.dataset.audienceLabels = JSON.stringify(payload.audiences || []);
                        preview.textContent = `${payload.count} unique recipient${payload.count === 1 ? '' : 's'} will receive this announcement.`;
                    } catch (error) {
                        countInput.value = '';
                        preview.textContent = error.message || 'Unable to calculate recipients.';
                        preview.classList.add('is-error');
                    }
                }, 180);
            };

            const fillConfirmation = () => {
                document.getElementById('announcement-confirm-title').textContent = form.querySelector('[name="title"]').value || 'Untitled announcement';
                let audienceLabels = selectedAudiences();
                try { audienceLabels = JSON.parse(preview.dataset.audienceLabels || '[]'); } catch (_) { /* use selected keys */ }
                document.getElementById('announcement-confirm-audience').textContent = audienceLabels.join(', ') || 'No audience selected';
                document.getElementById('announcement-confirm-activity').textContent = project?.selectedOptions?.[0]?.textContent?.trim() || 'None';
                document.getElementById('announcement-confirm-count').textContent = countInput.value || 'Not available';
            };

            form.querySelectorAll('input[name="audiences[]"]').forEach((input) => input.addEventListener('change', () => { syncEveryone(); previewRecipients(); }));
            project?.addEventListener('change', previewRecipients);
            syncEveryone();
            previewRecipients();

            form.addEventListener('submit', (event) => {
                const submitter = event.submitter;
                const status = submitter?.dataset.announcementSubmitStatus || 'draft';
                document.getElementById('announcement-center-status').value = status;
                if (status !== 'published' || pendingPublish) return;
                event.preventDefault();
                fillConfirmation();
                if (typeof dialog.showModal === 'function') dialog.showModal();
                else if (window.confirm('Publish this announcement to the calculated unique recipient count?')) {
                    confirmInput.value = '1';
                    pendingPublish = true;
                    form.requestSubmit(submitter);
                }
            });

            dialog?.querySelector('[data-announcement-confirm-cancel]')?.addEventListener('click', () => dialog.close());
            dialog?.querySelector('[data-announcement-confirm-publish]')?.addEventListener('click', () => {
                confirmInput.value = '1';
                pendingPublish = true;
                dialog.close();
                form.requestSubmit(form.querySelector('[data-announcement-submit-status="published"]'));
            });
        })();
    </script>
@endsection
