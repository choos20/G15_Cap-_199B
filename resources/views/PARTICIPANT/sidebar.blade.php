@php
    $participantNavigation = [
        ['route' => 'participant.activities', 'pattern' => ['participant.activities*', 'participant.saved'], 'label' => 'Browse Activities', 'icon' => 'search'],
        ['route' => 'organizations.index', 'pattern' => 'organizations.*', 'label' => 'Organizations', 'icon' => 'building'],
        ['route' => 'templates.index', 'pattern' => 'templates.*', 'label' => 'Forms & Requirements', 'icon' => 'file'],
        ['route' => 'participant.applications', 'pattern' => 'participant.applications*', 'label' => 'My Applications', 'icon' => 'clipboard'],
        ['route' => 'participant.certificates', 'pattern' => 'participant.certificates*', 'label' => 'My Certificates', 'icon' => 'file'],
        ['route' => 'participant.scanner', 'pattern' => 'participant.scanner*', 'label' => 'Scanner', 'icon' => 'qr'],
        ['route' => 'participant.attendance', 'pattern' => 'participant.attendance', 'label' => 'My Attendance', 'icon' => 'calendar-check'],
    ];
@endphp
@foreach($participantNavigation as $item)
    <a href="{{ route($item['route']) }}" class="{{ request()->routeIs(...(array) $item['pattern']) ? 'active' : '' }}">
        <x-ui-icon :name="$item['icon']" :size="19" />
        <span>{{ $item['label'] }}</span>
    </a>
@endforeach
