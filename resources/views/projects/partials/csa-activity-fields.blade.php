@php
    $activity = $project ?? null;
    $overnightPhysical = old('csa_overnight_physical', $activity?->csa_overnight_physical);
    $hasSpeaker = old('csa_has_speaker', $activity?->csa_has_speaker);
    $budgetApplicable = old('csa_budget_applicable', $activity?->csa_budget_applicable);
@endphp

<div class="upload-field csa-location-field">
    <div class="field-label-row"><label for="csa_location">Activity location category <span class="required-mark" aria-label="required">*</span></label></div>
    <select class="text-input" id="csa_location" name="csa_location" required aria-describedby="csa-location-help">
        <option value="">Select a category</option>
        @foreach(['in_campus' => 'In-campus', 'within_province' => 'Out-campus within the province', 'outside_province' => 'Out-campus outside the province'] as $value => $label)
            <option value="{{ $value }}" @selected(old('csa_location', $activity?->csa_location) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <p class="field-helper" id="csa-location-help">This selects the matching Activity Form 1. The answers below help CSA determine any additional conditional documents.</p>
    @error('csa_location')<div class="error-text">{{ $message }}</div>@enderror
</div>

<section class="csa-applicability" aria-labelledby="csa-applicability-title">
    <div class="csa-applicability__heading">
        <div>
            <h4 id="csa-applicability-title">Details for CSA requirements</h4>
            <p>CSA uses these answers to prepare the activity checklist after CELP Head approval.</p>
        </div>
        <span class="csa-applicability__tag" data-csa-question-count>3 quick questions</span>
    </div>

    <input type="hidden" name="csa_applicability_form" value="1">

    <fieldset class="csa-applicability__question">
        <legend>Does the activity involve an overnight stay or physical activities? <span class="required-mark" aria-hidden="true">*</span></legend>
        <p id="csa-overnight-help">This determines whether additional waiver or medical documents apply to an in-campus activity.</p>
        <div class="csa-applicability__choices" aria-describedby="csa-overnight-help">
            <label><input type="radio" name="csa_overnight_physical" value="1" required @checked((string) $overnightPhysical === '1')><span>Yes</span></label>
            <label><input type="radio" name="csa_overnight_physical" value="0" required @checked((string) $overnightPhysical === '0')><span>No</span></label>
        </div>
        @error('csa_overnight_physical')<div class="error-text">{{ $message ?: 'Please answer whether this activity includes an overnight stay or physical activities.' }}</div>@enderror
    </fieldset>

    <fieldset class="csa-applicability__question">
        <legend>Will the activity include an invited speaker or resource person? <span class="required-mark" aria-hidden="true">*</span></legend>
        <p>This helps CSA include speaker information when it applies.</p>
        <div class="csa-applicability__choices">
            <label><input type="radio" name="csa_has_speaker" value="1" required @checked((string) $hasSpeaker === '1')><span>Yes</span></label>
            <label><input type="radio" name="csa_has_speaker" value="0" required @checked((string) $hasSpeaker === '0')><span>No</span></label>
        </div>
        @error('csa_has_speaker')<div class="error-text">{{ $message ?: 'Please answer whether this activity includes a speaker or resource person.' }}</div>@enderror
    </fieldset>

    <fieldset class="csa-applicability__question" data-csa-budget-question>
        <legend>Does the activity need a separate budget proposal? <span class="required-mark" aria-hidden="true">*</span></legend>
        <p>For activities outside the province, this requirement is included automatically.</p>
        <div class="csa-applicability__choices">
            <label><input type="radio" name="csa_budget_applicable" value="1" required @checked((string) $budgetApplicable === '1')><span>Yes</span></label>
            <label><input type="radio" name="csa_budget_applicable" value="0" required @checked((string) $budgetApplicable === '0')><span>No</span></label>
        </div>
        @error('csa_budget_applicable')<div class="error-text">{{ $message ?: 'Please answer whether this activity needs a separate budget proposal.' }}</div>@enderror
    </fieldset>

    <p class="csa-applicability__automatic" data-csa-budget-auto-note aria-live="polite" hidden>
        Out-campus activities outside the province automatically include the budget proposal requirement.
    </p>
</section>

<script>
    (() => {
        const locationSelect = document.getElementById('csa_location');
        const budgetQuestion = document.querySelector('[data-csa-budget-question]');
        const automaticBudgetNote = document.querySelector('[data-csa-budget-auto-note]');
        const questionCount = document.querySelector('[data-csa-question-count]');

        if (!locationSelect || !budgetQuestion || !automaticBudgetNote || !questionCount) return;

        const updateBudgetQuestion = () => {
            const isOutsideProvince = locationSelect.value === 'outside_province';
            budgetQuestion.hidden = isOutsideProvince;
            automaticBudgetNote.hidden = !isOutsideProvince;
            questionCount.textContent = isOutsideProvince ? '2 quick questions' : '3 quick questions';
            budgetQuestion.querySelectorAll('input[type="radio"]').forEach((input) => {
                input.disabled = isOutsideProvince;
                input.required = !isOutsideProvince;
            });
        };

        locationSelect.addEventListener('change', updateBudgetQuestion);
        updateBudgetQuestion();
    })();
</script>
