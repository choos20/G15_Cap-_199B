@extends('layouts.admin')
@section('title', 'Proposal Tracking')
@section('subtitle', 'Follow each proposal through review and clearance')

@section('content')
    @vite('resources/js/count-up.js')
    <link rel="stylesheet" href="@versionedAsset('css/proposal-tracking.css')">
    <div class="pt-page">
        @if(in_array(auth()->user()?->role, ['student_org', 'college_department'], true))
            <a class="pt-back" href="{{ route('student_org.proposals') }}"><x-ui-icon name="arrow-left" :size="17" /> Back to My Proposals</a>
        @endif
        <header class="pt-header">
            <div>
                <span class="pt-eyebrow"><x-ui-icon name="clipboard" :size="16" /> Proposal workflow</span>
                <h1>Proposal progress</h1>
                <p>Follow endorsements, review decisions, returns, and final CSA clearance.</p>
            </div>
            @if($queueRoute || in_array(auth()->user()->role, array_keys(\App\Services\WorkflowAssignmentService::STAGES), true))
                <div class="pt-header-actions">
                    @if($queueRoute)
                        <a class="pt-button pt-button--primary" href="{{ route($queueRoute) }}"><x-ui-icon name="inbox" :size="17" /> {{ \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] }}</a>
                    @endif
                    @if(in_array(auth()->user()->role, array_keys(\App\Services\WorkflowAssignmentService::STAGES), true))
                        <a class="pt-button" href="{{ route('workflow-assignments.index') }}"><x-ui-icon name="users-group" :size="17" /> Workflow Assignments</a>
                    @endif
                </div>
            @endif
        </header>

        <div class="pt-stats" aria-label="Proposal totals within your tracking access">
            <div class="pt-stat"><span>Visible proposals</span><strong data-count-up="{{ $counts->sum() }}">{{ number_format($counts->sum()) }}</strong><x-ui-icon name="file" :size="23" /></div>
            <div class="pt-stat"><span>In review / awaiting clearance</span><strong data-count-up="{{ $counts->only(['submitted', 'endorsed_by_secretary', 'endorsed_by_coordinator', 'approved'])->sum() }}">{{ number_format($counts->only(['submitted', 'endorsed_by_secretary', 'endorsed_by_coordinator', 'approved'])->sum()) }}</strong><x-ui-icon name="clock" :size="23" /></div>
            <div class="pt-stat pt-stat--returned"><span>Returned for revision</span><strong data-count-up="{{ $counts->filter(fn ($count, $status) => str_starts_with($status, 'returned_by_'))->sum() }}">{{ number_format($counts->filter(fn ($count, $status) => str_starts_with($status, 'returned_by_'))->sum()) }}</strong><x-ui-icon name="arrow-left" :size="23" /></div>
            <div class="pt-stat pt-stat--cleared"><span>CSA cleared / fully approved</span><strong data-count-up="{{ $counts->get('csa_cleared', 0) }}">{{ number_format($counts->get('csa_cleared', 0)) }}</strong><x-ui-icon name="check-circle" :size="23" /></div>
        </div>

        <section class="pt-card" aria-labelledby="tracking-list-title">
            <div class="pt-section-heading"><div><h2 id="tracking-list-title">Track proposals</h2><p>Search by reference, title, initiator, or organization.</p></div></div>
            @if($errors->any())
                <div class="pt-notice pt-notice--returned" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif
            <form method="get" action="{{ route('projects.tracking.index') }}" class="pt-filters">
                <div class="pt-field pt-field--search"><label for="tracking-search">Search proposals</label><input id="tracking-search" name="q" type="search" maxlength="150" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, title, or initiator"></div>
                <div class="pt-field"><label for="tracking-status">Status</label><select id="tracking-status" name="status"><option value="">All statuses</option>@foreach(\App\Models\Project::STATUS_LABELS as $status => $label)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status === 'approved' ? 'CELP Head approved / awaiting CSA' : ($status === 'csa_cleared' ? 'CSA cleared / fully approved' : $label) }}</option>@endforeach</select></div>
                <div class="pt-field"><label for="tracking-from">Submitted from</label><input id="tracking-from" name="from" type="date" value="{{ $filters['from'] ?? '' }}"></div>
                <div class="pt-field"><label for="tracking-to">Submitted to</label><input id="tracking-to" name="to" type="date" value="{{ $filters['to'] ?? '' }}"></div>
                <div class="pt-filter-actions"><button class="pt-button pt-button--primary" type="submit"><x-ui-icon name="search" :size="16" /> Filter</button><a class="pt-button" href="{{ route('projects.tracking.index') }}">Reset</a></div>
            </form>
            <div class="pt-result-count" role="status">{{ number_format($projects->total()) }} matching proposal{{ $projects->total() === 1 ? '' : 's' }}</div>
            @if($projects->isEmpty())
                <div class="pt-empty"><x-ui-icon name="search" :size="32" /><h3>No proposals match this view</h3><p>Try another search or reset the filters. Proposals appear when they reach your office or belong to you.</p></div>
            @else
                <table class="pt-table">
                    <caption class="pt-sr-only">Proposal references, current status, and next responsible office</caption>
                    <thead><tr><th scope="col">Proposal</th><th scope="col">Initiator</th><th scope="col">Current status</th><th scope="col">Next office</th><th scope="col">Last update</th><th scope="col"><span class="pt-sr-only">Tracking details</span></th></tr></thead>
                    <tbody>
                        @foreach($projects as $project)
                            <tr>
                                <td data-label="Proposal"><span class="pt-reference">{{ $project->reference() }}</span><a class="pt-project-title" href="{{ route('projects.tracking.show', $project) }}">{{ $project->title }}</a></td>
                                <td data-label="Initiator"><span class="pt-cell-title">{{ $project->creator?->organization_name ?: ($project->creator?->name ?? 'Unknown initiator') }}</span>@if($project->creator?->organization_name)<span class="pt-muted">{{ $project->creator->name }}</span>@endif</td>
                                <td data-label="Current status">@include('projects.tracking.partials.status', ['project' => $project])</td>
                                <td data-label="Next office"><span class="pt-cell-title">{{ $project->nextOffice() }}</span></td>
                                <td data-label="Last update">@if($project->updated_at)<time datetime="{{ $project->updated_at->copy()->timezone('Asia/Manila')->toIso8601String() }}">{{ $project->updated_at->copy()->timezone('Asia/Manila')->format('M d, Y') }}<span class="pt-muted">{{ $project->updated_at->copy()->timezone('Asia/Manila')->format('g:i A') }} PHT</span></time>@else<span class="pt-muted">Not recorded</span>@endif</td>
                                <td class="pt-table-action"><a class="pt-button" href="{{ route('projects.tracking.show', $project) }}" aria-label="Track {{ $project->reference() }}"><x-ui-icon name="eye" :size="16" /> Track</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                    <nav class="pt-pagination" aria-label="Proposal tracking pages">
                        <span>Showing {{ $projects->firstItem() }}–{{ $projects->lastItem() }} of {{ $projects->total() }}</span>
                        <div>@if($projects->onFirstPage())<span class="pt-button" aria-disabled="true">Previous</span>@else<a class="pt-button" rel="prev" href="{{ $projects->previousPageUrl() }}">Previous</a>@endif<span>Page {{ $projects->currentPage() }} of {{ $projects->lastPage() }}</span>@if($projects->hasMorePages())<a class="pt-button" rel="next" href="{{ $projects->nextPageUrl() }}">Next</a>@else<span class="pt-button" aria-disabled="true">Next</span>@endif</div>
                    </nav>
            @endif
        </section>
    </div>
@endsection
