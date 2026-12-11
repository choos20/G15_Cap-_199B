@extends('layouts.admin')

@section('title', 'My Proposals')
@section('subtitle', 'Manage your activity proposals and follow their progress')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/proposal-tracking.css')">
    <link rel="stylesheet" href="@versionedAsset('css/my-proposals.css')">
    <div class="pt-page mp-page">
        @if(session('status'))
            <div class="mp-feedback" role="status"><x-ui-icon name="check-circle" :size="20" /> {{ session('status') }}</div>
        @endif
        @error('proposal')
            <div class="mp-feedback mp-feedback--error" role="alert">{{ $message }}</div>
        @enderror

        <header class="pt-header mp-header">
            <div>
                <span class="pt-eyebrow"><x-ui-icon name="clipboard" :size="16" /> Activity proposals</span>
                <h1>{{ $archived ? 'Archived proposals' : 'Submitted proposals' }}</h1>
                <p>{{ $archived ? 'Your saved proposals, documents, and history. Restore a proposal to continue its review.' : 'Open a proposal to follow its review, feedback, and clearance.' }}</p>
            </div>
        </header>

        <section class="pt-card mp-list" aria-label="Your submitted proposals">
            <nav class="mp-tabs" aria-label="Proposal lists">
                <a href="{{ route('student_org.proposals') }}" @if(! $archived) aria-current="page" @endif><x-ui-icon name="clipboard" :size="17" /> Active <span>{{ $activeCount }}</span></a>
                <a href="{{ route('student_org.proposals', ['archived' => 1]) }}" @if($archived) aria-current="page" @endif><x-ui-icon name="archive" :size="17" /> Archived <span>{{ $archivedCount }}</span></a>
            </nav>
            @php
                $selectedProposalStatus = $proposalFilters['statusKey']
                    ?: ($proposalFilters['statusGroup'] !== '' ? 'group:'.$proposalFilters['statusGroup'] : str_replace(' ', '_', $proposalFilters['status']));
            @endphp
            <form class="mp-toolbar" method="GET" action="{{ route('student_org.proposals') }}">
                @if($archived)<input type="hidden" name="archived" value="1">@endif
                @if($proposalFilters['from'] !== '')<input type="hidden" name="from" value="{{ $proposalFilters['from'] }}">@endif
                @if($proposalFilters['to'] !== '')<input type="hidden" name="to" value="{{ $proposalFilters['to'] }}">@endif
                <div class="pt-field mp-search">
                    <label for="proposal-search">Search proposals</label>
                    <div class="mp-search-field"><x-ui-icon name="search" :size="18" /><input id="proposal-search" name="search" type="search" value="{{ $proposalFilters['search'] }}" placeholder="Search by title or status..."></div>
                </div>
                <div class="pt-field">
                    <label for="status-filter">Status</label>
                    <select id="status-filter" name="status" onchange="this.form.submit()">
                        <option value="">All statuses</option>
                        <option value="submitted" @selected($selectedProposalStatus === 'submitted')>Submitted</option>
                        <option value="endorsed_by_coordinator" @selected($selectedProposalStatus === 'endorsed_by_coordinator')>CELP review</option>
                        <option value="endorsed_by_secretary" @selected($selectedProposalStatus === 'endorsed_by_secretary')>CELP Coordinator review</option>
                        <option value="approved" @selected($selectedProposalStatus === 'approved')>CELP Head approved / awaiting CSA</option>
                        <option value="group:returned" @selected($selectedProposalStatus === 'group:returned')>Rejected / returned</option>
                        @foreach(\App\Models\Project::STATUS_LABELS as $key => $label)
                            @if(! in_array($key, ['submitted', 'approved', 'endorsed_by_secretary', 'endorsed_by_coordinator'], true))
                                <option value="{{ $key }}" @selected($selectedProposalStatus === $key)>{{ $label }}</option>
                            @endif
                        @endforeach
                        <option value="group:pending" @selected($selectedProposalStatus === 'group:pending')>All in-review proposals</option>
                        <option value="group:approved" @selected($selectedProposalStatus === 'group:approved')>Approved / CSA cleared</option>
                    </select>
                </div>
            </form>
            <div class="mp-list-meta">
                <span role="status" aria-live="polite">Showing {{ $projects->firstItem() }}&ndash;{{ $projects->lastItem() }} of {{ number_format($projects->total()) }} {{ \Illuminate\Support\Str::plural('proposal', $projects->total()) }}.</span>
                <span><x-ui-icon name="clock" :size="14" /> Philippine time (PHT)</span>
            </div>
            @if($proposalFilters['from'] !== '' || $proposalFilters['to'] !== '' || $selectedProposalStatus !== '')
                <div class="mp-chart-context"><span>Chart filter{{ $proposalFilters['from'] !== '' ? ' · From '.$proposalFilters['from'] : '' }}{{ $proposalFilters['to'] !== '' ? ' · Through '.$proposalFilters['to'] : '' }}{{ $selectedProposalStatus !== '' ? ' · Selected proposal status' : '' }}</span> <a href="{{ route('student_org.proposals', $archived ? ['archived' => 1] : []) }}">Clear chart filters</a></div>
            @endif

            @if($projects->isEmpty())
                <div class="pt-empty"><x-ui-icon :name="$archived ? 'archive' : 'file'" :size="34" /><h2>{{ $hasProposalFilters ? 'No matching proposals' : ($archived ? 'No archived proposals' : 'No active proposals') }}</h2><p>{{ $hasProposalFilters ? 'Try another search or status filter.' : ($archived ? 'Proposals you archive will appear here with their attachments and history.' : 'Submit a proposal to start following its progress, or check Archived for saved proposals.') }}</p></div>
            @else
                <table class="proposal-table" id="proposal-table">
                    <caption class="pt-sr-only">Your activity proposals, current status, and tracking actions. Dates and times are in PHT.</caption>
                    <thead><tr><th scope="col">Proposal</th><th scope="col">Submitted</th><th scope="col">Current status</th><th scope="col">{{ $archived ? 'Archived' : 'Last updated' }}</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach($projects as $project)
                            @php
                                $submittedAt = $project->created_at?->copy()->timezone('Asia/Manila');
                                $updatedAt = ($archived ? $project->archived_at : $project->updated_at)?->copy()->timezone('Asia/Manila');
                                $csaActionLabel = $project->status === 'csa_cleared'
                                    ? 'View CSA record'
                                    : match ($project->csa_state) {
                                        'changes_requested' => 'Revise CSA requirements',
                                        'submitted' => 'View CSA submission',
                                        'awaiting_signed_loi' => 'Upload signed LOI',
                                        'signed_loi_correction' => 'Correct signed LOI',
                                        'signed_loi_submitted' => 'View CSA status',
                                        default => 'Complete CSA requirements',
                                    };
                            @endphp
                            <tr>
                                <td data-label="Proposal"><span class="proposal-reference">{{ $project->reference() }}</span><span class="proposal-title">{{ $project->title }}</span></td>
                                <td data-label="Submitted">@if($submittedAt)<time datetime="{{ $submittedAt->toIso8601String() }}">{{ $submittedAt->format('M d, Y') }}<span class="mp-time">{{ $submittedAt->format('g:i A') }} PHT</span></time>@else<span class="pt-muted">Not recorded</span>@endif</td>
                                <td data-label="Current status">@include('projects.tracking.partials.status', ['project' => $project])</td>
                                <td data-label="{{ $archived ? 'Archived' : 'Last updated' }}">@if($updatedAt)<time datetime="{{ $updatedAt->toIso8601String() }}">{{ $updatedAt->format('M d, Y') }}<span class="mp-time">{{ $updatedAt->format('g:i A') }} PHT</span></time>@else<span class="pt-muted">Not recorded</span>@endif</td>
                                <td class="mp-action-cell" data-label="Actions">
                                    <div class="mp-row-actions">
                                        <a class="pt-button pt-button--primary mp-track" href="{{ route('projects.tracking.show', $project) }}" aria-label="Track proposal: {{ $project->title }}"><x-ui-icon name="clock" :size="17" /> Track proposal</a>
                                        @if(! $archived && in_array($project->status, ['approved', 'csa_cleared'], true))
                                            <a class="pt-button" href="{{ route('projects.csa_compliance.show', $project) }}" aria-label="{{ $csaActionLabel }}: {{ $project->title }}"><x-ui-icon name="shield" :size="16" /> {{ $csaActionLabel }}</a>
                                        @endif
                                        @if($archived)
                                            <form method="POST" action="{{ route('student_org.projects.restore', $project) }}">
                                                @csrf
                                                <button type="submit" class="pt-button mp-restore" aria-label="Restore proposal: {{ $project->title }}"><x-ui-icon name="restore" :size="16" /> Restore</button>
                                            </form>
                                        @elseif($project->status === 'submitted' || str_starts_with($project->status, 'returned_by_'))
                                            <form method="POST" action="{{ route('student_org.projects.archive', $project) }}"
                                                  data-confirm
                                                  data-confirm-tone="warning"
                                                  data-confirm-title="Archive this proposal?"
                                                  data-confirm-body="{name} will move to Archived. Its attachments and review history will be kept. Review will pause until you restore it."
                                                  data-confirm-name="{{ $project->title }}"
                                                  data-confirm-note="You can restore this proposal from Archived at any time."
                                                  data-confirm-ok="Archive proposal"
                                                  data-confirm-cancel="Keep proposal">
                                                @csrf
                                                <button type="submit" class="pt-button mp-archive" aria-label="Archive proposal: {{ $project->title }}"><x-ui-icon name="archive" :size="16" /> Archive</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <footer class="mp-footer"><span>Showing {{ $projects->firstItem() }}&ndash;{{ $projects->lastItem() }} of {{ number_format($projects->total()) }} {{ \Illuminate\Support\Str::plural('proposal', $projects->total()) }}</span><span>Your latest submissions and review status.</span></footer>
                <div class="mp-pagination">{{ $projects->links('partials.pagination') }}</div>
            @endif
        </section>
    </div>
@endsection
