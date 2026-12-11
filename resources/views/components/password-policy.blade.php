@props([
    'minLength' => \App\Support\PasswordPolicy::MIN_LENGTH,
    'maxLength' => \App\Support\PasswordPolicy::MAX_LENGTH,
])

<div class="password-policy" data-password-policy data-min-length="{{ $minLength }}" data-max-length="{{ $maxLength }}">
    <div class="password-policy-heading">
        <span>Use a strong password</span>
        <span class="password-policy-counter" data-password-counter aria-live="polite">0/{{ $maxLength }}</span>
    </div>
    <div class="password-strength-row">
        <div class="password-strength-meter" data-password-strength-meter data-score="0" role="progressbar" aria-label="Password strength" aria-valuemin="0" aria-valuemax="4" aria-valuenow="0">
            <span></span><span></span><span></span><span></span>
        </div>
        <span class="password-strength-label" data-password-strength-label>Start typing</span>
    </div>
    <ul class="password-policy-list" aria-label="Password requirements">
        <li data-password-rule="length"><span class="password-policy-rule-icon" data-password-rule-icon aria-hidden="true">&#9675;</span><span>{{ $minLength }}&ndash;{{ $maxLength }} characters</span></li>
        <li data-password-rule="uppercase"><span class="password-policy-rule-icon" data-password-rule-icon aria-hidden="true">&#9675;</span><span>Uppercase letter</span></li>
        <li data-password-rule="lowercase"><span class="password-policy-rule-icon" data-password-rule-icon aria-hidden="true">&#9675;</span><span>Lowercase letter</span></li>
        <li data-password-rule="number"><span class="password-policy-rule-icon" data-password-rule-icon aria-hidden="true">&#9675;</span><span>Number</span></li>
        <li data-password-rule="symbol"><span class="password-policy-rule-icon" data-password-rule-icon aria-hidden="true">&#9675;</span><span>Special character</span></li>
        <li data-password-rule="edge-space"><span class="password-policy-rule-icon" data-password-rule-icon aria-hidden="true">&#9675;</span><span>No leading/trailing spaces</span></li>
    </ul>
</div>
