@extends('layouts.admin')

@section('title', 'CELP Coordinator Dashboard')
@section('topbar-class', 'staff-topbar')
@section('topbar-meta')
    <time class="sd-header-date" datetime="{{ now()->toDateString() }}">{{ now()->timezone('Asia/Manila')->format('l, M j, Y') }}</time>
@endsection

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/staff-dashboard.css')">
    @php
        $summaryItems = [
            ['label' => 'Awaiting second review', 'value' => $pendingSecondReview, 'icon' => 'clipboard', 'href' => route('projects.coordinator_review'), 'detail' => 'View review queue', 'primary' => true],
            ['label' => 'Active activities', 'value' => $activeActivities, 'icon' => 'calendar-check', 'href' => route('activities.monitor'), 'detail' => 'Monitor activities'],
            ['label' => 'Evaluation reports', 'value' => $evaluationSummaries, 'icon' => 'chart', 'href' => route('evaluations.view'), 'detail' => 'View evaluation summaries'],
            ['label' => 'Returned for revision', 'value' => collect($workflowStages)->firstWhere('key', 'returned')['count'] ?? 0, 'icon' => 'restore', 'detail' => 'Returned by your office'],
        ];
    @endphp
    <div class="staff-dashboard">
        @if(session('status'))<p class="sd-notice" role="status">{{ session('status') }}</p>@endif
        <x-dashboard-welcome />
        <x-staff-dashboard-summary :items="$summaryItems" label="CELP Coordinator dashboard summary" />
        <x-staff-review-queue :projects="$queue" :total="$pendingSecondReview"
            title="Awaiting second review" description="Proposals endorsed by the CELP Secretary."
            :all-url="route('projects.coordinator_review')" />
        <div class="sd-grid sd-grid--charts">
            <x-analytics.columns title="CELP Coordinator review decisions" description="Recorded decisions · last 6 months" :data="$reviewTrend" :series="[['key'=>'advanced','label'=>'Endorsed to CELP Head','color'=>'#078d70'],['key'=>'returned','label'=>'Returned to applicants','color'=>'#d94e74']]" unit="decisions" breakdown-label="By decision" mode="grouped" />
            <x-analytics.radial title="CELP Coordinator pipeline" description="Current workflow status" :items="$workflowStages" total-label="In workflow" :pipeline="true" :links="['pending'=>route('projects.coordinator_review')]" holo3d :records="$holoRecords" preference-key="celp-coordinator-hologram-{{ auth()->id() }}" />
        </div>
        <div class="sd-grid">
            <section class="sd-panel" aria-labelledby="coordinator-announcements-title">
                <header class="sd-panel-heading"><h2 id="coordinator-announcements-title"><x-ui-icon name="megaphone" :size="21" /> Latest announcements</h2></header>
                @if($announcements->isEmpty())
                    <div class="sd-empty"><x-ui-icon name="mail" :size="24" /><div><strong>No announcements yet</strong><p>Published announcements from the CELP Secretary will appear here.</p></div></div>
                @else
                    <ul class="sd-update-list">
                        @foreach($announcements as $announcement)
                            <li>
                                <strong>{{ $announcement->title }}</strong>
                                @if($announcement->published_at || $announcement->created_at)
                                    @php($publishedAt = $announcement->published_at ?? $announcement->created_at)
                                    <time datetime="{{ $publishedAt->toIso8601String() }}">{{ $publishedAt->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT</time>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="sd-panel" aria-labelledby="coordinator-resources-title">
                <header class="sd-panel-heading"><h2 id="coordinator-resources-title"><x-ui-icon name="file" :size="21" /> Reports and records</h2></header>
                <nav class="sd-links" aria-label="CELP Coordinator reports and records">
                    <a href="{{ route('reports.coordinator') }}"><x-ui-icon name="download" :size="19" /> Generate reports <x-ui-icon name="chevron-right" :size="17" /></a>
                    <a href="{{ route('evaluations.view') }}"><x-ui-icon name="chart" :size="19" /> View evaluation summaries <x-ui-icon name="chevron-right" :size="17" /></a>
                    <a href="{{ route('activities.monitor') }}"><x-ui-icon name="calendar-check" :size="19" /> Monitor activities <x-ui-icon name="chevron-right" :size="17" /></a>
                </nav>
            </section>
        </div>
    </div>
@endsection
