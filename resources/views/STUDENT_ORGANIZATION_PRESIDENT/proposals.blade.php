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
            <div class="mp-toolbar">
                <div class="pt-field mp-search">
                    <label for="proposal-search">Search proposals</label>
                    <div class="mp-search-field"><x-ui-icon name="search" :size="18" /><input id="proposal-search" type="search" placeholder="Search by title or status..."></div>
                </div>
                <div class="pt-field">
                    <label for="status-filter">Status</label>
                    <select id="status-filter">
                        <option value="">All statuses</option>
                        <option value="submitted">Submitted</option>
                        <option value="celp review">CELP review</option>
                        <option value="coordinator review">Coordinator review</option>
                        <option value="approved">CELP Head approved / awaiting CSA</option>
                        <option value="rejected">Rejected</option>
                        @foreach(\App\Models\Project::STATUS_LABELS as $key => $label)
                            @if(! in_array($key, ['submitted', 'approved'], true))
                                <option value="{{ str_replace('_', ' ', $key) }}">{{ $label }}</option>
                            @endif
                        @endforeach
                        <option value="group:returned">All returned proposals</option>
                        <option value="group:pending">All in-review proposals</option>
                        <option value="group:approved">Approved / CSA cleared</option>
                    </select>
                </div>
            </div>
            <div class="mp-list-meta">
                <span id="proposal-summary-count" role="status" aria-live="polite">Showing {{ $projects->count() }} proposal{{ $projects->count() === 1 ? '' : 's' }}.</span>
                <span><x-ui-icon name="clock" :size="14" /> Philippine time (PHT)</span>
            </div>
            <div class="mp-chart-context" data-proposal-chart-context hidden><span></span> <a href="{{ route('student_org.proposals', $archived ? ['archived' => 1] : []) }}">Clear chart filters</a></div>

            @if($projects->isEmpty())
                <div class="pt-empty"><x-ui-icon :name="$archived ? 'archive' : 'file'" :size="34" /><h2>{{ $archived ? 'No archived proposals' : 'No active proposals' }}</h2><p>{{ $archived ? 'Proposals you archive will appear here with their attachments and history.' : 'Submit a proposal to start following its progress, or check Archived for saved proposals.' }}</p></div>
            @else
                <table class="proposal-table" id="proposal-table">
                    <caption class="pt-sr-only">Your activity proposals, current status, and tracking actions. Dates and times are in PHT.</caption>
                    <thead><tr><th scope="col">Proposal</th><th scope="col">Submitted</th><th scope="col">Current status</th><th scope="col">{{ $archived ? 'Archived' : 'Last updated' }}</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach($projects as $project)
                            @php
                                $statusLabel = str_replace('_', ' ', $project->status);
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
                            <tr data-title="{{ strtolower($project->title) }}" data-status="{{ strtolower($statusLabel) }}" data-month="{{ $project->created_at?->format('Y-m') }}">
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
                <div class="pt-empty mp-filter-empty" id="proposal-filter-empty" hidden><x-ui-icon name="search" :size="30" /><h2>No matching proposals</h2><p>Try another search or status filter.</p></div>
                <footer class="mp-footer"><span id="proposal-count-text">Showing {{ $projects->count() }} of {{ $projects->count() }} proposals</span><span>Your latest submissions and review status.</span></footer>
            @endif
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('proposal-search');
            const statusFilter = document.getElementById('status-filter');
            const rows = Array.from(document.querySelectorAll('#proposal-table tbody tr'));
            const countText = document.getElementById('proposal-count-text');
            if (!searchInput || !statusFilter || !countText) return;
            const chartParams = new URLSearchParams(window.location.search);
            const requestedStatus = chartParams.get('status')?.replaceAll('_', ' ');
            const requestedGroup = chartParams.get('status_group');
            const chartStatus = requestedStatus || (['returned', 'pending', 'approved'].includes(requestedGroup) ? `group:${requestedGroup}` : '');
            if ([...statusFilter.options].some(option => option.value === chartStatus)) statusFilter.value = chartStatus;
            const validMonth = value => /^\d{4}-(0[1-9]|1[0-2])$/.test(value || '');
            const from = validMonth(chartParams.get('from')) ? chartParams.get('from') : '';
            const to = validMonth(chartParams.get('to')) ? chartParams.get('to') : '';
            const chartContext = document.querySelector('[data-proposal-chart-context]');
            if (chartContext && (from || to || chartStatus)) {
                chartContext.hidden = false;
                chartContext.querySelector('span').textContent = `Chart filter${from ? ` · From ${from}` : ''}${to ? ` · Through ${to}` : ''}${chartStatus ? ' · Selected proposal status' : ''}`;
            }

            const updateFilter = () => {
                const query = searchInput.value.trim().toLowerCase();
                const status = statusFilter.value.toLowerCase();
                let visible = 0;

                rows.forEach((row) => {
                    const title = row.dataset.title;
                    const rowStatus = row.dataset.status;
                    const matchSearch = !query || title.includes(query) || rowStatus.includes(query);
                    const groupMatches = status === 'group:returned' ? rowStatus.startsWith('returned by ')
                        : status === 'group:pending' ? ['submitted', 'endorsed by secretary', 'endorsed by coordinator'].includes(rowStatus)
                        : status === 'group:approved' ? ['approved', 'csa cleared'].includes(rowStatus) : rowStatus === status;
                    const matchStatus = !status || groupMatches;
                    const matchMonth = (!from || row.dataset.month >= from) && (!to || row.dataset.month <= to);
                    const show = matchSearch && matchStatus && matchMonth;
                    row.style.display = show ? '' : 'none';
                    if (show) visible += 1;
                });

                countText.textContent = `Showing ${visible} of ${rows.length} proposals`;
                document.getElementById('proposal-summary-count').textContent = `Showing ${visible} proposal${visible === 1 ? '' : 's'}.`;
                document.getElementById('proposal-filter-empty').hidden = visible > 0;
            };

            searchInput.addEventListener('input', updateFilter);
            statusFilter.addEventListener('change', updateFilter);
            updateFilter();
        });
    </script>
@endsection
