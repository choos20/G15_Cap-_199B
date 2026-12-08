<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ReportExportService;
use Illuminate\Http\Request;

trait ExportsReportFiles
{
    protected function exportReportFile(Request $request, string $reportKey, array $headings, iterable $rows, array $filters)
    {
        $format = $request->query('format');
        if (! in_array($format, ['docx', 'pdf', 'xlsx'], true)) {
            return null;
        }

        return app(ReportExportService::class)->download($format, $reportKey, $headings, $rows, $filters);
    }
}
