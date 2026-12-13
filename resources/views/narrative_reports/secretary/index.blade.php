@extends('layouts.admin')

@section('title', 'Narrative Report Review')
@section('subtitle', $queueDescription)

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/narrative-reports.css')">
    <div class="nr-page nr-review-page">
        <header class="nr-header">
            <div>
                <span class="nr-eyebrow"><x-ui-icon name="file" :size="16" /> {{ $showAll ? 'Report tracking' : ($reviewRoleLabel ?? 'CELP Secretary review') }}</span>
                <h1>Narrative Reports &amp; Certification</h1>
                <p>Check each submitted report and its supporting documents before endorsing it to the CELP Coordinator.</p>
            </div>
            <span class="nr-status nr-status--complete"><x-ui-icon name="users" :size="15" /> {{ $showAll ? 'Tracked reports' : 'Review queue' }}</span>
        </header>

        @if(!$isCurrentAssignee)
            <div class="nr-alert" role="status">This stage is assigned to another CELP Secretary account. You can view reports, but only the assigned reviewer can take action.</div>
        @endif
        @if(session('status'))<div class="nr-success" role="status"><x-ui-icon name="check-circle" :size="17" /> {{ session('status') }}</div>@endif
        @error('review')<div class="nr-alert" role="alert">{{ $message }}</div>@enderror

        <section class="nr-section" aria-labelledby="nr-secretary-queue-title">
            <div class="nr-section__heading">
                <div><h2 id="nr-secretary-queue-title">{{ $queueTitle }}</h2><p>{{ number_format($reports->total()) }} report{{ $reports->total() === 1 ? '' : 's' }}. {{ $queueDescription }}</p></div>
                <div class="nr-queue-tabs">
                    <a class="{{ !$showAll ? 'is-active' : '' }}" href="{{ route($queueRoute) }}">My queue</a>
                    <a class="{{ $showAll ? 'is-active' : '' }}" href="{{ route($queueRoute, ['all' => 1]) }}">All tracked</a>
                </div>
            </div>
            <div class="nr-review-table-wrap">
                <table class="nr-review-table">
                    <thead><tr><th>Activity</th><th>Initiator</th><th>Academic year</th><th>Submitted</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($reports as $report)
                            <tr>
                                <td><strong>{{ $report->announcement?->title ?? 'Activity unavailable' }}</strong><small>{{ $report->announcement?->event_date?->format('M j, Y') }}</small></td>
                                <td>{{ $report->initiator?->organization_name ?: ($report->initiator?->name ?? 'Unknown initiator') }}</td>
                                <td>{{ $report->academic_year }}<small>{{ \App\Support\AcademicPeriod::termLabel($report->term) }}</small></td>
                                <td>{{ $report->submitted_at?->diffForHumans() ?? 'Not recorded' }}</td>
                                <td><a class="nr-button nr-button--primary" href="{{ route($showRoute, $report) }}"><x-ui-icon name="eye" :size="16" /> {{ $showAll ? 'Track' : 'Review' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="nr-table-empty"><x-ui-icon name="inbox" :size="28" /><strong>The Secretary queue is clear</strong><span>Submitted narrative reports will appear here.</span></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @if($reports->hasPages())<div>{{ $reports->links('partials.pagination') }}</div>@endif
    </div>
@endsection
