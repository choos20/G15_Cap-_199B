@props(['reportKey', 'role' => null, 'title' => null])

@php
    $definition = \App\Support\ReportColumnRegistry::definition($reportKey);
    $columns = \App\Support\ReportColumnRegistry::columns($reportKey);
    $dialogRole = $role ?: auth()->user()?->role ?: 'guest';
    $dialogConfig = [
        'reportKey' => $reportKey,
        'role' => $dialogRole,
        'title' => $title ?: ($definition['title'] ?? 'Report'),
        'columns' => $columns,
        'defaultSelected' => collect($columns)->filter(fn (array $column) => $column['essential'] ?? false)->pluck('id')->values()->all(),
    ];
@endphp

@once
    <link rel="stylesheet" href="@versionedAsset('css/print-options-dialog.css')">
    <script src="@versionedAsset('js/print-options-dialog.js')" defer></script>
@endonce

<dialog class="pl-print-options" id="pl-print-options-dialog" data-print-options-dialog
    data-print-options-config="{{ json_encode($dialogConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
    aria-labelledby="pl-print-options-title">
    <form method="dialog" class="pl-print-options__panel" data-print-options-form>
        <header class="pl-print-options__header">
            <div>
                <span class="pl-print-options__eyebrow">Report output</span>
                <h2 id="pl-print-options-title" data-print-options-title>Print options</h2>
                <p data-print-options-subtitle>Choose the columns you want to include.</p>
            </div>
            <button type="button" class="pl-print-options__close" data-print-options-close aria-label="Close print options">&times;</button>
        </header>

        <div class="pl-print-options__body">
            <div class="pl-print-options__presets" aria-label="Column presets">
                <span class="pl-print-options__preset-label">Presets</span>
                <button type="button" class="pl-print-options__chip" data-print-options-preset="essentials">Essentials</button>
                <button type="button" class="pl-print-options__chip" data-print-options-preset="all">All columns</button>
                <button type="button" class="pl-print-options__chip" data-print-options-preset="none">Clear all</button>
            </div>

            <div class="pl-print-options__count" data-print-options-count aria-live="polite"></div>
            <div class="pl-print-options__groups" data-print-options-groups></div>
            <p class="pl-print-options__error" data-print-options-error role="alert" hidden>Select at least one column.</p>

            <label class="pl-print-options__csv-choice" data-print-options-csv-choice>
                <input type="checkbox" data-print-options-same-csv checked>
                <span>Use the same columns for CSV</span>
            </label>
        </div>

        <footer class="pl-print-options__footer">
            <button type="button" class="pl-print-options__secondary" data-print-options-cancel>Cancel</button>
            <button type="button" class="pl-print-options__secondary" data-print-options-csv>Export CSV</button>
            <button type="button" class="pl-print-options__primary" data-print-options-confirm>Print report</button>
            <button type="button" class="pl-print-options__primary" data-print-options-download hidden>Download report</button>
        </footer>
    </form>
</dialog>
