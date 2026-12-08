<?php

namespace App\Services;

use App\Support\ReportColumnRegistry;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use ZipArchive;

class ReportExportService
{
    public function download(string $format, string $reportKey, array $headings, iterable $rows, array $filters = [])
    {
        abort_unless(in_array($format, ['docx', 'pdf', 'xlsx'], true), 404);

        [$headings, $rows] = ReportColumnRegistry::filterCsv($reportKey, $filters['columns'] ?? null, $headings, $rows);
        $title = ReportColumnRegistry::definition($reportKey)['title'] ?? Str::headline($reportKey);
        $filename = Str::slug($title ?: 'report').'-'.now()->format('Y-m-d').'.'.$format;
        $filterSummary = $this->filterSummary($filters);

        return match ($format) {
            'docx' => $this->docx($title, $filename, $headings, $rows, $filterSummary),
            'pdf' => $this->pdf($title, $filename, $headings, $rows, $filterSummary),
            'xlsx' => $this->xlsx($title, $filename, $headings, $rows, $filterSummary),
        };
    }

    private function filterSummary(array $filters): string
    {
        return collect($filters)
            ->except(['columns', 'format', 'print'])
            ->filter(fn ($value) => $value !== null && $value !== '' && $value !== [] && $value !== false)
            ->map(fn ($value, $key) => Str::headline((string) $key).': '.(is_array($value) ? implode(', ', $value) : (string) $value))
            ->implode(' | ');
    }

    private function docx(string $title, string $filename, array $headings, array $rows, string $filterSummary)
    {
        $document = new PhpWord;
        $document->setDefaultFontName('Arial');
        $document->setDefaultFontSize(9);
        $section = $document->addSection([
            'orientation' => 'landscape',
            'marginLeft' => 600,
            'marginRight' => 600,
            'marginTop' => 600,
            'marginBottom' => 600,
        ]);
        $section->addText('HOLY NAME UNIVERSITY - ProjectLink', ['bold' => true, 'size' => 14, 'color' => '0B6A4A']);
        $section->addText($title, ['bold' => true, 'size' => 13, 'color' => '173E34'], ['spaceAfter' => 100]);
        $section->addText('Generated '.now()->timezone(config('app.display_timezone', 'Asia/Manila'))->format('F j, Y g:i A'), ['size' => 8, 'color' => '52665D']);
        if ($filterSummary !== '') {
            $section->addText('Filters: '.$filterSummary, ['size' => 8, 'color' => '52665D'], ['spaceAfter' => 160]);
        }

        if ($headings !== []) {
            $table = $section->addTable([
                'borderSize' => 6,
                'borderColor' => 'CBD5E1',
                'cellMargin' => 70,
            ]);
            $table->addRow(360, ['tblHeader' => true]);
            foreach ($headings as $heading) {
                $table->addCell(2400, ['bgColor' => 'E2F4EC'])->addText($this->cellText($heading), ['bold' => true, 'color' => '173E34']);
            }
            foreach ($rows as $row) {
                $table->addRow(360);
                foreach (array_values((array) $row) as $value) {
                    $table->addCell(2400)->addText($this->cellText($value));
                }
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'projectlink-report-');
        if ($path === false) {
            throw new \RuntimeException('Unable to prepare the Word report for download.');
        }

        try {
            IOFactory::createWriter($document, 'Word2007')->save($path);
        } catch (\Throwable $exception) {
            @unlink($path);
            throw $exception;
        }

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    private function pdf(string $title, string $filename, array $headings, array $rows, string $filterSummary)
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('reports.exports.document', compact('title', 'headings', 'rows', 'filterSummary'))->render());
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        $contents = $pdf->output();

        return response()->streamDownload(static function () use ($contents): void {
            echo $contents;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    private function xlsx(string $title, string $filename, array $headings, array $rows, string $filterSummary)
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Excel export requires the PHP ZIP extension.');
        }

        $path = tempnam(sys_get_temp_dir(), 'projectlink-report-');
        if ($path === false) {
            throw new \RuntimeException('Unable to prepare the Excel report for download.');
        }

        $workbookRows = [
            [$title],
            ['Generated', now()->timezone(config('app.display_timezone', 'Asia/Manila'))->format('Y-m-d H:i')],
        ];
        if ($filterSummary !== '') {
            $workbookRows[] = ['Filters', $filterSummary];
        }
        $workbookRows[] = [];
        $headerRow = count($workbookRows) + 1;
        $workbookRows[] = $headings;
        foreach ($rows as $row) {
            $workbookRows[] = array_values((array) $row);
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new \RuntimeException('Unable to create the Excel report.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheetXml($workbookRows, $headerRow, count($workbookRows), count($headings)));
        $zip->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function worksheetXml(array $rows, int $headerRow, int $lastRow, int $columnCount): string
    {
        $xmlRows = '';
        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $cells = '';
            foreach (array_values($row) as $columnIndex => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $reference = $this->columnName($columnIndex + 1).$rowNumber;
                if (is_int($value) || is_float($value)) {
                    $cells .= '<c r="'.$reference.'"><v>'.$value.'</v></c>';
                    continue;
                }
                $text = htmlspecialchars($this->cellText($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }
            $xmlRows .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
        }

        $autoFilter = $columnCount > 0
            ? '<autoFilter ref="A'.$headerRow.':'.$this->columnName($columnCount).$lastRow.'"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews><sheetData>'.$xmlRows.'</sheetData>'.$autoFilter.'</worksheet>';
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }

    private function cellText(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i');
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_scalar($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
