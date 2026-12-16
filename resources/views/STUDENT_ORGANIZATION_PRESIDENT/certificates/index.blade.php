@extends('layouts.admin')

@section('title', 'Issue certificates')
@section('subtitle', 'Choose how to deliver certificates to eligible participants.')

@section('content')
    @php
        $unissuedCount = $eligible->filter(fn ($participant) => ! $issued->has($participant->id))->count();
    @endphp

    <style>
        .ci-page{display:grid;gap:16px;max-width:1180px;margin:0 auto;padding-bottom:24px;color:#15251f}
        .ci-back{display:inline-flex;align-items:center;gap:7px;width:max-content;color:#08734e;font-size:.82rem;font-weight:750;text-decoration:none}
        .ci-header{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;flex-wrap:wrap;padding:2px 2px 4px}
        .ci-header h1{margin:0;color:#101915;font-size:clamp(1.65rem,2.8vw,2.25rem);letter-spacing:-.035em;line-height:1.05}
        .ci-header p{margin:7px 0 0;color:#52635b;font-size:.96rem}
        .ci-header__meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;color:#66766e;font-size:.78rem}
        .ci-pill{display:inline-flex;align-items:center;gap:5px;padding:6px 9px;border:1px solid #cde7d9;border-radius:999px;background:#effaf3;color:#08734e;font-weight:800}
        .ci-card{padding:22px;border:1px solid #dce8e1;border-radius:12px;background:#fff;box-shadow:0 5px 18px rgba(19,54,42,.045)}
        .ci-card__heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
        .ci-card__heading h2,.ci-card__heading h3{margin:0;color:#14231d;font-size:1.08rem;letter-spacing:-.015em}
        .ci-card__heading p{max-width:720px;margin:5px 0 0;color:#66766e;font-size:.82rem;line-height:1.5}
        .ci-method-title{margin:0 0 11px;color:#182721;font-size:.93rem;font-weight:800}
        .ci-method-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .ci-method-card{position:relative;display:flex;align-items:center;gap:14px;min-height:76px;padding:14px 16px;border:1px solid #d3ded8;border-radius:10px;background:#fff;cursor:pointer;transition:border-color 160ms ease,background 160ms ease,box-shadow 160ms ease,transform 160ms ease}
        .ci-method-card:hover{border-color:#6cac8e;background:#fbfefc;box-shadow:0 3px 10px rgba(8,115,78,.08);transform:translateY(-1px)}
        .ci-method-card.is-selected{border-color:#078451;background:#effaf3;box-shadow:0 0 0 1px rgba(7,132,81,.12)}
        .ci-method-card input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
        .ci-method-radio{display:grid;place-items:center;width:20px;height:20px;flex:0 0 20px;border:1.7px solid #a5b4ad;border-radius:50%;transition:border-color 160ms ease,background 160ms ease}
        .ci-method-card.is-selected .ci-method-radio{border-color:#087c5b;background:#087c5b;box-shadow:inset 0 0 0 4px #fff}
        .ci-method-icon{display:inline-flex;align-items:center;justify-content:center;width:33px;height:36px;flex:0 0 33px;color:#08734e}
        .ci-method-icon--stacked{position:relative}
        .ci-method-icon--stacked svg{position:absolute}.ci-method-icon--stacked svg:first-child{transform:translate(-4px,3px)}.ci-method-icon--stacked svg:last-child{transform:translate(4px,-3px)}
        .ci-method-copy{display:grid;gap:3px;min-width:0}.ci-method-copy strong{color:#17251f;font-size:.91rem}.ci-method-copy span{color:#66766e;font-size:.78rem;line-height:1.35}
        .ci-delivery-panel[hidden],.ci-pagination[hidden],.ci-file-summary[hidden]{display:none!important}
        .ci-workspace{display:grid;gap:28px}.ci-workspace--shared{grid-template-columns:minmax(280px,45fr) minmax(360px,55fr)}
        .ci-column{min-width:0}.ci-column__heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 12px}.ci-column__heading h3{margin:0;color:#17251f;font-size:1rem}.ci-count{color:#08734e;font-size:.82rem;font-weight:850;white-space:nowrap}
        .ci-dropzone{display:grid;justify-items:center;gap:9px;min-height:228px;padding:26px 18px;border:1.5px dashed #78b99b;border-radius:10px;background:#fbfefc;text-align:center;transition:border-color 160ms ease,background 160ms ease,box-shadow 160ms ease}.ci-dropzone.is-dragging{border-color:#087c5b;background:#effaf3;box-shadow:0 0 0 3px rgba(8,124,91,.1)}
        .ci-dropzone__icon{display:grid;place-items:center;color:#087c5b}.ci-dropzone__title{color:#16251f;font-size:1rem;font-weight:800}.ci-dropzone__hint{color:#718078;font-size:.78rem}.ci-dropzone__input{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}.ci-browse{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:7px 15px;border:1px solid #087c5b;border-radius:8px;background:#fff;color:#08734e;font-size:.8rem;font-weight:800;cursor:pointer}.ci-browse:hover{background:#effaf3}
        .ci-file-summary{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:11px;margin-top:11px;padding:11px 12px;border:1px solid #d3e1d9;border-radius:9px;background:#fff}.ci-file-type{display:grid;place-items:center;width:34px;height:38px;border-radius:6px;background:#eaf6ee;color:#08734e;font-size:.62rem;font-weight:900}.ci-file-summary__copy{display:grid;gap:3px;min-width:0}.ci-file-summary__copy strong{overflow:hidden;color:#263b32;font-size:.8rem;text-overflow:ellipsis;white-space:nowrap}.ci-file-summary__copy small{color:#77867f;font-size:.72rem}.ci-file-actions{display:flex;align-items:center;gap:3px}.ci-icon-button{display:inline-grid;place-items:center;width:32px;height:32px;padding:0;border:0;border-radius:7px;background:transparent;color:#08734e;cursor:pointer}.ci-icon-button:hover{background:#eaf6ee}.ci-icon-button.is-danger{color:#b54747}.ci-icon-button.is-danger:hover{background:#fff1f1}
        .ci-search{position:relative;margin-bottom:10px}.ci-search svg{position:absolute;top:50%;left:12px;transform:translateY(-50%);color:#74847c}.ci-search input{width:100%;min-height:40px;padding:8px 12px 8px 38px;border:1px solid #cbd9d1;border-radius:8px;background:#fff;color:#1b2a24;font:inherit;font-size:.82rem;outline:none}.ci-search input:focus{border-color:#087c5b;box-shadow:0 0 0 3px rgba(8,124,91,.1)}
        .ci-select-all{display:flex;align-items:center;gap:10px;min-height:43px;padding:9px 12px;border:1px solid #d3e0d8;border-radius:8px 8px 0 0;background:#fbfdfc;color:#1c2d25;font-size:.8rem;font-weight:800}.ci-checkbox{width:18px;height:18px;accent-color:#087c5b;cursor:pointer}.ci-recipient-list{overflow:hidden;border:1px solid #d3e0d8;border-top:0;border-radius:0 0 8px 8px}.ci-recipient-row{display:grid;grid-template-columns:auto auto minmax(0,1fr);align-items:center;gap:10px;min-height:57px;padding:8px 12px;border-top:1px solid #e8efeb;background:#fff;cursor:pointer;transition:background 130ms ease}.ci-recipient-row:first-child{border-top:0}.ci-recipient-row:hover{background:#f6fbf8}.ci-recipient-row.is-selected{background:#effaf3}.ci-recipient-main{display:grid;gap:2px;min-width:0}.ci-recipient-main strong{overflow:hidden;color:#1a2a23;font-size:.82rem;text-overflow:ellipsis;white-space:nowrap}.ci-recipient-main small{overflow:hidden;color:#75837c;font-size:.72rem;text-overflow:ellipsis;white-space:nowrap}
        .ci-pagination{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:10px;color:#718078;font-size:.74rem}.ci-pagination__buttons{display:flex;gap:4px}.ci-page-button{display:inline-grid;place-items:center;width:30px;height:30px;border:1px solid #d3e0d8;border-radius:7px;background:#fff;color:#08734e;cursor:pointer}.ci-page-button:disabled{color:#a5b3ac;cursor:not-allowed;opacity:.6}.ci-page-button:hover:not(:disabled){background:#effaf3}
        .ci-individual-table-wrap{overflow:auto;border:1px solid #d3e0d8;border-radius:9px}.ci-table{width:100%;min-width:760px;border-collapse:collapse}.ci-table th{padding:11px 12px;background:#f7faf8;color:#63736b;font-size:.69rem;font-weight:850;letter-spacing:.055em;text-align:left;text-transform:uppercase;white-space:nowrap}.ci-table td{padding:11px 12px;border-top:1px solid #e8efeb;vertical-align:middle;color:#2b3e35;font-size:.8rem}.ci-table tbody tr{transition:background 130ms ease}.ci-table tbody tr:hover{background:#fbfefc}.ci-table__person{display:flex;align-items:center;gap:10px;min-width:200px}.ci-table__person-copy{display:grid;gap:2px;min-width:0}.ci-table__person-copy strong{overflow:hidden;color:#1a2a23;font-size:.81rem;text-overflow:ellipsis;white-space:nowrap}.ci-table__person-copy small{overflow:hidden;color:#78867f;font-size:.71rem;text-overflow:ellipsis;white-space:nowrap}.ci-table__course{max-width:165px;color:#64746b;font-size:.75rem}.ci-status{display:inline-flex;align-items:center;padding:5px 8px;border-radius:999px;font-size:.69rem;font-weight:850;white-space:nowrap}.ci-status--pending{background:#f3f5f4;color:#6d7b74}.ci-status--ready{background:#fff7e6;color:#9b691b}.ci-status--issued{background:#e1f8e9;color:#167044}.ci-upload-cell{min-width:235px}.ci-upload-input{width:100%;max-width:250px;font:inherit;font-size:.74rem}.ci-upload-input::file-selector-button{margin-right:6px;padding:6px 8px;border:1px solid #c6ded0;border-radius:7px;background:#f7fcf9;color:#08734e;font:inherit;font-weight:800;cursor:pointer}.ci-file-actions--row{display:flex;align-items:center;gap:2px;margin-top:4px}.ci-file-name{display:block;max-width:210px;overflow:hidden;color:#697a71;font-size:.7rem;text-overflow:ellipsis;white-space:nowrap}.ci-actions{display:flex;align-items:center;gap:5px;white-space:nowrap}.ci-link-button{display:inline-flex;align-items:center;gap:4px;padding:6px 7px;border:0;border-radius:6px;background:transparent;color:#08734e;font:inherit;font-size:.72rem;font-weight:800;cursor:pointer;text-decoration:none}.ci-link-button:hover{background:#eaf6ee}.ci-link-button.is-muted{color:#7b8982}
        .ci-footer{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:20px;padding-top:17px;border-top:1px solid #e0eae4}.ci-footer__summary{display:grid;gap:3px}.ci-footer__summary strong{color:#17251f;font-size:.88rem}.ci-footer__summary small{color:#77867e;font-size:.73rem}.ci-footer__actions{display:flex;align-items:center;justify-content:flex-end;gap:8px}.ci-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:8px 14px;border:1px solid #087c5b;border-radius:8px;font:inherit;font-size:.8rem;font-weight:850;text-decoration:none;cursor:pointer}.ci-button--outline{background:#fff;color:#08734e}.ci-button--outline:hover{background:#effaf3}.ci-button--primary{background:#087c5b;color:#fff}.ci-button--primary:hover{background:#066b4d}.ci-button--primary:disabled{border-color:#abc5b8;background:#b4c9be;cursor:not-allowed}.ci-button__spinner{display:none;width:14px;height:14px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:ci-spin .7s linear infinite}.ci-button.is-loading .ci-button__spinner{display:inline-block}.ci-button.is-loading .ci-button__label{opacity:.85}@keyframes ci-spin{to{transform:rotate(360deg)}}
        .ci-notice{padding:11px 13px;border-left:4px solid #087c5b;border-radius:8px;background:#effaf3;color:#1d6748;font-size:.8rem}.ci-notice--error{border-left-color:#c84d4d;background:#fff4f4;color:#9c3434}
        .ci-replacement{border-color:#d7e4dc}.ci-replacement summary{display:flex;align-items:center;justify-content:space-between;gap:14px;cursor:pointer;list-style:none}.ci-replacement summary::-webkit-details-marker{display:none}.ci-replacement summary:after{content:'+';color:#08734e;font-size:1.25rem;font-weight:400}.ci-replacement[open] summary:after{content:'−'}.ci-replacement__body{margin-top:18px;padding-top:18px;border-top:1px solid #e3ece7}
        .ci-modal{width:min(560px,calc(100vw - 32px));padding:0;border:0;border-radius:12px;background:#fff;color:#17251f;box-shadow:0 24px 70px rgba(7,34,24,.24)}.ci-modal::backdrop{background:rgba(11,37,27,.42)}.ci-modal__body{padding:22px}.ci-modal__body h2{margin:0;color:#12211b;font-size:1.2rem}.ci-modal__body>p{margin:6px 0 16px;color:#687971;font-size:.8rem}.ci-modal__summary{display:grid;gap:10px;padding:13px;border:1px solid #dce8e1;border-radius:9px;background:#f8fcf9}.ci-modal__item{display:grid;grid-template-columns:125px minmax(0,1fr);gap:12px;font-size:.8rem}.ci-modal__item dt{color:#718078;font-weight:750}.ci-modal__item dd{margin:0;color:#1e3028;font-weight:800}.ci-modal__recipients{max-height:150px;margin:0;padding-left:18px;overflow:auto;color:#405249;font-size:.78rem;line-height:1.65}.ci-modal__actions{display:flex;justify-content:flex-end;gap:8px;margin-top:18px;padding-top:15px;border-top:1px solid #e5ede8}
        .ci-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        @media(max-width:900px){.ci-workspace--shared{grid-template-columns:1fr}.ci-page{max-width:none}.ci-header{align-items:flex-start}.ci-header__meta{width:100%}}
        @media(max-width:640px){.ci-card{padding:16px}.ci-method-grid{grid-template-columns:1fr}.ci-footer{align-items:stretch;flex-direction:column}.ci-footer__actions{justify-content:stretch}.ci-footer__actions .ci-button{flex:1}.ci-modal__item{grid-template-columns:1fr;gap:2px}.ci-table{min-width:680px}.ci-workspace--shared{gap:22px}}
    </style>

    <div class="ci-page">
        <a class="ci-back" href="{{ route('student_org.announcements.show', $announcement) }}"><x-ui-icon name="arrow-left" :size="16" /> Back to activity</a>

        @if(session('status'))<div class="ci-notice" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="ci-notice ci-notice--error" role="alert">{{ $errors->first() }}</div>@endif

        <header class="ci-header">
            <div>
                <h1>Issue certificates</h1>
                <p>Choose how to deliver certificates to eligible participants.</p>
            </div>
            <div class="ci-header__meta"><span class="ci-pill"><x-ui-icon name="users" :size="15" /> {{ $eligible->count() }} eligible</span><span>{{ $announcement->title }}</span></div>
        </header>

        <form id="certificate-issue-form" method="POST" action="{{ route('student_org.certificates.issue', $announcement) }}" class="ci-card" enctype="multipart/form-data" data-issue-form>
            @csrf
            <div class="ci-card__heading">
                <div><h2>Delivery method</h2><p>Choose one method, prepare the certificate file, then review the recipients before issuing.</p></div>
            </div>

            <div class="ci-method-grid" role="radiogroup" aria-label="Certificate delivery method">
                <label class="ci-method-card is-selected" data-mode-card>
                    <input type="radio" name="delivery_mode" value="individual" checked data-certificate-mode>
                    <span class="ci-method-radio" aria-hidden="true"></span>
                    <span class="ci-method-icon"><x-ui-icon name="file" :size="31" /></span>
                    <span class="ci-method-copy"><strong>Individual certificates</strong><span>Upload a different file for each person.</span></span>
                </label>
                <label class="ci-method-card" data-mode-card>
                    <input type="radio" name="delivery_mode" value="shared" data-certificate-mode>
                    <span class="ci-method-radio" aria-hidden="true"></span>
                    <span class="ci-method-icon ci-method-icon--stacked"><x-ui-icon name="file" :size="29" /><x-ui-icon name="file" :size="29" /></span>
                    <span class="ci-method-copy"><strong>Shared certificate</strong><span>Send the same file to multiple people.</span></span>
                </label>
            </div>

            <section class="ci-delivery-panel" data-certificate-panel="individual" aria-label="Individual certificates">
                <div class="ci-column__heading"><h3>Participant certificates</h3><span class="ci-count" data-individual-count>0 files ready</span></div>
                <div class="ci-search"><x-ui-icon name="search" :size="18" /><label class="ci-sr-only" for="individual-search">Search participants</label><input id="individual-search" type="search" placeholder="Search participants" autocomplete="off" data-individual-search></div>
                <div class="ci-individual-table-wrap">
                    <table class="ci-table">
                        <thead><tr><th>Participant</th><th>Course / Department</th><th>Certificate file</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody data-individual-list>
                            @foreach($eligible as $participant)
                                @php
                                    $certificate = $issued->get($participant->id);
                                    $affiliation = $participant->program ?: ($participant->org_college ?: ($participant->affiliation ?: 'Participant'));
                                @endphp
                                <tr data-individual-row data-search="{{ mb_strtolower($participant->name.' '.$affiliation) }}" data-participant-name="{{ $participant->name }}" data-issued="{{ $certificate ? '1' : '0' }}">
                                    <td><div class="ci-table__person"><x-profile-avatar :name="$participant->name" :photo-url="$participant->profilePhotoUrl()" :size="38" /><span class="ci-table__person-copy"><strong>{{ $participant->name }}</strong><small>Present and eligible</small></span></div></td>
                                    <td class="ci-table__course">{{ $affiliation }}</td>
                                    <td class="ci-upload-cell">
                                        @if($certificate)
                                            <span class="ci-file-name">{{ $certificate->currentVersion?->original_name ?: 'Issued certificate' }}</span>
                                        @else
                                            <input class="ci-upload-input" type="file" name="certificates[{{ $participant->id }}]" accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}" aria-label="Certificate for {{ $participant->name }}" data-individual-file>
                                            <div class="ci-file-actions--row" data-individual-actions hidden><span class="ci-file-name" data-individual-file-name></span><button type="button" class="ci-icon-button" data-individual-preview aria-label="Preview selected certificate"><x-ui-icon name="eye" :size="17" /></button><button type="button" class="ci-icon-button is-danger" data-individual-remove aria-label="Remove selected certificate"><x-ui-icon name="x" :size="17" /></button></div>
                                        @endif
                                    </td>
                                    <td>@if($certificate)<span class="ci-status ci-status--issued">Issued · v{{ $certificate->current_version }}</span>@else<span class="ci-status ci-status--pending" data-individual-status>Pending upload</span>@endif</td>
                                    <td><div class="ci-actions">@if($certificate)<a class="ci-link-button" href="{{ route('student_org.certificates.preview', $certificate) }}" target="_blank" rel="noopener"><x-ui-icon name="eye" :size="15" /> Preview</a><button type="button" class="ci-link-button" data-open-replacement><x-ui-icon name="restore" :size="15" /> Replace</button>@else<span class="ci-link-button is-muted">Awaiting file</span>@endif</div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="ci-pagination" data-individual-pagination><span data-individual-page-label></span><span class="ci-pagination__buttons"><button type="button" class="ci-page-button" data-individual-prev aria-label="Previous participants"><x-ui-icon name="chevron-left" :size="16" /></button><button type="button" class="ci-page-button" data-individual-next aria-label="Next participants"><x-ui-icon name="chevron-right" :size="16" /></button></span></div>
            </section>

            <section class="ci-delivery-panel" data-certificate-panel="shared" hidden aria-label="Shared certificate">
                <div class="ci-workspace ci-workspace--shared">
                    <div class="ci-column">
                        <div class="ci-column__heading"><h3>Certificate file</h3></div>
                        <div class="ci-dropzone" data-dropzone tabindex="0" role="button" aria-label="Upload shared certificate file">
                            <input id="shared-certificate-file" class="ci-dropzone__input" type="file" name="shared_certificate" accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}" data-shared-certificate-file>
                            <span class="ci-dropzone__icon"><x-ui-icon name="cloud-upload" :size="48" /></span><strong class="ci-dropzone__title">Drag and drop a file here</strong><label class="ci-browse" for="shared-certificate-file">Browse files</label><span class="ci-dropzone__hint">PDF, DOCX, JPG, JPEG, PNG or WEBP · Max 10 MB</span>
                        </div>
                        <div class="ci-file-summary" data-shared-file-summary hidden><span class="ci-file-type" data-shared-file-type>FILE</span><span class="ci-file-summary__copy"><strong data-shared-file-name></strong><small data-shared-file-size></small></span><span class="ci-file-actions"><button type="button" class="ci-icon-button" data-shared-preview aria-label="Preview shared certificate"><x-ui-icon name="eye" :size="18" /></button><button type="button" class="ci-icon-button is-danger" data-shared-remove aria-label="Remove shared certificate"><x-ui-icon name="x" :size="18" /></button></span></div>
                    </div>
                    <div class="ci-column">
                        <div class="ci-column__heading"><h3>Recipients</h3><span class="ci-count" data-recipient-count>0 of {{ $unissuedCount }} selected</span></div>
                        <div class="ci-search"><x-ui-icon name="search" :size="18" /><label class="ci-sr-only" for="recipient-search">Search participants</label><input id="recipient-search" type="search" placeholder="Search participants" autocomplete="off" data-recipient-search></div>
                        <label class="ci-select-all"><input class="ci-checkbox" type="checkbox" name="send_to_all" value="1" data-send-to-all><span>Select all {{ $unissuedCount }} eligible participants</span></label>
                        <div class="ci-recipient-list" data-recipient-list>
                            @foreach($eligible as $participant)
                                @php
                                    $certificate = $issued->get($participant->id);
                                    $affiliation = $participant->program ?: ($participant->org_college ?: ($participant->affiliation ?: 'Participant'));
                                @endphp
                                @if(!$certificate)
                                    <label class="ci-recipient-row" data-recipient-row data-search="{{ mb_strtolower($participant->name.' '.$affiliation) }}"><input class="ci-checkbox" type="checkbox" name="participant_ids[]" value="{{ $participant->id }}" data-shared-recipient><x-profile-avatar :name="$participant->name" :photo-url="$participant->profilePhotoUrl()" :size="36" /><span class="ci-recipient-main"><strong>{{ $participant->name }}</strong><small>{{ $affiliation }}</small></span></label>
                                @endif
                            @endforeach
                        </div>
                        <div class="ci-pagination" data-recipient-pagination><span data-recipient-page-label></span><span class="ci-pagination__buttons"><button type="button" class="ci-page-button" data-recipient-prev aria-label="Previous recipients"><x-ui-icon name="chevron-left" :size="16" /></button><button type="button" class="ci-page-button" data-recipient-next aria-label="Next recipients"><x-ui-icon name="chevron-right" :size="16" /></button></span></div>
                    </div>
                </div>
            </section>

            <footer class="ci-footer">
                <div class="ci-footer__summary"><strong data-issue-summary>0 files · 0 recipients</strong><small data-issue-summary-help>Select recipients and prepare the required certificate files.</small></div>
                <div class="ci-footer__actions"><a class="ci-button ci-button--outline" href="{{ route('student_org.announcements.show', $announcement) }}">Cancel</a><button type="button" class="ci-button ci-button--primary" data-review-issue disabled><span class="ci-button__label">Review and issue <span data-review-count>(0)</span></span><span class="ci-button__spinner" aria-hidden="true"></span><x-ui-icon name="arrow-right" :size="17" /></button></div>
            </footer>
            <button type="submit" hidden data-issue-submit>Issue certificates</button>
        </form>

        @if($issued->isNotEmpty())
            <details class="ci-card ci-replacement" id="certificate-replacement">
                <summary><span><strong>Replace and resend an issued certificate</strong><small style="display:block;margin-top:4px;color:#718078;font-size:.78rem;font-weight:400">Use this when a wrong certificate was already sent. Previous versions remain in the audit history.</small></span></summary>
                <div class="ci-replacement__body">
                    <form method="POST" action="{{ route('student_org.certificates.replace', $announcement) }}" enctype="multipart/form-data" data-replacement-form>
                        @csrf
                        <div class="ci-method-grid" style="margin-bottom:16px">
                            <label class="ci-method-card is-selected" data-replacement-card><input type="radio" name="replacement_mode" value="individual" checked data-replacement-mode><span class="ci-method-radio" aria-hidden="true"></span><span class="ci-method-icon"><x-ui-icon name="file" :size="28" /></span><span class="ci-method-copy"><strong>Replace individually</strong><span>Upload a corrected file for selected people.</span></span></label>
                            <label class="ci-method-card" data-replacement-card><input type="radio" name="replacement_mode" value="shared" data-replacement-mode><span class="ci-method-radio" aria-hidden="true"></span><span class="ci-method-icon ci-method-icon--stacked"><x-ui-icon name="file" :size="27" /><x-ui-icon name="file" :size="27" /></span><span class="ci-method-copy"><strong>Replace for multiple people</strong><span>Reuse one corrected file for selected or all issued participants.</span></span></label>
                        </div>
                        <section class="ci-delivery-panel" data-replacement-panel="individual"><div class="ci-individual-table-wrap"><table class="ci-table"><thead><tr><th>Participant</th><th>Current version</th><th>Replacement file</th><th>Action</th></tr></thead><tbody>
                            @foreach($eligible as $participant)
                                @php($certificate = $issued->get($participant->id))
                                @if($certificate)
                                    <tr><td><div class="ci-table__person"><x-profile-avatar :name="$participant->name" :photo-url="$participant->profilePhotoUrl()" :size="34" /><span class="ci-table__person-copy"><strong>{{ $participant->name }}</strong></span></div></td><td><span class="ci-status ci-status--issued">v{{ $certificate->current_version }}</span></td><td>@if($certificate->pendingCorrection)<span class="ci-table__course">Resolve pending correction first.</span>@else<input class="ci-upload-input" type="file" name="replacement_certificates[{{ $certificate->id }}]" accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}" aria-label="Replacement certificate for {{ $participant->name }}">@endif</td><td><a class="ci-link-button" href="{{ route('student_org.certificates.preview', $certificate) }}" target="_blank" rel="noopener"><x-ui-icon name="eye" :size="15" /> Preview current</a></td></tr>
                                @endif
                            @endforeach
                        </tbody></table></div></section>
                        <section class="ci-delivery-panel" data-replacement-panel="shared" hidden><div class="ci-workspace ci-workspace--shared"><div class="ci-column"><div class="ci-column__heading"><h3>Corrected certificate file</h3></div><div class="ci-dropzone" data-replacement-dropzone tabindex="0" role="button"><input id="replacement-shared-file" class="ci-dropzone__input" type="file" name="replacement_certificate" accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}" data-replacement-shared-file><span class="ci-dropzone__icon"><x-ui-icon name="cloud-upload" :size="42" /></span><strong class="ci-dropzone__title">Choose the corrected file</strong><label class="ci-browse" for="replacement-shared-file">Browse files</label><span class="ci-dropzone__hint">PDF, DOCX, JPG, JPEG, PNG or WEBP · Max 10 MB</span></div></div><div class="ci-column"><div class="ci-column__heading"><h3>Recipients</h3></div><label class="ci-select-all"><input class="ci-checkbox" type="checkbox" name="replace_all" value="1" data-replace-all><span>Replace for all issued participants</span></label><div class="ci-recipient-list" style="border-top:1px solid #d3e0d8;border-radius:8px;margin-top:10px">@foreach($eligible as $participant)@php($certificate = $issued->get($participant->id))@if($certificate && !$certificate->pendingCorrection)<label class="ci-recipient-row"><input class="ci-checkbox" type="checkbox" name="certificate_ids[]" value="{{ $certificate->id }}" data-replacement-recipient><x-profile-avatar :name="$participant->name" :photo-url="$participant->profilePhotoUrl()" :size="34" /><span class="ci-recipient-main"><strong>{{ $participant->name }}</strong><small>Current version v{{ $certificate->current_version }}</small></span></label>@endif @endforeach</div></div></div></section>
                        <div class="ci-footer"><div class="ci-footer__summary"><strong>Replacement files remain versioned</strong><small>The participant receives the newest version after resend.</small></div><div class="ci-footer__actions"><button class="ci-button ci-button--primary" type="submit">Replace and resend</button></div></div>
                    </form>
                </div>
            </details>
        @endif
    </div>

    <dialog class="ci-modal" data-issue-modal aria-labelledby="ci-modal-title">
        <div class="ci-modal__body"><h2 id="ci-modal-title">Review certificate issuance</h2><p>Confirm the delivery method, file, and recipients before sending.</p><dl class="ci-modal__summary"><div class="ci-modal__item"><dt>Delivery method</dt><dd data-modal-method></dd></div><div class="ci-modal__item"><dt>Certificate file</dt><dd data-modal-file></dd></div><div class="ci-modal__item"><dt>Recipients</dt><dd data-modal-count></dd></div><div class="ci-modal__item"><dt>Recipient list</dt><dd><ul class="ci-modal__recipients" data-modal-recipients></ul></dd></div></dl><div class="ci-modal__actions"><button type="button" class="ci-button ci-button--outline" data-modal-cancel>Cancel</button><button type="button" class="ci-button ci-button--primary" data-modal-confirm>Confirm issuance <span class="ci-button__spinner" aria-hidden="true"></span></button></div></div>
    </dialog>

    <script>
        (() => {
            const issueForm = document.querySelector('[data-issue-form]');
            if (!issueForm) return;
            const maxBytes = 10 * 1024 * 1024;
            const accepted = ['pdf', 'docx', 'png', 'jpg', 'jpeg', 'webp'];
            const formatBytes = (bytes) => `${(bytes / 1048576).toFixed(2).replace(/\.00$/, '')} MB`;
            const extension = (file) => file?.name?.split('.').pop()?.toLowerCase() || '';
            const isValidFile = (file) => file && accepted.includes(extension(file)) && file.size <= maxBytes;
            const fileLabel = (file) => file ? `${file.name} · ${formatBytes(file.size)}` : '';
            const previewFile = (file) => { if (file) window.open(URL.createObjectURL(file), '_blank', 'noopener'); };
            const modeInputs = [...document.querySelectorAll('[data-certificate-mode]')];
            const modeCards = [...document.querySelectorAll('[data-mode-card]')];
            const panels = [...document.querySelectorAll('[data-certificate-panel]')];
            const individualFiles = [...document.querySelectorAll('[data-individual-file]')];
            const sharedFile = document.querySelector('[data-shared-certificate-file]');
            const sharedRecipients = [...document.querySelectorAll('[data-shared-recipient]')];
            const sendToAll = document.querySelector('[data-send-to-all]');
            const sharedSearch = document.querySelector('[data-recipient-search]');
            const individualSearch = document.querySelector('[data-individual-search]');
            const reviewButton = document.querySelector('[data-review-issue]');
            const summary = document.querySelector('[data-issue-summary]');
            const summaryHelp = document.querySelector('[data-issue-summary-help]');
            const modal = document.querySelector('[data-issue-modal]');
            let sharedFileReady = false;
            let individualPage = 1;
            let recipientPage = 1;
            const pageSize = 10;

            const currentMode = () => document.querySelector('[data-certificate-mode]:checked')?.value || 'individual';
            const updateMode = () => {
                const mode = currentMode();
                modeCards.forEach((card) => card.classList.toggle('is-selected', card.querySelector('input')?.checked));
                panels.forEach((panel) => { panel.hidden = panel.dataset.certificatePanel !== mode; });
                individualFiles.forEach((input) => { input.disabled = mode !== 'individual'; });
                if (sharedFile) sharedFile.disabled = mode !== 'shared';
                updateSummary();
            };
            modeInputs.forEach((input) => input.addEventListener('change', updateMode));

            const setupPager = (rows, searchInput, prevButton, nextButton, label, pageRef) => {
                const render = () => {
                    const query = (searchInput?.value || '').trim().toLowerCase();
                    const matches = rows.filter((row) => (row.dataset.search || '').includes(query));
                    const pages = Math.max(1, Math.ceil(matches.length / pageSize));
                    pageRef.value = Math.min(pageRef.value, pages);
                    const start = (pageRef.value - 1) * pageSize;
                    rows.forEach((row) => { row.hidden = !matches.includes(row) || matches.indexOf(row) < start || matches.indexOf(row) >= start + pageSize; });
                    if (label) label.textContent = matches.length ? `${start + 1}–${Math.min(start + pageSize, matches.length)} of ${matches.length}` : 'No participants';
                    if (prevButton) prevButton.disabled = pageRef.value <= 1;
                    if (nextButton) nextButton.disabled = pageRef.value >= pages;
                };
                searchInput?.addEventListener('input', () => { pageRef.value = 1; render(); });
                prevButton?.addEventListener('click', () => { pageRef.value -= 1; render(); });
                nextButton?.addEventListener('click', () => { pageRef.value += 1; render(); });
                return render;
            };

            const individualRows = [...document.querySelectorAll('[data-individual-row]')];
            const recipientRows = [...document.querySelectorAll('[data-recipient-row]')];
            const renderIndividual = setupPager(individualRows, individualSearch, document.querySelector('[data-individual-prev]'), document.querySelector('[data-individual-next]'), document.querySelector('[data-individual-page-label]'), { get value() { return individualPage; }, set value(value) { individualPage = value; } });
            const renderRecipients = setupPager(recipientRows, sharedSearch, document.querySelector('[data-recipient-prev]'), document.querySelector('[data-recipient-next]'), document.querySelector('[data-recipient-page-label]'), { get value() { return recipientPage; }, set value(value) { recipientPage = value; } });

            const selectedRecipientBoxes = () => sharedRecipients.filter((input) => input.checked);
            const updateRecipientState = () => {
                const total = sharedRecipients.length;
                const selected = sendToAll?.checked ? total : selectedRecipientBoxes().length;
                const count = document.querySelector('[data-recipient-count]');
                if (count) count.textContent = `${selected} of ${total} selected`;
                if (sendToAll) { sendToAll.indeterminate = selected > 0 && selected < total; sendToAll.checked = selected === total && total > 0; }
                document.querySelectorAll('[data-recipient-row]').forEach((row) => row.classList.toggle('is-selected', row.querySelector('input')?.checked));
                updateSummary();
            };
            sendToAll?.addEventListener('change', () => { sharedRecipients.forEach((input) => { input.checked = sendToAll.checked; }); updateRecipientState(); });
            sharedRecipients.forEach((input) => input.addEventListener('change', updateRecipientState));

            const showSharedFile = (file) => {
                const summaryCard = document.querySelector('[data-shared-file-summary]');
                if (!file) { sharedFileReady = false; summaryCard?.setAttribute('hidden', ''); updateSummary(); return; }
                if (!isValidFile(file)) { sharedFile.value = ''; sharedFileReady = false; summaryCard?.setAttribute('hidden', ''); alert('Choose a PDF, DOCX, JPG, JPEG, PNG, or WEBP file up to 10 MB.'); updateSummary(); return; }
                sharedFileReady = true;
                document.querySelector('[data-shared-file-type]').textContent = extension(file).toUpperCase();
                document.querySelector('[data-shared-file-name]').textContent = file.name;
                document.querySelector('[data-shared-file-size]').textContent = formatBytes(file.size);
                summaryCard?.removeAttribute('hidden');
                updateSummary();
            };
            sharedFile?.addEventListener('change', () => showSharedFile(sharedFile.files[0]));
            document.querySelector('[data-shared-preview]')?.addEventListener('click', () => previewFile(sharedFile?.files[0]));
            document.querySelector('[data-shared-remove]')?.addEventListener('click', () => { if (sharedFile) sharedFile.value = ''; showSharedFile(null); });
            const dropzone = document.querySelector('[data-dropzone]');
            dropzone?.addEventListener('click', (event) => { if (!event.target.closest('label')) sharedFile?.click(); });
            dropzone?.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); sharedFile?.click(); } });
            ['dragenter', 'dragover'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
            ['dragleave', 'drop'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => { event.preventDefault(); dropzone.classList.remove('is-dragging'); }));
            dropzone?.addEventListener('drop', (event) => { const file = event.dataTransfer.files[0]; if (file && sharedFile) { try { const transfer = new DataTransfer(); transfer.items.add(file); sharedFile.files = transfer.files; } catch (_) {} showSharedFile(file); } });

            const updateIndividualFile = (input) => {
                const row = input.closest('[data-individual-row]');
                const file = input.files[0];
                const status = row?.querySelector('[data-individual-status]');
                const actions = row?.querySelector('[data-individual-actions]');
                if (!file) { if (status) { status.textContent = 'Pending upload'; status.className = 'ci-status ci-status--pending'; } actions?.setAttribute('hidden', ''); updateSummary(); return; }
                if (!isValidFile(file)) { input.value = ''; alert('Choose a PDF, DOCX, JPG, JPEG, PNG, or WEBP file up to 10 MB.'); updateIndividualFile(input); return; }
                if (status) { status.textContent = 'Ready'; status.className = 'ci-status ci-status--ready'; }
                if (actions) { actions.removeAttribute('hidden'); actions.querySelector('[data-individual-file-name]').textContent = fileLabel(file); }
                updateSummary();
            };
            individualFiles.forEach((input) => input.addEventListener('change', () => updateIndividualFile(input)));
            document.querySelectorAll('[data-individual-remove]').forEach((button) => button.addEventListener('click', () => { const input = button.closest('[data-individual-row]')?.querySelector('[data-individual-file]'); if (input) { input.value = ''; updateIndividualFile(input); } }));
            document.querySelectorAll('[data-individual-preview]').forEach((button) => button.addEventListener('click', () => previewFile(button.closest('[data-individual-row]')?.querySelector('[data-individual-file]')?.files[0])));

            const selectedIndividualInputs = () => individualFiles.filter((input) => input.files[0] && isValidFile(input.files[0]));
            const recipientNames = () => currentMode() === 'shared' ? selectedRecipientBoxes().map((input) => input.closest('[data-recipient-row]')?.querySelector('strong')?.textContent.trim()).filter(Boolean) : selectedIndividualInputs().map((input) => input.closest('[data-individual-row]')?.dataset.participantName).filter(Boolean);
            const updateSummary = () => {
                const shared = currentMode() === 'shared';
                const recipients = shared ? (sendToAll?.checked ? sharedRecipients.length : selectedRecipientBoxes().length) : selectedIndividualInputs().length;
                const files = shared ? (sharedFileReady ? 1 : 0) : selectedIndividualInputs().length;
                const valid = shared ? sharedFileReady && recipients > 0 : files > 0;
                if (summary) summary.textContent = `${files} file${files === 1 ? '' : 's'} · ${recipients} recipient${recipients === 1 ? '' : 's'}`;
                if (summaryHelp) summaryHelp.textContent = valid ? 'Ready for review.' : 'Select recipients and prepare the required certificate files.';
                if (reviewButton) { reviewButton.disabled = !valid; const count = reviewButton.querySelector('[data-review-count]'); if (count) count.textContent = `(${recipients})`; }
                document.querySelector('[data-individual-count]')?.replaceChildren(document.createTextNode(`${selectedIndividualInputs().length} file${selectedIndividualInputs().length === 1 ? '' : 's'} ready`));
            };

            const openReview = () => {
                const names = recipientNames();
                document.querySelector('[data-modal-method]').textContent = currentMode() === 'shared' ? 'Shared certificate' : 'Individual certificates';
                document.querySelector('[data-modal-file]').textContent = currentMode() === 'shared' ? (sharedFile?.files[0]?.name || 'No file selected') : `${selectedIndividualInputs().length} individual file(s)`;
                document.querySelector('[data-modal-count]').textContent = `${names.length} recipient${names.length === 1 ? '' : 's'}`;
                const list = document.querySelector('[data-modal-recipients]'); list.replaceChildren(...names.map((name) => { const item = document.createElement('li'); item.textContent = name; return item; }));
                modal?.showModal();
            };
            reviewButton?.addEventListener('click', openReview);
            issueForm.addEventListener('submit', (event) => { if (issueForm.dataset.confirmed !== '1') { event.preventDefault(); openReview(); } });
            document.querySelector('[data-modal-cancel]')?.addEventListener('click', () => modal?.close());
            document.querySelector('[data-modal-confirm]')?.addEventListener('click', () => { issueForm.dataset.confirmed = '1'; const confirm = document.querySelector('[data-modal-confirm]'); confirm.disabled = true; confirm.classList.add('is-loading'); confirm.querySelector('.ci-button__label')?.replaceChildren(document.createTextNode('Issuing…')); issueForm.querySelector('[data-issue-submit]').click(); });

            document.querySelectorAll('[data-open-replacement]').forEach((button) => button.addEventListener('click', () => { const replacement = document.querySelector('#certificate-replacement'); if (replacement) { replacement.open = true; replacement.scrollIntoView({ behavior: 'smooth', block: 'start' }); } }));
            const replacementModes = [...document.querySelectorAll('[data-replacement-mode]')];
            const replacementCards = [...document.querySelectorAll('[data-replacement-card]')];
            const replacementPanels = [...document.querySelectorAll('[data-replacement-panel]')];
            const replacementShared = document.querySelector('[data-replacement-shared-file]');
            const updateReplacementMode = () => { const mode = document.querySelector('[data-replacement-mode]:checked')?.value; replacementCards.forEach((card) => card.classList.toggle('is-selected', card.querySelector('input')?.checked)); replacementPanels.forEach((panel) => { panel.hidden = panel.dataset.replacementPanel !== mode; }); if (replacementShared) replacementShared.disabled = mode !== 'shared'; };
            replacementModes.forEach((input) => input.addEventListener('change', updateReplacementMode)); updateReplacementMode();

            updateMode(); updateRecipientState(); renderIndividual(); renderRecipients();
        })();
    </script>
@endsection
