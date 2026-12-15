@extends('layouts.admin')

@section('title', $user->role === 'participant' ? 'Edit Participant Profile' : 'Edit User')
@section('subtitle', $user->role === 'participant' ? 'Update participant identity and academic details' : 'Update account and organization information')

@section('content')
    @php
        $isOfficeAccount = in_array($user->role, \App\Models\User::OFFICE_ACCOUNT_ROLES, true);
        $canChangeOrganizationLogo = in_array($user->role, \App\Models\User::ORGANIZATION_LOGO_ROLES, true);
        $canChangeOrganizationDescription = in_array($user->role, \App\Models\User::ORGANIZATION_PROFILE_ROLES, true);
        $canManageProfilePhoto = auth()->user()->role === 'celp_head' && $user->id !== auth()->id();
        $userProfilePhotoUrl = $user->profilePhotoUrl();
        $changeOriginals = $canChangeOrganizationLogo ? ['remove_org_logo' => '0'] : [];
        if ($canChangeName) {
            $changeOriginals += [
                'first_name' => $user->first_name ?: $user->name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'suffix' => $user->suffix,
            ];
        }
        if ($canChangeEmail) {
            $changeOriginals['email'] = $user->email;
        }
        if ($canChangeContactNumber) {
            $changeOriginals['mobile_number'] = $user->mobile_number;
        }
        if ($user->role === 'participant') {
            $changeOriginals['id_number'] = $user->id_number;
        }
        if ($user->role === 'participant' && $canEditAcademics) {
            foreach (\App\Support\AcademicCatalog::PROFILE_FIELDS as $field) {
                $changeOriginals[$field] = $user->{$field};
            }
        }
        if ($user->role !== 'participant') {
            $changeOriginals += [
                'organization_name' => $user->organization_name,
            ];
        }
        if ($canChangeOrganizationDescription) {
            $changeOriginals['org_description'] = $user->org_description;
        }
        if ($user->role === 'student_org') {
            $changeOriginals['org_acronym'] = $user->org_acronym;
        }
        if ($isOfficeAccount) {
            $changeOriginals['office_acronym'] = $user->office_acronym;
        }
    @endphp
    <style>
        .cu-form-shell { width:100%; max-width:1120px; margin-inline:auto; }
        .cu-access-card { width:100%; max-width:1120px; margin:18px auto 0; padding:24px; }
        .cu-form-card { padding:0; overflow:hidden; border:1px solid #e2e8e5; border-radius:18px; box-shadow:0 12px 32px rgba(16,58,48,.08); }
        .cu-section { padding:28px 32px; }
        .cu-section + .cu-section { border-top:1px solid #e5e7eb; }
        .cu-section-head { display:flex; align-items:flex-start; gap:0; margin-bottom:22px; }
        .cu-section-title { font-size:1.2rem; font-weight:700; color:#123d32; letter-spacing:-.015em; margin:0; }
        .cu-section-sub { font-size:.96rem; color:#52665d; margin-top:4px; line-height:1.5; }
        .cu-grid { display:grid; gap:18px; }
        .cu-grid-2 { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .cu-grid-3 { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .cu-field { min-width:0; }
        .cu-field-wide { grid-column:1/-1; }
        .cu-contact { margin-top:24px; padding-top:24px; border-top:1px solid #edf2ef; }
        .cu-subheading { margin:0 0 16px; color:#123d32; font-size:.96rem; font-weight:700; }
        .cu-section-top { display:flex; align-items:flex-start; justify-content:space-between; gap:20px; margin-bottom:22px; }
        .cu-section-top .cu-section-head { margin-bottom:0; }
        .cu-manage-link { display:inline-flex; align-items:center; gap:7px; flex-shrink:0; padding:10px 12px; border:1px solid #c9e7d7; border-radius:9px; background:#f2fbf6; color:#147352; font-size:.76rem; font-weight:650; text-decoration:none; }
        .cu-manage-link:hover { background:#e3f6ec; }
        .cu-academic-name { margin-top:10px; padding:12px 14px; border:1px solid #e2eee6; border-radius:10px; background:#f7fbf8; }
        .cu-academic-name > span { display:block; margin-bottom:5px; color:#7c9386; font-size:.69rem; font-weight:600; }
        .cu-academic-name > strong { display:block; color:#345d45; font-size:.84rem; font-weight:550; line-height:1.6; overflow-wrap:anywhere; }
        @media (max-width:1180px) { .cu-grid-3 { grid-template-columns:repeat(2,minmax(0,1fr)); } .cu-section-top { flex-wrap:wrap; gap:14px; } }
        @media (max-width:640px) { .cu-grid-2,.cu-grid-3 { grid-template-columns:1fr; } .cu-section { padding:22px 18px; } .cu-actions { padding:20px 18px !important; flex-wrap:wrap; } .cu-actions > * { justify-content:center; flex:1; } }
        .cu-field label { display:block; font-weight:650; font-size:.94rem; color:#183b31; margin-bottom:7px; line-height:1.45; }
        .cu-field input[type=text], .cu-field input[type=email], .cu-field input[type=tel], .cu-field select, .cu-field textarea {
            width:100%; min-height:48px; padding:11px 13px; border:1px solid #cbd5d1; border-radius:9px; font:inherit; font-size:16px; color:#173a30; background:#fff; transition:border-color 150ms ease,box-shadow 150ms ease;
        }
        .cu-field input:focus, .cu-field select:focus, .cu-field textarea:focus { outline:3px solid rgba(11,118,86,.15); border-color:#0b7656; }
        .cu-field input:disabled,.cu-field select:disabled { background:#f1f5f9; color:#52665d; cursor:not-allowed; }
        .cu-field .hint { font-size:.86rem; color:#52665d; margin-top:6px; line-height:1.5; }
        .cu-field .field-error { margin-top:6px; color:#b91c1c; font-size:.86rem; line-height:1.5; }
        .cu-role-pill { display:inline-flex; padding:8px 16px; border-radius:999px; font-size:0.9rem; font-weight:700; background:#eef2ff; color:#4338ca; }
        .cu-logo-drop {
            display:flex; align-items:center; gap:16px; padding:16px; border:2px dashed #cbd5e1; border-radius:16px; background:#f8fbff; cursor:pointer; transition:all 150ms ease;
        }
        .cu-logo-drop:hover, .cu-logo-drop.active { border-color:#3b82f6; background:#eff6ff; }
        .cu-logo-preview { width:56px; height:56px; border-radius:14px; background:#dbeafe; color:#1d4ed8; display:flex; align-items:center; justify-content:center; font-size:1.4rem; flex-shrink:0; overflow:hidden; }
        .cu-logo-preview img { width:100%; height:100%; object-fit:cover; }
        .cu-logo-text strong { display:block; color:#0f172a; font-size:0.92rem; }
        .cu-logo-text span { color:#52665d; font-size:0.85rem; }
        .cu-remove-logo { margin-top:12px; background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; padding:9px 16px; border-radius:10px; font-weight:700; font-size:0.85rem; cursor:pointer; }
        .cu-actions { display:flex; justify-content:flex-end; gap:12px; padding:24px 28px; background:#f8fafc; border-top:1px solid #e5e7eb; border-radius:0 0 24px 24px; }
        .cu-btn-secondary { padding:13px 24px; border-radius:12px; background:#ffffff; color:#0f172a; border:1px solid #d1d5db; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; }
        .cu-btn-primary { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-width:142px; padding:13px 26px; border-radius:12px; background:#0b6a4a; color:#ffffff; border:none; font-weight:700; cursor:pointer; }
        .cu-btn-primary:hover { background:#0f8a61; }
        .cu-btn-primary:disabled { opacity:.55; cursor:not-allowed; }
        .cu-btn-spinner { width:14px; height:14px; flex:0 0 14px; border:2px solid rgba(255,255,255,.45); border-top-color:#ffffff; border-radius:50%; animation:cu-spin .7s linear infinite; }
        .cu-btn-spinner[hidden] { display:none; }
        @keyframes cu-spin { to { transform:rotate(360deg); } }
        @media (prefers-reduced-motion: reduce) { .cu-btn-spinner { animation-duration:1.2s; } }
        .cu-unsaved-indicator { margin-right:auto; color:#8a5a00; font-size:.8rem; font-weight:650; }
        .cu-top-navigation { margin-bottom:14px; }
        .cu-back-link { display:inline-flex; align-items:center; gap:7px; padding:8px 12px; border:1px solid #d7e2dc; border-radius:8px; background:#fff; color:#426353; font-size:.82rem; font-weight:650; text-decoration:none; transition:background-color 150ms ease, border-color 150ms ease, color 150ms ease; }
        .cu-back-link:hover { background:#f2fbf6; border-color:#b9d8c5; color:#0b6a4a; }
        .cu-back-link:focus-visible { outline:3px solid rgba(11,149,108,.2); outline-offset:2px; }
        .cu-photo-card { display:flex; align-items:center; gap:18px; margin-top:18px; padding:22px 24px; border:1px solid #e2e8e5; border-radius:18px; box-shadow:0 12px 32px rgba(16,58,48,.08); }
        .cu-photo-current { display:grid; place-items:center; width:78px; height:78px; flex:0 0 78px; overflow:hidden; border:1px solid #d8e9df; border-radius:50%; background:#f0f8f3; }
        .cu-photo-current img { width:100%; height:100%; object-fit:cover; }
        .cu-photo-copy { min-width:0; flex:1; }
        .cu-photo-title { margin:0; color:#123d32; font-size:.98rem; font-weight:800; }
        .cu-photo-help { margin:4px 0 0; color:#64756d; font-size:.82rem; line-height:1.55; }
        .cu-photo-controls { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-top:12px; }
        .cu-photo-button { display:inline-flex; align-items:center; justify-content:center; min-height:38px; padding:8px 12px; border:1px solid #cfe2d7; border-radius:9px; background:#f5fbf7; color:#0b6a4a; font:inherit; font-size:.8rem; font-weight:750; cursor:pointer; }
        .cu-photo-button:hover { background:#eaf6ef; }
        .cu-photo-button-primary { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
        .cu-photo-button-primary:hover { background:#09583e; }
        .cu-photo-button-danger { border-color:#fecaca; background:#fff7f7; color:#b91c1c; }
        .cu-photo-status { margin:7px 0 0; color:#64756d; font-size:.78rem; }
        .cu-photo-status[hidden] { display:none; }
        .cu-access-layout { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:24px; }
        .cu-access-copy { min-width:0; }
        .cu-access-form { flex-shrink:0; max-width:100%; }
        .cu-access-form .cu-btn-secondary { white-space:nowrap; }
        .cu-crop-dialog { width:min(440px,calc(100vw - 28px)); max-width:none; max-height:calc(100dvh - 28px); padding:22px; border:1px solid #dce8e1; border-radius:18px; color:#123d32; box-shadow:0 24px 64px rgba(15,23,42,.25); }
        .cu-crop-dialog::backdrop { background:rgba(10,29,23,.56); }
        .cu-crop-title { margin:0; font-size:1.08rem; font-weight:800; }
        .cu-crop-frame { position:relative; width:min(100%,320px); aspect-ratio:1; margin:18px auto 12px; overflow:hidden; border:2px solid #0b7656; border-radius:14px; background:#e7eee9; touch-action:none; cursor:grab; }
        .cu-crop-frame:active { cursor:grabbing; }
        .cu-crop-frame img { position:absolute; max-width:none; max-height:none; user-select:none; -webkit-user-drag:none; pointer-events:none; }
        .cu-crop-zoom { display:grid; grid-template-columns:auto minmax(0,1fr) 48px; align-items:center; gap:10px; color:#42574e; font-size:.82rem; font-weight:700; }
        .cu-crop-zoom input { width:100%; accent-color:#0b7656; }
        .cu-crop-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:18px; }
        @media(max-width:640px) { .cu-photo-card { align-items:flex-start; flex-wrap:wrap; padding:18px; } .cu-photo-copy { flex-basis:calc(100% - 98px); } .cu-photo-controls { margin-left:96px; } .cu-access-layout { grid-template-columns:1fr; gap:16px; } .cu-access-form, .cu-access-form .cu-btn-secondary { width:100%; } .cu-access-form .cu-btn-secondary { white-space:normal; } }
    </style>

    <div class="cu-form-shell cu-top-navigation">
        <a href="{{ route('users.index') }}" class="cu-back-link" data-profile-back>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 5 8 12l7 7M9 12h11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Back to Manage Accounts</span>
        </a>
    </div>

    @if(session('status'))
        <div class="card cu-form-shell cu-feedback" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:16px 20px; margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="card cu-form-shell cu-feedback" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:16px 20px; margin-bottom:20px">
            {{ session('error') }}
        </div>
    @endif
    @if(session('conflict'))
        <div class="card cu-form-shell cu-feedback" style="border-left:4px solid #d97706; background:#fffbeb; color:#92400e; padding:16px 20px; margin-bottom:20px">
            <strong style="display:block; margin-bottom:4px">Conflict detected</strong>
            {{ session('conflict') }}
        </div>
    @endif
    @if(session('email_change_warning'))
        <div class="card cu-form-shell cu-feedback" style="border-left:4px solid #d97706; background:#fffbeb; color:#92400e; padding:16px 20px; margin-bottom:20px">
            {{ session('email_change_warning') }}
        </div>
    @endif

    @if($errors->any())
        <div class="card cu-form-shell cu-feedback" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:16px 20px; margin-bottom:20px">
            <div style="font-weight:700; margin-bottom:6px">Please fix the following:</div>
            <ul style="margin:0; padding-left:18px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('users.update', $user) }}" enctype="multipart/form-data" novalidate class="cu-form-shell"
          data-change-detection
          data-change-originals="{{ base64_encode(json_encode($changeOriginals)) }}"
          data-profile-confirm
          data-confirm
          data-confirm-title="Save changes?"
          @if($user->role === 'participant') data-confirm-body="Are you sure you want to update this participant's profile? Please review the changes before confirming."
          @else data-confirm-body="Are you sure you want to update this account's profile? Please review the changes before confirming."
          @endif
          data-confirm-note="This update will be recorded in the system's audit logs."
          data-confirm-ok="Confirm &amp; Save"
          data-confirm-cancel="Cancel"
          data-confirm-tone="success"
          data-confirm-navigation
          data-confirm-navigation-title="Leave profile editing?"
          data-confirm-navigation-body="You have unsaved changes. If you leave now, they will be lost."
          data-confirm-navigation-ok="Discard Changes"
          data-confirm-navigation-cancel="Keep Editing"
          data-confirm-navigation-tone="danger"
          @if($user->role === 'participant' && $canEditAcademics) data-participant-academics data-participant-account="1" @endif>
        @csrf
        @if($canChangeOrganizationLogo)<input type="hidden" name="remove_org_logo" id="cu-remove-org-logo" value="0">@endif
        <input type="hidden" name="_profile_version" value="{{ old('_profile_version', $user->updated_at?->toISOString()) }}" data-change-ignore>

        <div class="card cu-form-card">
            <div class="cu-section">
                <div class="cu-section-head">
                    <div>
                        <h3 class="cu-section-title">Account details</h3>
                        <div class="cu-section-sub">Review the account holder's identity and contact information.</div>
                    </div>
                </div>

                <div class="cu-grid cu-grid-3">
                    <div class="cu-field">
                        <label @if($canChangeName) for="first_name" @endif>{{ $canChangeName ? 'First name' : 'Name' }}</label>
                        @if($canChangeName)
                            <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $user->first_name ?: $user->name) }}" autocomplete="given-name" required>
                        @else
                            <input type="text" value="{{ $user->name }}" disabled>
                        @endif
                    </div>
                    @if($canChangeName)
                        <div class="cu-field">
                            <label for="middle_name">Middle name</label>
                            <input type="text" id="middle_name" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" autocomplete="additional-name">
                        </div>
                        <div class="cu-field">
                            <label for="last_name">Last name</label>
                            <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" autocomplete="family-name">
                        </div>
                        <div class="cu-field">
                            <label for="suffix">Suffix</label>
                            <input type="text" id="suffix" name="suffix" value="{{ old('suffix', $user->suffix) }}" autocomplete="honorific-suffix">
                        </div>
                    @endif
                    @if($user->role === 'participant')
                        <div class="cu-field">
                            <label for="id_number" id="id_number_label">{{ $user->idNumberLabel() }} <span style="color:#b91c1c">*</span></label>
                            <input type="text" id="id_number" name="id_number" value="{{ old('id_number', $user->id_number) }}" maxlength="50" autocomplete="off" required>
                            <div class="hint">Required for matching this participant to the attendance CSV roster. Keep leading zeros; letters and numbers are accepted.</div>
                        </div>
                    @endif
                    <div class="cu-field">
                        <label>Role</label>
                        <div><span class="cu-role-pill">{{ ucwords(str_replace('_', ' ', $user->role)) }}</span></div>
                    </div>
                </div>

                <div class="cu-contact">
                    <h4 class="cu-subheading">Contact information</h4>
                    <div class="cu-grid cu-grid-2">
                        <div class="cu-field">
                            <label for="email">Email address</label>
                            @if($canChangeEmail)
                                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                                <div class="hint">A new email address requires verification at the next sign-in. The previous address will be notified.</div>
                            @else
                                <input type="email" id="email" value="{{ $user->email }}" disabled>
                            @endif
                        </div>
                        @if($canChangeEmail)
                            <div class="cu-field">
                                <label for="email_confirmation">Confirm new email</label>
                                <input type="email" id="email_confirmation" name="email_confirmation" value="{{ old('email_confirmation') }}" autocomplete="email">
                                <div class="hint">Required only when changing the email address.</div>
                            </div>
                        @endif
                        @if($canChangeContactNumber)
                            <div class="cu-field">
                                <label for="mobile_number">Contact number</label>
                                <input type="tel" id="mobile_number" name="mobile_number" value="{{ old('mobile_number', $user->mobile_number) }}" inputmode="tel" autocomplete="tel" placeholder="+63 917 123 4567">
                                <div class="hint">Optional. Use a Philippine mobile number; changing it clears verification until the account holder verifies it.</div>
                                @error('mobile_number')<div class="field-error">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @if($workflowAssignment)
                <section class="cu-section" aria-labelledby="workflow-assignment-title">
                    <div class="cu-section-head">
                        <div>
                            <h3 class="cu-section-title" id="workflow-assignment-title">Workflow Assignment</h3>
                            <p class="cu-section-sub">Current responsibility for this account’s proposal review stage.</p>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:16px 18px;border:1px solid #e2e9e5;border-radius:12px;background:#f8fbf9">
                        <div>
                            <strong style="display:block;color:#102b23">{{ $workflowAssignment['label'] }}</strong>
                            <span style="display:block;margin-top:4px;color:#61736d;font-size:.88rem">
                                {{ $workflowAssignment['is_assigned'] ? 'This account is the current reviewer for this stage.' : 'This account is not currently assigned. It remains active and can still sign in after a reassignment.' }}
                            </span>
                        </div>
                        <a href="{{ route('workflow-assignments.index') }}" class="cu-manage-link"><x-ui-icon name="arrow-right" :size="16" /> View workflow assignments</a>
                    </div>
                </section>
            @endif

            @if($user->role === 'participant')
            <div class="cu-section">
                <div class="cu-section-top">
                    <div class="cu-section-head">
                        <div><h3 class="cu-section-title">Participant details</h3><p class="cu-section-sub" style="margin-bottom:0">Update the college and program shown on attendance reports.</p></div>
                    </div>
                    @if($canEditAcademics)<a class="cu-manage-link" href="{{ route('academic-catalog.index') }}"><x-ui-icon name="settings" :size="16" />Manage colleges &amp; programs</a>@endif
                </div>
                @if($canEditAcademics)
                    <input type="hidden" name="academic_details" value="1">
                    <div class="cu-grid cu-grid-2">
                        <div class="cu-field">
                            <label for="participant_type">Participant type</label>
                            <select id="participant_type" name="participant_type" required>
                                <option value="">Choose participant type</option>
                                @foreach(\App\Models\User::PARTICIPANT_TYPES as $value => $label)<option value="{{ $value }}" @selected(old('participant_type', $user->participant_type) === $value)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="cu-field">
                            <label for="affiliation" id="affiliation_label">College / Department</label>
                            @include('partials.academic_select', ['academicField' => 'affiliation', 'academicCurrent' => $user->affiliation, 'academicCompact' => true])
                        </div>
                        <div class="cu-field cu-field-wide" id="program-field">
                            <label for="program" id="program_label">Program</label>
                            @include('partials.academic_select', ['academicField' => 'program', 'academicCurrent' => $user->program, 'academicCompact' => true])
                        </div>
                        <div class="cu-field" id="employment-field">
                            <label for="employment_type">Employment type</label>
                            <select id="employment_type" name="employment_type"><option value="">Choose employment type</option>@foreach(\App\Models\User::EMPLOYMENT_TYPES as $value => $label)<option value="{{ $value }}" @selected(old('employment_type', $user->employment_type) === $value)>{{ $label }}</option>@endforeach</select>
                        </div>
                        <div class="cu-field" id="year-field">
                            <label for="year_graduated">Year graduated</label>
                            <input type="text" id="year_graduated" name="year_graduated" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" value="{{ old('year_graduated', $user->year_graduated) }}">
                        </div>
                    </div>
                @else
                    <p class="cu-section-sub">{{ $user->participantTypeLabel() ?: 'Type not specified' }} · {{ $user->affiliation ?: 'College / department not specified' }} · {{ $user->program ?: 'Program not specified' }}</p>
                    <p class="cu-section-sub">Contact CELP staff to correct these details.</p>
                @endif
            </div>
            @else
            <div class="cu-section">
                <div class="cu-section-head">
                    <div>
                        <h3 class="cu-section-title">{{ $isOfficeAccount ? 'Office information' : 'Organization information' }}</h3>
                        <div class="cu-section-sub">{{ $isOfficeAccount ? 'The full office name and optional acronym appear in Manage Accounts.' : 'Shown on the organization account and to CELP reviewers.' }}</div>
                    </div>
                </div>

                <div class="cu-field">
                    <label for="organization_name">{{ $user->role === 'student_org' ? 'Student Organization Name' : 'Organization / Offices' }}</label>
                    <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name', $user->organization_name) }}">
                </div>

                @if($user->role === 'student_org')
                    <div class="cu-field" style="margin-top:18px">
                        <label for="org_acronym">Organization Acronym <span style="color:#b91c1c">*</span></label>
                        <input type="text" id="org_acronym" name="org_acronym" value="{{ old('org_acronym', $user->org_acronym) }}" maxlength="32" placeholder="e.g., SYCOMP or UBSA" autocomplete="off" required>
                        <div class="hint">Use the organization’s short identifier. It will be saved in uppercase.</div>
                    </div>
                @endif

                @if($isOfficeAccount)
                    <div class="cu-field" style="margin-top:18px">
                        <label for="office_acronym">Office Acronym <span style="color:#64748b;font-weight:500">(optional)</span></label>
                        <input type="text" id="office_acronym" name="office_acronym" value="{{ old('office_acronym', $user->office_acronym) }}" maxlength="32" placeholder="e.g., CELP or CSA" autocomplete="off">
                        <div class="hint">Use the office's short identifier. It will be saved in uppercase.</div>
                        @error('office_acronym')<div style="margin-top:6px;color:#b91c1c;font-size:.82rem">{{ $message }}</div>@enderror
                    </div>
                @endif

                @if($canChangeOrganizationLogo)
                <div class="cu-field" style="margin-top:18px">
                    <label for="org_logo">{{ $isOfficeAccount ? 'Office logo' : 'Organization logo' }}</label>
                    <input id="org_logo" type="file" name="org_logo" accept="image/*" style="display:none">
                    <div id="cu-logo-drop" class="cu-logo-drop">
                        <div class="cu-logo-preview" id="cu-logo-preview">
                            @if($user->orgLogoUrl())
                                <img src="{{ $user->orgLogoUrl() }}" alt="Current logo">
                            @else
                                🏢
                            @endif
                        </div>
                        <div class="cu-logo-text">
                            <strong id="cu-logo-name">{{ $user->orgLogoUrl() ? 'Click to replace the logo' : 'Click to upload a logo' }}</strong>
                            <span>Shown on the {{ $isOfficeAccount ? 'office' : 'organization' }} profile. The account profile photo is separate. PNG, JPG, or WebP, up to 2 MB.</span>
                        </div>
                    </div>
                    @if($user->orgLogoUrl())
                        <button type="button" class="cu-remove-logo" id="cu-remove-logo">
                            Remove current logo
                        </button>
                    @endif
                </div>
                @endif

                @if($canChangeOrganizationDescription)
                <div class="cu-field" style="margin-top:18px">
                    <label for="org_description">Description</label>
                    <textarea id="org_description" name="org_description" rows="4" maxlength="300" placeholder="What the organization does, who it's for">{{ old('org_description', $user->org_description) }}</textarea>
                    <div class="hint">Max 300 characters.</div>
                </div>
                @endif
            </div>
            @endif

            <div class="cu-actions">
                <span class="cu-unsaved-indicator" data-change-indicator hidden aria-live="polite">You have unsaved changes</span>
                <button type="submit" class="cu-btn-primary" data-change-submit disabled data-change-submit-saving-label="Saving changes...">
                    <span class="cu-btn-spinner" data-change-submit-spinner hidden aria-hidden="true"></span>
                    <span data-change-submit-label>Save changes</span>
                </button>
            </div>
        </div>
    </form>

    @if($canManageProfilePhoto)
        <section class="card cu-form-shell cu-photo-card" aria-labelledby="managed-photo-title">
            <div class="cu-photo-current" id="cu-profile-photo-preview">
                <x-profile-avatar :name="$user->name" :photo-url="$userProfilePhotoUrl" :size="76" :viewable="true" />
            </div>
            <div class="cu-photo-copy">
                <h3 class="cu-photo-title" id="managed-photo-title">Profile photo</h3>
                <p class="cu-photo-help">CELP Head can replace or remove this photo. Crop it to a square before saving. JPG, PNG, or WebP, up to 2 MB.</p>
                <form id="managed-profile-photo-form" method="POST" action="{{ route('users.profile-photo.update', $user) }}" enctype="multipart/form-data">
                    @csrf
                    <input id="managed-profile-photo-input" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" hidden>
                    <div class="cu-photo-controls">
                        <button class="cu-photo-button" type="button" id="managed-photo-choose">Choose photo</button>
                        @if($userProfilePhotoUrl)
                            <button class="cu-photo-button" type="button" id="managed-photo-crop-current">Crop current photo</button>
                        @endif
                        <button class="cu-photo-button cu-photo-button-primary" type="submit" id="managed-photo-save" disabled>Save photo</button>
                    </div>
                    <p class="cu-photo-status" id="managed-photo-status" role="status" aria-live="polite">Choose a photo, then position and crop it before saving.</p>
                    @error('profile_photo')<p class="cu-photo-status" role="alert" style="color:#b91c1c">{{ $message }}</p>@enderror
                </form>
                @if($userProfilePhotoUrl)
                    <form method="POST" action="{{ route('users.profile-photo.destroy', $user) }}" style="display:inline-flex; margin-top:8px" data-confirm
                          data-confirm-title="Remove profile photo?"
                          data-confirm-body="{{ $user->name }} will return to an initials avatar."
                          data-confirm-name="{{ $user->name }}"
                          data-confirm-ok="Remove photo"
                          data-confirm-cancel="Keep photo"
                          data-confirm-tone="warning">
                        @csrf
                        @method('DELETE')
                        <button class="cu-photo-button cu-photo-button-danger" type="submit">Remove photo</button>
                    </form>
                @endif
            </div>
        </section>

        <dialog class="cu-crop-dialog" id="managed-photo-crop-dialog" aria-labelledby="managed-photo-crop-title">
            <h2 class="cu-crop-title" id="managed-photo-crop-title">Adjust profile photo</h2>
            <p class="cu-photo-help">Drag to position the photo and use the slider to zoom.</p>
            <div class="cu-crop-frame" id="managed-photo-crop-frame" tabindex="0" aria-label="Photo crop area; drag to reposition">
                <img id="managed-photo-crop-image" alt="Photo crop preview">
            </div>
            <label class="cu-crop-zoom" for="managed-photo-crop-zoom">
                <span>Zoom</span>
                <input id="managed-photo-crop-zoom" type="range" min="1" max="3" step="0.01" value="1">
                <output id="managed-photo-crop-output">100%</output>
            </label>
            <div class="cu-crop-actions">
                <button class="cu-photo-button" type="button" id="managed-photo-crop-cancel">Cancel</button>
                <button class="cu-photo-button cu-photo-button-primary" type="button" id="managed-photo-crop-apply">Apply crop</button>
            </div>
        </dialog>
    @endif

    {{-- Recovery path when the credential email never arrived. Nobody but the
         account holder knows the password, so this is the only way back in. --}}
    @if($user->id !== auth()->id())
        <div class="card cu-form-shell cu-access-card">
            <div class="cu-access-layout">
                <div class="cu-access-copy">
                    <h3 style="margin:0 0 6px; font-size:1rem; color:#0f172a">Sign-in access</h3>
                    <div style="color:#52665d; font-size:0.9rem; line-height:1.6">
                        @if($user->must_change_password)
                            This account still has an unused temporary password and hasn't set its own yet.
                        @else
                            This account has set its own password.
                        @endif
                        Issue a new temporary password if the original email never arrived — it is
                        emailed to <strong>{{ $user->email }}</strong> and must be replaced at next sign-in.
                    </div>
                    @error('reset')
                        <div style="margin-top:10px; padding:10px 13px; border-radius:9px; background:#fef2f2;
                                    border:1px solid #fecaca; color:#b91c1c; font-size:0.86rem">{{ $message }}</div>
                    @enderror
                </div>

                <form class="cu-access-form" method="POST" action="{{ route('users.password.reset', $user) }}"
                      data-confirm
                      data-confirm-title="Issue a new temporary password?"
                      data-confirm-body="{name}'s current password stops working immediately, and a new one is emailed to them."
                      data-confirm-name="{{ $user->name }}"
                      data-confirm-note="They must set their own password at next sign-in."
                      data-confirm-ok="Send new password"
                      data-confirm-cancel="Cancel">
                    @csrf
                    <button type="submit" class="cu-btn-secondary" style="cursor:pointer">Email a new temporary password</button>
                </form>
            </div>
        </div>
    @endif

    @if($user->role === 'participant' && $canEditAcademics)<script src="@versionedAsset('js/participant-academics.js')" defer></script>@endif
    <script src="@versionedAsset('js/profile-change-detection.js')" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const logoInput = document.getElementById('org_logo');
            const logoDrop = document.getElementById('cu-logo-drop');
            const logoPreview = document.getElementById('cu-logo-preview');
            const logoName = document.getElementById('cu-logo-name');
            const removeLogoInput = document.getElementById('cu-remove-org-logo');
            const removeLogoButton = document.getElementById('cu-remove-logo');
            if (!logoInput || !logoDrop) return;
            const originalLogoName = logoName.textContent;
            const originalLogoPreview = logoPreview.innerHTML;

            logoDrop.addEventListener('click', () => logoInput.click());

            const showLogo = (file) => {
                removeLogoInput.value = '0';
                if (removeLogoButton) {
                    removeLogoButton.hidden = true;
                }
                logoName.textContent = file.name;
                const reader = new FileReader();
                reader.onload = (e) => { logoPreview.innerHTML = `<img src="${e.target.result}" alt="Logo preview">`; };
                reader.readAsDataURL(file);
            };

            if (removeLogoButton) {
                removeLogoButton.addEventListener('click', () => {
                    const removalPending = removeLogoInput.value === '1';
                    removeLogoInput.value = removalPending ? '0' : '1';
                    removeLogoButton.textContent = removalPending ? 'Remove current logo' : 'Undo logo removal';
                    logoName.textContent = removalPending ? originalLogoName : 'Logo will be removed when you save';
                    logoPreview.innerHTML = removalPending ? originalLogoPreview : '🏢';
                });
            }

            logoInput.addEventListener('change', () => {
                if (logoInput.files.length) showLogo(logoInput.files[0]);
            });

            logoDrop.addEventListener('dragover', (e) => { e.preventDefault(); logoDrop.classList.add('active'); });
            logoDrop.addEventListener('dragleave', () => logoDrop.classList.remove('active'));
            logoDrop.addEventListener('drop', (e) => {
                e.preventDefault();
                logoDrop.classList.remove('active');
                if (e.dataTransfer.files.length) {
                    const dt = new DataTransfer();
                    dt.items.add(e.dataTransfer.files[0]);
                    logoInput.files = dt.files;
                    showLogo(logoInput.files[0]);
                }
            });
        });
    </script>
    @if($canManageProfilePhoto)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('managed-profile-photo-form');
                const input = document.getElementById('managed-profile-photo-input');
                const chooseButton = document.getElementById('managed-photo-choose');
                const cropCurrentButton = document.getElementById('managed-photo-crop-current');
                const saveButton = document.getElementById('managed-photo-save');
                const status = document.getElementById('managed-photo-status');
                const preview = document.getElementById('cu-profile-photo-preview');
                const dialog = document.getElementById('managed-photo-crop-dialog');
                const frame = document.getElementById('managed-photo-crop-frame');
                const cropImage = document.getElementById('managed-photo-crop-image');
                const zoomInput = document.getElementById('managed-photo-crop-zoom');
                const zoomOutput = document.getElementById('managed-photo-crop-output');
                const currentPhotoUrl = @json($userProfilePhotoUrl);

                if (!form || !input || !dialog || !frame || !cropImage) return;

                const state = { ready: false, scale: 1, baseScale: 1, zoom: 1, x: 0, y: 0, drag: null, objectUrl: null };
                const say = (message, isError = false) => {
                    status.textContent = message;
                    status.style.color = isError ? '#b91c1c' : '#64756d';
                };

                const clampPosition = () => {
                    const frameWidth = frame.clientWidth;
                    const frameHeight = frame.clientHeight;
                    const imageWidth = cropImage.naturalWidth * state.scale;
                    const imageHeight = cropImage.naturalHeight * state.scale;
                    state.x = Math.min(0, Math.max(frameWidth - imageWidth, state.x));
                    state.y = Math.min(0, Math.max(frameHeight - imageHeight, state.y));
                };

                const renderCropImage = () => {
                    if (!state.ready) return;
                    clampPosition();
                    cropImage.style.width = `${cropImage.naturalWidth * state.scale}px`;
                    cropImage.style.height = `${cropImage.naturalHeight * state.scale}px`;
                    cropImage.style.left = `${state.x}px`;
                    cropImage.style.top = `${state.y}px`;
                };

                const setZoom = (zoom) => {
                    if (!state.ready) return;
                    const centerX = frame.clientWidth / 2;
                    const centerY = frame.clientHeight / 2;
                    const ratio = zoom / state.zoom;
                    state.x = centerX - (centerX - state.x) * ratio;
                    state.y = centerY - (centerY - state.y) * ratio;
                    state.zoom = zoom;
                    state.scale = state.baseScale * zoom;
                    zoomOutput.value = `${Math.round(zoom * 100)}%`;
                    zoomOutput.textContent = `${Math.round(zoom * 100)}%`;
                    renderCropImage();
                };

                const openCrop = (source) => {
                    if (state.objectUrl) URL.revokeObjectURL(state.objectUrl);
                    state.objectUrl = source instanceof File ? URL.createObjectURL(source) : null;
                    state.ready = false;
                    zoomInput.value = '1';
                    state.zoom = 1;
                    cropImage.onload = () => {
                        if (cropImage.naturalWidth < 256 || cropImage.naturalHeight < 256) {
                            dialog.close();
                            say('Choose a photo at least 256 by 256 pixels.', true);
                            return;
                        }
                        state.baseScale = Math.max(frame.clientWidth / cropImage.naturalWidth, frame.clientHeight / cropImage.naturalHeight);
                        state.scale = state.baseScale;
                        state.x = (frame.clientWidth - cropImage.naturalWidth * state.scale) / 2;
                        state.y = (frame.clientHeight - cropImage.naturalHeight * state.scale) / 2;
                        state.ready = true;
                        renderCropImage();
                    };
                    cropImage.onerror = () => {
                        dialog.close();
                        say('The selected image could not be opened. Choose a JPG, PNG, or WebP image.', true);
                    };
                    cropImage.src = state.objectUrl || source;
                    dialog.showModal();
                };

                chooseButton.addEventListener('click', () => input.click());
                input.addEventListener('change', () => {
                    const file = input.files?.[0];
                    input.value = '';
                    if (!file) return;
                    if (file.size > 2 * 1024 * 1024) {
                        say('Choose an image no larger than 2 MB.', true);
                        return;
                    }
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                        say('Choose a JPG, PNG, or WebP image.', true);
                        return;
                    }
                    say('Position the photo, apply the crop, then save.');
                    openCrop(file);
                });

                if (cropCurrentButton && currentPhotoUrl) {
                    cropCurrentButton.addEventListener('click', () => openCrop(currentPhotoUrl));
                }

                zoomInput.addEventListener('input', () => setZoom(Number(zoomInput.value)));
                frame.addEventListener('pointerdown', (event) => {
                    if (!state.ready) return;
                    frame.setPointerCapture(event.pointerId);
                    state.drag = { x: event.clientX, y: event.clientY, imageX: state.x, imageY: state.y };
                });
                frame.addEventListener('pointermove', (event) => {
                    if (!state.drag) return;
                    state.x = state.drag.imageX + event.clientX - state.drag.x;
                    state.y = state.drag.imageY + event.clientY - state.drag.y;
                    renderCropImage();
                });
                frame.addEventListener('pointerup', () => { state.drag = null; });
                frame.addEventListener('pointercancel', () => { state.drag = null; });
                frame.addEventListener('keydown', (event) => {
                    const amount = event.shiftKey ? 10 : 2;
                    if (event.key === 'ArrowLeft') state.x -= amount;
                    else if (event.key === 'ArrowRight') state.x += amount;
                    else if (event.key === 'ArrowUp') state.y -= amount;
                    else if (event.key === 'ArrowDown') state.y += amount;
                    else return;
                    event.preventDefault();
                    renderCropImage();
                });

                document.getElementById('managed-photo-crop-cancel').addEventListener('click', () => dialog.close());
                document.getElementById('managed-photo-crop-apply').addEventListener('click', () => {
                    if (!state.ready) return;
                    const frameSize = frame.clientWidth;
                    const sourceSize = frameSize / state.scale;
                    const canvas = document.createElement('canvas');
                    canvas.width = 512;
                    canvas.height = 512;
                    const context = canvas.getContext('2d');
                    context.drawImage(cropImage, -state.x / state.scale, -state.y / state.scale, sourceSize, sourceSize, 0, 0, 512, 512);
                    canvas.toBlob((blob) => {
                        if (!blob) {
                            say('The photo crop could not be prepared. Please try again.', true);
                            return;
                        }
                        const transfer = new DataTransfer();
                        transfer.items.add(new File([blob], 'profile-photo.jpg', { type: 'image/jpeg' }));
                        input.files = transfer.files;
                        preview.innerHTML = `<img src="${canvas.toDataURL('image/jpeg', 0.9)}" alt="Cropped profile photo preview">`;
                        saveButton.disabled = false;
                        say('Photo crop ready. Save to apply it to this account.');
                        dialog.close();
                    }, 'image/jpeg', 0.9);
                });

                form.addEventListener('submit', (event) => {
                    if (!input.files?.length) {
                        event.preventDefault();
                        say('Choose and crop a photo before saving.', true);
                    }
                });
                dialog.addEventListener('close', () => { state.drag = null; });
            });
        </script>
    @endif
@endsection
