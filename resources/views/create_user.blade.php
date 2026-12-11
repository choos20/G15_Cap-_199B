@extends('layouts.admin')

@section('title', 'Create Account')
@section('subtitle', 'Create an account for your allowed role')

@section('content')
    <style>
        .cu-create-shell { width:100%; max-width:960px; margin-inline:auto; color:#183b31; font:400 1rem/1.5 system-ui,-apple-system,"Segoe UI",sans-serif; }
        .cu-create-shell .card { border:1px solid #e2e8e5; border-radius:18px; box-shadow:0 12px 32px rgba(16,58,48,.08); }
        .cu-section { padding:28px 32px; }
        .cu-section + .cu-section { border-top:1px solid #e5ebe8; }
        .cu-section-head { margin-bottom:22px; }
        .cu-section-title { margin:0; color:#123d32; font-size:1.2rem; font-weight:700; letter-spacing:-.015em; }
        .cu-section-sub { margin-top:4px; color:#52665d; font-size:.96rem; line-height:1.5; }
        .cu-required { color:#b42318; font-weight:700; }
        .cu-catalog-link { display:inline-flex; min-height:42px; align-items:center; gap:8px; margin-top:10px; padding:8px 12px; border:1px solid #83b99b; border-radius:9px; background:#e8f5ed; color:#075c43; font-size:.9rem; font-weight:650; text-decoration:none; }
        .cu-catalog-link:hover { border-color:#0b7656; background:#d8eee1; }
        .cu-catalog-link:focus-visible { outline:3px solid rgba(11,118,86,.22); outline-offset:2px; }
        .cu-required-note { margin:-10px 0 20px; color:#52665d; font-size:.875rem; }
        .cu-grid { display:grid; gap:18px 20px; }
        .cu-grid-3 { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .cu-grid-2 { grid-template-columns:repeat(2,minmax(0,1fr)); }
        @media (max-width:820px) { .cu-grid-3,.cu-grid-2 { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        @media (max-width:560px) { .cu-grid-3,.cu-grid-2 { grid-template-columns:1fr; } .cu-section { padding:22px 18px; } }
        .cu-field label { display:block; margin-bottom:7px; color:#183b31; font-size:.94rem; font-weight:650; line-height:1.45; }
        .cu-field input[type=text],.cu-field input[type=email],.cu-field input[type=password],.cu-field select,.cu-field textarea { width:100%; min-height:48px; padding:11px 13px; border:1px solid #cbd5d1; border-radius:9px; background:#fff; color:#173a30; font:inherit; transition:border-color 150ms ease,box-shadow 150ms ease; }
        .cu-field textarea { min-height:auto; }
        .cu-field input::placeholder,.cu-field textarea::placeholder { color:#6b7b75; opacity:1; }
        .cu-field input:focus,.cu-field select:focus,.cu-field textarea:focus { outline:3px solid rgba(11,118,86,.15); border-color:#0b7656; }
        .cu-field select:disabled { background:#f1f5f9; color:#52665d; cursor:not-allowed; }
        .cu-field .hint { margin-top:6px; color:#52665d; font-size:.86rem; line-height:1.45; }
        .cu-role-card { display:block; cursor:pointer; }
        .cu-role-card input { position:absolute; opacity:0; pointer-events:none; }
        .cu-role-options { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:12px; }
        .cu-role-option { display:flex; min-height:54px; align-items:center; gap:12px; padding:13px 15px; border:1px solid #d5dfda; border-radius:10px; background:#fff; color:#183b31; font-size:.96rem; line-height:1.4; transition:border-color 150ms ease,background 150ms ease; }
        .cu-role-option:hover { border-color:#9dcbb5; background:#f8fcf9; }
        .cu-role-input:checked + .cu-role-option { border-color:#0b7656; background:#eff8f2; }
        .cu-role-dot { width:18px; height:18px; border:2px solid #aabbb2; border-radius:50%; flex-shrink:0; position:relative; }
        .cu-role-input:checked + .cu-role-option .cu-role-dot { border-color:#0b7656; }
        .cu-role-input:checked + .cu-role-option .cu-role-dot::after { content:''; position:absolute; inset:3px; border-radius:50%; background:#0b7656; }
        .cu-role-input:focus-visible + .cu-role-option { outline:3px solid #84d9bc; outline-offset:2px; }
        .cu-logo-drop { display:flex; align-items:center; gap:16px; padding:16px; border:1px dashed #9dbbab; border-radius:10px; background:#f8fcf9; cursor:pointer; }
        .cu-logo-drop:hover,.cu-logo-drop.active { border-color:#0b7656; background:#eff8f2; }
        .cu-logo-preview { display:flex; width:52px; height:52px; align-items:center; justify-content:center; overflow:hidden; border-radius:10px; background:#e5f4eb; color:#0b7656; font-size:1.35rem; flex-shrink:0; }
        .cu-logo-preview img { width:100%; height:100%; object-fit:contain; background:#fff; }
        .cu-logo-text strong { display:block; color:#153b32; font-size:.96rem; }
        .cu-logo-text span { color:#52665d; font-size:.88rem; line-height:1.45; }
        .cu-actions { display:flex; justify-content:flex-end; gap:12px; padding:18px 32px; border-top:1px solid #e5ebe8; border-radius:0 0 18px 18px; background:#f8faf9; }
        .cu-btn-secondary,.cu-btn-primary { display:inline-flex; min-height:46px; align-items:center; justify-content:center; padding:11px 22px; border-radius:9px; font-size:.96rem; font-weight:650; line-height:1.2; text-decoration:none; }
        .cu-btn-secondary { border:1px solid #cbd5d1; background:#fff; color:#183b31; }
        .cu-btn-primary { border:1px solid #0b6a4a; background:#0b6a4a; color:#fff; cursor:pointer; }
        .cu-btn-primary:hover { background:#09583e; }
        @media (max-width:560px) { .cu-actions { padding:16px 18px; } }
    </style>

    @if($errors->any())
        <div class="card" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:16px 20px; margin-bottom:20px">
            <div style="font-weight:700; margin-bottom:6px">Please fix the following:</div>
            <ul style="margin:0; padding-left:18px">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data" novalidate class="cu-create-shell"
          data-participant-academics
          data-confirm-navigation
          data-confirm-title="Leave account creation?"
          data-confirm-body="You have unsaved changes. If you leave now, they will be lost."
          data-confirm-tone="danger"
          data-confirm-ok="Leave page"
          data-confirm-cancel="Keep creating">
        @csrf

        <div class="card" style="padding:0; overflow:hidden">
            <div class="cu-section">
                <div class="cu-section-head">
                    <div>
                        <h3 class="cu-section-title">A. Account role <span class="cu-required" aria-hidden="true">*</span></h3>
                        <div class="cu-section-sub">Choose which role this account will have.</div>
                    </div>
                </div>
                <p class="cu-required-note">Fields marked <span class="cu-required" aria-hidden="true">*</span> are required.</p>

                <div class="cu-role-options">
                    @foreach($allowedRoles as $roleValue => $roleLabel)
                        <label class="cu-role-card">
                            <input class="cu-role-input" type="radio" name="role" value="{{ $roleValue }}" id="role-{{ $roleValue }}" {{ old('role') === $roleValue ? 'checked' : '' }} required>
                            <span class="cu-role-option">
                                <span class="cu-role-dot"></span>
                                <span>{{ $roleLabel }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div id="organization-fields" class="cu-section" style="display:none">
                <div class="cu-section-head">
                    <div>
                        <h3 class="cu-section-title" id="organization-section-title">B. Organization / office information</h3>
                        <div class="cu-section-sub" id="organization-section-subtitle">Shown on the organization or office account and in Manage Accounts.</div>
                    </div>
                </div>

                <div class="cu-grid cu-grid-2">
                    <div class="cu-field">
                        <label for="organization_name" id="organization-name-label">Student Organization Name <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="text" id="organization_name" name="organization_name" value="{{ old('organization_name') }}">
                    </div>
                    <div class="cu-field" id="org-acronym-field" style="display:none">
                        <label for="org_acronym">Organization Acronym <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="text" id="org_acronym" name="org_acronym" value="{{ old('org_acronym') }}" maxlength="32" placeholder="e.g., SYCOMP or UBSA" autocomplete="off">
                        <div class="hint" id="org-acronym-hint">Use the organization’s short identifier. It will be saved in uppercase.</div>
                    </div>
                    <div class="cu-field" id="office-acronym-field" style="display:none">
                        <label for="office_acronym">Office Acronym <span style="color:#4b5563;font-weight:500">(optional)</span></label>
                        <input type="text" id="office_acronym" name="office_acronym" value="{{ old('office_acronym') }}" maxlength="32" placeholder="e.g., CELP or CSA" autocomplete="off">
                        <div class="hint">Use the office's short identifier. It will be saved in uppercase.</div>
                    </div>
                    <div class="cu-field" id="org-logo-field">
                        <label for="org_logo">Organization logo <span style="color:#64748b;font-weight:500">(optional)</span></label>
                        <input id="org_logo" type="file" name="org_logo" accept="image/*" style="display:none">
                        <div id="cu-logo-drop" class="cu-logo-drop">
                            <div class="cu-logo-preview" id="cu-logo-preview">🏢</div>
                            <div class="cu-logo-text">
                                <strong id="cu-logo-name">Add an official logo</strong>
                                <span>PNG, JPG, or WebP · up to 2 MB · displayed with this account</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Student organizations must be classified; colleges and
                     departments are not, so this hides for them. --}}
                <div id="classification-field" class="cu-field" style="margin-top:18px; display:none">
                    <label>Classification <span class="cu-required" aria-hidden="true">*</span></label>
                    <div class="cu-role-options" style="margin-top:8px">
                        @foreach(\App\Models\User::ORG_CLASSIFICATIONS as $value => $label)
                            <label class="cu-role-card">
                                <input type="radio" name="org_classification" value="{{ $value }}"
                                       class="cu-role-input" @checked(old('org_classification') === $value)>
                                <span class="cu-role-option">
                                    <span class="cu-role-dot"></span>
                                    <span>{{ $label }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="hint">Used to group activities by initiator type in reports.</div>
                </div>

                <div class="cu-field" id="org-description-field" style="margin-top:18px">
                    <label for="org_description">Description</label>
                    <textarea id="org_description" name="org_description" rows="3" maxlength="300" placeholder="What the organization does, who it's for">{{ old('org_description') }}</textarea>
                    <div class="hint">Max 300 characters.</div>
                </div>
            </div>

            {{-- Student / Employee / Alumni details. Each classification carries a
                 differently-named ID and its own extra fields. --}}
            <div id="participant-fields" class="cu-section" style="display:none">
                <div class="cu-section-head">
                    <div>
                        <h3 class="cu-section-title">B. Participant details <span class="cu-required" aria-hidden="true">*</span></h3>
                        <div class="cu-section-sub">Which kind of participant this account belongs to.</div>
                        <a class="cu-catalog-link" href="{{ route('academic-catalog.index') }}">Manage colleges &amp; programs <span aria-hidden="true">→</span></a>
                    </div>
                </div>

                <div class="cu-role-options">
                    @foreach(\App\Models\User::PARTICIPANT_TYPES as $value => $label)
                        <label class="cu-role-card">
                            <input type="radio" name="participant_type" value="{{ $value }}"
                                   class="cu-role-input cu-ptype-input" @checked(old('participant_type') === $value)>
                            <span class="cu-role-option">
                                <span class="cu-role-dot"></span>
                                <span>{{ $label }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div id="ptype-details" style="display:none; margin-top:22px">
                    <div class="cu-grid cu-grid-2">
                        <div class="cu-field">
                            <label for="id_number" id="id_number_label">ID number <span class="cu-required" aria-hidden="true">*</span></label>
                            <input type="text" id="id_number" name="id_number" value="{{ old('id_number') }}" maxlength="50" autocomplete="off">
                            <div class="hint">Required for attendance matching. Letters, numbers, and leading zeros are accepted.</div>
                        </div>
                        <div class="cu-field">
                            <label for="affiliation" id="affiliation_label">College / Department <span class="cu-required" aria-hidden="true">*</span></label>
                            @include('partials.academic_select', ['academicField' => 'affiliation'])
                        </div>
                    </div>

                    <div class="cu-grid cu-grid-2" style="margin-top:18px">
                        <div class="cu-field" id="program-field">
                            <label for="program" id="program_label">Program <span class="cu-required" aria-hidden="true">*</span></label>
                            @include('partials.academic_select', ['academicField' => 'program'])
                        </div>
                        <div class="cu-field" id="year-field" style="display:none">
                            <label for="yp-year_graduated">Year graduated <span class="cu-required" aria-hidden="true">*</span></label>
                            @include('partials.year_picker', [
                                'name' => 'year_graduated',
                                'value' => old('year_graduated'),
                                'min' => 1950,
                            ])
                        </div>
                        <div class="cu-field" id="employment-field" style="display:none">
                            <label>Employment type <span class="cu-required" aria-hidden="true">*</span></label>
                            <div class="cu-role-options" style="grid-template-columns:repeat(2,minmax(0,1fr)); margin-top:8px">
                                @foreach(\App\Models\User::EMPLOYMENT_TYPES as $value => $label)
                                    <label class="cu-role-card">
                                        <input type="radio" name="employment_type" value="{{ $value }}"
                                               class="cu-role-input" @checked(old('employment_type') === $value)>
                                        <span class="cu-role-option">
                                            <span class="cu-role-dot"></span>
                                            <span>{{ $label }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cu-section">
                <div class="cu-section-head">
                    <div>
                        <h3 class="cu-section-title" id="cu-admin-title">C. Admin account</h3>
                        <div class="cu-section-sub">Login credentials for the person managing this account.</div>
                    </div>
                </div>

                <div class="cu-grid cu-grid-3">
                    <div class="cu-field">
                        <label for="firstname">First name <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="text" id="firstname" name="firstname" value="{{ old('firstname') }}" placeholder="e.g., Juan" required>
                    </div>
                    <div class="cu-field">
                        <label for="middlename">Middle name <span style="font-weight:400; color:#5b7067">(optional)</span></label>
                        <input type="text" id="middlename" name="middlename" value="{{ old('middlename') }}" placeholder="e.g., Clara">
                    </div>
                    <div class="cu-field">
                        <label for="lastname">Last name <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="text" id="lastname" name="lastname" value="{{ old('lastname') }}" placeholder="e.g., Santos" required>
                    </div>
                </div>

                <div class="cu-grid cu-grid-3" style="margin-top:18px">
                    <div class="cu-field">
                        <label for="suffix">Suffix <span style="font-weight:400; color:#5b7067">(optional)</span></label>
                        <input type="text" id="suffix" name="suffix" value="{{ old('suffix') }}" placeholder="e.g., Jr., III">
                    </div>
                    <div class="cu-field">
                        <label for="username">Username <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="e.g., juan.delacruz" required>
                    </div>
                    <div class="cu-field">
                        <label for="email">Email address <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="e.g., juan@{{ $emailExampleDomain }}" required
                               autocomplete="email" spellcheck="false">
                    </div>
                    <div class="cu-field">
                        <label for="email_confirmation">Confirm email address <span class="cu-required" aria-hidden="true">*</span></label>
                        <input type="email" id="email_confirmation" name="email_confirmation"
                               value="{{ old('email_confirmation') }}" placeholder="Re-enter email address" required
                               autocomplete="email" spellcheck="false">
                    </div>
                </div>

            </div>

            <div class="cu-actions">
                <a href="{{ route(dashboard_route_for(auth()->user())) }}" class="cu-btn-secondary"
                   data-confirm
                   data-confirm-title="Cancel account creation?"
                   data-confirm-body="Any information you entered will be lost."
                   data-confirm-tone="danger"
                   data-confirm-ok="Leave page"
                   data-confirm-cancel="Keep creating">Cancel</a>
                <button type="submit" class="cu-btn-primary">Create account</button>
            </div>
        </div>
    </form>

    <script src="@versionedAsset('js/participant-academics.js')" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Selected by name, not by class: .cu-role-input now styles every
            // radio card on this form, including participant type and
            // classification, so it no longer identifies the role radios alone.
            const roleInputs = document.querySelectorAll('input[name="role"]');
            const orgFields = document.getElementById('organization-fields');
            const orgAcronymField = document.getElementById('org-acronym-field');
            const orgAcronymInput = document.getElementById('org_acronym');
            const officeAcronymField = document.getElementById('office-acronym-field');
            const orgLogoField = document.getElementById('org-logo-field');
            const orgDescriptionField = document.getElementById('org-description-field');
            const organizationSectionTitle = document.getElementById('organization-section-title');
            const organizationSectionSubtitle = document.getElementById('organization-section-subtitle');
            const organizationNameInput = document.getElementById('organization_name');
            const orgAcronymHint = document.getElementById('org-acronym-hint');
            const partFields = document.getElementById('participant-fields');
            const classField = document.getElementById('classification-field');
            const adminTitle = document.getElementById('cu-admin-title');
            const orgRoles = ['student_org', 'college_department'];
            const logoRoles = @json(\App\Models\User::ORGANIZATION_LOGO_ROLES);
            const officeRoles = @json(\App\Models\User::OFFICE_ACCOUNT_ROLES);

            // Field labels and visibility per participant classification.
            const PTYPE = {
                student:  { id: 'Student ID No.',  aff: 'College / Department',            program: 'Program',            year: false, employment: false },
                employee: { id: 'Employee ID No.', aff: 'College / Department or Office',  program: null,                 year: false, employment: true  },
                alumni:   { id: 'Alumni ID No.',   aff: 'College / Department',            program: 'Program',            year: true,  employment: false },
            };

            const show = (el, on) => { if (el) el.style.display = on ? 'block' : 'none'; };
            const setLabelText = (id, text) => {
                const label = document.getElementById(id);
                if (!label) return;
                const requiredMarker = label.querySelector('.cu-required');
                label.textContent = `${text} `;
                if (requiredMarker) label.append(requiredMarker);
            };

            const updateSections = () => {
                const role = document.querySelector('input[name="role"]:checked')?.value;
                const isOrg = orgRoles.includes(role);
                const isOffice = officeRoles.includes(role);
                const isAffiliatedAccount = isOrg || isOffice;
                const isParticipant = role === 'participant';

                show(orgFields, isAffiliatedAccount);
                show(orgAcronymField, orgRoles.includes(role));
                show(officeAcronymField, isOffice);
                show(orgLogoField, logoRoles.includes(role));
                show(orgDescriptionField, isOrg);
                organizationNameInput.required = isAffiliatedAccount;
                if (orgAcronymInput) orgAcronymInput.required = orgRoles.includes(role);
                show(partFields, isParticipant);
                // Only student organizations are classified co/extra-curricular.
                show(classField, role === 'student_org');

                if (isOffice) {
                    organizationSectionTitle.textContent = 'B. Office information';
                    organizationSectionSubtitle.textContent = 'Add the full office name and an optional acronym for Manage Accounts.';
                    setLabelText('organization-name-label', 'Office name');
                    organizationNameInput.placeholder = 'e.g., Center for Community Extension';
                } else if (role === 'college_department') {
                    organizationSectionTitle.textContent = 'B. College / department information';
                    organizationSectionSubtitle.textContent = 'Shown on the account and in Manage Accounts.';
                    setLabelText('organization-name-label', 'College / department name');
                    organizationNameInput.placeholder = 'e.g., College of Computer Studies';
                    orgAcronymInput.placeholder = 'e.g., CCS or College of Computer Studies';
                    orgAcronymHint.textContent = 'Use the college or department short identifier. It will be saved in uppercase.';
                } else {
                    organizationSectionTitle.textContent = 'B. Organization information';
                    organizationSectionSubtitle.textContent = 'Shown on the organization account and to CELP reviewers.';
                    setLabelText('organization-name-label', 'Student Organization Name');
                    organizationNameInput.placeholder = 'e.g., Society of Young Computer Professionals';
                    orgAcronymInput.placeholder = 'e.g., SYCOMP or UBSA';
                    orgAcronymHint.textContent = 'Use the organization short identifier. It will be saved in uppercase.';
                }

                // Section letters shift with whichever middle section is showing.
                adminTitle.textContent = (isAffiliatedAccount || isParticipant) ? 'C. Admin account' : 'B. Admin account';

                updateParticipantType();
            };

            const updateParticipantType = () => {
                const type = document.querySelector('.cu-ptype-input:checked')?.value;
                const spec = PTYPE[type];
                show(document.getElementById('ptype-details'), Boolean(spec));
                document.getElementById('id_number').required = Boolean(spec)
                    && document.querySelector('input[name="role"]:checked')?.value === 'participant';
                if (!spec) return;

                setLabelText('id_number_label', spec.id);
                setLabelText('affiliation_label', spec.aff);

                show(document.getElementById('program-field'), Boolean(spec.program));
                if (spec.program) setLabelText('program_label', spec.program);

                show(document.getElementById('year-field'), spec.year);
                show(document.getElementById('employment-field'), spec.employment);
            };

            roleInputs.forEach((input) => input.addEventListener('change', updateSections));
            document.querySelectorAll('.cu-ptype-input')
                .forEach((input) => input.addEventListener('change', updateParticipantType));
            updateSections();

            const logoInput = document.getElementById('org_logo');
            const logoDrop = document.getElementById('cu-logo-drop');
            const logoPreview = document.getElementById('cu-logo-preview');
            const logoName = document.getElementById('cu-logo-name');

            logoDrop.addEventListener('click', () => logoInput.click());

            const showLogo = (file) => {
                logoName.textContent = file.name;
                const reader = new FileReader();
                reader.onload = (e) => { logoPreview.innerHTML = `<img src="${e.target.result}" alt="Logo preview">`; };
                reader.readAsDataURL(file);
            };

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
@endsection
