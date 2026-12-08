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
