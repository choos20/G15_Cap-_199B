@props(['announcement', 'open'])

@php($startsAt = $announcement->eventStartsAt())

<div class="volunteer-recruitment-meta">
    <span @class(['volunteer-recruitment-badge', 'volunteer-recruitment-badge--open' => $open, 'volunteer-recruitment-badge--closed' => !$open])>
        <x-ui-icon :name="$open ? 'users' : 'lock'" :size="14" />
        {{ $open ? 'Recruitment open' : 'Recruitment closed' }}
    </span>
    <span class="volunteer-recruitment-date">
        <x-ui-icon name="calendar" :size="15" />
        @if($startsAt)
            <span>Activity: <time datetime="{{ $startsAt->toIso8601String() }}">{{ $startsAt->format('M j, Y · g:i A') }} PHT</time></span>
        @else
            <span>Activity date not set</span>
        @endif
    </span>
</div>
