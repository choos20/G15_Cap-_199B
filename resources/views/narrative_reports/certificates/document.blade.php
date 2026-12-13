<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18mm; }
        body { margin:0; color:#173e34; font-family:DejaVu Sans,sans-serif; text-align:center; }
        .certificate { min-height:245mm; padding:15mm 13mm; border:3px double #0b6a4a; box-sizing:border-box; }
        .logos { display:flex; align-items:center; justify-content:space-between; gap:20px; }
        .logos img { display:block; max-width:72px; max-height:72px; object-fit:contain; }
        .logos .secondary { max-width:95px; max-height:70px; margin-left:auto; }
        .university { margin-top:17mm; color:#315847; font-size:13px; font-weight:bold; letter-spacing:.12em; }
        .office { margin-top:5px; color:#5a7165; font-size:11px; }
        h1 { margin:19mm 0 7mm; color:#0b6a4a; font-size:28px; letter-spacing:.12em; text-transform:uppercase; }
        .certificate-number { color:#6a7c72; font-size:10px; letter-spacing:.08em; }
        .body { margin:15mm auto 0; max-width:145mm; color:#315247; font-size:14px; line-height:1.75; }
        .name { margin:8mm 0 2mm; color:#123f31; font-size:22px; font-weight:bold; }
        .year { color:#0b6a4a; font-weight:bold; }
        table { width:100%; margin:11mm 0 0; border-collapse:collapse; text-align:left; font-size:10px; }
        th,td { padding:7px 8px; border:1px solid #b9d6c4; }
        th { color:#173e34; background:#eaf6ef; }
        .signature { margin:18mm auto 0; width:62%; padding-top:4mm; border-top:1px solid #315847; color:#315247; font-size:10px; }
        .signature strong { display:block; font-size:12px; }
        .footer { margin-top:13mm; color:#6a7c72; font-size:9px; }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="logos"><img src="{{ $hnuLogo }}" alt="Holy Name University"><div></div>@if($secondaryLogo)<img class="secondary" src="{{ $secondaryLogo }}" alt="Organization logo">@endif</div>
        <div class="university">HOLY NAME UNIVERSITY</div>
        <div class="office">Community Extension and Linkages Program</div>
        <h1>Certificate of Compliance</h1>
        <div class="certificate-number">Certificate No. {{ $certificate->certificate_number }}</div>
        <div class="body">
            This certificate is presented to
            <div class="name">{{ $initiator?->organization_name ?: ($initiator?->name ?? 'Project Initiator') }}</div>
            for completing the required community extension outreach activities and submitting the corresponding narrative reports for Academic Year <span class="year">{{ $certificate->academic_year }}</span>.
        </div>
        <table>
            <thead><tr><th>Completed outreach activity</th><th>Date</th></tr></thead>
            <tbody>@foreach($activities as $activity)<tr><td>{{ $activity->title }}</td><td>{{ $activity->event_date?->format('M j, Y') ?? 'Not recorded' }}</td></tr>@endforeach</tbody>
        </table>
        <div class="signature"><strong>{{ $certificate->issuer?->name ?? 'CELP Head' }}</strong>CELP Head<br>Community Extension and Linkages Program</div>
        <div class="footer">Issued {{ $certificate->issued_at?->timezone('Asia/Manila')->format('F j, Y') }} · ProjectLink</div>
    </div>
</body>
</html>
