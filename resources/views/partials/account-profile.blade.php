@php
    $accountUser = auth()->user();
    $accountPhotoUrl = $accountUser->profilePhotoUrl();
    $accountAvatarUrl = $accountUser->accountAvatarUrl();
    $accountInitials = $accountUser->initials();
    $accountRole = role_label($accountUser->role);
    $participantType = $accountUser->participant_type ?: 'student';
    $accountOrganization = $accountUser->organization_name
        ?: ($accountUser->office_acronym ?: ($accountUser->affiliation ?: 'Not provided'));
    $accountInformation = match (true) {
        $accountUser->role === 'participant' && $participantType === 'employee' => [
            ['label' => 'Employee ID', 'value' => $accountUser->id_number ?: 'Not provided'],
            ['label' => 'Email', 'value' => $accountUser->email],
            ['label' => 'Department / Office', 'value' => $accountUser->affiliation ?: 'Not provided'],
        ],
        $accountUser->role === 'participant' && $participantType === 'alumni' => [
            ['label' => 'Alumni ID', 'value' => $accountUser->id_number ?: 'Not provided'],
            ['label' => 'Email', 'value' => $accountUser->email],
            ['label' => 'Course / Program', 'value' => $accountUser->program ?: 'Not provided'],
        ],
        $accountUser->role === 'participant' => [
            ['label' => 'Student ID', 'value' => $accountUser->id_number ?: 'Not provided'],
            ['label' => 'Email', 'value' => $accountUser->email],
            ['label' => 'Course', 'value' => $accountUser->program ?: 'Not provided'],
        ],
        default => [
            ['label' => 'Account type', 'value' => $accountRole],
            ['label' => 'Email', 'value' => $accountUser->email],
            ['label' => 'Office / Organization', 'value' => $accountOrganization],
        ],
    };
    $accountInformationNote = $accountUser->role === 'participant'
        ? 'Name, email, and academic details come from the registrar and can’t be edited here.'
        : 'Name, email, and account details are managed by authorized administrators.';
@endphp

<div class="account-profile" data-account-profile>
    <button
        type="button"
        class="account-profile-chip"
        data-account-chip
        aria-controls="account-profile-popover"
        aria-expanded="false"
        aria-label="Open account menu for {{ $accountUser->name }}"
    >
        <span class="account-avatar account-avatar--chip" data-account-avatar>
            @if($accountAvatarUrl)
                <img src="{{ $accountAvatarUrl }}" alt="" data-account-avatar-image>
            @endif
            <span data-account-avatar-initials @if($accountAvatarUrl) hidden @endif>{{ $accountInitials }}</span>
        </span>
        <span class="account-profile-chip__copy">
            <span class="account-profile-chip__name">{{ $accountUser->name }}</span>
            <span class="account-profile-chip__role">{{ $accountRole }}</span>
        </span>
        <svg class="account-profile-chip__chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m7 9 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>

    <div class="account-profile-popover" id="account-profile-popover" data-account-popover role="menu" aria-label="Account menu" hidden>
        <button type="button" class="account-profile-menu-item" data-account-open-modal role="menuitem">
            <x-ui-icon name="user" :size="16" />
            <span>Manage profile</span>
        </button>
        <div class="account-profile-menu-divider" role="separator"></div>
        <x-logout-link class="account-profile-menu-item account-profile-menu-item--danger" aria-label="Log out of ProjectLink" title="Log out of ProjectLink" role="menuitem">
            <x-ui-icon name="logout" :size="16" />
            <span>Log out</span>
        </x-logout-link>
    </div>
</div>

<dialog class="account-profile-modal" data-account-modal
        data-mobile-request-url="{{ route('account.mobile-number.request') }}"
        data-mobile-verify-url="{{ route('account.mobile-number.verify') }}"
        aria-labelledby="account-profile-modal-title">
    <div class="account-profile-modal__surface">
        <header class="account-profile-modal__banner">
            <div>
                <strong id="account-profile-modal-title">ProjectLink</strong>
                <span>Holy Name University</span>
            </div>
            <button type="button" class="account-profile-modal__close" data-account-close aria-label="Close manage profile">
                <x-ui-icon name="x" :size="20" />
            </button>
        </header>

        <div class="account-profile-modal__body">
            <div class="account-profile-photo-editor">
                <div class="account-profile-avatar-wrap">
                    <button
                        type="button"
                        class="account-profile-avatar-button"
                        data-account-avatar-view
                        data-profile-photo-trigger
                        data-profile-photo-url="{{ $accountPhotoUrl ?? '' }}"
                        data-profile-photo-name="{{ $accountUser->name }}"
                        data-profile-photo-role="{{ $accountRole }}"
                        data-profile-photo-email="{{ $accountUser->email }}"
                        data-profile-photo-initials="{{ $accountInitials }}"
                        aria-label="View profile photo"
                        title="View profile photo"
                    >
                        <span class="account-avatar account-avatar--large" data-account-avatar>
                            @if($accountPhotoUrl)
                                <img src="{{ $accountPhotoUrl }}" alt="" data-account-avatar-image>
                            @endif
                            <span data-account-avatar-initials @if($accountPhotoUrl) hidden @endif>{{ $accountInitials }}</span>
                        </span>
                    </button>
                    <button type="button" class="account-camera-badge account-camera-badge--large" data-account-photo-input-open aria-label="Change profile photo" title="Change profile photo">
                        <x-ui-icon name="camera" :size="17" />
                    </button>
                </div>
                <h2>{{ $accountUser->name }}</h2>
                <div class="account-profile-badges">
                    <span class="account-profile-pill">{{ $accountRole }}</span>
                    <span class="account-profile-pill account-profile-pill--active">Active</span>
                </div>
                <input type="file" id="account-profile-photo-input" data-account-photo-input accept="image/jpeg,image/png,image/webp" hidden>
                <p class="account-profile-photo-help">JPG, PNG, or WebP, up to 2 MB</p>
                <div class="account-profile-photo-actions">
                    <button type="button" data-account-photo-input-open>Choose photo</button>
                    @if($accountPhotoUrl)
                        <button type="button" data-account-photo-view data-profile-photo-trigger data-profile-photo-url="{{ $accountPhotoUrl }}" data-profile-photo-name="{{ $accountUser->name }}" data-profile-photo-role="{{ $accountRole }}" data-profile-photo-email="{{ $accountUser->email }}" data-profile-photo-initials="{{ $accountInitials }}">View photo</button>
                        <button type="button" data-account-photo-remove data-url="{{ route('account.profile-photo.destroy') }}">Remove</button>
                    @else
                        <button type="button" data-account-photo-view data-profile-photo-trigger data-profile-photo-url="" data-profile-photo-name="{{ $accountUser->name }}" data-profile-photo-role="{{ $accountRole }}" data-profile-photo-email="{{ $accountUser->email }}" data-profile-photo-initials="{{ $accountInitials }}" hidden>View photo</button>
                        <button type="button" data-account-photo-remove data-url="{{ route('account.profile-photo.destroy') }}" hidden>Remove</button>
                    @endif
                </div>
                <div class="account-profile-photo-error" data-account-photo-error role="alert" aria-live="polite"></div>
                <div class="account-profile-photo-save-row" data-account-photo-save-row hidden>
                    <button type="button" class="account-profile-button account-profile-button--primary" data-account-photo-save data-url="{{ route('account.profile-photo.update') }}">Save photo</button>
                    <button type="button" class="account-profile-button account-profile-button--quiet" data-account-photo-cancel>Cancel</button>
                </div>
            </div>

            <section class="account-profile-section" aria-labelledby="account-information-title">
                <div class="account-profile-section__heading">
                    <h3 id="account-information-title">Account information</h3>
                    <span>Read-only</span>
                </div>
                <div class="account-profile-fields">
                    @foreach($accountInformation as $field)
                        <div class="account-profile-field">
                            <span class="account-profile-field__label"><x-ui-icon name="lock" :size="14" />{{ $field['label'] }}</span>
                            <strong>{{ $field['value'] }}</strong>
                        </div>
                    @endforeach
                </div>
                <p class="account-profile-note">{{ $accountInformationNote }}</p>
            </section>

            <section class="account-profile-section account-profile-contact" aria-labelledby="account-contact-title">
                <div class="account-profile-section__heading">
                    <h3 id="account-contact-title">Contact</h3>
                </div>
                <div class="account-profile-contact__row">
                    <div>
                        <span class="account-profile-field__label">Mobile number</span>
                        <strong data-account-mobile-display>{{ $accountUser->mobileNumberDisplay() }}</strong>
                    </div>
                    <span class="account-profile-verified" data-account-mobile-status @if(! $accountUser->mobile_number_verified_at) hidden @endif><x-ui-icon name="check" :size="13" />Verified</span>
                    <span class="account-profile-unverified" data-account-mobile-unverified @if(! filled($accountUser->mobile_number) || $accountUser->mobile_number_verified_at) hidden @endif>Unverified</span>
                </div>
                <button type="button" class="account-profile-button account-profile-button--outline" data-account-mobile-start>Change number</button>
                <div class="account-profile-mobile-flow" data-account-mobile-flow hidden>
                    <div data-account-mobile-step="input">
                        <label for="account-mobile-input">New mobile number</label>
                        <div class="account-profile-phone-input">
                            <span aria-hidden="true">+63</span>
                            <input type="tel" id="account-mobile-input" data-account-mobile-input inputmode="numeric" autocomplete="tel" maxlength="13" placeholder="917 123 4567" aria-describedby="account-mobile-help account-mobile-error">
                        </div>
                        <p id="account-mobile-help" class="account-profile-form-help">Enter 10 digits starting with 9.</p>
                        <label for="account-mobile-password" class="account-profile-password-label">Current password</label>
                        <input type="password" id="account-mobile-password" class="account-profile-password-input" data-account-mobile-password autocomplete="current-password" placeholder="Enter your current password" aria-describedby="account-mobile-error">
                        <div id="account-mobile-error" class="account-profile-form-error" data-account-mobile-error role="alert" aria-live="polite"></div>
                        <button type="button" class="account-profile-button account-profile-button--primary" data-account-mobile-send>Send code</button>
                    </div>
                    <div data-account-mobile-step="otp" hidden>
                        <p class="account-profile-otp-intro">Enter the 6-digit code sent to <strong data-account-mobile-masked></strong>. It expires in 5 minutes.</p>
                        <div class="account-profile-otp" data-account-mobile-otp role="group" aria-label="Six-digit mobile verification code">
                            @for($index = 0; $index < 6; $index++)
                                <input type="text" inputmode="numeric" maxlength="1" autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}" data-account-otp-digit data-otp-index="{{ $index }}" aria-label="OTP digit {{ $index + 1 }}">
                            @endfor
                        </div>
                        <div class="account-profile-form-error" data-account-otp-error role="alert" aria-live="polite"></div>
                        <div class="account-profile-otp-meta">
                            <span data-account-mobile-countdown>Resend in 30s</span>
                            <button type="button" data-account-mobile-resend disabled>Resend in 30s</button>
                        </div>
                        <div class="account-profile-mobile-actions">
                            <button type="button" class="account-profile-button account-profile-button--primary" data-account-mobile-verify>Verify and save</button>
                            <button type="button" class="account-profile-button account-profile-button--quiet" data-account-mobile-back>Back</button>
                        </div>
                    </div>
                    <div data-account-mobile-step="success" hidden>
                        <p class="account-profile-mobile-success" data-account-mobile-success>Mobile number updated and verified.</p>
                        <button type="button" class="account-profile-button account-profile-button--outline" data-account-mobile-done>Done</button>
                    </div>
                </div>
                <div class="account-profile-form-error" data-account-mobile-success-inline role="status" aria-live="polite"></div>
            </section>
        </div>
    </div>
</dialog>
