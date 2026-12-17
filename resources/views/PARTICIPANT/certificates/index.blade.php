@extends('layouts.admin')

@section('title', 'My Certificates')
@section('subtitle', 'Your official participation certificates')
@section('topbar-class', 'my-certificates-topbar')
@section('topbar-meta')
    <a class="my-certificates__browse" href="{{ route('participant.activities') }}">Browse Activities</a>
@endsection

@section('content')
    @php
        $latestCertificate = $certificates->first();
        $latestIssued = $latestCertificate?->issued_at?->timezone('Asia/Manila')->format('M j, Y') ?? '-';
        $pendingCorrections = $certificates->where('status', 'correction_pending')->count();
        $pdfOptions = '#toolbar=0&navpanes=0&view=FitH';
    @endphp

    <style>
        .my-certificates{display:grid;gap:18px}
        .my-certificates-topbar h2{font-size:1.75rem;color:#123d33}
        .my-certificates__browse{display:inline-flex;align-items:center;justify-content:center;min-height:44px;margin-left:auto;padding:9px 16px;border:1px solid #b9ddca;border-radius:10px;background:#fff;color:#0f7a4f;font-size:.84rem;font-weight:800;text-decoration:none;white-space:nowrap;transition:background 160ms ease,border-color 160ms ease,box-shadow 160ms ease,transform 160ms ease}
        .my-certificates__browse:hover{background:#effaf4;border-color:#0f7a4f;box-shadow:0 8px 18px rgba(15,122,79,.12);transform:translateY(-1px)}
        .my-certificates__stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
        .my-certificates__stat{min-width:0;padding:18px 20px;border:1px solid #dbe7e3;border-radius:14px;background:#fff;box-shadow:0 6px 18px rgba(15,55,43,.04)}
        .my-certificates__stat-value{display:block;color:#0f7a4f;font-size:1.55rem;font-weight:850;line-height:1.18;letter-spacing:-.02em}
        .my-certificates__stat-label{display:block;margin-top:5px;color:#667871;font-size:.75rem;font-weight:750;letter-spacing:.04em;text-transform:uppercase}
        .my-certificates__picker{display:flex;gap:10px;overflow-x:auto;padding:2px 2px 6px;scrollbar-width:thin}
        .my-certificates__picker-button{display:grid;flex:0 0 min(260px,78vw);gap:4px;min-height:68px;padding:12px 14px;border:1px solid #dbe7e3;border-radius:12px;background:#fff;color:#123d33;text-align:left;cursor:pointer;box-shadow:0 5px 14px rgba(15,55,43,.04);font:inherit;transition:border-color 160ms ease,box-shadow 160ms ease,transform 160ms ease}
        .my-certificates__picker-button:hover{border-color:#71bf9b;box-shadow:0 8px 18px rgba(15,122,79,.1);transform:translateY(-1px)}
        .my-certificates__picker-button.is-selected{border-color:#0f7a4f;background:#effaf4;box-shadow:0 0 0 2px rgba(15,122,79,.12)}
        .my-certificates__picker-title{overflow:hidden;color:#123d33;font-size:.86rem;font-weight:800;text-overflow:ellipsis;white-space:nowrap}
        .my-certificates__picker-date{color:#667871;font-size:.76rem}
        .my-certificates__workspace{display:grid;grid-template-columns:minmax(0,3fr) minmax(300px,2fr);align-items:start;gap:24px}
        .my-certificates__preview-panel{min-width:0;padding:18px;border:1px solid #dbe7e3;border-radius:16px;background:#edf3f0;box-shadow:0 10px 28px rgba(15,55,43,.08)}
        .my-certificates__preview-frame{overflow:hidden;border:1px solid #d5e2dc;border-radius:10px;background:#fff;box-shadow:0 10px 24px rgba(15,55,43,.1)}
        .my-certificates__preview{display:block;width:100%;height:78vh;min-height:600px;border:0;background:#fff}
        .my-certificates__native-preview{display:grid;justify-items:center;align-content:center;gap:12px;min-height:360px;padding:28px;background:#f8fbf9;color:#52665d;text-align:center}
        .my-certificates__native-preview[hidden]{display:none}
        .my-certificates__native-preview strong{color:#123d33;font-size:1rem}
        .my-certificates__native-preview p{max-width:320px;margin:0;font-size:.84rem;line-height:1.5}
        .my-certificates__details-column{position:sticky;top:20px;display:grid;gap:16px;min-width:0}
        .my-certificates__details-card{min-width:0;padding:22px;border:1px solid #dbe7e3;border-radius:16px;background:#fff;box-shadow:0 8px 22px rgba(15,55,43,.06)}
        .my-certificates__detail[hidden]{display:none}
        .my-certificates__status{display:inline-flex;align-items:center;min-height:28px;padding:4px 10px;border-radius:999px;background:#dcf7e8;color:#08734e;font-size:.72rem;font-weight:850;letter-spacing:.02em}
        .my-certificates__detail h2{margin:14px 0 4px;color:#123d33;font-size:1.5rem;line-height:1.2}
        .my-certificates__organizer{margin:0;color:#667871;font-size:.86rem;line-height:1.5}
        .my-certificates__meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 18px;margin:20px 0;padding:16px 0;border-top:1px solid #edf2ef;border-bottom:1px solid #edf2ef}
        .my-certificates__meta-item{min-width:0}
        .my-certificates__meta-label{display:block;margin-bottom:4px;color:#75857e;font-size:.68rem;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
        .my-certificates__meta-value{display:block;overflow-wrap:anywhere;color:#183b31;font-size:.84rem;font-weight:800;line-height:1.35}
        .my-certificates__actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .my-certificates__button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:9px 12px;border:1px solid #0f7a4f;border-radius:9px;background:#0f7a4f;color:#fff;font:inherit;font-size:.78rem;font-weight:850;text-align:center;text-decoration:none;transition:background 160ms ease,border-color 160ms ease,box-shadow 160ms ease,transform 160ms ease}
        .my-certificates__button:hover{background:#0b6642;border-color:#0b6642;box-shadow:0 7px 16px rgba(15,122,79,.16);transform:translateY(-1px)}
        .my-certificates__button.is-outline{background:#fff;color:#0f7a4f}
        .my-certificates__button.is-outline:hover{background:#effaf4}
        .my-certificates__correction{margin-top:18px;padding-top:16px;border-top:1px solid #edf2ef}
        .my-certificates__correction summary{display:flex;align-items:center;min-height:44px;color:#08734e;font-size:.84rem;font-weight:850;cursor:pointer;list-style:none}
        .my-certificates__correction summary::-webkit-details-marker{display:none}
        .my-certificates__correction summary::before{content:'▾';margin-right:7px;font-size:1rem;transition:transform 160ms ease}
        .my-certificates__correction:not([open]) summary::before{transform:rotate(-90deg)}
        .my-certificates__correction form{display:grid;gap:11px;padding-top:8px}
        .my-certificates__field{display:grid;gap:5px;color:#52665d;font-size:.75rem;font-weight:750}
        .my-certificates__field input,.my-certificates__field select,.my-certificates__field textarea{width:100%;min-height:44px;padding:9px 11px;border:1px solid #d5e2dc;border-radius:9px;background:#fff;color:#183b31;font:inherit;font-size:.82rem}
        .my-certificates__field textarea{min-height:100px;resize:vertical}
        .my-certificates__pending{margin-top:18px;padding-top:16px;border-top:1px solid #edf2ef;color:#9a3412;font-size:.8rem;font-weight:750;line-height:1.5}
        .my-certificates__empty{display:grid;justify-items:center;gap:12px;padding:48px 24px;border:1px dashed #b9d8ca;border-radius:16px;background:#fff;color:#52665d;text-align:center}
        .my-certificates__empty h2{margin:0;color:#123d33;font-size:1.35rem}
        .my-certificates__empty p{max-width:520px;margin:0;color:#667871}
        @media(max-width:999px){
            .my-certificates__stats{grid-template-columns:1fr}
            .my-certificates__workspace{grid-template-columns:1fr}
            .my-certificates__details-column{position:static}
            .my-certificates__preview{height:60vh;min-height:420px}
        }
        @media(max-width:640px){
            .my-certificates-topbar h2{font-size:1.35rem}
            .my-certificates__browse{padding-inline:12px;font-size:.76rem}
            .my-certificates__preview-panel{padding:10px}
            .my-certificates__preview{min-height:360px}
            .my-certificates__details-card{padding:18px}
            .my-certificates__actions{grid-template-columns:1fr}
            .my-certificates__meta{gap:12px}
        }
    </style>

    <div class="my-certificates" data-certificates-page>
        @if($certificates->isEmpty())
            <section class="my-certificates__empty" aria-labelledby="certificates-empty-title">
                <h2 id="certificates-empty-title">No certificates yet</h2>
                <p>Complete an activity and your official participation certificate will appear here once it has been issued.</p>
                <a class="my-certificates__button" href="{{ route('participant.activities') }}">Browse Activities</a>
            </section>
        @else
            <section class="my-certificates__stats" aria-label="Certificate summary">
                <article class="my-certificates__stat">
                    <span class="my-certificates__stat-value">{{ $certificates->count() }}</span>
                    <span class="my-certificates__stat-label">Certificates earned</span>
                </article>
                <article class="my-certificates__stat">
                    <span class="my-certificates__stat-value">{{ $latestIssued }}</span>
                    <span class="my-certificates__stat-label">Latest issued</span>
                </article>
                <article class="my-certificates__stat">
                    <span class="my-certificates__stat-value">{{ $pendingCorrections }}</span>
                    <span class="my-certificates__stat-label">Pending corrections</span>
                </article>
            </section>

            @if($certificates->count() > 1)
                <div class="my-certificates__picker" aria-label="Choose a certificate">
                    @foreach($certificates as $certificate)
                        <button
                            class="my-certificates__picker-button{{ $loop->first ? ' is-selected' : '' }}"
                            type="button"
                            data-certificate-select="{{ $certificate->id }}"
                            data-preview-url="{{ route('participant.certificates.preview', $certificate) }}"
                            data-activity="{{ $certificate->activity_title }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span class="my-certificates__picker-title">{{ $certificate->activity_title }}</span>
                            <span class="my-certificates__picker-date">{{ $certificate->event_date?->format('M j, Y') ?? 'Activity date unavailable' }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="my-certificates__workspace">
                <section class="my-certificates__preview-panel" aria-label="Certificate preview">
                    <div class="my-certificates__preview-frame">
                        <iframe
                            class="my-certificates__preview"
                            data-certificate-preview
                            data-preview-url="{{ route('participant.certificates.preview', $latestCertificate) }}"
                            src="about:blank"
                            title="Preview of certificate for {{ $latestCertificate->activity_title }}"
                        ></iframe>
                        <div class="my-certificates__native-preview" data-native-preview hidden>
                            <strong>Certificate preview</strong>
                            <p>Open the PDF in the ProjectLink certificate viewer. It will not be saved to Downloads.</p>
                            <button class="my-certificates__button" type="button" data-native-preview-button>Open preview</button>
                        </div>
                    </div>
                </section>

                <aside class="my-certificates__details-column" aria-label="Certificate details">
                    @foreach($certificates as $certificate)
                        <section class="my-certificates__details-card my-certificates__detail" data-certificate-detail="{{ $certificate->id }}" @unless($loop->first) hidden @endunless>
                            <span class="my-certificates__status">{{ $certificate->status === 'correction_pending' ? 'Correction pending' : 'Issued' }}</span>
                            <h2>{{ $certificate->activity_title }}</h2>
                            <p class="my-certificates__organizer">{{ $certificate->organizer_name ?: 'ProjectLink organizer' }}</p>

                            <div class="my-certificates__meta">
                                <div class="my-certificates__meta-item">
                                    <span class="my-certificates__meta-label">Certificate No.</span>
                                    <strong class="my-certificates__meta-value">{{ $certificate->certificate_number }}</strong>
                                </div>
                                <div class="my-certificates__meta-item">
                                    <span class="my-certificates__meta-label">Issued date</span>
                                    <strong class="my-certificates__meta-value">{{ $certificate->issued_at?->timezone('Asia/Manila')->format('M j, Y') ?? '—' }}</strong>
                                </div>
                                <div class="my-certificates__meta-item">
                                    <span class="my-certificates__meta-label">Activity date</span>
                                    <strong class="my-certificates__meta-value">{{ $certificate->event_date?->format('M j, Y') ?? '—' }}</strong>
                                </div>
                                <div class="my-certificates__meta-item">
                                    <span class="my-certificates__meta-label">Version</span>
                                    <strong class="my-certificates__meta-value">v{{ $certificate->current_version }}</strong>
                                </div>
                            </div>

                            <div class="my-certificates__actions">
                                <a class="my-certificates__button" data-mobile-preview-link data-preview-url="{{ route('participant.certificates.preview', $certificate) }}" data-activity="{{ $certificate->activity_title }}" href="{{ route('participant.certificates.preview', $certificate) }}{{ $pdfOptions }}" target="_blank" rel="noopener">View full screen</a>
                                <a class="my-certificates__button is-outline" href="{{ route('participant.certificates.download', $certificate) }}">Download PDF</a>
                            </div>

                            @if($certificate->status !== 'correction_pending')
                                <details class="my-certificates__correction">
                                    <summary>Request correction</summary>
                                    <form method="POST" action="{{ route('participant.certificates.correction.store', $certificate) }}">
                                        @csrf
                                        <label class="my-certificates__field" for="requested-name-{{ $certificate->id }}">
                                            Correct name
                                            <input id="requested-name-{{ $certificate->id }}" name="requested_name" value="{{ $certificate->participant_name }}" required maxlength="255">
                                        </label>
                                        <label class="my-certificates__field" for="correction-reason-{{ $certificate->id }}">
                                            Reason
                                            <select id="correction-reason-{{ $certificate->id }}" name="reason">
                                                <option value="name_spelling">Name spelling</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </label>
                                        <label class="my-certificates__field" for="correction-note-{{ $certificate->id }}">
                                            What needs to be fixed?
                                            <textarea id="correction-note-{{ $certificate->id }}" name="note" maxlength="1000" placeholder="Tell the organizer what should be corrected."></textarea>
                                        </label>
                                        <button class="my-certificates__button" type="submit">Submit request</button>
                                    </form>
                                </details>
                            @else
                                <p class="my-certificates__pending">Correction request pending review.</p>
                            @endif
                        </section>
                    @endforeach
                </aside>
            </div>
        @endif
    </div>

    <script>
        (() => {
            const page = document.querySelector('[data-certificates-page]');
            const preview = page?.querySelector('[data-certificate-preview]');
            const nativePreview = page?.querySelector('[data-native-preview]');
            const nativePreviewButton = page?.querySelector('[data-native-preview-button]');
            const selectors = [...(page?.querySelectorAll('[data-certificate-select]') || [])];
            const details = [...(page?.querySelectorAll('[data-certificate-detail]') || [])];
            const mobilePreviewLinks = [...(page?.querySelectorAll('[data-mobile-preview-link]') || [])];
            const pdfOptions = '#toolbar=0&navpanes=0&view=FitH';
            const androidBridge = window.ProjectLinkAndroidApp;
            const isAndroidApp = Boolean(androidBridge?.isAndroidApp?.());

            if (!page || !preview) return;

            let activePreviewUrl = preview.dataset.previewUrl || '';
            let activeActivity = preview.title.replace(/^Preview of certificate for /, '');

            const updatePreview = (url, activity) => {
                activePreviewUrl = url;
                activeActivity = activity;
                preview.title = `Preview of certificate for ${activity}`;
                if (isAndroidApp) {
                    preview.hidden = true;
                    preview.removeAttribute('src');
                    if (nativePreview) nativePreview.hidden = false;
                    if (nativePreviewButton) {
                        nativePreviewButton.dataset.previewUrl = url;
                        nativePreviewButton.dataset.activity = activity;
                    }
                } else {
                    preview.hidden = false;
                    if (nativePreview) nativePreview.hidden = true;
                    preview.src = `${url}${pdfOptions}`;
                }
            };

            const openNativePreview = (url, activity) => {
                if (isAndroidApp && url && typeof androidBridge.openPdfPreview === 'function') {
                    androidBridge.openPdfPreview(url, `${activity}.pdf`);
                    return true;
                }
                return false;
            };

            nativePreviewButton?.addEventListener('click', () => openNativePreview(activePreviewUrl, activeActivity));
            mobilePreviewLinks.forEach((link) => {
                link.addEventListener('click', (event) => {
                    if (openNativePreview(link.dataset.previewUrl, link.dataset.activity)) event.preventDefault();
                });
            });

            const selectCertificate = (id) => {
                const selected = selectors.find((button) => button.dataset.certificateSelect === id);
                if (!selected) return;

                updatePreview(selected.dataset.previewUrl, selected.dataset.activity);
                selectors.forEach((button) => {
                    const isSelected = button === selected;
                    button.classList.toggle('is-selected', isSelected);
                    button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                });
                details.forEach((detail) => {
                    detail.hidden = detail.dataset.certificateDetail !== id;
                });
            };

            selectors.forEach((button) => {
                button.addEventListener('click', () => selectCertificate(button.dataset.certificateSelect));
            });
            updatePreview(activePreviewUrl, activeActivity);
        })();
    </script>
@endsection
