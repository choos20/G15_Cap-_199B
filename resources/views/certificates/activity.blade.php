<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 12mm; }
        body { margin:0; color:#173e34; font-family:DejaVu Sans,sans-serif; text-align:center; }
        .certificate { min-height:185mm; padding:12mm 18mm; border:3px double #0b6a4a; box-sizing:border-box; }
        .logos { display:flex; align-items:center; justify-content:space-between; min-height:24mm; }
        .logos img { display:block; max-width:72px; max-height:62px; object-fit:contain; }
        .logos .secondary { max-width:95px; max-height:62px; }
        .university { margin-top:5mm; color:#315847; font-size:12px; font-weight:bold; letter-spacing:.12em; }
        .office { margin-top:4px; color:#5a7165; font-size:9px; letter-spacing:.08em; }
        h1 { margin:10mm 0 3mm; color:#0b6a4a; font-size:27px; letter-spacing:.14em; text-transform:uppercase; }
        .subtitle { color:#5a7165; font-size:10px; letter-spacing:.1em; text-transform:uppercase; }
        .body { margin:9mm auto 0; max-width:210mm; color:#315247; font-size:12px; line-height:1.65; }
        .name { margin:4mm 0 2mm; color:#123f31; font-family:DejaVu Serif,serif; font-size:25px; font-style:italic; font-weight:bold; }
        .activity { color:#0b6a4a; font-size:16px; font-weight:bold; }
        .meta { margin-top:5mm; color:#52665d; font-size:10px; }
        .number { margin-top:7mm; color:#6a7c72; font-size:9px; letter-spacing:.1em; }
        .signature { margin:12mm auto 0; width:48%; padding-top:3mm; border-top:1px solid #315847; color:#315247; font-size:9px; }
        .signature strong { display:block; font-size:11px; }
        .footer { margin-top:7mm; color:#6a7c72; font-size:8px; }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="logos"><img src="{{ $hnuLogo }}" alt="Holy Name University">@if($secondaryLogo)<img class="secondary" src="{{ $secondaryLogo }}" alt="Organizer logo">@endif</div>
        <div class="university">HOLY NAME UNIVERSITY</div>
        <div class="office">COMMUNITY EXTENSION AND LINKAGES PROGRAM</div>
        <h1>Certificate of Participation</h1>
        <div class="subtitle">This is to certify that</div>
        <div class="name">{{ $participantName }}</div>
        <div class="body">has actively participated in the<br><span class="activity">{{ $certificate->activity_title }}</span><br>organized by <strong>{{ $certificate->organizer_name }}</strong>.</div>
        <div class="meta">Activity date: {{ $certificate->event_date?->format('F j, Y') ?? 'Not recorded' }}</div>
        <div class="number">Certificate No. {{ $certificate->certificate_number }} · Version {{ $certificate->current_version }}</div>
        <div class="signature"><strong>{{ $issuer->name }}</strong>Project Initiator</div>
        <div class="footer">Issued {{ $certificate->issued_at?->timezone('Asia/Manila')->format('F j, Y') }} · ProjectLink</div>
    </div>
</body>
</html>
