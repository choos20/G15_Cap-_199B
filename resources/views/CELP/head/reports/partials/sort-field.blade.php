<div class="rp-field rp-sort-field">
    <label for="sort">Sort by</label>
    <select name="sort" id="sort">
        @foreach($sortOptions as $value => $label)
            <option value="{{ $value }}" @selected(($f['sort'] ?? 'default') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
