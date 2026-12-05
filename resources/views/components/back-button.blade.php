@props(['href'])

@php($backLabel = trim(strip_tags((string) $slot)))

@once
    <link rel="stylesheet" href="@versionedAsset('css/back-link.css')">
@endonce

<a href="{{ $href }}" aria-label="{{ $backLabel }}" {{ $attributes->class(['pl-back-button']) }}>
    <x-ui-icon name="arrow-left" :size="18" />
    <span>{{ $slot }}</span>
</a>
