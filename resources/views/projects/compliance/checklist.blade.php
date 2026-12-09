@extends('layouts.admin')
@section('title', 'CSA requirements')
@section('subtitle', 'Manage the standard compliance checklist')
@section('content')
<link rel="stylesheet" href="@versionedAsset('css/csa-compliance.css')">
<div class="cc-page">
    <a class="cc-back" href="{{ route('projects.csa_review') }}"><x-ui-icon name="arrow-left" :size="16" /> Back to compliance review</a>
    <header class="cc-heading"><div><span class="cc-reference">CSA OFFICE</span><h1>Standard requirements</h1><p>Set the checklist project initiators receive after CELP Head endorsement.</p></div></header>
    @include('projects.compliance.partials.feedback')
    <div class="cc-notice cc-notice--neutral"><x-ui-icon name="file" :size="18" /><span>Required/Optional changes apply to open activity checklists, including documents under review, unless you choose future activities only. Cleared and archived records keep their history. Other edits apply to future checklists.</span></div>
    @if($duplicateNames->isNotEmpty())<div class="cc-notice cc-notice--warning" role="status"><x-ui-icon name="circle-help" :size="18" /><div><strong>Identical document titles found</strong><p>{{ $duplicateNames->join('; ') }}. Review these entries before adding more requirements.</p></div></div>@endif
    <div class="cc-standards-layout">
        <section class="cc-standards" aria-label="Standard checklist items">
            <div class="cc-standard-filters" data-cc-requirement-filters>
                <div class="cc-standard-filter-toolbar">
                    <details class="cc-standard-filter-menu">
                        <summary class="cc-standard-filter-trigger" aria-label="Filter requirements">
                            <x-ui-icon name="filter" :size="16" /> <span>Filter</span> <x-ui-icon name="chevron-down" :size="14" />
                        </summary>
                        <div class="cc-standard-filter-popover">
                            <label for="cc-location-filter">Activity location</label>
                            <select id="cc-location-filter" data-cc-location-filter>
                                <option value="all">All activities</option>
                                <option value="in_campus">In-campus</option>
                                <option value="within_province">Out-campus · within province</option>
                                <option value="outside_province">Out-campus · outside province</option>
                            </select>
                            <label class="cc-standard-filter-inactive"><input type="checkbox" data-cc-show-inactive> <span>Show inactive requirements</span></label>
                        </div>
                    </details>
                    <p class="cc-standard-filter-help">Location filters include shared requirements and the matching Activity Form 1.</p>
                </div>
                <p class="cc-standard-filter-count" data-cc-requirement-count aria-live="polite">Showing {{ $requirements->where('is_active', true)->count() }} {{ \Illuminate\Support\Str::plural('requirement', $requirements->where('is_active', true)->count()) }}</p>
            </div>
            @forelse($requirements as $requirement)
                @php
                    $locationScope = $requirement->location_scope ?? 'all';
                    $locationLabel = ['all' => 'All activities', 'classified' => 'All three categories', 'in_campus' => 'In-campus', 'within_province' => 'Within province', 'outside_province' => 'Outside province'][$locationScope] ?? 'All activities';
                    $conditionLabel = match ($requirement->condition_key ?? 'always') {
                        'overnight_physical' => 'overnight or physical activities',
                        'speaker' => 'a speaker is involved',
                        'budget' => 'a budget applies, and always outside the province',
                        'waiver_medical' => 'out-campus, or in-campus overnight/physical activities',
                        default => null,
                    };
                    $requirementStatus = ! $requirement->is_active ? 'inactive' : ($requirement->is_required ? 'required' : 'optional');
                    $statusLabel = ! $requirement->is_active ? 'Inactive' : ($requirement->is_required ? 'Required' : 'Optional');
                @endphp
                <div class="cc-standard-filter-item" data-cc-standard data-location-scope="{{ $locationScope }}" data-requirement-state="{{ $requirementStatus }}" @if(! $requirement->is_active) hidden @endif>
                    <details class="cc-standard">
                        <summary>
                            <x-ui-icon name="file" :size="18" />
                            <span class="cc-standard-copy">
                                <span class="cc-standard-title">{{ $requirement->title }}</span>
                                @if($conditionLabel)<span class="cc-standard-condition">Applies when: {{ $conditionLabel }}</span>@endif
                            </span>
                            <span class="cc-status">{{ $statusLabel }} · {{ $locationLabel }}</span>
                            <x-ui-icon name="pencil" :size="15" />
                        </summary>
                    @php($counts = $impactCounts[$requirement->id] ?? ['required' => 0, 'optional' => 0])
                    <form method="POST" action="{{ route('csa.requirements.update', $requirement) }}" data-cc-standard-form data-required-count="{{ $counts['required'] }}" data-optional-count="{{ $counts['optional'] }}">@csrf @method('PUT')
                        @include('projects.compliance.partials.requirement-fields', ['prefix' => 'standard-'.$requirement->id, 'item' => $requirement])
                        <div class="cc-field cc-scope-field">
                            <label for="standard-{{ $requirement->id }}-scope">Apply Required/Optional setting to</label>
                            <select id="standard-{{ $requirement->id }}-scope" name="update_scope" aria-describedby="standard-{{ $requirement->id }}-impact">
                                <option value="unfinished" @selected(old('update_scope', 'unfinished') === 'unfinished')>Future and all open activities, including CSA review</option>
                                <option value="future" @selected(old('update_scope', 'unfinished') === 'future')>Future activities only</option>
                            </select>
                            <p class="cc-help" id="standard-{{ $requirement->id }}-impact" data-cc-impact aria-live="polite">{{ $requirement->is_required ? $counts['required'] : $counts['optional'] }} open activity checklist(s) will be updated. Cleared, archived, and previous review cycles are excluded.</p>
                        </div>
                        <div class="cc-field cc-scope-field"><label for="standard-{{ $requirement->id }}-reason">Reason for change <span>(optional)</span></label><textarea id="standard-{{ $requirement->id }}-reason" name="change_reason" maxlength="2000" placeholder="Explain a correction for affected project initiators.">{{ old('change_reason') }}</textarea></div>
                        <div class="cc-footer"><button class="cc-button" type="submit"><x-ui-icon name="check-circle" :size="16" /> Save requirement</button></div>
                    </form>
                    </details>
                </div>
            @empty<div class="cc-card cc-empty"><x-ui-icon name="clipboard" :size="28" /><h3>No standard requirements yet</h3><p>Add the documents your office actually requires. You can link an existing CSA form to each item.</p><a href="{{ route('templates.manage') }}">Manage CSA forms</a></div>@endforelse
            <p class="cc-standard-filter-empty" data-cc-requirement-empty hidden>No requirements match these filters. Try another location or include inactive requirements.</p>
            @if($requirements->hasPages())
                <div style="margin-top:18px">{{ $requirements->links('partials.pagination') }}</div>
            @endif
        </section>
        <section class="cc-card" aria-labelledby="new-requirement-title"><h2 id="new-requirement-title">Add a requirement</h2><p class="cc-intro">Use a clear document name and tell initiators what to provide.</p>
            <form method="POST" action="{{ route('csa.requirements.store') }}">@csrf
                @include('projects.compliance.partials.requirement-fields', ['prefix' => 'new-standard', 'item' => null])
                <div class="cc-footer"><button class="cc-button cc-button--primary" type="submit"><x-ui-icon name="plus" :size="17" /> Add to standard checklist</button></div>
            </form>
        </section>
    </div>
</div>
@vite('resources/js/csa-compliance.js')
@endsection
