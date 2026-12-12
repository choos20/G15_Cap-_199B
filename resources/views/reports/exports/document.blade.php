<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 38mm 14mm 14mm; }
        .institutional-report-header { position:fixed; top:-26mm; left:0; right:0; }
        body { font-family: DejaVu Sans, sans-serif; color: #172b25; font-size: 9px; }
        h1 { margin: 0 0 4px; color: #07533c; font-size: 18px; }
        .brand { margin-bottom: 3px; color: #52665d; font-size: 8px; font-weight: bold; letter-spacing: .5px; }
        .meta { margin: 0 0 4px; color: #52665d; font-size: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; table-layout: auto; }
        thead { display: table-header-group; }
        th, td { border: 1px solid #cbd5d1; padding: 5px 6px; text-align: left; vertical-align: top; word-wrap: break-word; }
        th { background: #e2f4ec; color: #173e34; font-weight: bold; }
        tr { page-break-inside: avoid; }
        .empty { margin-top: 18px; color: #52665d; font-style: italic; }
    </style>
</head>
<body>
    @include('reports.partials.branding', ['brandingTitle' => $title])
    <p class="meta">Generated {{ now()->timezone(config('app.display_timezone', 'Asia/Manila'))->format('F j, Y g:i A') }}</p>
    @if($filterSummary !== '')<p class="meta">Filters: {{ $filterSummary }}</p>@endif
    @if($headings !== [])
        <table>
            <thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>@foreach(array_values((array) $row) as $value)<td>{{ $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i') : $value }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="empty">No records matched the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <p class="empty">No report columns are available.</p>
    @endif
</body>
</html>
