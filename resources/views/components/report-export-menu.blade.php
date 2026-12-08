@props(['csvUrl'])

@php
    $downloadFormats = [
        ['format' => 'csv', 'label' => 'CSV', 'description' => 'Raw data, opens anywhere'],
        ['format' => 'docx', 'label' => 'Word (.docx)', 'description' => 'Editable report'],
        ['format' => 'pdf', 'label' => 'PDF', 'description' => 'Ready to share'],
        ['format' => 'xlsx', 'label' => 'Excel (.xlsx)', 'description' => 'Sortable spreadsheet'],
    ];
@endphp

<details class="pl-report-export-menu">
    <summary class="pl-report-export-trigger"><x-ui-icon name="download" :size="16" /> <span>Export</span> <x-ui-icon name="chevron-down" :size="14" /></summary>
    <div class="pl-report-export-popover" aria-label="Download report">
        <span class="pl-report-export-heading">DOWNLOAD</span>
        @foreach($downloadFormats as $downloadFormat)
            <button type="button" class="pl-report-export-option" data-print-options-trigger data-print-options-action="download"
                data-print-options-format="{{ $downloadFormat['format'] }}" data-print-options-csv-url="{{ $csvUrl }}">
                <span class="pl-report-export-icon pl-report-export-icon--{{ $downloadFormat['format'] }}">{{ strtoupper($downloadFormat['format'] === 'xlsx' ? 'XLS' : $downloadFormat['format']) }}</span>
                <span class="pl-report-export-copy"><strong>{{ $downloadFormat['label'] }}</strong><small>{{ $downloadFormat['description'] }}</small></span>
            </button>
        @endforeach
        <div class="pl-report-export-divider"></div>
        <button type="button" class="pl-report-export-option" data-print-options-trigger data-print-options-action="print" data-print-options-csv-url="{{ $csvUrl }}">
            <span class="pl-report-export-icon pl-report-export-icon--print"><x-ui-icon name="printer" :size="18" /></span>
            <span class="pl-report-export-copy"><strong>Print results</strong></span>
        </button>
    </div>
</details>

