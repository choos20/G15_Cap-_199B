@if($application->announcement->creator)
    <a class="application-organization" href="{{ route('organizations.show', $application->announcement->creator) }}">{{ $application->announcement->creator->organization_name ?? $application->announcement->creator->name }}</a>
@else
    <span class="application-organization">Organization unavailable</span>
@endif
