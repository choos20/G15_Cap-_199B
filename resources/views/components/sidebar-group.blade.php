@props(['id', 'label', 'icon', 'items', 'roles' => ['student_org', 'college_department']])

@php
    $visibleItems = collect($items)->filter(fn ($item) =>
        in_array(auth()->user()?->role, $item['roles'] ?? $roles, true)
        && \Illuminate\Support\Facades\Route::has($item['route'])
    );
    $isCurrentGroup = $visibleItems->contains(fn ($item) => request()->routeIs(...(array) $item['patterns']));
@endphp

@if($visibleItems->isNotEmpty())
    <details @class(['nav-group', 'nav-group--initiator', 'nav-group--current' => $isCurrentGroup]) @if($isCurrentGroup) open @endif>
        <summary aria-controls="{{ $id }}" title="{{ $label }}" aria-label="{{ $label }}">
            <x-ui-icon :name="$icon" :size="19" />
            <span>{{ $label }}</span>
        </summary>
        <div id="{{ $id }}" class="nav-group-links">
            @foreach($visibleItems as $item)
                <x-sidebar-link :route="$item['route']" :label="$item['label']" :icon="$item['icon']" :patterns="$item['patterns']" />
            @endforeach
        </div>
    </details>
@endif
