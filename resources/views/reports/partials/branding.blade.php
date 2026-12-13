<style>
    @media print {
        @page { margin:38mm 14mm 14mm; }
        .institutional-report-header { position:fixed; top:-26mm; left:0; right:0; }
    }
</style>
<div class="institutional-report-header">
    <table role="presentation" style="display:table;width:100%;border-collapse:collapse;table-layout:fixed;white-space:normal;margin:0 0 12px;border:0">
        <tr>
            <td style="width:90px;border:0;padding:0;vertical-align:middle"><img src="{{ \App\Support\ReportBranding::logoDataUri('hnu') }}" alt="Holy Name University logo" style="display:block;width:55px;height:auto;max-width:100%"></td>
            <td style="border:0;padding:0 8px;text-align:center;vertical-align:middle;color:#173e34">
                <div style="font-size:16px;font-weight:bold">{{ \App\Support\ReportBranding::UNIVERSITY }}</div>
                <div style="font-size:11px">{{ \App\Support\ReportBranding::OFFICE }}</div>
                <div style="font-size:12px;font-weight:bold;margin-top:4px">ProjectLink · {{ $brandingTitle }}</div>
            </td>
            <td style="width:90px;border:0;padding:0;text-align:right;vertical-align:middle">@if($secondaryLogo = \App\Support\ReportBranding::secondaryLogoDataUri())<img src="{{ $secondaryLogo }}" alt="Report owner's logo" style="display:block;max-width:86px;max-height:67px;width:auto;height:auto;margin-left:auto">@endif</td>
        </tr>
    </table>
</div>
