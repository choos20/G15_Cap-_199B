<?php

namespace Tests\Feature;

use App\Services\EvaluationResultsExportService;
use App\Models\User;
use App\Services\ReportExportService;
use App\Support\ReportBranding;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ReportBrandingTest extends TestCase
{
    public function test_word_report_embeds_both_logos_in_a_repeating_header(): void
    {
        $response = app(ReportExportService::class)->download('docx', 'celp-head.project-status', ['Title'], [['Example activity']]);
        $path = $response->getFile()->getPathname();
        $zip = new ZipArchive;
        try {
            $this->assertTrue($zip->open($path));
            $header = $zip->getFromName('word/header1.xml');
            $this->assertStringContainsString(ReportBranding::UNIVERSITY, $header);
            $this->assertStringContainsString(ReportBranding::OFFICE, $header);
            $this->assertSame(2, substr_count($header, '<v:imagedata '));
            $this->assertStringContainsString('headerReference', $zip->getFromName('word/document.xml'));
            $this->assertStringContainsString('Example activity', $zip->getFromName('word/document.xml'));
            $this->assertArchiveXmlIsValid($zip);
        } finally {
            $zip->close();
            @unlink($path);
        }
    }

    public function test_excel_report_keeps_ids_and_filters_after_adding_embedded_logos(): void
    {
        $response = app(ReportExportService::class)->download('xlsx', 'celp-head.project-status', ['Participant ID', 'Title'], [['06943678', 'Example activity']]);
        $path = $response->getFile()->getPathname();
        $zip = new ZipArchive;
        try {
            $this->assertTrue($zip->open($path));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertStringContainsString('06943678', $sheet);
            $this->assertStringContainsString('autoFilter ref="A10:B11"', $sheet);
            $this->assertStringContainsString('<row r="11"><c r="A11"', $sheet);
            $this->assertStringContainsString('fitToPage="1"', $sheet);
            $this->assertSame(file_get_contents(ReportBranding::logoPath('hnu')), $zip->getFromName('xl/media/report-hnu.jpg'));
            $this->assertSame(file_get_contents(ReportBranding::logoPath('celp')), $zip->getFromName('xl/media/report-secondary.jpg'));
            $this->assertStringContainsString('drawing r:id="reportBranding"', $sheet);
            $this->assertArchiveXmlIsValid($zip);
        } finally {
            $zip->close();
            @unlink($path);
        }
    }

    public function test_secondary_logo_is_selected_for_each_report_owner(): void
    {
        foreach (['celp_head', 'celp_secretary', 'coordinator'] as $role) {
            $this->assertSame(file_get_contents(ReportBranding::logoPath('celp')), ReportBranding::secondaryLogo(new User(['role' => $role]))['bytes']);
        }
        $this->assertSame(file_get_contents(ReportBranding::logoPath('csa')), ReportBranding::secondaryLogo(new User(['role' => 'csa_director']))['bytes']);
        $bytes = file_get_contents(ReportBranding::logoPath('hnu'));
        foreach (['student_org', 'college_department'] as $role) {
            $user = new User(['role' => $role]);
            $this->assertNull(ReportBranding::secondaryLogo($user));
            $user->org_logo_data = $bytes;
            $this->assertSame($bytes, ReportBranding::secondaryLogo($user)['bytes']);
        }
        Storage::fake('public');
        Storage::disk('public')->put('org_logos/test.jpg', $bytes);
        $user = new User(['role' => 'student_org', 'org_logo' => 'org_logos/test.jpg']);
        $this->assertSame($bytes, ReportBranding::secondaryLogo($user)['bytes']);
    }

    public function test_reports_without_an_organization_logo_only_embed_hnu(): void
    {
        $this->actingAs(new User(['role' => 'student_org']));
        $html = view('reports.exports.document', ['title' => 'Report', 'headings' => ['Title'], 'rows' => [], 'filterSummary' => ''])->render();
        $this->assertSame(1, substr_count($html, 'data:image/'));
        foreach (['docx', 'xlsx'] as $format) {
            $response = app(ReportExportService::class)->download($format, 'celp-head.project-status', ['Title'], [['Example']]);
            $path = $response->getFile()->getPathname();
            $zip = new ZipArchive;
            try {
                $this->assertTrue($zip->open($path));
                if ($format === 'docx') {
                    $this->assertSame(1, substr_count($zip->getFromName('word/header1.xml'), '<v:imagedata '));
                } else {
                    $this->assertStringNotContainsString('secondary', $zip->getFromName('xl/drawings/_rels/report1.xml.rels'));
                }
                $this->assertArchiveXmlIsValid($zip);
            } finally {
                $zip->close();
                @unlink($path);
            }
        }
    }

    public function test_organization_logo_is_embedded_in_report_exports(): void
    {
        $bytes = file_get_contents(ReportBranding::logoPath('hnu'));
        $user = new User(['role' => 'student_org']);
        $user->org_logo_data = $bytes;
        $this->actingAs($user);
        $this->assertStringContainsString(base64_encode($bytes), view('reports.exports.document', [
            'title' => 'Report', 'headings' => ['Title'], 'rows' => [], 'filterSummary' => '',
        ])->render());
        foreach (['docx', 'xlsx'] as $format) {
            $response = app(ReportExportService::class)->download($format, 'celp-head.project-status', ['Title'], [['Example']]);
            $path = $response->getFile()->getPathname();
            $zip = new ZipArchive;
            try {
                $this->assertTrue($zip->open($path));
                if ($format === 'docx') {
                    $this->assertSame(2, substr_count($zip->getFromName('word/header1.xml'), '<v:imagedata '));
                } else {
                    $this->assertSame($bytes, $zip->getFromName('xl/media/report-secondary.jpg'));
                }
                $this->assertArchiveXmlIsValid($zip);
            } finally {
                $zip->close();
                @unlink($path);
            }
        }
    }

    public function test_evaluation_workbook_brands_each_sheet_without_losing_existing_styles(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'report-branding-test-');
        try {
            $method = new \ReflectionMethod(EvaluationResultsExportService::class, 'writeXlsx');
            $method->invoke(app(EvaluationResultsExportService::class), $path, [
                'Summary' => [['cells' => ['Summary heading'], 'style' => 2], ['06943678']],
                'Responses' => [['cells' => ['Responses'], 'style' => 1], [5]],
            ]);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path));
            try {
                foreach ([1, 2] as $number) {
                    $xml = $zip->getFromName('xl/worksheets/sheet'.$number.'.xml');
                    $this->assertStringContainsString(ReportBranding::UNIVERSITY, $xml);
                    $this->assertStringContainsString('drawing r:id="reportBranding"', $xml);
                    $this->assertNotFalse($zip->getFromName('xl/drawings/report'.$number.'.xml'));
                }
                $sheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
                $sheet->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $this->assertSame('2', (string) $sheet->xpath('//s:c[@r="A7"]')[0]['s']);
                $this->assertStringContainsString('<cellXfs count="4">', $zip->getFromName('xl/styles.xml'));
                $this->assertArchiveXmlIsValid($zip);
            } finally {
                $zip->close();
            }
        } finally {
            @unlink($path);
        }
    }

    public function test_pdf_renders_embedded_logos_and_multiple_pages_without_remote_images(): void
    {
        $html = view('reports.exports.document', [
            'title' => 'Project Status Summary', 'headings' => ['Activity', 'Status'],
            'rows' => array_fill(0, 100, ['Example activity', 'CSA Cleared']), 'filterSummary' => 'A.Y. 2026–2027',
        ])->render();
        $this->assertSame(2, substr_count($html, 'data:image/jpeg;base64,'));
        $pdf = new Dompdf;
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        $this->assertGreaterThan(1, $pdf->getCanvas()->get_page_count());
        $this->assertStringStartsWith('%PDF-', $pdf->output());
        $this->assertGreaterThanOrEqual(2, substr_count($pdf->output(), '/Subtype /Image'));
        $brandedPages = 0;
        foreach ($pdf->getCanvas()->get_cpdf()->objects as $object) {
            if ($object['t'] === 'contents' && preg_match_all('/\/I\S+\s+Do/', $object['c']) === 2) {
                $brandedPages++;
            }
        }
        $this->assertSame($pdf->getCanvas()->get_page_count(), $brandedPages);
    }

    private function assertArchiveXmlIsValid(ZipArchive $zip): void
    {
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (str_ends_with($name, '.xml') || str_ends_with($name, '.rels')) {
                $this->assertNotFalse(simplexml_load_string($zip->getFromIndex($index)), $name);
            }
        }
    }
}
