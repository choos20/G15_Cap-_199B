@extends('layouts.admin')

@section('title', $announcement->title)
@section('subtitle', 'Volunteer recruitment details')

@section('content')
    @php
        $deadlineExpired = $announcement->application_deadline
            && $announcement->application_deadline->lte(now('Asia/Manila'));
        $activityDateLabel = $announcement->status === 'draft' ? 'Created' : 'Posted';
        $activityDate = $announcement->status === 'draft'
            ? $announcement->created_at
            : ($announcement->published_at ?? $announcement->created_at);
        $isRecruitment = $announcement->category === 'Volunteer recruitment';
        $visibilityIssue = $announcement->participantVisibilityIssue();
        $applicationIssue = $announcement->participantApplicationIssue();
    @endphp

    <style>
        .vr-back { display:inline-flex; align-items:center; gap:8px; margin-bottom:18px; color:#27624a; text-decoration:none; font-weight:750; transition:color 160ms ease; }
        .vr-back:hover { color:#0b6a4a; }
        .vr-details { overflow:hidden; border:1px solid #dbe8e0; border-radius:16px; background:#fff; color:#17231e; box-shadow:0 8px 24px rgba(15,53,39,.05); }
        .vr-header { display:flex; align-items:flex-start; justify-content:space-between; gap:24px; padding:24px; }
        .vr-heading { min-width:0; }
        .vr-eyebrow { display:inline-flex; align-items:center; gap:8px; margin-bottom:7px; color:#0b7656; font-size:.78rem; font-weight:850; letter-spacing:.08em; text-transform:uppercase; }
        .vr-eyebrow svg { flex:0 0 auto; }
        .vr-title-row { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
        .vr-title { margin:0; color:#111b17; font-size:clamp(1.5rem, 2.2vw, 2rem); line-height:1.15; letter-spacing:-.025em; }
        .vr-status { display:inline-flex; align-items:center; min-height:29px; padding:4px 11px; border-radius:999px; font-size:.78rem; font-weight:800; }
        .vr-status--draft { background:#eef2f1; color:#50615a; }
        .vr-status--published { background:#dcfce7; color:#166534; }
        .vr-status--complete { background:#d1fae5; color:#065f46; }
        .vr-actions { display:flex; align-items:center; justify-content:flex-end; gap:8px; flex-wrap:wrap; flex:0 0 auto; }
        .vr-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:40px; padding:9px 13px; border:1px solid #cdded4; border-radius:9px; background:#fff; color:#244b3b; font:inherit; font-size:.84rem; font-weight:800; text-decoration:none; cursor:pointer; transition:background 160ms ease, border-color 160ms ease, color 160ms ease, transform 160ms ease; }
        .vr-button:hover { border-color:#9fcab0; background:#f3faf6; transform:translateY(-1px); }
        .vr-button--primary { border-color:#0b6a4a; background:#0b6a4a; color:#fff; }
        .vr-button--primary:hover { border-color:#095a3e; background:#095a3e; }
        .vr-button--edit { border-color:#9fcab0; color:#0b6a4a; }
        .vr-button--warning { border-color:#f4c98a; background:#fffaf0; color:#9a5b05; }
        .vr-banner { display:flex; align-items:flex-start; gap:11px; margin:0 24px 22px; padding:13px 15px; border:1px solid #cce8d8; border-radius:11px; background:#effaf3; color:#1f563f; font-size:.9rem; line-height:1.5; }
        .vr-banner svg { flex:0 0 auto; margin-top:1px; color:#0b7656; }
        .vr-banner strong { color:#123f31; }
        .vr-banner--warning { border-color:#f2d4a2; background:#fffaf0; color:#7b5417; }
        .vr-banner--warning svg { color:#a66a05; }
        .vr-banner__copy { display:grid; gap:2px; }
        .vr-content { padding:0 24px 24px; }
        .vr-facts { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); border-top:1px solid #e2ece6; border-bottom:1px solid #e2ece6; }
        .vr-fact { min-width:0; padding:18px 20px; }
        .vr-fact + .vr-fact { border-left:1px solid #e2ece6; }
        .vr-fact__label { display:flex; align-items:center; gap:7px; color:#6a7c73; font-size:.76rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
        .vr-fact__label svg { color:#0b7656; }
        .vr-fact__value { display:block; margin-top:7px; overflow-wrap:anywhere; color:#18231e; font-size:1rem; font-weight:800; line-height:1.35; }
        .vr-fact__sub { display:block; margin-top:3px; color:#60746a; font-size:.78rem; line-height:1.4; }
        .vr-deadline { display:inline-flex; align-items:center; gap:5px; margin-top:7px; padding:3px 8px; border-radius:999px; background:#fff1f2; color:#b42318; font-size:.7rem; font-weight:850; }
        .vr-owner { display:flex; align-items:center; gap:8px; padding:18px 0 0; color:#334d40; font-size:.96rem; font-weight:800; }
        .vr-owner svg { color:#0b7656; }
        .vr-description { max-width:850px; margin:12px 0 0; color:#465b51; font-size:.92rem; line-height:1.7; white-space:pre-line; }
        .vr-attachments { margin-top:24px; }
        .vr-section-heading { display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-bottom:11px; }
        .vr-section-heading h2 { margin:0; color:#17231e; font-size:1.05rem; }
        .vr-section-heading span { color:#6a7c73; font-size:.8rem; }
        .vr-file-list { display:grid; gap:8px; }
        .vr-file-row { display:flex; align-items:center; gap:12px; min-width:0; padding:10px 12px; border:1px solid #dfe9e3; border-radius:11px; background:#fff; transition:border-color 160ms ease, background 160ms ease, transform 160ms ease; }
        .vr-file-row:hover { border-color:#a9cdb8; background:#fbfefc; transform:translateY(-1px); }
        .vr-file-thumb { display:grid; place-items:center; width:52px; height:44px; overflow:hidden; flex:0 0 auto; border-radius:8px; background:#eaf6ef; color:#0b7656; }
        .vr-file-thumb img { width:100%; height:100%; object-fit:cover; }
        .vr-file-info { min-width:0; flex:1 1 auto; }
        .vr-file-name { overflow:hidden; color:#1d2b24; font-size:.9rem; font-weight:800; text-overflow:ellipsis; white-space:nowrap; }
        .vr-file-meta { margin-top:3px; color:#718178; font-size:.76rem; }
        .vr-file-actions { display:flex; align-items:center; gap:6px; flex:0 0 auto; }
        .vr-file-action { display:inline-flex; align-items:center; gap:5px; min-height:34px; padding:7px 9px; border:0; border-radius:8px; background:transparent; color:#27624a; font:inherit; font-size:.78rem; font-weight:800; text-decoration:none; cursor:pointer; transition:background 160ms ease, color 160ms ease; }
        .vr-file-action:hover { background:#f0f8f3; color:#0b6a4a; }
        .vr-file-action--danger { color:#b42318; }
        .vr-file-action--danger:hover { background:#fff1f2; color:#991b1b; }
        .vr-empty { padding:16px; border:1px dashed #c8ddd0; border-radius:10px; color:#60746a; font-size:.87rem; }
        .vr-divider { height:1px; margin:0 24px; background:#dfe9e3; }
        .vr-completion { padding:20px 24px 24px; }
        .vr-completion .ac-card { display:grid; grid-template-columns:auto minmax(0,1fr) auto; margin:0; padding:0; border:0; border-radius:0; background:transparent; box-shadow:none; overflow:visible; }
        .vr-completion .ac-card__line { display:none; }
        .vr-completion .ac-card__icon { width:42px; height:42px; }
        .vr-completion .ac-card__action { gap:8px; }
        .vr-completion .ac-card__copy h3 { color:#17231e; }
        .vr-completion .ac-card__copy p { color:#60746a; }
        .vr-lightbox { display:none; position:fixed; inset:0; z-index:1000; align-items:center; justify-content:center; padding:32px; background:rgba(15,23,42,.84); }
        .vr-lightbox.is-open { display:flex; }
        .vr-lightbox img { max-width:min(100%, 1100px); max-height:calc(100vh - 64px); border-radius:12px; box-shadow:0 24px 60px rgba(0,0,0,.35); }
        .vr-lightbox__close { position:absolute; top:22px; right:26px; display:grid; place-items:center; width:40px; height:40px; border:1px solid rgba(255,255,255,.35); border-radius:10px; background:rgba(15,23,42,.35); color:#fff; cursor:pointer; }
        @media(max-width:1050px) {
            .vr-facts { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .vr-fact:nth-child(odd) { border-left:0; }
            .vr-fact:nth-child(n+3) { border-top:1px solid #e2ece6; }
            .vr-fact:nth-child(even) { border-left:1px solid #e2ece6; }
        }
        @media(max-width:680px) {
            .vr-header { padding:20px; }
            .vr-actions { width:100%; justify-content:flex-start; }
            .vr-banner { margin-right:20px; margin-left:20px; }
            .vr-content { padding-right:20px; padding-left:20px; }
            .vr-facts { grid-template-columns:1fr; }
            .vr-fact + .vr-fact, .vr-fact:nth-child(even) { border-left:0; border-top:1px solid #e2ece6; }
            .vr-fact:nth-child(n+3) { border-top:1px solid #e2ece6; }
            .vr-file-row { align-items:flex-start; flex-wrap:wrap; }
            .vr-file-actions { width:100%; padding-left:64px; }
            .vr-divider { margin:0 20px; }
            .vr-completion { padding:18px 20px 20px; }
            .vr-completion .ac-card { grid-template-columns:auto minmax(0,1fr); }
            .vr-completion .ac-card__action { grid-column:2; justify-content:flex-start; }
        }
    </style>

    <a class="vr-back" href="{{ route('student_org.announcements') }}">
        <x-ui-icon name="arrow-left" :size="17" />
        Back to announcements
    </a>

    @if(session('status'))
        <div class="card" role="status" style="margin-bottom:18px; padding:14px 18px; border-left:4px solid #16a34a; background:#effaf3; color:#1f563f">
            {{ session('status') }}
        </div>
    @endif
    @if($errors->any())
        <div class="card" role="alert" style="margin-bottom:18px; padding:14px 18px; border-left:4px solid #dc2626; background:#fff5f5; color:#8f1d1d">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <article class="vr-details">
        <header class="vr-header">
            <div class="vr-heading">
                <div class="vr-eyebrow"><x-ui-icon name="users" :size="18" /> {{ $isRecruitment ? 'Volunteer recruitment' : 'Announcement' }}</div>
                <div class="vr-title-row">
                    <h1 class="vr-title">{{ $announcement->title }}</h1>
                    <span class="vr-status {{ $announcement->isCompleted() ? 'vr-status--complete' : ($announcement->status === 'published' ? 'vr-status--published' : 'vr-status--draft') }}">
                        {{ $announcement->isCompleted() ? 'Completed' : ucfirst($announcement->status) }}
                    </span>
                </div>
            </div>

            <div class="vr-actions">
                <a href="{{ route('student_org.announcements') }}" class="vr-button"><x-ui-icon name="x" :size="16" /> Close</a>
                <a href="{{ route('student_org.announcements.edit', $announcement) }}" class="vr-button vr-button--edit"><x-ui-icon name="pencil" :size="16" /> Edit</a>
                @if($announcement->category === 'Volunteer recruitment' && $announcement->isCompleted())
                    <a href="{{ route('student_org.certificates.index', $announcement) }}" class="vr-button vr-button--primary"><x-ui-icon name="file" :size="16" /> Certificates</a>
                @elseif($announcement->status === 'draft')
                    @if($deadlineExpired)
                        <a href="{{ route('student_org.announcements.edit', $announcement) }}" class="vr-button vr-button--warning"><x-ui-icon name="calendar" :size="16" /> Update deadline</a>
                    @else
                        <form action="{{ route('student_org.announcements.status', $announcement) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="published">
                            <button type="submit" class="vr-button vr-button--primary"><x-ui-icon name="send" :size="16" /> Publish</button>
                        </form>
                    @endif
                @else
                    <form action="{{ route('student_org.announcements.status', $announcement) }}" method="POST" data-confirm
                          data-confirm-title="Unpublish announcement?"
                          data-confirm-body="{{ $announcement->title }} will be hidden from participants and volunteer applications."
                          data-confirm-name="{{ $announcement->title }}"
                          data-confirm-ok="Unpublish"
                          data-confirm-cancel="Keep published">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="draft">
                        <button type="submit" class="vr-button vr-button--warning"><x-ui-icon name="archive" :size="16" /> Unpublish</button>
                    </form>
                @endif
            </div>
        </header>

        @if($announcement->status === 'draft')
            <div class="vr-banner {{ $deadlineExpired ? 'vr-banner--warning' : '' }}">
                <x-ui-icon name="{{ $deadlineExpired ? 'calendar' : 'info' }}" :size="19" />
                <div class="vr-banner__copy">
                    <strong>{{ $deadlineExpired ? 'Update the application deadline before publishing this draft.' : ($isRecruitment ? 'Publish this draft to make the recruitment visible to volunteers.' : 'Publish this draft to make the announcement visible.') }}</strong>
                    @if($deadlineExpired)
                        <span>The current deadline has passed. Open Edit to choose a new deadline.</span>
                    @endif
                </div>
            </div>
        @elseif($visibilityIssue || $applicationIssue)
            <div class="vr-banner">
                <x-ui-icon name="info" :size="19" />
                <div class="vr-banner__copy"><strong>{{ $visibilityIssue ?: $applicationIssue }}</strong><span>The recruitment details remain available to you here.</span></div>
            </div>
        @endif

        <div class="vr-content">
            <section class="vr-facts" aria-label="Recruitment information">
                <div class="vr-fact">
                    <div class="vr-fact__label"><x-ui-icon name="link" :size="16" /> Linked activity</div>
                    <span class="vr-fact__value">{{ $announcement->project?->title ?? 'Not linked' }}</span>
                </div>
                <div class="vr-fact">
                    <div class="vr-fact__label"><x-ui-icon name="users" :size="16" /> Volunteers needed</div>
                    @if($announcement->slots_needed !== null)
                        <span class="vr-fact__value">{{ $announcement->slots_needed }} {{ $announcement->slots_needed === 1 ? 'slot' : 'slots' }}</span>
                        <span class="vr-fact__sub">Approved participants: {{ $announcement->approvedCount() }}</span>
                    @else
                        <span class="vr-fact__value">Not applicable</span>
                    @endif
                </div>
                <div class="vr-fact">
                    <div class="vr-fact__label"><x-ui-icon name="calendar" :size="16" /> Application deadline</div>
                    @if($announcement->application_deadline)
                        <span class="vr-fact__value">{{ $announcement->application_deadline->timezone('Asia/Manila')->format('M j, Y · g:i A') }}</span>
                        @if($deadlineExpired)<span class="vr-deadline"><x-ui-icon name="clock" :size="13" /> Expired deadline</span>@endif
                    @else
                        <span class="vr-fact__value">No deadline</span>
                    @endif
                </div>
                <div class="vr-fact">
                    <div class="vr-fact__label"><x-ui-icon name="clock" :size="16" /> {{ $activityDateLabel }}</div>
                    <span class="vr-fact__value">{{ $activityDate?->diffForHumans() ?? 'Not recorded' }}</span>
                    <span class="vr-fact__sub">{{ $activityDate?->timezone('Asia/Manila')->format('M j, Y · g:i A') ?? 'Not recorded' }}</span>
                </div>
            </section>

            <div class="vr-owner"><x-ui-icon name="user" :size="17" /> Created by {{ $announcement->creator?->name ?? auth()->user()->name }}</div>
            @if($announcement->description)
                <p class="vr-description">{{ $announcement->description }}</p>
            @endif

            <section class="vr-attachments" aria-labelledby="vr-attachments-title">
                <div class="vr-section-heading">
                    <h2 id="vr-attachments-title">Attachments</h2>
                    <span>{{ $announcement->attachments->count() }} {{ $announcement->attachments->count() === 1 ? 'file' : 'files' }}</span>
                </div>

                @if($announcement->attachments->isEmpty())
                    <div class="vr-empty">No files are attached to this recruitment.</div>
                @else
                    <div class="vr-file-list">
                        @foreach($announcement->attachments as $attachment)
                            @php
                                $isImage = str_starts_with((string) $attachment->mime_type, 'image/') && filled($attachment->file_path);
                                $fileUrl = filled($attachment->file_path) ? asset('storage/'.$attachment->file_path) : null;
                                $extension = strtoupper(pathinfo($attachment->original_name, PATHINFO_EXTENSION)) ?: 'FILE';
                            @endphp
                            <div class="vr-file-row">
                                <div class="vr-file-thumb">
                                    @if($isImage)
                                        <img src="{{ $fileUrl }}" alt="{{ $attachment->original_name }}" loading="lazy">
                                    @else
                                        <x-ui-icon name="file" :size="22" />
                                    @endif
                                </div>
                                <div class="vr-file-info">
                                    <div class="vr-file-name" title="{{ $attachment->original_name }}">{{ $attachment->original_name }}</div>
                                    <div class="vr-file-meta">{{ $extension }} · {{ number_format((float) $attachment->size / 1024 / 1024, 2) }} MB</div>
                                </div>
                                <div class="vr-file-actions">
                                    @if($fileUrl)
                                        @if($isImage)
                                            <button type="button" class="vr-file-action" data-vr-preview="{{ $fileUrl }}" data-vr-preview-alt="{{ $attachment->original_name }}"><x-ui-icon name="eye" :size="16" /> Preview</button>
                                        @else
                                            <a class="vr-file-action" href="{{ $fileUrl }}" data-file-preview data-preview-name="{{ $attachment->original_name }}"><x-ui-icon name="eye" :size="16" /> Preview</a>
                                        @endif
                                    @endif
                                    <form method="POST" action="{{ route('student_org.announcements.attachments.destroy', [$announcement, $attachment]) }}" data-confirm
                                          data-confirm-title="Remove attachment?"
                                          data-confirm-body="{{ $attachment->original_name }} will be removed from this recruitment."
                                          data-confirm-name="{{ $attachment->original_name }}"
                                          data-confirm-ok="Remove file"
                                          data-confirm-cancel="Keep file">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="vr-file-action vr-file-action--danger"><x-ui-icon name="trash" :size="16" /> Remove</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="vr-divider"></div>
        <section class="vr-completion" aria-label="Activity completion">
            @include('partials.activity_completion_action', ['isOwner' => true])
        </section>
    </article>

    <div class="vr-lightbox" id="vr-lightbox" role="dialog" aria-modal="true" aria-label="Image preview">
        <button type="button" class="vr-lightbox__close" id="vr-lightbox-close" aria-label="Close image preview"><x-ui-icon name="x" :size="18" /></button>
        <img id="vr-lightbox-image" src="" alt="">
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const lightbox = document.getElementById('vr-lightbox');
            const lightboxImage = document.getElementById('vr-lightbox-image');
            const closeButton = document.getElementById('vr-lightbox-close');
            if (!lightbox || !lightboxImage || !closeButton) return;

            const close = () => {
                lightbox.classList.remove('is-open');
                lightboxImage.src = '';
                lightboxImage.alt = '';
            };

            document.querySelectorAll('[data-vr-preview]').forEach((button) => {
                button.addEventListener('click', () => {
                    lightboxImage.src = button.dataset.vrPreview;
                    lightboxImage.alt = button.dataset.vrPreviewAlt || 'Attachment preview';
                    lightbox.classList.add('is-open');
                });
            });
            closeButton.addEventListener('click', close);
            lightbox.addEventListener('click', (event) => { if (event.target === lightbox) close(); });
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
        });
    </script>
@endsection
