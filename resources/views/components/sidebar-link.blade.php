@props(['route', 'label', 'icon', 'patterns' => [], 'active' => null])

@php
    $isActive = $active ?? request()->routeIs(...(array) $patterns);
@endphp

<a href="{{ route($route) }}" title="{{ $label }}" aria-label="{{ $label }}" {{ $attributes->class(['active' => $isActive]) }} @if($isActive) aria-current="page" @endif>
    <x-ui-icon :name="$icon" :size="19" />
    <span>{{ $label }}</span>
</a>
