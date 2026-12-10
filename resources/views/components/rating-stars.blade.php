@props([
    'value' => null,
    'label' => 'Rating',
    'compact' => false,
    'countUp' => false,
])

@php
    $rating = is_numeric($value) ? max(0, min(5, (float) $value)) : null;
    $formattedRating = $rating === null ? 'N/A' : number_format($rating, 2);
    $fillWidth = $rating === null ? 0 : ($rating / 5) * 100;
    $tone = $rating === null ? 'empty' : ($rating < 3 ? 'low' : ($rating < 4 ? 'mid' : 'high'));
@endphp

<span class="rating-stars rating-stars--{{ $tone }}{{ $compact ? ' rating-stars--compact' : '' }}" role="img" aria-label="{{ $rating === null ? $label.' unavailable' : $label.' '.$formattedRating.' out of 5' }}">
    <span class="rating-stars__visual" aria-hidden="true">
        <span class="rating-stars__base">★★★★★</span>
        @if($rating !== null)
            <span class="rating-stars__fill" style="width:{{ $fillWidth }}%">★★★★★</span>
        @endif
    </span>
    <span class="rating-stars__value">
        @if($countUp && $rating !== null)
            <span data-count-up="{{ $rating }}" data-count-up-decimals="2">{{ $formattedRating }}</span>
        @else
            {{ $formattedRating }}
        @endif
        <small>/ 5</small>
    </span>
</span>
