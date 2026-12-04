@extends('layouts.admin')

@section('title', 'My Proposals')
@section('subtitle', 'Manage your activity proposals and follow their progress')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/proposal-tracking.css') }}?v={{ substr(md5_file(public_path('css/proposal-tracking.css')), 0, 12) }}">
    <link rel="stylesheet" href="{{ asset('css/my-proposals.css') }}?v={{ substr(md5_file(public_path('css/my-proposals.css')), 0, 12) }}">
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
                <h1>Submitted proposals</h1>
                <p>Open a proposal to follow its review, feedback, and clearance.</p>
            </div>
            <a class="pt-button pt-button--primary" href="{{ route('projects.create') }}"><x-ui-icon name="plus" :size="18" /> Submit proposal</a>
        </header>

        <section class="pt-card mp-list" aria-label="Your submitted proposals">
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
            <div class="mp-chart-context" data-proposal-chart-context hidden><span></span> <a href="{{ route('student_org.proposals') }}">Clear chart filters</a></div>

            @if($projects->isEmpty())
                <div class="pt-empty"><x-ui-icon name="file" :size="34" /><h2>No proposals yet</h2><p>Submit your first activity proposal to start following its progress here.</p></div>
            @else
                <table class="proposal-table" id="proposal-table">
                    <caption class="pt-sr-only">Your activity proposals, current status, and tracking actions. Dates and times are in PHT.</caption>
                    <thead><tr><th scope="col">Proposal</th><th scope="col">Submitted</th><th scope="col">Current status</th><th scope="col">Last updated</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach($projects as $project)
                            @php
                                $statusLabel = str_replace('_', ' ', $project->status);
                                $submittedAt = $project->created_at?->copy()->timezone('Asia/Manila');
                                $updatedAt = $project->updated_at?->copy()->timezone('Asia/Manila');
                            @endphp
                            <tr data-title="{{ strtolower($project->title) }}" data-status="{{ strtolower($statusLabel) }}" data-month="{{ $project->created_at?->format('Y-m') }}">
                                <td data-label="Proposal"><span class="proposal-reference">{{ $project->reference() }}</span><span class="proposal-title">{{ $project->title }}</span></td>
                                <td data-label="Submitted">@if($submittedAt)<time datetime="{{ $submittedAt->toIso8601String() }}">{{ $submittedAt->format('M d, Y') }}<span class="mp-time">{{ $submittedAt->format('g:i A') }} PHT</span></time>@else<span class="pt-muted">Not recorded</span>@endif</td>
                                <td data-label="Current status">@include('projects.tracking.partials.status', ['project' => $project])</td>
                                <td data-label="Last updated">@if($updatedAt)<time datetime="{{ $updatedAt->toIso8601String() }}">{{ $updatedAt->format('M d, Y') }}<span class="mp-time">{{ $updatedAt->format('g:i A') }} PHT</span></time>@else<span class="pt-muted">Not recorded</span>@endif</td>
                                <td class="mp-action-cell" data-label="Actions">
                                    <div class="mp-row-actions">
                                        <a class="pt-button pt-button--primary mp-track" href="{{ route('projects.tracking.show', $project) }}" aria-label="Track proposal: {{ $project->title }}"><x-ui-icon name="clock" :size="17" /> Track proposal</a>
                                        @if($project->status === 'submitted' || str_starts_with($project->status, 'returned_by_'))
                                            <form method="POST" action="{{ route('student_org.projects.destroy', $project) }}"
                                                  data-confirm
                                                  data-confirm-title="Delete this proposal?"
                                                  data-confirm-body="{name} will be permanently removed along with its attachments. Proposals currently in review or already approved cannot be deleted."
                                                  data-confirm-name="{{ $project->title }}"
                                                  data-confirm-note="This cannot be undone."
                                                  data-confirm-ok="Delete proposal"
                                                  data-confirm-cancel="Keep proposal">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pt-button mp-delete" aria-label="Delete proposal: {{ $project->title }}"><x-ui-icon name="trash" :size="16" /> Delete</button>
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
