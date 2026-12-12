@php
    $dashboard = $data['dashboard'];
    $detail = $data['detail'];
    $mainHeadings = array_keys($data['rows']->first() ?? ['Activity title' => '']);
    [$printMainHeadings, $printMainRows] = \App\Support\ReportColumnRegistry::filterCsv(
        'evaluation-results.overview',
        $data['filters']['columns'] ?? null,
        $mainHeadings,
        $data['rows']->map(fn ($row) => array_values($row))
    );
    [$printResponseHeadings, $printResponseRows] = \App\Support\ReportColumnRegistry::filterCsv(
        'evaluation-results.detail',
        $data['filters']['columns'] ?? null,
        ['Response', 'Respondent type', 'Source', 'Average rating', 'Ratings recorded'],
        collect($detail['responseRows'] ?? [])->map(fn ($row) => [
            'Form '.$row['number'], $row['type'], $row['source'], $row['average'] ?? 'N/A', $row['rating_count'],
        ])
    );
    $printReportKey = $data['isDetail'] ? 'evaluation-results.detail' : 'evaluation-results.overview';
    $printCsvUrl = url()->current().'?'.http_build_query(array_merge(request()->query(), ['format' => 'csv']));
    $printUrl = url()->current().'?'.http_build_query(array_merge(request()->query(), ['format' => 'print']));
    $formatAverage = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 2).' / 5';
    $formatRate = fn ($value) => $value === null ? 'N/A' : number_format((float) $value, 1).'%';
    $metrics = [
        'Activities in scope' => $dashboard['totalActivities'],
        'Evaluated activities' => $dashboard['evaluatedActivities'],
        'Beneficiary responses' => $dashboard['beneficiaryResponseCount'] ?? $dashboard['responseCount'],
        'Beneficiary response rate' => $formatRate($dashboard['responseRate']),
        'Implementer responses' => $dashboard['implementerResponseCount'] ?? 'N/A',
        'Overall average rating' => $formatAverage($dashboard['overallAverage']),
        'Beneficiary average rating' => $formatAverage($dashboard['beneficiaryAverage'] ?? null),
        'Implementer average rating' => $formatAverage($dashboard['implementerAverage'] ?? null),
        'Completed evaluations' => $dashboard['completedEvaluations'],
        'Pending / incomplete evaluations' => $dashboard['pendingEvaluations'],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $data['title'] }}</title>
    <style>
        @page { margin:38mm 14mm 14mm; size:A4 landscape; }
        @media print { .institutional-report-header { position:fixed; top:-26mm; left:0; right:0; } }
        @if(!empty($pdfExport))
        .institutional-report-header { position:fixed; top:-26mm; left:0; right:0; }
        @endif
        * { box-sizing:border-box; }
        body { margin:0; color:#152b25; font-family:Arial,Helvetica,sans-serif; font-size:10px; line-height:1.4; }
        .brand { border-bottom:3px solid #0b6a4a; padding-bottom:9px; margin-bottom:12px; }
        .brand h1 { margin:0; color:#0b6a4a; font-size:18px; letter-spacing:.03em; }
        .brand h2 { margin:2px 0 0; color:#173e34; font-size:14px; }
        .meta { margin-top:5px; color:#52665d; font-size:9px; }
        h3 { margin:15px 0 6px; color:#0b6a4a; font-size:12px; border-bottom:1px solid #ccecdf; padding-bottom:4px; }
        .metric-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:6px; margin:10px 0 14px; }
        .metric { border:1px solid #dcebe4; border-radius:5px; padding:7px; background:#f8fcfa; }
        .metric-label { color:#52665d; font-size:8px; min-height:23px; }
        .metric-value { margin-top:3px; color:#0b6a4a; font-size:14px; font-weight:bold; }
        table { width:100%; border-collapse:collapse; page-break-inside:auto; }
        th { padding:5px; color:#173e34; background:#dff4e8; border:1px solid #bcdccc; text-align:left; font-size:8px; }
        td { padding:5px; border:1px solid #dbe7e1; vertical-align:top; font-size:8.5px; }
        tr { page-break-inside:avoid; }
        .two-col { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .muted { color:#64786e; }
        .feedback { margin:0 0 5px; padding:5px 7px; border-left:2px solid #9ed7bf; background:#f8fcfa; }
        .privacy { margin-top:12px; padding:7px; border:1px solid #dce7ee; background:#f8fafc; color:#52665d; font-size:8px; }
        .page-break { page-break-before:always; }
        @media screen { body { max-width:1180px; margin:24px auto; padding:0 18px; background:#fff; } .screen-actions { display:flex; justify-content:flex-end; margin-bottom:12px; } .screen-actions button { padding:8px 13px; border:1px solid #b9d8c9; border-radius:7px; background:#0b6a4a; color:#fff; font-weight:bold; cursor:pointer; } }
        @media print { .screen-actions { display:none; } }
    </style>
</head>
<body>
    <div class="screen-actions"><button type="button" data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ $printCsvUrl }}" data-print-options-print-url="{{ $printUrl }}">Print</button><x-print-options-dialog :report-key="$printReportKey" :role="auth()->user()->role" /></div>
    <header class="brand">
        @include('reports.partials.branding', ['brandingTitle' => $data['title']])
        <div class="meta">Role: {{ role_label(auth()->user()->role) }}</div>
        <h2>ProjectLink · {{ $data['title'] }}</h2>
        <div class="meta">Generated {{ now()->timezone(config('app.display_timezone', 'Asia/Manila'))->format('F j, Y g:i A') }} · {{ $data['filterSummary'] }}</div>
    </header>

    <section class="metric-grid">
        @foreach($metrics as $label => $value)
            <div class="metric"><div class="metric-label">{{ $label }}</div><div class="metric-value">{{ $value }}</div></div>
        @endforeach
    </section>

    <h3>Activity evaluation results</h3>
    <table>
        <thead><tr>@foreach($printMainHeadings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse($printMainRows as $row)
                <tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
            @empty
                <tr><td>No activities match the selected filters.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($detail)
        <h3>Criterion results</h3>
        <table>
            <thead><tr><th>Criterion</th><th>Respondent type</th><th>Average rating</th><th>Scores recorded</th></tr></thead>
            <tbody>
                @foreach($detail['criterionResults'] as $criterion)
                    <tr><td>{{ $criterion['label'] }}</td><td>{{ $criterion['respondent_type'] }}</td><td>{{ $formatAverage($criterion['average']) }}</td><td>{{ $criterion['count'] }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <div class="two-col">
            <section>
                <h3>Rating distribution</h3>
                <table><thead><tr><th>Rating</th><th>Count</th></tr></thead><tbody>
                    @foreach($detail['distribution']['overall'] as $rating => $count)<tr><td>{{ $rating }} / 5 · {{ \App\Models\EvaluationCriterion::SCALE[$rating] }}</td><td>{{ $count }}</td></tr>@endforeach
                </tbody></table>
            </section>
            <section>
                <h3>Anonymous response overview</h3>
                    <table><thead><tr>@foreach($printResponseHeadings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead><tbody>
                    @foreach($printResponseRows as $row)<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>@endforeach
                </tbody></table>
            </section>
        </div>

        <div class="two-col">
            @foreach(['Suggestions for improvement' => $detail['suggestions'], 'Participant observations' => $detail['observations']] as $heading => $items)
                <section>
                    <h3>{{ $heading }}</h3>
                    @forelse($items as $item)<p class="feedback">{{ $item }}</p>@empty<p class="muted">No written feedback was recorded.</p>@endforelse
                </section>
            @endforeach
        </div>
        <div class="privacy">Privacy safeguard: response rows contain no respondent names, account IDs, or encoder identities. Written feedback is included as anonymous evaluation content for authorized institutional review.</div>
    @endif

    @if($autoPrint)
        <script>window.addEventListener('load', function () { window.print(); });</script>
    @endif
</body>
</html>
