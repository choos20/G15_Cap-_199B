<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Evaluation;
use App\Support\AcademicPeriod;
use App\Support\ReportBranding;
use App\Support\ReportColumnRegistry;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

/**
 * Formats one authorized evaluation-results data set in several portable
 * formats. All formats consume the same filtered payload from the analytics
 * service so exports cannot drift from what the user sees on screen.
 */
class EvaluationResultsExportService
{
    public function __construct(private readonly EvaluationResultsService $results) {}

    public function download(string $format, array $filters, ?Announcement $announcement = null)
    {
        $data = $this->data($filters, $announcement);

        return match ($format) {
            'csv' => $this->csv($data),
            'docx' => $this->docx($data),
            'pdf' => $this->pdf($data),
            'xlsx' => $this->xlsx($data),
            'print' => view('evaluation_results.exports.document', [
                'data' => $data,
                'autoPrint' => true,
            ]),
            default => abort(404),
        };
    }

    private function data(array $filters, ?Announcement $announcement): array
    {
        if ($announcement) {
            $detail = $this->results->detail($announcement, $filters['respondent_type']);

            return [
                'title' => 'Evaluation Results — '.$detail['announcement']->title,
                'detail' => $detail,
                'dashboard' => $this->detailDashboard($detail),
                'rows' => collect([$this->detailRow($detail, $filters)]),
                'filters' => $filters,
                'filterSummary' => $this->filterSummary($filters),
                'isDetail' => true,
            ];
        }

        $dashboard = $this->results->dashboard($filters);
        $activities = $this->results->allRows($filters);

        return [
            'title' => 'Activity Evaluation Results and Analytics',
            'detail' => null,
            'dashboard' => $dashboard,
            'rows' => $activities->map(fn ($activity) => $this->activityRow($activity, $filters)),
            'filters' => $filters,
            'filterSummary' => $this->filterSummary($filters),
            'isDetail' => false,
        ];
    }

    private function activityRow($activity, array $filters): array
    {
        $evaluation = $activity->evaluation;
        $respondentType = $filters['respondent_type'];
        $eligible = $respondentType === 'implementer'
            ? null
            : $evaluation?->expected_beneficiaries;
        $responses = $respondentType === 'implementer'
            ? ($evaluation?->implementer_responses_count ?? 0)
            : ($respondentType === 'beneficiary'
                ? ($evaluation?->beneficiary_responses_count ?? 0)
                : ($evaluation?->responses_count ?? 0));
        $status = $activity->evaluation_status ?? 'not_started';

        return [
            'Activity title' => $activity->title,
            'Organizing office / organization' => $activity->creator?->organization_name ?: $activity->creator?->name ?: 'Unknown',
            'Activity date' => $activity->event_date?->format('Y-m-d H:i') ?? '',
            'Eligible respondents' => $eligible ?? 'N/A',
            'Recorded responses' => $responses,
            'Response rate' => $activity->response_rate === null ? 'N/A' : $activity->response_rate.'%',
            'Average rating' => $activity->overall_average === null ? 'N/A' : $activity->overall_average.' / 5',
            'Evaluation status' => Evaluation::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status)),
        ];
    }

    private function detailRow(array $detail, array $filters): array
    {
        $type = $filters['respondent_type'];
        $statType = $type ?: 'beneficiary';
        $stat = $detail['responseStats'][$statType];
        $average = $type === null ? $detail['overallAverage'] : ($detail['overallByType'][$type] ?? null);
        $responses = $type === null ? $detail['responseCount'] : $stat['responses'];

        return [
            'Activity title' => $detail['announcement']->title,
            'Organizing office / organization' => $detail['announcement']->creator?->organization_name ?: $detail['announcement']->creator?->name ?: 'Unknown',
            'Activity date' => $detail['announcement']->event_date?->format('Y-m-d H:i') ?? '',
            'Eligible respondents' => $stat['eligible'] ?? 'N/A',
            'Recorded responses' => $responses,
            'Response rate' => $stat['rate'] === null ? 'N/A' : $stat['rate'].'%',
            'Average rating' => $average === null ? 'N/A' : $average.' / 5',
            'Evaluation status' => $detail['statusLabel'],
        ];
    }

    private function detailDashboard(array $detail): array
    {
        $status = $detail['status'];

        return [
            'totalActivities' => 1,
            'evaluatedActivities' => $status === 'not_started' ? 0 : 1,
            'responseCount' => $detail['responseCount'],
            'beneficiaryResponseCount' => $detail['responseStats']['beneficiary']['responses'],
            'implementerResponseCount' => $detail['responseStats']['implementer']['responses'],
            'overallAverage' => $detail['overallAverage'],
            'beneficiaryAverage' => $detail['overallByType']['beneficiary'] ?? null,
            'implementerAverage' => $detail['overallByType']['implementer'] ?? null,
            'eligibleRespondents' => $detail['responseStats']['beneficiary']['eligible'],
            'responseRate' => $detail['responseStats']['beneficiary']['rate'],
            'responseRateLabel' => 'Beneficiary response rate',
            'completedEvaluations' => $status === 'completed' ? 1 : 0,
            'pendingEvaluations' => $status === 'completed' ? 0 : 1,
            'criterionAverages' => collect($detail['criterionResults']),
            'ratingDistribution' => $detail['distribution']['overall'],
        ];
    }

    private function filterSummary(array $filters): string
    {
        $parts = [];
        if (($filters['ay'] ?? 'all') !== 'all') {
            $parts[] = 'A.Y. '.$filters['ay'];
            if (! empty($filters['term'])) {
                $parts[] = AcademicPeriod::termLabel($filters['term']);
            }
        } else {
            $parts[] = 'All academic years';
        }
        if (! empty($filters['from']) || ! empty($filters['to'])) {
            $parts[] = 'Dates '.($filters['from'] ?: 'any').' to '.($filters['to'] ?: 'any');
        }
        foreach ([
            'q' => 'Search',
            'category' => 'Category',
            'status' => 'Status',
            'respondent_type' => 'Respondent type',
        ] as $key => $label) {
            if (! empty($filters[$key])) {
                $parts[] = $label.': '.$filters[$key];
            }
        }

        if (($filters['average_rating_min'] ?? null) !== null || ($filters['average_rating_max'] ?? null) !== null) {
            $parts[] = 'Average rating '.($filters['average_rating_min'] ?? 'any').' to '.($filters['average_rating_max'] ?? 'any');
        }
        if (($filters['response_rate_min'] ?? null) !== null || ($filters['response_rate_max'] ?? null) !== null) {
            $parts[] = 'Beneficiary response rate '.($filters['response_rate_min'] ?? 'any').'% to '.($filters['response_rate_max'] ?? 'any').'%';
        }

        return implode(' · ', $parts);
    }

    private function csv(array $data)
    {
        $filename = $this->filename($data, 'csv');
        $mainHeadings = array_keys($data['rows']->first() ?? ['Activity title' => '']);
        $mainRows = $data['rows']->map(fn ($row) => array_values($row))->all();
        [$mainHeadings, $mainRows] = ReportColumnRegistry::filterCsv(
            'evaluation-results.overview',
            $data['filters']['columns'] ?? null,
            $mainHeadings,
            $mainRows
        );

        return response()->streamDownload(function () use ($data, $mainHeadings, $mainRows): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, $mainHeadings);
                foreach ($mainRows as $row) {
                    fputcsv($output, array_map(fn ($value) => $this->spreadsheetSafe($value), $row));
                }

                if ($data['isDetail']) {
                    $this->writeDetailCsv($output, $data['detail'], $data['filters']['columns'] ?? null);
                } else {
                    fputcsv($output, []);
                    fputcsv($output, ['Summary metric', 'Value']);
                    foreach ($this->summaryMetrics($data['dashboard']) as $label => $value) {
                        fputcsv($output, [$label, $this->spreadsheetSafe($value)]);
                    }
                }
            } finally {
                fclose($output);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function writeDetailCsv($output, array $detail, string|array|null $selectedColumns = null): void
    {
        fputcsv($output, []);
        fputcsv($output, ['Criterion', 'Respondent type', 'Average rating', 'Scores recorded']);
        foreach ($detail['criterionResults'] as $criterion) {
            fputcsv($output, [
                $this->spreadsheetSafe($criterion['label']),
                $this->spreadsheetSafe($criterion['respondent_type']),
                $criterion['average'] ?? 'N/A',
                $criterion['count'],
            ]);
        }

        fputcsv($output, []);
        fputcsv($output, ['Rating distribution', 'Score count']);
        foreach ($detail['distribution']['overall'] as $score => $count) {
            fputcsv($output, [$score.'/5', $count]);
        }

        fputcsv($output, []);
        [$responseHeadings, $responseRows] = ReportColumnRegistry::filterCsv(
            'evaluation-results.detail',
            $selectedColumns,
            ['Response', 'Respondent type', 'Source', 'Average rating', 'Ratings recorded'],
            collect($detail['responseRows'])->map(fn ($row) => [
                'Form '.$row['number'], $row['type'], $row['source'], $row['average'] ?? 'N/A', $row['rating_count'],
            ])
        );
        fputcsv($output, $responseHeadings);
        foreach ($responseRows as $row) {
            fputcsv($output, $row);
        }

        foreach ([
            'Suggestions' => $detail['suggestions'],
            'Observations' => $detail['observations'],
        ] as $label => $items) {
            fputcsv($output, []);
            fputcsv($output, [$label]);
            foreach ($items as $item) {
                fputcsv($output, [$this->spreadsheetSafe($item)]);
            }
        }
    }

    private function docx(array $data)
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(9);
        $section = $word->addSection([
            'orientation' => 'landscape',
            'marginLeft' => 600,
            'marginRight' => 600,
            'marginTop' => 600,
            'marginBottom' => 600,
        ]);
        $this->writeDocxHeader($section, $data);
        $section->addText('Summary', ['bold' => true, 'size' => 12, 'color' => '0B6A4A'], ['spaceBefore' => 180, 'spaceAfter' => 90]);
        $this->writeDocxTable($section, ['Metric', 'Value'], array_map(
            fn ($value, $label) => [$label, (string) $value],
            $this->summaryMetrics($data['dashboard']),
            array_keys($this->summaryMetrics($data['dashboard']))
        ));
        $section->addText('Activity results', ['bold' => true, 'size' => 12, 'color' => '0B6A4A'], ['spaceBefore' => 180, 'spaceAfter' => 90]);
        $this->writeDocxTable($section, array_keys($data['rows']->first() ?? []), $data['rows']->map(fn ($row) => array_values($row))->all());

        if ($data['isDetail']) {
            $this->writeDocxDetail($section, $data['detail']);
        }

        return $this->temporaryDownload(
            function (string $path) use ($word): void {
                IOFactory::createWriter($word, 'Word2007')->save($path);
            },
            $this->filename($data, 'docx'),
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
    }

    private function writeDocxHeader($section, array $data): void
    {
        ReportBranding::wordHeader($section, $data['title']);
        $section->addText('ProjectLink · '.$data['title'], ['bold' => true, 'size' => 13, 'color' => '173E34']);
        $section->addText('Generated '.now()->timezone(config('app.display_timezone', 'Asia/Manila'))->format('F j, Y g:i A').' · '.$data['filterSummary'], ['size' => 8, 'color' => '52665D']);
    }

    private function writeDocxDetail($section, array $detail): void
    {
        $section->addText('Criterion results', ['bold' => true, 'size' => 12, 'color' => '0B6A4A'], ['spaceBefore' => 180, 'spaceAfter' => 90]);
        $this->writeDocxTable($section, ['Criterion', 'Respondent type', 'Average', 'Scores'], collect($detail['criterionResults'])->map(fn ($row) => [
            $row['label'], $row['respondent_type'], $row['average'] === null ? 'N/A' : $row['average'].' / 5', $row['count'],
        ])->all());

        $section->addText('Anonymous response overview', ['bold' => true, 'size' => 12, 'color' => '0B6A4A'], ['spaceBefore' => 180, 'spaceAfter' => 90]);
        $this->writeDocxTable($section, ['Response', 'Respondent type', 'Source', 'Average', 'Ratings'], collect($detail['responseRows'])->map(fn ($row) => [
            'Form '.$row['number'], $row['type'], $row['source'], $row['average'] === null ? 'N/A' : $row['average'].' / 5', $row['rating_count'],
        ])->all());

        foreach ([
            'Suggestions for improvement' => $detail['suggestions'],
            'Participant observations' => $detail['observations'],
        ] as $heading => $items) {
            $section->addText($heading, ['bold' => true, 'size' => 12, 'color' => '0B6A4A'], ['spaceBefore' => 180, 'spaceAfter' => 90]);
            foreach ($items as $item) {
                $section->addListItem((string) $item, 0, ['size' => 9]);
            }
            if ($items->isEmpty()) {
                $section->addText('No written feedback was recorded.', ['italic' => true, 'color' => '64786E']);
            }
        }
    }

    private function writeDocxTable($section, array $headers, array $rows): void
    {
        if ($headers === []) {
            return;
        }

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => 'CBD5E1',
            'cellMargin' => 80,
        ]);
        $table->addRow(360, ['tblHeader' => true]);
        foreach ($headers as $header) {
            $table->addCell(2600, ['bgColor' => 'E2F4EC'])->addText((string) $header, ['bold' => true, 'color' => '173E34']);
        }
        foreach ($rows as $row) {
            $table->addRow(360);
            foreach (array_values($row) as $value) {
                $table->addCell(2600)->addText((string) ($value ?? ''));
            }
        }
    }

    private function pdf(array $data)
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('evaluation_results.exports.document', [
            'data' => $data,
            'autoPrint' => false,
            'pdfExport' => true,
        ])->render());
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $contents = $dompdf->output();

        return response()->streamDownload(function () use ($contents): void {
            echo $contents;
        }, $this->filename($data, 'pdf'), ['Content-Type' => 'application/pdf']);
    }

    private function xlsx(array $data)
    {
        $sheets = $this->xlsxSheets($data);

        return $this->temporaryDownload(
            fn (string $path) => $this->writeXlsx($path, $sheets),
            $this->filename($data, 'xlsx'),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }

    private function xlsxSheets(array $data): array
    {
        $summary = [
            ['style' => 2, 'cells' => ['HOLY NAME UNIVERSITY — ProjectLink']],
            ['style' => 2, 'cells' => [$data['title']]],
            ['cells' => ['Generated', now()->timezone(config('app.display_timezone', 'Asia/Manila'))->format('Y-m-d H:i')]],
            ['cells' => ['Filters', $data['filterSummary']]],
            [],
            ['style' => 1, 'cells' => ['Summary metric', 'Value']],
        ];
        foreach ($this->summaryMetrics($data['dashboard']) as $label => $value) {
            $summary[] = ['cells' => [$label, $value]];
        }
        $summary[] = [];
        $summary[] = ['style' => 1, 'cells' => array_keys($data['rows']->first() ?? [])];
        foreach ($data['rows'] as $row) {
            $summary[] = ['cells' => array_values($row)];
        }

        $sheets = ['Summary' => $summary];
        if ($data['isDetail']) {
            $detail = $data['detail'];
            $criteria = [
                ['style' => 1, 'cells' => ['Criterion', 'Respondent type', 'Average rating', 'Scores recorded']],
            ];
            foreach ($detail['criterionResults'] as $criterion) {
                $criteria[] = ['cells' => [$criterion['label'], $criterion['respondent_type'], $criterion['average'] ?? 'N/A', $criterion['count']]];
            }
            $questions = [
                ['style' => 1, 'cells' => ['Question', 'Respondent type', 'Question type', 'Answer count', 'Average / choices']],
            ];
            foreach ($detail['customResults'] as $question) {
                $summaryValue = $question['average'] ?? ($question['counts'] ? implode('; ', array_map(fn ($key, $value) => $key.': '.$value, array_keys($question['counts']), $question['counts'])) : 'Written answers');
                $questions[] = ['cells' => [$question['question'], $question['type'], $question['question_type'], $question['count'], $summaryValue]];
            }
            $sheets['Criteria and questions'] = array_merge($criteria, [[]], $questions);
            $responses = [
                ['style' => 1, 'cells' => ['Response', 'Respondent type', 'Source', 'Average rating', 'Ratings recorded']],
            ];
            foreach ($detail['responseRows'] as $row) {
                $responses[] = ['cells' => ['Form '.$row['number'], $row['type'], $row['source'], $row['average'] ?? 'N/A', $row['rating_count']]];
            }
            $sheets['Anonymous responses'] = $responses;
            $feedback = [
                ['style' => 1, 'cells' => ['Type', 'Anonymous written feedback']],
            ];
            foreach ($detail['suggestions'] as $item) {
                $feedback[] = ['cells' => ['Suggestion', $item]];
            }
            foreach ($detail['observations'] as $item) {
                $feedback[] = ['cells' => ['Observation', $item]];
            }
            $sheets['Feedback'] = $feedback;
        } else {
            $criteria = [['style' => 1, 'cells' => ['Criterion', 'Respondent type', 'Average rating', 'Scores recorded']]];
            foreach ($data['dashboard']['criterionAverages'] as $criterion) {
                $criteria[] = ['cells' => [$criterion['label'], $criterion['respondent_type'], $criterion['average'], $criterion['count']]];
            }
            $sheets['Criteria'] = $criteria;
            $distribution = [['style' => 1, 'cells' => ['Rating', 'Score count']]];
            foreach ($data['dashboard']['ratingDistribution'] as $rating => $count) {
                $distribution[] = ['cells' => [$rating.'/5', $count]];
            }
            $sheets['Rating distribution'] = $distribution;
        }

        return $sheets;
    }

    private function writeXlsx(string $path, array $sheets): void
    {
        $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create the Excel export archive.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->xlsxContentTypes(count($sheets)));
            $zip->addFromString('_rels/.rels', $this->xlsxRootRelationships());
            $zip->addFromString('xl/workbook.xml', $this->xlsxWorkbook(array_keys($sheets)));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRelationships(count($sheets)));
            $zip->addFromString('xl/styles.xml', $this->xlsxStyles());
            foreach (array_values($sheets) as $index => $rows) {
                $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', $this->xlsxWorksheet($rows));
            }
        } finally {
            $zip->close();
        }
        ReportBranding::brandWorkbook($path, 'Evaluation Results');
    }

    private function xlsxContentTypes(int $count): string
    {
        $overrides = '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $count; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'.$overrides.'</Types>';
    }

    private function xlsxRootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    }

    private function xlsxWorkbook(array $names): string
    {
        $sheets = '';
        foreach ($names as $index => $name) {
            $sheets .= '<sheet name="'.$this->xml($name).'" sheetId="'.($index + 1).'" r:id="rId'.($index + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$sheets.'</sheets></workbook>';
    }

    private function xlsxWorkbookRelationships(int $count): string
    {
        $relationships = '';
        for ($i = 1; $i <= $count; $i++) {
            $relationships .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $relationships .= '<Relationship Id="rId'.($count + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships.'</Relationships>';
    }

    private function xlsxStyles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="DDF4E8"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function xlsxWorksheet(array $rows): string
    {
        $rowXml = '';
        $maxColumn = 1;
        foreach ($rows as $rowIndex => $row) {
            $cells = $row['cells'] ?? $row;
            $style = (int) ($row['style'] ?? 0);
            $maxColumn = max($maxColumn, count($cells));
            $cellXml = '';
            foreach (array_values($cells) as $columnIndex => $value) {
                $reference = $this->xlsxColumn($columnIndex + 1).($rowIndex + 1);
                $cellXml .= $this->xlsxCell($reference, $value, $style);
            }
            $rowXml .= '<row r="'.($rowIndex + 1).'">'.$cellXml.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:'.$this->xlsxColumn($maxColumn).max(1, count($rows)).'"/><sheetViews><sheetView workbookViewId="0"/></sheetViews><sheetData>'.$rowXml.'</sheetData></worksheet>';
    }

    private function xlsxCell(string $reference, mixed $value, int $style): string
    {
        $styleAttribute = $style > 0 ? ' s="'.$style.'"' : '';
        if (is_int($value) || is_float($value)) {
            return '<c r="'.$reference.'"'.$styleAttribute.'><v>'.(string) $value.'</v></c>';
        }

        return '<c r="'.$reference.'" t="inlineStr"'.$styleAttribute.'><is><t xml:space="preserve">'.$this->xml((string) ($value ?? '')).'</t></is></c>';
    }

    private function xlsxColumn(int $number): string
    {
        $column = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $column = chr(65 + $remainder).$column;
            $number = intdiv($number - 1, 26);
        }

        return $column;
    }

    private function summaryMetrics(array $dashboard): array
    {
        return [
            'Activities in scope' => $dashboard['totalActivities'],
            'Evaluated activities' => $dashboard['evaluatedActivities'],
            'Beneficiary responses' => $dashboard['beneficiaryResponseCount'] ?? $dashboard['responseCount'],
            'Beneficiary response rate' => ($dashboard['responseRate'] ?? null) === null ? 'N/A' : $dashboard['responseRate'].'%',
            'Implementer responses' => $dashboard['implementerResponseCount'] ?? 'N/A',
            'Overall average rating' => $dashboard['overallAverage'] === null ? 'N/A' : $dashboard['overallAverage'].' / 5',
            'Beneficiary average rating' => ($dashboard['beneficiaryAverage'] ?? null) === null ? 'N/A' : $dashboard['beneficiaryAverage'].' / 5',
            'Implementer average rating' => ($dashboard['implementerAverage'] ?? null) === null ? 'N/A' : $dashboard['implementerAverage'].' / 5',
            'Completed evaluations' => $dashboard['completedEvaluations'],
            'Pending / incomplete evaluations' => $dashboard['pendingEvaluations'],
        ];
    }

    private function temporaryDownload(callable $writer, string $filename, string $contentType)
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'evaluation-export-');
        if ($temporaryFile === false) {
            throw new \RuntimeException('Unable to create the export file.');
        }

        try {
            $writer($temporaryFile);
        } catch (\Throwable $exception) {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
            throw $exception;
        }

        return response()->streamDownload(function () use ($temporaryFile): void {
            try {
                $handle = fopen($temporaryFile, 'rb');
                if ($handle === false) {
                    throw new \RuntimeException('Unable to read the export file.');
                }
                fpassthru($handle);
                fclose($handle);
            } finally {
                if (is_file($temporaryFile)) {
                    unlink($temporaryFile);
                }
            }
        }, $filename, ['Content-Type' => $contentType]);
    }

    private function filename(array $data, string $extension): string
    {
        $base = $data['isDetail'] && $data['detail']
            ? $data['detail']['announcement']->title
            : 'projectlink-evaluation-results';
        $base = preg_replace('/[^A-Za-z0-9_-]+/', '-', strtolower((string) $base)) ?: 'evaluation-results';

        return trim($base, '-_').'.'.$extension;
    }

    private function spreadsheetSafe(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^\s*[=+\-@]/', $value)) {
            return "'".$value;
        }

        return $value;
    }

    private function xml(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }
}
