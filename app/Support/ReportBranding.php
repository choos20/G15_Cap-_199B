<?php

namespace App\Support;

use App\Models\User;
use App\Services\DocumentPreviewService;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Section;
use ZipArchive;

class ReportBranding
{
    public const UNIVERSITY = 'HOLY NAME UNIVERSITY';

    public const OFFICE = 'Community Extension and Linkages Program';

    public static function logoPath(string $name): string
    {
        if (! in_array($name, ['hnu', 'celp', 'csa'], true)) {
            throw new \InvalidArgumentException('Unknown report logo.');
        }

        return public_path('images/reports/'.$name.'.jpg');
    }

    public static function logoDataUri(string $name): string
    {
        return 'data:image/jpeg;base64,'.base64_encode(file_get_contents(self::logoPath($name)));
    }

    /** Resolve the generating account's report logo as locally embedded image data. */
    public static function secondaryLogo(?User $user = null): ?array
    {
        $user ??= auth()->user();
        if (! $user || in_array($user->role, ['celp_head', 'celp_secretary', 'coordinator', 'participant'], true)) {
            $bytes = file_get_contents(self::logoPath('celp'));
        } elseif ($user->role === 'csa_director') {
            $bytes = file_get_contents(self::logoPath('csa'));
        } elseif (in_array($user->role, ['student_org', 'college_department'], true)) {
            $bytes = DocumentPreviewService::normalizeBinary($user->org_logo_data);
            if (! $bytes && $user->org_logo && ! preg_match('#^https?://#i', $user->org_logo)) {
                $disk = Storage::disk('public');
                $bytes = $disk->exists($user->org_logo) ? $disk->get($user->org_logo) : null;
            }
        } else {
            return null;
        }

        if (! $bytes || ! ($info = @getimagesizefromstring($bytes))) {
            return null;
        }
        $mime = $info['mime'] ?? '';
        // Word and PDF libraries require WebP to be converted to a supported format.
        if ($mime === 'image/webp' && function_exists('imagecreatefromstring')) {
            $image = @imagecreatefromstring($bytes);
            if (! $image) return null;
            ob_start();
            imagepng($image);
            $bytes = ob_get_clean();
            imagedestroy($image);
            $mime = 'image/png';
        }
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        if (! isset($extensions[$mime])) return null;

        return ['bytes' => $bytes, 'mime' => $mime, 'extension' => $extensions[$mime], 'width' => $info[0], 'height' => $info[1]];
    }

    public static function secondaryLogoDataUri(?User $user = null): ?string
    {
        $logo = self::secondaryLogo($user);
        return $logo ? 'data:'.$logo['mime'].';base64,'.base64_encode($logo['bytes']) : null;
    }

    public static function wordHeader(Section $section, string $title): void
    {
        // Reserve space for the repeating letterhead on every page.
        $section->getStyle()->setMarginTop(1800);
        $section->getStyle()->setHeaderHeight(240);
        $table = $section->addHeader()->addTable(['width' => 100 * 50, 'unit' => 'pct', 'borderSize' => 0, 'cellMargin' => 60]);
        $table->addRow();
        $left = $table->addCell(1300, ['valign' => 'center']);
        $left->addImage(self::logoPath('hnu'), ['width' => 55, 'height' => 67, 'alignment' => 'left']);
        $center = $table->addCell(12000, ['valign' => 'center']);
        foreach ([[self::UNIVERSITY, 14], [self::OFFICE, 10], ['ProjectLink · '.$title, 11]] as [$text, $size]) {
            $center->addText($text, ['bold' => true, 'size' => $size, 'color' => '173E34'], ['alignment' => 'center', 'spaceAfter' => 50]);
        }
        $right = $table->addCell(1300, ['valign' => 'center']);
        if ($logo = self::secondaryLogo()) {
            $scale = min(76 / $logo['width'], 57 / $logo['height']);
            $right->addImage($logo['bytes'], ['width' => $logo['width'] * $scale, 'height' => $logo['height'] * $scale, 'alignment' => 'right']);
        }
    }

    /** Embed drawings in every sheet, keeping existing report cells and filters intact. */
    public static function brandWorkbook(string $path, string $title): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Unable to brand the Excel report.');
        }
        try {
            $types = $zip->getFromName('[Content_Types].xml');
            $types = str_replace('</Types>', '<Default Extension="jpg" ContentType="image/jpeg"/></Types>', $types);
            $styles = $zip->getFromName('xl/styles.xml');
            if ($styles === false) {
                $styles = '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Arial"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
                $types = str_replace('</Types>', '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>', $types);
                $relations = $zip->getFromName('xl/_rels/workbook.xml.rels');
                $zip->addFromString('xl/_rels/workbook.xml.rels', str_replace('</Relationships>', '<Relationship Id="reportBrandingStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>', $relations));
            }
            preg_match('/<cellXfs count="(\d+)"/', $styles, $styleCount);
            $headerStyle = (int) $styleCount[1];
            $styles = str_replace('<cellXfs count="'.$headerStyle.'"', '<cellXfs count="'.($headerStyle + 1).'"', $styles);
            $styles = str_replace('</cellXfs>', '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf></cellXfs>', $styles);
            $zip->addFromString('xl/styles.xml', $styles);
            $zip->addFile(self::logoPath('hnu'), 'xl/media/report-hnu.jpg');
            $logo = self::secondaryLogo();
            if ($logo) {
                $zip->addFromString('xl/media/report-secondary.'.$logo['extension'], $logo['bytes']);
                if (! str_contains($types, 'Extension="'.$logo['extension'].'"')) {
                    $types = str_replace('</Types>', '<Default Extension="'.$logo['extension'].'" ContentType="'.$logo['mime'].'"/></Types>', $types);
                }
            }
            for ($sheet = 1; ($xml = $zip->getFromName('xl/worksheets/sheet'.$sheet.'.xml')) !== false; $sheet++) {
                // These exporters write literal values, so only cell/range references need shifting.
                $xml = preg_replace_callback('/\b(r|ref)="([A-Z]+\d+(?::[A-Z]+\d+)?)"/', static function ($match) {
                    return $match[1].'="'.preg_replace_callback('/([A-Z]+)(\d+)/', fn ($cell) => $cell[1].((int) $cell[2] + 6), $match[2]).'"';
                }, $xml);
                $xml = preg_replace_callback('/<row\b([^>]*?)\br="(\d+)"/', fn ($m) => '<row'.$m[1].'r="'.((int) $m[2] + 6).'"', $xml);
                // Header text spans B:H; logos sit in A and I, above the data.
                $header = '';
                foreach ([1 => self::UNIVERSITY, 2 => self::OFFICE, 3 => 'ProjectLink · '.$title] as $row => $text) {
                    $header .= '<row r="'.$row.'" ht="22" customHeight="1"><c r="B'.$row.'" s="'.$headerStyle.'" t="inlineStr"><is><t>'.htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c></row>';
                }
                $header .= '<row r="4" ht="18" customHeight="1"/><row r="5"/><row r="6"/>';
                $xml = str_replace('<sheetData>', '<sheetData>'.$header, $xml);
                $xml = preg_replace('/<dimension[^>]*\/>/', '', $xml);
                $xml = str_replace('<worksheet ', '<worksheet xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" ', $xml);
                $xml = preg_replace('/(<worksheet\b[^>]*>)/', '$1<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>', $xml, 1);
                $xml = str_replace('</worksheet>', '<mergeCells count="3"><mergeCell ref="B1:H1"/><mergeCell ref="B2:H2"/><mergeCell ref="B3:H3"/></mergeCells><pageMargins left="0.3" right="0.3" top="0.4" bottom="0.4" header="0.2" footer="0.2"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/><drawing r:id="reportBranding"/></worksheet>', $xml);
                $zip->addFromString('xl/worksheets/sheet'.$sheet.'.xml', $xml);
                $zip->addFromString('xl/worksheets/_rels/sheet'.$sheet.'.xml.rels', self::relationships([
                    ['reportBranding', 'drawing', '../drawings/report'.$sheet.'.xml'],
                ]));
                $zip->addFromString('xl/drawings/report'.$sheet.'.xml', self::drawingXml($logo));
                $images = [['hnu', 'image', '../media/report-hnu.jpg']];
                if ($logo) $images[] = ['secondary', 'image', '../media/report-secondary.'.$logo['extension']];
                $zip->addFromString('xl/drawings/_rels/report'.$sheet.'.xml.rels', self::relationships($images));
                $types = str_replace('</Types>', '<Override PartName="/xl/drawings/report'.$sheet.'.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/></Types>', $types);
            }
            $zip->addFromString('[Content_Types].xml', $types);
        } finally {
            $zip->close();
        }
    }

    private static function relationships(array $items): string
    {
        $xml = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($items as [$id, $type, $target]) {
            $xml .= '<Relationship Id="'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/'.$type.'" Target="'.$target.'"/>';
        }

        return $xml.'</Relationships>';
    }

    private static function drawingXml(?array $logo): string
    {
        $xml = '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $images = [['hnu', 0, 55, 67]];
        if ($logo) {
            $scale = min(76 / $logo['width'], 57 / $logo['height']);
            $images[] = ['secondary', 8, $logo['width'] * $scale, $logo['height'] * $scale];
        }
        foreach ($images as $index => [$name, $column, $width, $height]) {
            $cx = (int) round($width * 12700);
            $cy = (int) round($height * 12700);
            $xml .= '<xdr:oneCellAnchor><xdr:from><xdr:col>'.$column.'</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="'.$cx.'" cy="'.$cy.'"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="'.($index + 1).'" name="'.$name.' logo"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="'.$name.'"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
        }

        return $xml.'</xdr:wsDr>';
    }
}
