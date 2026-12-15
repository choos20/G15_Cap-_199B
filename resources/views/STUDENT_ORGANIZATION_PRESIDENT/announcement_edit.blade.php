@extends('layouts.admin')

@section('title', 'Edit Announcement')
@section('subtitle', 'Edit activity details')

@section('content')
    @php
        $selectedCategory = old('category');
        if (! in_array($selectedCategory, ['Volunteer recruitment', 'General'], true)) {
            $selectedCategory = $announcement->category === 'Volunteer recruitment' ? 'Volunteer recruitment' : 'General';
        }
    @endphp
    <style>
        [data-category-fields][hidden] { display:none !important; }
        .ann-edit { width:100%; margin:0; display:grid; gap:16px; }
        .ann-edit-card { padding:0 !important; overflow:hidden; border:1px solid #d7e6de; border-radius:16px; background:#fff; box-shadow:0 8px 24px rgba(15,55,43,.05); }
        .ann-edit-form-body { display:grid; gap:22px; padding:28px; }
        .ann-edit-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
        .ann-edit-field label { display:block; margin-bottom:8px; color:#1b3028; font-size:.94rem; font-weight:800; }
        .ann-edit-field input, .ann-edit-field select, .ann-edit-field textarea {
            width:100%; min-height:46px; padding:11px 14px; border:1px solid #c5d6cd; border-radius:10px;
            background:#fff; color:#17231e; font:inherit; font-size:.94rem; transition:border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
        }
        .ann-edit-field input:focus, .ann-edit-field select:focus, .ann-edit-field textarea:focus { border-color:#0b7656; outline:0; background:#fbfefc; box-shadow:0 0 0 3px rgba(11,118,86,.12); }
        .ann-edit-field textarea { min-height:118px; resize:vertical; line-height:1.55; }
        .ann-edit-field input[type=file] { min-height:48px; padding:8px; background:#f8fbf9; }
        .ann-edit-field input[type=file]::file-selector-button { margin-right:10px; padding:8px 12px; border:1px solid #b9d8c7; border-radius:7px; background:#fff; color:#27624a; font:inherit; font-weight:750; cursor:pointer; }
        .ann-edit-help { margin-top:6px; color:#61746a; font-size:.81rem; line-height:1.45; }
        .ann-edit-error { margin-top:7px; color:#b42318; font-size:.84rem; font-weight:650; }
        .ann-edit-category-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        .ann-edit-category { display:flex; align-items:flex-start; gap:11px; min-height:94px; padding:16px; border:1px solid #d5e4dc; border-radius:12px; background:#fff; cursor:pointer; transition:border-color 160ms ease,background 160ms ease,box-shadow 160ms ease,transform 160ms ease; }
        .ann-edit-category:hover { border-color:#8dcab0; background:#fbfefc; }
        .ann-edit-category:has(input:checked) { border-color:#15946a; background:#f0faf5; box-shadow:0 0 0 3px rgba(21,148,106,.1); transform:translateY(-1px); }
        .ann-edit-category input { flex:0 0 auto; width:17px; height:17px; margin:2px 0 0; accent-color:#0b7656; }
        .ann-edit-category strong { display:block; color:#183b30; font-size:.94rem; }
        .ann-edit-category span span { display:block; margin-top:5px; color:#61746a; font-size:.83rem; line-height:1.45; }
        .ann-edit-hint { display:flex; gap:9px; padding:12px 14px; border:1px solid #d4e9dd; border-radius:10px; background:#effaf3; color:#46685a; font-size:.84rem; line-height:1.5; }
        .ann-edit-hint svg { flex:0 0 auto; color:#13835c; }
        .ann-edit-files { display:grid; gap:9px; margin-top:10px; }
        .ann-edit-attachment-layout { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(300px,.85fr); gap:18px; margin:0 28px; padding-top:22px; border-top:1px solid #e2ece6; }
        .ann-edit-attachment-panel { min-width:0; padding:18px; border:1px solid #d9e6df; border-radius:12px; background:#fbfefc; }
        .ann-edit-attachment-panel > .ann-edit-field { margin:0 !important; }
        .ann-edit-file { display:flex; align-items:center; gap:12px; padding:12px 14px; border:1px solid #d9e6df; border-radius:10px; background:#f8fbf9; transition:border-color 160ms ease,background 160ms ease; }
        .ann-edit-file:hover { border-color:#9fcab0; background:#fbfefc; }
        .ann-edit-file-info { flex:1; min-width:0; overflow-wrap:anywhere; color:#1d3027; font-size:.9rem; font-weight:750; }
        .ann-edit-file-info span { display:block; margin-top:3px; color:#61746a; font-size:.78rem; font-weight:500; }
        .ann-edit-file-icon { display:grid; place-items:center; width:38px; height:38px; flex:0 0 38px; overflow:hidden; border-radius:8px; background:#e3f3ea; color:#08734e; }
        .ann-edit-file-icon img { width:100%; height:100%; object-fit:cover; }
        .ann-edit-file a { color:#08734e; font-size:.84rem; font-weight:800; }
        .ann-edit-remove { padding:8px 11px; border:1px solid #f3b7b2; border-radius:8px; background:#fff; color:#b42318; font:inherit; font-size:.82rem; font-weight:800; cursor:pointer; transition:background 160ms ease,border-color 160ms ease; }
        .ann-edit-remove:hover { border-color:#dc6b61; background:#fff5f5; }
        .ann-edit-actions { display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap; margin:24px 28px 28px; padding-top:20px; border-top:1px solid #e2ece6; }
        .ann-edit-actions a, .ann-edit-actions button { min-height:43px; padding:10px 18px; border-radius:9px; font:inherit; font-size:.9rem; font-weight:800; text-decoration:none; cursor:pointer; transition:background 160ms ease,border-color 160ms ease,color 160ms ease,transform 160ms ease; }
        .ann-edit-actions a:hover, .ann-edit-actions button:hover { transform:translateY(-1px); }
        .ann-edit-back { border:1px solid #c5d6cd; background:#fff; color:#334d40; }
        .ann-edit-back:hover { border-color:#9fcab0; background:#f3faf6; }
        .ann-edit-save { border:1px solid #0b7656; background:#0b7656; color:#fff; }
        .ann-edit-save:hover { border-color:#065f46; background:#065f46; }
        @media(max-width:900px) { .ann-edit-attachment-layout { grid-template-columns:1fr; } }
        @media(max-width:680px) { .ann-edit-grid, .ann-edit-category-grid { grid-template-columns:1fr; } .ann-edit-form-body { padding:20px; } .ann-edit-attachment-layout { margin:0 20px; padding-top:20px; } .ann-edit-attachment-panel { padding:15px; } .ann-edit-actions { margin:20px; } .ann-edit-actions a, .ann-edit-actions button { flex:1 1 140px; text-align:center; } }
    </style>

    <div class="ann-edit">
        <x-back-button href="{{ route('student_org.announcements.show', $announcement) }}">Back to announcement</x-back-button>

        @if(session('status'))
            <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:15px 18px">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="card" role="alert" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:15px 18px">
                <strong>Please fix the following:</strong>
                <ul style="margin:7px 0 0; padding-left:20px">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="card ann-edit-card">
        <form id="announcement-edit-form" method="POST" action="{{ route('student_org.announcements.update', $announcement) }}" enctype="multipart/form-data"
              data-confirm-navigation
              data-confirm-title="Leave announcement editing?"
              data-confirm-body="You have unsaved changes. If you leave now, they will be lost."
              data-confirm-tone="danger"
              data-confirm-ok="Leave page"
              data-confirm-cancel="Keep editing">
            @csrf
            @method('PUT')

            <div class="ann-edit-form-body">
                <fieldset style="border:0; margin:0; padding:0">
                    <legend style="display:block; margin-bottom:9px; color:#203b32; font-size:.89rem; font-weight:750">Announcement type</legend>
                    <div class="ann-edit-category-grid">
                        <label class="ann-edit-category">
                            <input type="radio" name="category" value="Volunteer recruitment" required @checked($selectedCategory === 'Volunteer recruitment')>
                            <span><strong>Volunteer recruitment</strong><span>Invite participants to apply for an approved activity.</span></span>
                        </label>
                        <label class="ann-edit-category">
                            <input type="radio" name="category" value="General" required @checked($selectedCategory === 'General') @disabled($announcement->category === 'Volunteer recruitment')>
                            <span><strong>General announcement</strong><span>Share news and reminders, with an optional activity link.</span></span>
                        </label>
                    </div>
                    @error('category')<div class="ann-edit-error">{{ $message }}</div>@enderror
                </fieldset>

                <div class="ann-edit-hint" role="status" aria-live="polite">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span id="edit-category-hint"></span>
                </div>

                <div class="ann-edit-field" data-category-fields="linked-activity">
                    <label for="project_id">Link an approved activity <span style="font-weight:500; color:#74857d">(optional for general announcements)</span></label>
                    <select id="project_id" name="project_id" @disabled($announcement->category === 'Volunteer recruitment')>
                        <option value="">No linked activity</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('project_id', $announcement->project_id) === (string) $project->id)>
                                {{ $project->title }} &mdash; {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                            </option>
                        @endforeach
                    </select>
                    @if($announcement->category === 'Volunteer recruitment')
                        <input type="hidden" name="project_id" value="{{ $announcement->project_id }}">
                    @endif
                    <div class="ann-edit-help" id="edit-project-help">Select the approved activity participants will apply to.</div>
                    @error('project_id')<div class="ann-edit-error">{{ $message }}</div>@enderror
                </div>

                <div class="ann-edit-grid">
                    <div class="ann-edit-field" style="grid-column:1/-1">
                        <label for="title">Title</label>
                        <input id="title" name="title" type="text" maxlength="255" required value="{{ old('title', $announcement->title) }}" placeholder="Give your announcement a clear title">
                        @error('title')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" style="grid-column:1/-1">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" maxlength="300" placeholder="Add the details participants need to know">{{ old('description', $announcement->description) }}</textarea>
                        <div class="ann-edit-help">Maximum 300 characters.</div>
                        @error('description')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" data-category-fields="recruitment">
                        <label for="slots_needed">Volunteers needed <span style="color:#b91c1c">*</span></label>
                        <input id="slots_needed" name="slots_needed" type="number" min="1" step="1" value="{{ old('slots_needed', $announcement->slots_needed) }}">
                        <div class="ann-edit-help">Enter how many volunteers your activity needs. This cannot be less than the volunteers already approved.</div>
                        @error('slots_needed')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" data-category-fields="recruitment">
                        <label for="application_deadline">Application deadline</label>
                        <input id="application_deadline" name="application_deadline" type="datetime-local"
                               min="{{ $announcement->application_deadline && $announcement->application_deadline->isPast() ? $announcement->application_deadline->timezone('Asia/Manila')->format('Y-m-d\TH:i') : now('Asia/Manila')->format('Y-m-d\TH:i') }}"
                               max="{{ now('Asia/Manila')->addYear()->startOfMinute()->format('Y-m-d\TH:i') }}"
                               value="{{ old('application_deadline', $announcement->application_deadline?->timezone('Asia/Manila')->format('Y-m-d\TH:i')) }}">
                        <div class="ann-edit-help">Choose the date and time applications close, or leave blank for no deadline.</div>
                        @error('application_deadline')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" data-category-fields="recruitment">
                        <label for="event_date">Event date &amp; time</label>
                        <input id="event_date" name="event_date" type="datetime-local"
                               min="{{ now('Asia/Manila')->format('Y-m-d\TH:i') }}"
                               value="{{ old('event_date', $announcement->event_date?->format('Y-m-d\TH:i')) }}">
                        <div class="ann-edit-help">
                            @if($announcement->event_date && $announcement->event_date->isPast())
                                This announcement already has a past event date. Leave it unchanged to save other edits, or select a future date.
                            @else
                                Optional. Must be now or in the future.
                            @endif
                        </div>
                        @error('event_date')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" data-category-fields="recruitment">
                        <label for="event_location">Event location</label>
                        <input id="event_location" name="event_location" type="text" maxlength="255" value="{{ old('event_location', $announcement->event_location) }}">
                        @error('event_location')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" data-category-fields="recruitment">
                        <label for="latitude">Map latitude <span style="font-weight:400; color:#52665d">(optional)</span></label>
                        <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $announcement->latitude) }}">
                        @error('latitude')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="ann-edit-field" data-category-fields="recruitment">
                        <label for="longitude">Map longitude <span style="font-weight:400; color:#52665d">(optional)</span></label>
                        <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $announcement->longitude) }}">
                        @error('longitude')<div class="ann-edit-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div style="height:1px; background:#e9efec"></div>
            </div>
        </form>

            <div class="ann-edit-attachment-layout">
                <section class="ann-edit-attachment-panel" aria-labelledby="current-attachments-heading">
                    <div class="ann-edit-field">
                        <label id="current-attachments-heading">Current attachments ({{ $announcement->attachments->count() }}/5)</label>
                        @if($announcement->attachments->isEmpty())
                            <div class="ann-edit-help">No files are currently attached.</div>
                        @else
                            <div class="ann-edit-files">
                                @foreach($announcement->attachments as $attachment)
                                    @php($attachmentIsImage = str_starts_with((string) $attachment->mime_type, 'image/') && filled($attachment->file_path))
                                    <div class="ann-edit-file">
                                        <div class="ann-edit-file-icon">
                                            @if($attachmentIsImage)
                                                <img src="{{ asset('storage/'.$attachment->file_path) }}" alt="{{ $attachment->original_name }}" loading="lazy">
                                            @else
                                                <x-ui-icon name="file" :size="20" />
                                            @endif
                                        </div>
                                        <div class="ann-edit-file-info">
                                            {{ $attachment->original_name }}
                                            <span>{{ strtoupper(pathinfo($attachment->original_name, PATHINFO_EXTENSION)) }} &middot; {{ number_format($attachment->size / 1024 / 1024, 2) }} MB</span>
                                        </div>
                                        <a href="{{ asset('storage/'.$attachment->file_path) }}" data-file-preview data-preview-name="{{ $attachment->original_name }}">View</a>
                                        <form method="POST" action="{{ route('student_org.announcements.attachments.destroy', [$announcement, $attachment]) }}"
                                              data-confirm
                                              data-confirm-title="Remove attachment?"
                                              data-confirm-body="{name} will be removed from this announcement."
                                              data-confirm-name="{{ $attachment->original_name }}"
                                              data-confirm-ok="Remove file"
                                              data-confirm-cancel="Keep file">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return_to" value="edit">
                                            <button class="ann-edit-remove" type="submit">Remove</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <section class="ann-edit-attachment-panel" aria-labelledby="add-attachments-heading">
                    <div class="ann-edit-field">
                        <label id="add-attachments-heading" for="attachments">Add attachments</label>
                        <input id="attachments" name="attachments[]" type="file" multiple accept="image/jpeg,image/png,application/pdf" form="announcement-edit-form">
                        <div class="ann-edit-help">JPG, PNG or PDF &middot; Maximum 5MB each &middot; Up to {{ max(0, 5 - $announcement->attachments->count()) }} additional file(s).</div>
                        @error('attachments')<div class="ann-edit-error">{{ $message }}</div>@enderror
                        @foreach($errors->getMessages() as $field => $messages)
                            @if(str_starts_with($field, 'attachments.'))
                                @foreach($messages as $message)<div class="ann-edit-error">{{ $message }}</div>@endforeach
                            @endif
                        @endforeach
                        <div id="new-attachment-error" class="ann-edit-error" role="alert" style="display:none"></div>
                        <div id="new-attachment-list" class="ann-edit-files" style="display:none"></div>
                    </div>
                </section>
            </div>

            <div class="ann-edit-actions">
                <a class="ann-edit-back" href="{{ route('student_org.announcements.show', $announcement) }}">Cancel</a>
                <button class="ann-edit-save" type="submit" form="announcement-edit-form">Save changes</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const categoryInputs = document.querySelectorAll('input[name="category"]');
            const project = document.getElementById('project_id');
            const projectHelp = document.getElementById('edit-project-help');
            const categoryHint = document.getElementById('edit-category-hint');
            if (!categoryInputs.length || !project || !projectHelp || !categoryHint) return;

            const recruitmentFields = document.querySelectorAll('[data-category-fields="recruitment"]');
            const slotsNeeded = document.getElementById('slots_needed');
            const syncCategoryFields = () => {
                const isRecruitment = document.querySelector('input[name="category"]:checked')?.value === 'Volunteer recruitment';

                project.required = isRecruitment;
                slotsNeeded.required = isRecruitment;
                projectHelp.textContent = isRecruitment
                    ? 'Select the approved activity participants will apply to.'
                    : 'Optional: link this notice to an approved activity for context, or leave it unlinked for an organization-wide announcement.';
                categoryHint.textContent = isRecruitment
                    ? 'Participants can apply to volunteer through this announcement. Complete the recruitment details below.'
                    : 'This is an information-only post. It can be shared with everyone, with no volunteer application or map.';

                recruitmentFields.forEach((field) => {
                    field.hidden = !isRecruitment;
                    field.querySelectorAll('input, select, textarea, button').forEach((input) => {
                        input.disabled = !isRecruitment;
                    });
                });
            };

            categoryInputs.forEach((input) => input.addEventListener('change', syncCategoryFields));
            syncCategoryFields();
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('attachments');
            const list = document.getElementById('new-attachment-list');
            const error = document.getElementById('new-attachment-error');
            const maxFiles = {{ max(0, 5 - $announcement->attachments->count()) }};
            const selectedFiles = [];
            let previewUrls = [];

            const syncInput = () => {
                const transfer = new DataTransfer();
                selectedFiles.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;
            };

            const render = () => {
                previewUrls.forEach((url) => URL.revokeObjectURL(url));
                previewUrls = [];
                list.replaceChildren();
                list.style.display = selectedFiles.length ? 'grid' : 'none';

                selectedFiles.forEach((file, index) => {
                    const row = document.createElement('div');
                    row.className = 'ann-edit-file';
                    const info = document.createElement('div');
                    info.className = 'ann-edit-file-info';
                    info.append(document.createTextNode(file.name));
                    const size = document.createElement('span');
                    size.textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB`;
                    info.appendChild(size);
                    row.appendChild(info);

                    const preview = document.createElement('a');
                    preview.href = URL.createObjectURL(file);
                    preview.dataset.filePreview = '';
                    preview.dataset.previewName = file.name;
                    preview.textContent = 'View';
                    previewUrls.push(preview.href);
                    row.appendChild(preview);

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'ann-edit-remove';
                    remove.textContent = 'Remove';
                    remove.addEventListener('click', () => {
                        selectedFiles.splice(index, 1);
                        syncInput();
                        render();
                    });
                    row.appendChild(remove);
                    list.appendChild(row);
                });
            };

            input.addEventListener('change', () => {
                const incoming = Array.from(input.files);
                if (selectedFiles.length + incoming.length > maxFiles) {
                    error.textContent = 'You can attach no more than 5 files total. Remove an existing attachment first.';
                    error.style.display = 'block';
                } else if (incoming.some((file) => file.size > 5 * 1024 * 1024)) {
                    error.textContent = 'Each attachment must be 5MB or smaller.';
                    error.style.display = 'block';
                } else {
                    selectedFiles.push(...incoming);
                    error.textContent = '';
                    error.style.display = 'none';
                }

                syncInput();
                render();
            });
        });
    </script>
@endsection
