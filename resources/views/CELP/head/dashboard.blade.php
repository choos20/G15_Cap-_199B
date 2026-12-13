@extends('layouts.admin')

@section('title', 'CELP Head Dashboard')
@section('topbar-class', 'staff-topbar')
@section('topbar-meta')
    <time class="sd-header-date" datetime="{{ now()->toDateString() }}">{{ now()->timezone('Asia/Manila')->format('l, M j, Y') }}</time>
@endsection

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/staff-dashboard.css')">
    @php
        $summaryItems = [
            ['label' => 'Awaiting CELP Head review', 'value' => $pendingProposals, 'icon' => 'clipboard', 'href' => route('projects.celp_head_review'), 'detail' => 'View review queue', 'primary' => true],
            ['label' => 'Total projects', 'value' => $totalProjects, 'icon' => 'file', 'href' => route('projects.all'), 'detail' => 'Organization-initiated projects'],
            ['label' => 'System accounts', 'value' => $totalUsers, 'icon' => 'user', 'href' => route('users.index'), 'detail' => 'Manage accounts'],
            ['label' => 'Total volunteers', 'value' => $totalVolunteers, 'icon' => 'users', 'detail' => 'Across organization projects'],
        ];
        $statusMeta = [
            ['key' => 'approved', 'label' => 'Approved', 'count' => $approvedCount, 'fill' => '#16866c'],
            ['key' => 'pending', 'label' => 'Pending', 'count' => $pendingCount, 'fill' => '#b5822c'],
            ['key' => 'returned', 'label' => 'Returned', 'count' => $returnedCount, 'fill' => '#b65445'],
        ];
        $statusSum = $approvedCount + $pendingCount + $returnedCount;
        foreach ($statusMeta as $index => $status) {
            $statusMeta[$index]['pct'] = $statusSum > 0 ? round($status['count'] / $statusSum * 100) : 0;
        }
    @endphp
    <div class="staff-dashboard">
        @if(session('status'))<p class="sd-notice" role="status">{{ session('status') }}</p>@endif
        <x-dashboard-welcome />
        <x-staff-dashboard-summary :items="$summaryItems" label="CELP Head dashboard summary" />
        <x-staff-review-queue :projects="$queue" :total="$pendingProposals"
            title="Awaiting CELP Head review" description="Proposals endorsed by the CELP Coordinator."
            :all-url="route('projects.celp_head_review')" />
        <div class="sd-grid sd-grid--charts">
            <x-analytics.columns title="Monthly project submissions" description="Organization-initiated projects · last 6 months" :data="$projectTrend" :series="[['key'=>'approved','label'=>'Approved','color'=>'#078d70'],['key'=>'pending','label'=>'Pending','color'=>'#c98208'],['key'=>'returned','label'=>'Returned','color'=>'#d94e74']]" :record-url="route('projects.all', ['initiators'=>1])" />
            <x-analytics.radial title="Projects overview" description="Current institution-wide project statuses" :items="$statusMeta" total-label="Projects" :links="['approved'=>route('projects.all',['status_group'=>'approved']),'pending'=>route('projects.all',['status_group'=>'pending']),'returned'=>route('projects.all',['status_group'=>'returned'])]" holo3d :records="$holoRecords" preference-key="celp-head-hologram-{{ auth()->id() }}">
                <a class="sd-text-link" href="{{ route('projects.all') }}">View all projects <x-ui-icon name="arrow-right" :size="16" /></a>
                <button type="button" class="sd-button" id="chd-projects-toggle" aria-expanded="false" aria-controls="chd-projects-table">Show status counts</button>
                <table class="sd-status-table" id="chd-projects-table" hidden>
                    <caption class="sd-sr-only">Project counts by status</caption>
                    <thead><tr><th scope="col">Status</th><th scope="col">Projects</th><th scope="col">Share</th></tr></thead>
                    <tbody>@foreach($statusMeta as $status)<tr><td>{{ $status['label'] }}</td><td>{{ $status['count'] }}</td><td>{{ $status['pct'] }}%</td></tr>@endforeach</tbody>
                </table>
            </x-analytics.radial>
        </div>
        <div class="sd-grid">
            <section class="sd-panel" aria-labelledby="head-recent-projects-title">
                <header class="sd-panel-heading">
                    <h2 id="head-recent-projects-title"><x-ui-icon name="file" :size="21" /> Recent projects</h2>
                    <a class="sd-text-link" href="{{ route('projects.all') }}">View all projects <x-ui-icon name="arrow-right" :size="16" /></a>
                </header>
                @if($recentProjects->isEmpty())
                    <div class="sd-empty"><x-ui-icon name="inbox" :size="24" /><div><strong>No projects yet</strong><p>Organization and department proposals will appear here after submission.</p></div></div>
                @else
                    <ul class="sd-update-list">
                        @foreach($recentProjects as $project)
                            <li class="sd-project">
                                <div class="sd-project-main">
                                    <strong>{{ $project->title }}</strong>
                                    <span class="sd-record-meta">{{ $project->creator?->organization_name ?: ($project->creator?->name ?? 'Unknown organization') }}</span>
                                    <span class="sd-status sd-status--{{ $project->trackingTone() }}">{{ $project->trackingStatusLabel() }}</span>
                                </div>
                                <a class="sd-text-link" href="{{ route('projects.tracking.show', $project) }}" aria-label="View proposal: {{ $project->title }}"><x-ui-icon name="eye" :size="17" /> View proposal</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="sd-panel" aria-labelledby="head-administration-title">
                <header class="sd-panel-heading"><h2 id="head-administration-title"><x-ui-icon name="settings" :size="21" /> Administration and reports</h2></header>
                <nav class="sd-links" aria-label="CELP Head administration and reports">
                    <a href="{{ route('users.create') }}"><x-ui-icon name="plus" :size="19" /> Create an account <x-ui-icon name="chevron-right" :size="17" /></a>
                    <a href="{{ route('users.index') }}"><x-ui-icon name="users" :size="19" /> Manage accounts <x-ui-icon name="chevron-right" :size="17" /></a>
                    <a href="{{ route('reports.operational') }}"><x-ui-icon name="download" :size="19" /> Generate reports <x-ui-icon name="chevron-right" :size="17" /></a>
                    <a href="{{ route('projects.all') }}"><x-ui-icon name="file" :size="19" /> Browse all projects <x-ui-icon name="chevron-right" :size="17" /></a>
                </nav>
            </section>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.getElementById('chd-projects-toggle');
            const table = document.getElementById('chd-projects-table');
            if (!toggle || !table) return;
            toggle.addEventListener('click', function () {
                const isOpening = table.hasAttribute('hidden');
                table.toggleAttribute('hidden', !isOpening);
                toggle.setAttribute('aria-expanded', String(isOpening));
                toggle.textContent = isOpening ? 'Hide status counts' : 'Show status counts';
            });
        });
    </script>
@endsection
