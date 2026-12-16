@extends('layouts.admin')

@section('title', 'Narrative Reports & Certification')
@section('subtitle', 'Upload completed narrative report templates and track annual certification progress')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/narrative-reports.css')">

    <div class="nr-page">
        <header class="nr-header">
            <div>
                <span class="nr-eyebrow"><x-ui-icon name="file" :size="16" /> Post-activity reporting</span>
                <h1>Narrative Reports &amp; Certification</h1>
                <p>Upload one completed narrative report template per activity and follow your annual certification progress.</p>
            </div>
            <a class="nr-button nr-button--secondary" href="{{ route('activities.index') }}"><x-ui-icon name="location" :size="17" /> Browse activities</a>
        </header>

        <section class="nr-progress-card" aria-labelledby="nr-progress-title">
            <div class="nr-progress-card__heading">
                <div class="nr-progress-card__icon"><x-ui-icon name="calendar-check" :size="24" /></div>
                <div>
                    <span class="nr-eyebrow">Academic year {{ $academicYear }}</span>
                    <h2 id="nr-progress-title">Annual certification progress</h2>
                    <p>Two completed activities and two approved uploaded narrative reports are required before the CELP Head can issue a certificate.</p>
                </div>
            </div>
            <div class="nr-progress-summary">
                <strong>{{ min($completedCount, 2) }} of 2 activities completed</strong>
                <progress max="2" value="{{ min($completedCount, 2) }}" aria-label="Completed outreach activities" aria-valuetext="{{ min($completedCount, 2) }} of 2 activities completed">{{ min($completedCount, 2) }} of 2</progress>
                <span>{{ $submittedCount }} of 2 narrative reports submitted</span>
            </div>
            <div class="nr-progress-steps" aria-label="Certification milestones">
                <div class="nr-progress-step {{ $completedCount >= 1 ? 'is-done' : 'is-current' }}"><span>{{ $completedCount >= 1 ? '✓' : '1' }}</span><strong>First activity</strong><small>{{ $completedCount >= 1 ? 'Completed' : 'Awaiting completion' }}</small></div>
                <div class="nr-progress-step {{ $completedCount >= 2 ? 'is-done' : ($completedCount === 1 ? 'is-current' : '') }}"><span>{{ $completedCount >= 2 ? '✓' : '2' }}</span><strong>Second activity</strong><small>{{ $completedCount >= 2 ? 'Completed' : 'Pending' }}</small></div>
                <div class="nr-progress-step {{ $submittedCount >= 2 ? 'is-done' : '' }}"><span>{{ $submittedCount >= 2 ? '✓' : '3' }}</span><strong>CELP review</strong><small>{{ $submittedCount >= 2 ? 'Reports submitted' : 'Reports required' }}</small></div>
                <div class="nr-progress-step"><span>4</span><strong>Certificate</strong><small>Issued after approval</small></div>
            </div>
        </section>

        @if($certificate)
            <section class="nr-certificate-banner" aria-labelledby="nr-certificate-title">
                <div class="nr-certificate-banner__icon"><x-ui-icon name="check-circle" :size="24" /></div>
                <div><span class="nr-eyebrow">Certificate issued</span><h2 id="nr-certificate-title">Your {{ $academicYear }} certificate is ready</h2><p>Certificate No. {{ $certificate->certificate_number }} · Issued {{ $certificate->issued_at?->timezone('Asia/Manila')->format('M j, Y') }}</p></div>
                <div class="nr-certificate-banner__actions"><a class="nr-button nr-button--secondary" target="_blank" rel="noopener" href="{{ route('narrative_reports.certificates.preview', $certificate) }}"><x-ui-icon name="eye" :size="16" /> Preview</a><a class="nr-button nr-button--primary" href="{{ route('narrative_reports.certificates.download', $certificate) }}"><x-ui-icon name="download" :size="16" /> Download</a></div>
            </section>
        @endif

        <form method="GET" action="{{ route('narrative_reports.index') }}" class="nr-filter">
            <label for="nr-ay">Academic year</label>
            <select id="nr-ay" name="ay" onchange="this.form.submit()">
                @foreach($academicYears as $year)
                    <option value="{{ $year }}" @selected($year === $academicYear)>{{ $year }}</option>
                @endforeach
            </select>
        </form>

        <section class="nr-section" aria-labelledby="nr-activities-title">
            <div class="nr-section__heading">
                <div><h2 id="nr-activities-title">Completed activities</h2><p>Each completed activity receives its own uploaded narrative report.</p></div>
                <span class="nr-count">{{ $completedCount }} {{ \Illuminate\Support\Str::plural('activity', $completedCount) }}</span>
            </div>

            @if($activities->isEmpty())
                <div class="nr-empty">
                    <div class="nr-empty__icon"><x-ui-icon name="calendar-check" :size="25" /></div>
                    <h3>No completed activities for {{ $academicYear }}</h3>
                    <p>Open an activity after its scheduled date and mark it completed to begin its narrative report.</p>
                    <a class="nr-button nr-button--primary" href="{{ route('activities.index') }}">View my activities</a>
                </div>
            @else
                <div class="nr-activity-list">
                    @foreach($activities as $activity)
                        @php($report = $activity->narrativeReport)
                        <article class="nr-activity-card">
                            <div class="nr-activity-card__icon"><x-ui-icon name="file" :size="22" /></div>
                            <div class="nr-activity-card__copy">
                                <span class="nr-activity-card__meta">{{ $activity->event_date?->format('M j, Y') }} · {{ \App\Support\AcademicPeriod::termLabel(\App\Support\AcademicPeriod::termFor($activity->event_date)) }}</span>
                                <h3>{{ $activity->title }}</h3>
                                <p>{{ $report?->statusLabel() ?? 'Narrative report not started' }}</p>
                            </div>
                            <div class="nr-activity-card__action">
                                @if($report?->isSubmitted())
                                    <span class="nr-status nr-status--submitted"><x-ui-icon name="clock" :size="15" /> Submitted</span>
                                @else
                                    <a class="nr-button nr-button--primary" href="{{ route('narrative_reports.create', $activity) }}">
                                        <x-ui-icon name="pencil" :size="16" /> {{ $report ? 'Continue draft' : 'Start report' }}
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
