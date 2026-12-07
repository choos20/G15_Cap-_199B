@php($activity = $project ?? null)
<div class="upload-field">
    <label for="csa_location">Activity location category (required)</label>
    <select class="text-input" id="csa_location" name="csa_location" required>
        <option value="">Select a category</option>
        @foreach(['in_campus' => 'In-campus', 'within_province' => 'Out-campus within the province', 'outside_province' => 'Out-campus outside the province'] as $value => $label)
            <option value="{{ $value }}" @selected(old('csa_location', $activity?->csa_location) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('csa_location')<div class="error-text">{{ $message }}</div>@enderror
</div>
@foreach(['csa_overnight_physical' => 'Does the activity involve an overnight stay or physical activities?', 'csa_has_speaker' => 'Does the activity require speaker data?', 'csa_budget_applicable' => 'Is a budget proposal applicable?'] as $field => $label)
    @php($selectedAnswer = old($field, $activity?->$field === null ? '' : (int) $activity->$field))
    <div class="upload-field">
        <label for="{{ $field }}">{{ $label }}</label>
        <select class="text-input" id="{{ $field }}" name="{{ $field }}" required>
            <option value="">Select yes or no</option>
            <option value="1" @selected((string) $selectedAnswer === '1')>Yes</option>
            <option value="0" @selected((string) $selectedAnswer === '0')>No</option>
        </select>
        @error($field)<div class="error-text">{{ $message }}</div>@enderror
    </div>
@endforeach
<p class="field-helper">These answers determine the CSA checklist after CELP endorsement. A budget proposal is always required for outside-province activities.</p>
