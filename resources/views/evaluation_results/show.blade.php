@extends('layouts.admin')

@section('title', 'Evaluation Results')
@section('subtitle', $announcement->title)

@php
    $statusMeta = [
        'not_started' => ['Not started', '#f1f5f9', '#475569'],
        'encoding' => ['Encoding in progress', '#fffbeb', '#92400e'],
        'correction' => ['For revision', '#fff7ed', '#9a3412'],
        'submitted' => ['Submitted — awaiting review', '#eff6ff', '#1d4ed8'],
        'completed' => ['Completed', '#ecfdf5', '#065f46'],
    ];
    [$statusText, $statusBackground, $statusColor] = $statusMeta[$status] ?? [$statusLabel, '#f1f5f9', '#475569'];
    $formatAverage = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 2).' / 5';
    $formatRate = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 1).'%';
    $ratingLabels = \App\Models\EvaluationCriterion::SCALE;
@endphp

@section('content')

<style>
    .erd-page { display:grid; width:100%; max-width:100%; min-width:0; gap:18px; }
    .erd-page > * { min-width:0; max-width:100%; }
    .erd-crumbs { display:flex; align-items:center; gap:7px; color:#64786e; font-size:.84rem; }
    .erd-crumbs a { color:#0b6a4a; font-weight:800; text-decoration:none; }
    .erd-crumbs a:hover { text-decoration:underline; }
    .erd-hero { padding:23px; border:1px solid #ccecdf; border-radius:18px; background:#fff; box-shadow:0 8px 24px rgba(11,42,42,.06); }
    .erd-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:18px; }
    .erd-heading h1 { margin:0; color:#123f33; font-size:clamp(1.35rem,2.6vw,1.85rem); line-height:1.2; }
    .erd-heading p { margin:8px 0 0; color:#52665d; font-size:.92rem; }
    .erd-status { display:inline-flex; flex:0 0 auto; padding:6px 11px; border-radius:999px; font-size:.76rem; font-weight:850; }
    .erd-heading-actions { display:flex; align-items:center; gap:9px; flex:0 0 auto; }
    .erd-export { position:relative; }
    .erd-export summary { display:inline-flex; align-items:center; gap:7px; min-height:36px; padding:7px 11px; border:1px solid #d7e4dd; border-radius:9px; background:#fff; color:#315247; font-size:.8rem; font-weight:850; cursor:pointer; list-style:none; }
    .erd-export summary::-webkit-details-marker { display:none; }
    .erd-export summary::after { content:'⌄'; }
    .erd-export[open] summary::after { content:'⌃'; }
    .erd-export-menu { position:absolute; right:0; z-index:20; display:grid; min-width:190px; margin-top:7px; padding:6px; border:1px solid #dcebe4; border-radius:11px; background:#fff; box-shadow:0 14px 30px rgba(15,23,42,.14); }
    .erd-export-menu a { padding:9px 10px; border-radius:7px; color:#315247; font-size:.8rem; font-weight:700; text-decoration:none; white-space:nowrap; }
    .erd-export-menu a:hover { background:#f0fdf7; color:#0b6a4a; }
    .erd-meta { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-top:20px; padding-top:17px; border-top:1px solid #dcebe4; }
    .erd-meta-label { color:#64786e; font-size:.7rem; font-weight:850; letter-spacing:.04em; text-transform:uppercase; }
    .erd-meta-value { margin-top:3px; color:#173e34; font-size:.9rem; font-weight:750; overflow-wrap:anywhere; }
    .erd-note { display:flex; gap:10px; align-items:flex-start; padding:14px 17px; border:1px solid #d8e4ee; border-radius:13px; background:#f8fafc; color:#475569; font-size:.87rem; }
    .erd-note strong { color:#173e34; }
    .erd-cards { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:13px; }
    .erd-card { min-width:0; padding:16px; border:1px solid #e1ebe6; border-radius:14px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .erd-card-label { min-height:36px; color:#52665d; font-size:.76rem; font-weight:850; line-height:1.35; }
    .erd-card-value { margin-top:6px; color:#103d31; font-size:1.45rem; font-weight:850; line-height:1.1; font-variant-numeric:tabular-nums; }
    .erd-card-note { margin-top:7px; color:#64786e; font-size:.73rem; line-height:1.35; }
    .erd-card-note.is-warning { color:#b42318; font-weight:700; }
    .erd-panel { min-width:0; padding:19px; border:1px solid #e1ebe6; border-radius:15px; background:#fff; box-shadow:0 6px 18px rgba(11,42,42,.05); }
    .erd-panel h2 { margin:0; color:#173e34; font-size:1.02rem; }
    .erd-intro { margin:4px 0 16px; color:#64786e; font-size:.83rem; }
    .erd-grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
    .erd-bars { display:grid; gap:12px; }
    .erd-bar-row { display:grid; grid-template-columns:minmax(135px,1fr) minmax(90px,2fr) 140px; align-items:center; gap:10px; }
    .erd-bar-label { color:#334e43; font-size:.82rem; line-height:1.3; }
    .erd-bar-label small { color:#64786e; font-size:.7rem; }
    .erd-track { height:10px; overflow:hidden; border-radius:999px; background:#e8f1ed; }
    .erd-fill { height:100%; border-radius:inherit; background:linear-gradient(90deg,#0b6a4a,#35c98e); }
    .erd-bar-value { display:flex; justify-content:flex-end; color:#123f33; font-size:.8rem; font-weight:850; text-align:right; font-variant-numeric:tabular-nums; }
    .erd-empty { padding:20px 8px; color:#64786e; font-size:.86rem; text-align:center; }
    .erd-list { display:grid; gap:8px; }
    .erd-list-item { padding:10px 0; border-bottom:1px solid #edf3ef; color:#334e43; font-size:.88rem; }
    .erd-list-item:last-child { border-bottom:0; }
    .erd-list-item strong { color:#173e34; }
    .erd-feedback-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
    .erd-quote { margin:0 0 11px; padding:9px 12px; border-left:3px solid #b9dfce; border-radius:0 8px 8px 0; background:#f8fcfa; color:#475569; font-size:.87rem; line-height:1.5; }
    .erd-table-wrap { min-width:0; max-width:100%; overflow-x:auto; overflow-y:hidden; overscroll-behavior-x:contain; border:1px solid #e1ebe6; border-radius:15px; background:#fff; }
    .erd-table { display:table !important; width:100%; min-width:620px; max-width:none !important; border-collapse:collapse; }
    .erd-table th { padding:11px 13px; color:#52665d; border-bottom:1px solid #dfeae5; font-size:.72rem; font-weight:850; letter-spacing:.04em; text-align:left; text-transform:uppercase; white-space:nowrap; }
    .erd-table td { padding:12px 13px; color:#243d33; border-bottom:1px solid #f0f4f2; font-size:.86rem; vertical-align:top; }
    .erd-table tr:last-child td { border-bottom:0; }
    .erd-number { color:#123f33; font-weight:800; font-variant-numeric:tabular-nums; }
    .erd-private { border:1px solid #e1ebe6; border-radius:13px; background:#fff; overflow:hidden; }
    .erd-private summary { padding:15px 17px; color:#173e34; font-weight:850; cursor:pointer; list-style:none; }
    .erd-private summary::-webkit-details-marker { display:none; }
    .erd-private summary::after { content:'+'; float:right; color:#0b6a4a; font-size:1.15rem; }
    .erd-private[open] summary::after { content:'−'; }
    .erd-private-body { padding:0 17px 17px; }
    .erd-privacy { margin-top:13px; color:#64786e; font-size:.78rem; line-height:1.5; }
    .erd-privacy strong { color:#35594c; }
    .erd-back { display:inline-flex; align-items:center; gap:7px; color:#0b6a4a; font-size:.86rem; font-weight:800; text-decoration:none; }
    .erd-back:hover { text-decoration:underline; }
    @media (max-width:1050px) { .erd-cards { grid-template-columns:repeat(3,minmax(0,1fr)); } .erd-meta { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:760px) { .erd-heading { flex-direction:column; } .erd-grid-2,.erd-feedback-grid { grid-template-columns:1fr; } }
    @media (max-width:520px) { .erd-cards { grid-template-columns:repeat(2,minmax(0,1fr)); } .erd-hero,.erd-panel { padding:15px; } .erd-card { padding:13px; } .erd-card-value { font-size:1.2rem; } .erd-meta { grid-template-columns:1fr; } .erd-bar-row { grid-template-columns:1fr 1.2fr 125px; gap:7px; } }
</style>

<div class="erd-page">
    <div class="erd-crumbs">
        <a class="erd-back" href="{{ route('evaluation_results.index', $backQuery) }}">
            <x-ui-icon name="arrow-left" :size="16" /> Back to Evaluation Results
        </a>
        <span aria-hidden="true">›</span>
        <span>Activity detail</span>
    </div>

    <section class="erd-hero">
        <div class="erd-heading">
            <div>
                <h1>{{ $announcement->title }}</h1>
                <p>{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'Unknown organizing office' }} · Activity evaluation results</p>
            </div>
            <div class="erd-heading-actions">
                <details class="erd-export">
                    <summary>Export</summary>
                    <div class="erd-export-menu">
                        <a href="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'csv'])) }}" data-print-options-trigger data-print-options-action="csv" data-print-options-csv-url="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'csv'])) }}" data-print-options-print-url="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'print'])) }}">Download CSV</a>
                        <a href="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'docx'])) }}">Download Word (.docx)</a>
                        <a href="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'pdf'])) }}">Download PDF</a>
                        <a href="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'xlsx'])) }}">Download Excel (.xlsx)</a>
                        <a href="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'print'])) }}" data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'csv'])) }}" data-print-options-print-url="{{ route('evaluation_results.activity_export', array_merge($backQuery, ['announcement' => $announcement, 'format' => 'print'])) }}">Print results</a>
                    </div>
                </details>
                <x-print-options-dialog report-key="evaluation-results.detail" :role="auth()->user()->role" />
                <span class="erd-status" style="background:{{ $statusBackground }}; color:{{ $statusColor }}">{{ $statusText }}</span>
            </div>
        </div>
        <div class="erd-meta">
            <div><div class="erd-meta-label">Organizing office / organization</div><div class="erd-meta-value">{{ $announcement->creator?->organization_name ?: $announcement->creator?->name ?: 'N/A' }}</div></div>
            <div><div class="erd-meta-label">Activity date</div><div class="erd-meta-value">{{ $announcement->event_date?->format('M j, Y g:i A') ?: 'N/A' }}</div></div>
            <div><div class="erd-meta-label">Location</div><div class="erd-meta-value">{{ $announcement->event_location ?: 'N/A' }}</div></div>
            <div><div class="erd-meta-label">Linked project</div><div class="erd-meta-value">{{ $announcement->project?->title ?: 'N/A' }}</div></div>
        </div>
    </section>

    @if($status === 'correction')
        <div class="erd-note" role="status"><strong>Reopened for correction.</strong> The results below may change when the activity owner resubmits the evaluation batch.</div>
    @endif

    <section class="erd-cards" aria-label="Activity evaluation summary">
        @foreach(['beneficiary', 'implementer'] as $type)
            @php $stat = $responseStats[$type]; @endphp
            <article class="erd-card">
                <div class="erd-card-label">{{ $stat['label'] }} responses</div>
                <div class="erd-card-value">{{ $stat['responses'] }}</div>
                <div class="erd-card-note">{{ $stat['eligible'] !== null ? 'of '.$stat['eligible'].' eligible respondents' : 'Eligible respondent count not recorded' }}</div>
            </article>
        @endforeach
        <article class="erd-card">
            <div class="erd-card-label">Total responses</div>
            <div class="erd-card-value">{{ $responseCount }}</div>
            <div class="erd-card-note">All respondent types</div>
        </article>
        <article class="erd-card">
            <div class="erd-card-label">Overall average rating</div>
            <div class="erd-card-value"><x-rating-stars :value="$overallAverage" label="Overall average rating" /></div>
            <div class="erd-card-note">Valid recorded scores only</div>
        </article>
        <article class="erd-card">
            <div class="erd-card-label">Beneficiary response rate</div>
            <div class="erd-card-value">{{ $formatRate($responseStats['beneficiary']['rate']) }}</div>
            <div class="erd-card-note {{ $responseStats['beneficiary']['exceeds_eligible'] ? 'is-warning' : '' }}">
                @if($responseStats['beneficiary']['exceeds_eligible'])
                    {{ $responseStats['beneficiary']['responses'] }} responses recorded for {{ $responseStats['beneficiary']['eligible'] }} eligible beneficiaries; review the counts.
                @elseif($responseStats['beneficiary']['eligible'] !== null && (int) $responseStats['beneficiary']['eligible'] > 0)
                    Based on {{ $responseStats['beneficiary']['eligible'] }} stored eligible beneficiaries
                @else
                    N/A when eligible count is unavailable
                @endif
            </div>
        </article>
    </section>

    <div class="erd-grid-2">
        @foreach(['beneficiary' => 'Beneficiary ratings', 'implementer' => 'Volunteer / implementer ratings'] as $type => $heading)
            <section class="erd-panel">
                <h2>{{ $heading }}</h2>
                <p class="erd-intro">Average rating by criterion; unanswered questions are excluded.</p>
                @php $typeCriteria = $criterionResults->where('respondent_type', $type); @endphp
                @if($typeCriteria->isEmpty())
                    <div class="erd-empty">No criteria have been rated for this respondent group.</div>
                @else
                    <div class="erd-bars">
                        @foreach($typeCriteria as $criterion)
                            <div class="erd-bar-row">
                                <div class="erd-bar-label">{{ $criterion['label'] }} @if($criterion['legacy'])<small>(retired)</small>@endif</div>
                                <div class="erd-track"><div class="erd-fill" style="width:{{ $criterion['average'] === null ? 0 : min(100, ($criterion['average'] / 5) * 100) }}%"></div></div>
                                <div class="erd-bar-value"><x-rating-stars compact :value="$criterion['average']" :label="$criterion['label'].' average rating'" /></div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    <div class="erd-grid-2">
        @foreach(['overall' => 'Overall rating distribution', 'beneficiary' => 'Beneficiary rating distribution', 'implementer' => 'Implementer rating distribution'] as $type => $heading)
            <section class="erd-panel">
                <h2>{{ $heading }}</h2>
                <p class="erd-intro">Recorded criterion scores on the official 1–5 scale.</p>
                <div class="erd-bars">
                    @php $maxRating = max(1, max($distribution[$type])); @endphp
                    @foreach($distribution[$type] as $rating => $count)
                        <div class="erd-bar-row">
                            <div class="erd-bar-label">{{ $rating }} / 5 · {{ $ratingLabels[$rating] }}</div>
                            <div class="erd-track"><div class="erd-fill" style="width:{{ ($count / $maxRating) * 100 }}%; background:{{ $rating >= 4 ? '#13b886' : ($rating === 3 ? '#f59e0b' : '#ef6a6a') }}"></div></div>
                            <div class="erd-bar-value">{{ $count }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="erd-grid-2">
        <section class="erd-panel">
            <h2>Highest-rated criteria</h2>
            <p class="erd-intro">Potential strengths are shown as measured ratings, not inferred from comments.</p>
            @if($highestRated->isEmpty())
                <div class="erd-empty">No rated criteria are available.</div>
            @else
                <div class="erd-list">
                    @foreach($highestRated as $criterion)
                        <div class="erd-list-item">
                            <strong>{{ $criterion['label'] }}</strong><br>
                            <small>
                                {{ $criterion['respondent_type'] === 'implementer' ? 'Volunteer / implementer' : 'Beneficiary' }} ·
                                <x-rating-stars
                                    compact
                                    :value="$criterion['average']"
                                    :label="$criterion['label'].' average rating'"
                                />
                                from {{ $criterion['count'] }} scores
                            </small>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="erd-panel">
            <h2>Response sources</h2>
            <p class="erd-intro">How the recorded evaluation forms entered ProjectLink.</p>
            @if(empty($sourceCounts))
                <div class="erd-empty">No response source information is available.</div>
            @else
                <div class="erd-list">
                    @foreach($sourceCounts as $source => $count)
                        <div class="erd-list-item"><strong>{{ $sourceLabels[$source] ?? ucfirst($source) }}</strong><span style="float:right" class="erd-number">{{ $count }}</span></div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if($customResults->isNotEmpty())
        <section class="erd-panel">
            <h2>Individual evaluation question results</h2>
            <p class="erd-intro">Additional questions configured for this activity, grouped by respondent type.</p>
            <div class="erd-list">
                @foreach($customResults as $question)
                    <div class="erd-list-item">
                        <strong>{{ $question['question'] }}</strong><br>
                        <small>{{ $question['type'] }} · {{ $question['count'] }} answers</small>
                        @if($question['average'] !== null)
                            <div style="display:flex; align-items:center; gap:7px; margin-top:7px">
                                <x-rating-stars compact :value="$question['average']" :label="$question['question'].' average rating'" />
                                <span class="erd-number">average</span>
                            </div>
                        @elseif($question['counts'])
                            <div style="display:flex; flex-wrap:wrap; gap:7px; margin-top:8px">
                                @foreach($question['counts'] as $answer => $count)
                                    <span style="padding:5px 9px; border:1px solid #dcebe4; border-radius:999px; color:#35594c; font-size:.78rem">{{ $answer }} <strong>{{ $count }}</strong></span>
                                @endforeach
                            </div>
                        @elseif($question['answers'])
                            <div style="margin-top:9px">
                                @foreach($question['answers'] as $answer)
                                    <blockquote class="erd-quote">{{ $answer }}</blockquote>
                                @endforeach
                            </div>
                        @else
                            <div style="margin-top:7px; color:#64786e">No answer recorded.</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="erd-feedback-grid">
        @foreach(['suggestions' => ['Suggestions for improvement', $suggestions], 'observations' => ['Participant observations', $observations]] as $key => [$heading, $items])
            <section class="erd-panel">
                <h2>{{ $heading }}</h2>
                <p class="erd-intro">{{ $items->count() }} anonymous written response(s).</p>
                @forelse($items->take(30) as $item)
                    <blockquote class="erd-quote">{{ $item }}</blockquote>
                @empty
                    <div class="erd-empty">No written feedback was recorded.</div>
                @endforelse
                @if($items->count() > 30)
                    <div class="erd-privacy">Showing the first 30 comments for page performance.</div>
                @endif
            </section>
        @endforeach
    </div>

    <details class="erd-private">
        <summary>Anonymized individual response overview</summary>
        <div class="erd-private-body">
            <p class="erd-intro">Respondent names and account IDs remain hidden. Authorized reviewers can see the PI uploader and private proof metadata for each encoded form.</p>
            @if($responseRows->isEmpty())
                <div class="erd-empty">No individual responses are available.</div>
            @else
                <div class="erd-table-wrap">
                    <table class="erd-table">
                        <thead><tr><th>Response</th><th>Respondent type</th><th>Source</th><th>Average rating</th><th>Ratings recorded</th><th>Uploader / timestamp</th><th>Private proof</th></tr></thead>
                        <tbody>
                            @foreach($responseRows as $row)
                                <tr>
                                    <td class="erd-number">Form {{ $row['number'] }}</td>
                                    <td>{{ $row['type'] === 'implementer' ? 'Volunteer / implementer' : 'Beneficiary' }}</td>
                                    <td>{{ $row['source'] }}</td>
                                    <td class="erd-number"><x-rating-stars compact :value="$row['average']" label="Response average rating" /></td>
                                    <td class="erd-number">{{ $row['rating_count'] }}</td>
                                    <td>
                                        <strong>{{ $row['evidence']['uploaded_by'] ?? $row['encoded_by'] }}</strong><br>
                                        <small>{{ ($row['evidence']['uploaded_at'] ?? $row['encoded_at'])?->timezone(config('app.display_timezone', 'Asia/Manila'))->format('M j, Y g:i A') ?? 'Timestamp unavailable' }}</small>
                                    </td>
                                    <td>
                                        @if($row['evidence'])
                                            <a class="er-link" href="{{ $row['evidence']['view_url'] }}" target="_blank" rel="noopener">View proof</a>
                                            <br><a class="er-link" href="{{ $row['evidence']['download_url'] }}">Download</a>
                                            <small style="display:block; max-width:180px; overflow-wrap:anywhere">{{ $row['evidence']['name'] }}</small>
                                        @else
                                            <span style="color:#9a3412">Not attached</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <div class="erd-privacy"><strong>Privacy safeguard:</strong> ProjectLink does not store respondent identities with these forms. Uploader and evidence metadata are shown only to authorized reviewers for auditability.</div>
        </div>
    </details>

    @if($evaluation->isSubmitted())
        <div class="erd-note">
            <strong>Batch submitted.</strong> Submitted {{ $evaluation->submitted_at?->timezone(config('app.display_timezone', 'Asia/Manila'))->format('M j, Y g:i A') ?: 'date unavailable' }}. Results are calculated from the stored response ratings.
        </div>
    @endif
</div>

@include('partials.evaluation_review_actions', ['reviewActivity' => $announcement, 'reviewEvaluation' => $evaluation])
@include('partials.evaluation_revision_dialog')
@endsection
