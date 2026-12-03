@extends('layouts.admin')
@section('title', 'Import Schedule')
@section('subtitle', 'Bring your personal schedules into ProjectLink')
@section('content')
@vite('resources/js/calendar-import.js')
<div class="pl-cal pl-cal-import" data-calendar-import data-preview-url="{{ route('calendar.imports.preview') }}" data-confirm-base="{{ url('/calendar/imports') }}" data-calendar-url="{{ route('calendar.index') }}" data-template-headers="{{ json_encode(\App\Services\PersonalCalendarService::IMPORT_HEADERS) }}">
    <a class="pl-cal-back" href="{{ route('calendar.index') }}">← Back to my calendar</a>
    <header class="pl-cal-hero"><div><span class="pl-cal-eyebrow">ProjectLink calendar</span><h1>A fresh start for your schedule.</h1><p>Upload an Excel or CSV file, review its entries, and choose when to import.</p><span class="pl-cal-private">Private · These schedules are saved only to your account</span></div></header>
    <section class="pl-cal-panel"><div class="pl-cal-toolbar"><div><h2>1. Choose your schedule file</h2><p class="pl-cal-muted">Excel (.xlsx or .xls) or CSV · Up to 2 MB and 500 schedules</p></div><div class="pl-cal-actions"><a class="pl-cal-button" href="{{ route('calendar.import.template') }}">CSV template</a><button type="button" class="pl-cal-button" data-cal-excel-template>Excel template</button></div></div>
        <label class="pl-cal-upload">Select your schedule file<input type="file" accept=".xlsx,.xls,.csv" data-cal-import-file></label>
        <p class="pl-cal-muted">Use the template headings. Dates: YYYY-MM-DD. Times: 24-hour HH:MM. Categories: personal, meeting, deadline, reminder. Use yes/no for All day; an empty End date uses the Start date. Only the first worksheet is imported.</p>
        <p class="pl-cal-error" data-cal-import-error role="alert" hidden></p><p class="pl-cal-status" data-cal-import-progress role="status" hidden></p>
    </section>
    <section class="pl-cal-panel" data-cal-import-preview hidden><h2>2. Review before importing</h2><p class="pl-cal-muted" data-cal-import-source></p><div class="pl-cal-import-counts" data-cal-import-counts></div><div class="pl-cal-preview-scroll"><table class="pl-cal-preview-table"><thead><tr><th>Row</th><th>Schedule</th><th>Date and time (PHT)</th><th>Result</th></tr></thead><tbody data-cal-import-rows></tbody></table></div><p class="pl-cal-muted">Only valid new schedules will be saved. Invalid and duplicate rows will be skipped. Review previews within 30 minutes.</p><div class="pl-cal-dialog-actions"><button type="button" class="pl-cal-button pl-cal-button-primary" data-cal-import-confirm disabled>Import schedules</button></div></section>
    <section class="pl-cal-panel" data-cal-import-success role="status" hidden><h2>Schedules imported</h2><p data-cal-import-result></p><a class="pl-cal-button pl-cal-button-primary" href="{{ route('calendar.index') }}">Open my calendar</a></section>
    <noscript><p class="pl-cal-error">Enable JavaScript to preview and import your schedule file.</p></noscript>
</div>
@endsection
