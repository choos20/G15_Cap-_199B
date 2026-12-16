@extends('layouts.admin')

@section('title', 'Activity certificates')
@section('subtitle', 'Issue participation certificates to eligible participants')

@section('content')
    <style>
        .certificate-page{display:grid;gap:18px}.certificate-hero,.certificate-panel{padding:22px;border:1px solid #dfe9e3;border-radius:16px;background:#fff;box-shadow:0 7px 20px rgba(15,55,43,.05)}
        .certificate-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap}.certificate-hero h2{margin:0;color:#123d33;font-size:1.2rem}.certificate-hero p{margin:6px 0 0;color:#52665d}.certificate-meta{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;color:#52665d;font-size:.8rem}.certificate-pill{display:inline-flex;align-items:center;padding:5px 9px;border-radius:999px;background:#ecfdf5;color:#166534;font-size:.72rem;font-weight:800}.certificate-panel__head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:15px}.certificate-panel__head h3{margin:0;color:#123d33;font-size:1rem}.certificate-panel__head p{margin:4px 0 0;color:#64756d;font-size:.8rem}.certificate-table-wrap{overflow-x:auto}.certificate-table{width:100%;border-collapse:collapse}.certificate-table th{padding:11px 12px;background:#f7faf8;color:#60756c;font-size:.7rem;text-align:left;text-transform:uppercase;letter-spacing:.04em}.certificate-table td{padding:13px 12px;border-top:1px solid #edf2ef;color:#304a40;font-size:.84rem;vertical-align:middle}.certificate-table__participant{display:flex;align-items:center;gap:9px;font-weight:750}.certificate-avatar{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:#e8f6ee;color:#08734e;font-size:.72rem;font-weight:800}.certificate-status{display:inline-flex;padding:5px 8px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:.7rem;font-weight:800}.certificate-status.is-issued{background:#dcfce7;color:#166534}.certificate-status.is-pending{background:#fff7ed;color:#9a3412}.certificate-action{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:7px 11px;border:1px solid #087c5b;border-radius:9px;background:#087c5b;color:#fff;font:inherit;font-size:.75rem;font-weight:800;cursor:pointer}.certificate-action:disabled{opacity:.55;cursor:not-allowed}.certificate-empty{padding:28px;border:1px dashed #dbe7e1;border-radius:12px;color:#64756d;text-align:center}.certificate-notice{padding:12px 14px;border-left:4px solid #16a34a;border-radius:10px;background:#ecfdf5;color:#166534}
    </style>

    <div class="certificate-page">
        <a href="{{ route('student_org.announcements.show', $announcement) }}" style="color:#08734e;font-weight:750;text-decoration:none">← Back to activity</a>
        @if(session('status'))<div class="certificate-notice" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="certificate-notice" style="border-left-color:#dc2626;background:#fef2f2;color:#991b1b" role="alert">{{ $errors->first() }}</div>@endif

        <section class="certificate-hero">
            <div><h2>{{ $announcement->title }}</h2><p>Issue certificates only to approved participants with verified attendance.</p><div class="certificate-meta"><span class="certificate-pill">{{ $eligible->count() }} eligible</span><span>{{ $announcement->event_date?->format('M j, Y') ?? 'Date not recorded' }}</span><span>{{ $announcement->creator?->organization_name ?: $announcement->creator?->name }}</span></div></div>
            <span style="color:#64756d;font-size:.8rem">Upload a prepared certificate for each participant</span>
        </section>

        <form method="POST" action="{{ route('student_org.certificates.issue', $announcement) }}" class="certificate-panel" enctype="multipart/form-data">
            @csrf
            <div class="certificate-panel__head"><div><h3>Eligible participants</h3><p>Choose a delivery method below. Individual uploads can send different files; shared upload can send one file to multiple recipients. Each uploaded file may be PDF, DOCX, JPG, JPEG, PNG, or WEBP up to 10 MB.</p></div><button class="certificate-action" type="submit" @disabled($eligible->isEmpty())>Upload and issue certificates</button></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;padding:13px;border:1px solid #dcebe3;border-radius:11px;background:#f8fbf9">
                <label style="display:flex;align-items:center;gap:7px;color:#17483a;font-size:.8rem;font-weight:800"><input type="radio" name="delivery_mode" value="individual" checked data-certificate-mode> Different certificate per participant</label>
                <label style="display:flex;align-items:center;gap:7px;color:#17483a;font-size:.8rem;font-weight:800"><input type="radio" name="delivery_mode" value="shared" data-certificate-mode> Use one certificate for multiple participants</label>
            </div>
            @if($eligible->isEmpty())
                <div class="certificate-empty">No participants are eligible yet. Participants need an approved application and verified attendance.</div>
            @else
                <section data-certificate-panel="individual">
                    <p style="margin:0 0 10px;color:#64756d;font-size:.8rem">Upload a different prepared certificate beside each recipient. Leave other rows empty if you want to send one by one.</p>
                <div class="certificate-table-wrap"><table class="certificate-table"><thead><tr><th>Participant</th><th>Attendance</th><th>Certificate</th><th>Upload</th><th>Action</th></tr></thead><tbody>
                    @foreach($eligible as $participant)
                        @php($certificate = $issued->get($participant->id))
                        <tr><td><span class="certificate-table__participant"><span class="certificate-avatar">{{ $participant->initials() }}</span>{{ $participant->name }}</span></td><td><span class="certificate-status is-issued">Present</span></td><td>@if($certificate)<span class="certificate-status is-issued">{{ ucfirst($certificate->status) }} · v{{ $certificate->current_version }}</span>@else<span class="certificate-status">Not issued</span>@endif @if($certificate?->pendingCorrection)<span class="certificate-status is-pending">Correction requested</span>@endif</td><td>@if(!$certificate)<input type="file" name="certificates[{{ $participant->id }}]" accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}" aria-label="Certificate for {{ $participant->name }}" data-individual-certificate>@else<span style="color:#94a3b8">Already issued</span>@endif</td><td>@if($certificate)<a href="{{ route('student_org.certificates.preview', $certificate) }}" target="_blank" rel="noopener" style="color:#08734e;font-weight:750">Preview</a>@else<span style="color:#94a3b8">—</span>@endif</td></tr>
                    @endforeach
                </tbody></table></div>
                </section>
                <section data-certificate-panel="shared" hidden style="padding:16px;border:1px solid #dcebe3;border-radius:11px;background:#fbfdfc">
                    <p style="margin:0 0 12px;color:#52665d;font-size:.8rem">Upload one prepared certificate, then choose whether to send it to everyone or only selected eligible participants.</p>
                    <label style="display:block;color:#17483a;font-size:.8rem;font-weight:800">Shared certificate file
                        <input type="file" name="shared_certificate" accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}" data-shared-certificate-file style="display:block;margin-top:7px;font:inherit;font-size:.78rem">
                    </label>
                    <label style="display:flex;align-items:center;gap:7px;margin-top:14px;color:#17483a;font-size:.8rem;font-weight:800"><input type="checkbox" name="send_to_all" value="1" data-send-to-all> Send this same certificate to all eligible participants</label>
                    <div style="display:grid;gap:7px;margin-top:14px">
                        <strong style="color:#52665d;font-size:.76rem;text-transform:uppercase;letter-spacing:.04em">Or choose recipients</strong>
                        @foreach($eligible as $participant)
                            @php($certificate = $issued->get($participant->id))
                            @if(!$certificate)<label style="display:flex;align-items:center;gap:8px;color:#304a40;font-size:.82rem"><input type="checkbox" name="participant_ids[]" value="{{ $participant->id }}" data-shared-recipient> {{ $participant->name }}</label>@endif
                        @endforeach
                    </div>
                </section>
            @endif
        </form>
    </div>
    <script>
        const certificateModes = document.querySelectorAll('[data-certificate-mode]');
        const certificatePanels = document.querySelectorAll('[data-certificate-panel]');
        const individualFiles = document.querySelectorAll('[data-individual-certificate]');
        const sharedFile = document.querySelector('[data-shared-certificate-file]');
        const sendToAll = document.querySelector('[data-send-to-all]');
        const sharedRecipients = document.querySelectorAll('[data-shared-recipient]');
        const updateCertificateMode = () => {
            const mode = document.querySelector('[data-certificate-mode]:checked')?.value;
            certificatePanels.forEach((panel) => { panel.hidden = panel.dataset.certificatePanel !== mode; });
            const individual = mode === 'individual';
            individualFiles.forEach((input) => { input.disabled = !individual; });
            if (sharedFile) sharedFile.disabled = individual;
        };
        certificateModes.forEach((input) => input.addEventListener('change', updateCertificateMode));
        sendToAll?.addEventListener('change', () => sharedRecipients.forEach((input) => { input.disabled = sendToAll.checked; if (sendToAll.checked) input.checked = false; }));
        updateCertificateMode();
    </script>
@endsection
