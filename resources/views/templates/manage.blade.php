@extends('layouts.admin')

@section('title', 'Manage Templates')
@section('subtitle', 'Manage office forms, archives, and version history')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/template-lifecycle.css')">
    <link rel="stylesheet" href="@versionedAsset('css/template-upload-preview.css')">
    <script src="@versionedAsset('js/template-actions-menu.js')" defer></script>
    @vite('resources/js/template-upload-preview.js')
    <style>
        .tpl-manage { display:grid; grid-template-columns:minmax(0,1fr); gap:18px; }
        .tpl-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
        .tpl-summary-card { display:flex; align-items:center; gap:13px; min-height:82px; padding:15px 17px; border:1px solid #e5eaf0; border-radius:13px; background:#fff; }
        .tpl-summary-icon { display:flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border-radius:11px; background:#edf7f2; color:#08734e; }
        .tpl-summary-card:nth-child(2) .tpl-summary-icon { background:#fff6e8; color:#d97706; }
        .tpl-summary-card:nth-child(3) .tpl-summary-icon { background:#eff5ff; color:#2563eb; }
        .tpl-summary-value { color:#102e2a; font-size:1.3rem; font-weight:800; line-height:1.1; }
        .tpl-summary-label { margin-top:4px; color:#52665d; font-size:0.8rem; }
        .tpl-upload-card { padding:20px; border:1px solid #e1e8e5; border-radius:15px; background:#fff; }
        .tpl-section-heading { display:flex; align-items:flex-start; gap:12px; margin-bottom:14px; }
        .tpl-section-heading-icon { display:flex; align-items:center; justify-content:center; width:36px; height:36px; flex:0 0 36px; border-radius:11px; background:#eaf7f0; color:#08734e; }
        .tpl-section-heading h3 { margin:0; color:#102e2a; font-size:1rem; }
        .tpl-section-heading p { margin:4px 0 0; color:#52665d; font-size:0.84rem; }
        .tpl-dropzone { position:relative; min-height:132px; border:1px dashed #93cdb2; border-radius:12px; background:#f8fcf9; display:flex; align-items:center; justify-content:center; padding:20px; text-align:center; transition:border-color 160ms ease,background 160ms ease; cursor:pointer; }
        .tpl-dropzone.active, .tpl-dropzone:hover { border-color:#0b7a58; background:#effaf4; }
        .tpl-dropzone:focus-visible { outline:3px solid rgba(11,118,86,0.2); outline-offset:2px; }
        .tpl-dropzone-inner { display:flex; flex-direction:column; align-items:center; gap:8px; max-width:480px; }
        .tpl-dropzone-icon { color:#0b8961; }
        .tpl-dropzone strong { display:block; margin-bottom:3px; color:#0f172a; font-size:0.98rem; }
        .tpl-dropzone-text { margin:0; color:#52665d; font-size:0.88rem; line-height:1.5; }
        .tpl-file-types { display:flex; flex-wrap:wrap; justify-content:center; gap:6px; margin-top:3px; }
        .tpl-file-type { padding:3px 8px; border-radius:999px; background:#eef2f4; color:#475569; font-size:0.7rem; font-weight:800; }
        .tpl-selected-file { display:none; align-items:center; gap:14px; margin-top:10px; padding:12px 14px; border:1px solid #e5e7eb; border-radius:11px; background:#f8fafc; }
        .tpl-selected-icon { display:flex; align-items:center; justify-content:center; width:42px; height:42px; flex:0 0 42px; border-radius:11px; background:#eff5ff; color:#2563eb; }
        .tpl-selected-info { flex:1; min-width:0; }
        .tpl-selected-info strong { display:block; overflow:hidden; color:#0f172a; font-size:0.92rem; text-overflow:ellipsis; white-space:nowrap; }
        .tpl-selected-info span { display:block; margin-top:2px; color:#52665d; font-size:0.82rem; }
        .tpl-selected-remove { padding:8px 12px; border:1px solid #cbd5e1; border-radius:9px; background:#fff; color:#0f172a; font-size:0.84rem; font-weight:600; cursor:pointer; }
        .tpl-selected-remove:hover { background:#f8fafc; }
        .tpl-upload-btn { width:100%; margin-top:9px; padding:12px 20px; border:1px solid #0b7656; border-radius:9px; background:#0b7656; color:#fff; font-weight:700; cursor:pointer; opacity:0.52; pointer-events:none; transition:opacity 150ms ease,background 150ms ease; }
        .tpl-upload-btn.enabled { opacity:1; pointer-events:auto; }
        .tpl-upload-btn.enabled:hover { background:#086247; }
        .tpl-existing { display:grid; gap:12px; }
        .tpl-existing-head { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .tpl-existing-head h3 { margin:0; color:#102e2a; font-size:1rem; }
        .tpl-existing-count { padding:5px 10px; border-radius:999px; background:#edf7f2; color:#08734e; font-size:0.77rem; font-weight:800; }
        .tpl-toolbar { display:flex; align-items:center; gap:9px; }
        .tpl-search-wrap { display:flex; align-items:center; gap:9px; flex:1; min-width:0; height:42px; padding:0 12px; border:1px solid #d9e1e6; border-radius:9px; background:#fff; color:#5b7067; }
        .tpl-search-wrap:focus-within { border-color:#62b391; box-shadow:0 0 0 3px rgba(11,118,86,0.09); }
        .tpl-search { width:100%; min-width:0; border:0; outline:0; background:transparent; color:#0f172a; font:inherit; font-size:0.87rem; }
        .tpl-filter-select { height:42px; padding:0 30px 0 12px; border:1px solid #d9e1e6; border-radius:9px; background:#fff; color:#334155; font:inherit; font-size:0.84rem; cursor:pointer; }
        .tpl-row { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:14px 16px; border:1px solid #e1e7eb; border-radius:11px; background:#fff; flex-wrap:wrap; }
        .tpl-row[hidden], .tpl-empty[hidden] { display:none; }
        .tpl-row-main { display:flex; align-items:center; gap:12px; flex:1; min-width:240px; }
        .tpl-row-icon { display:flex; align-items:center; justify-content:center; width:40px; height:40px; flex:0 0 40px; border-radius:10px; background:#eff5ff; color:#2563eb; transform-origin:center; transition:transform .18s ease,box-shadow .18s ease,background-color .18s ease; }
        .tpl-row:hover .tpl-row-icon { transform:translateY(-2px) rotate(-6deg) scale(1.04); box-shadow:0 8px 16px rgba(30,58,138,.16); }
        .tpl-row-icon.is-word { background:#edf7f2; color:#08734e; }
        .tpl-row-icon.is-excel { background:#eaf7ef; color:#157c45; }
        .tpl-row-title { color:#172f2a; font-size:0.9rem; font-weight:700; line-height:1.4; overflow-wrap:anywhere; }
        .tpl-row-meta { margin-top:3px; color:#52665d; font-size:0.78rem; line-height:1.4; }
        .tpl-row-tags { display:flex; gap:6px; margin-top:6px; }
        .tpl-file-badge, .tpl-source-badge { display:inline-flex; align-items:center; padding:3px 8px; border-radius:999px; font-size:0.7rem; font-weight:800; letter-spacing:0.02em; }
        .tpl-file-badge { background:#f1f5f9; color:#475569; }
        .tpl-source-celp { background:#eaf3ff; color:#2456a6; }
        .tpl-source-csa { background:#e7f8ef; color:#08734e; }
        .tpl-source-unknown { background:#f1f5f9; color:#52665d; }
        .tpl-actions { display:grid; grid-template-columns:124px 124px 36px; flex:0 0 auto; align-items:center; gap:8px; }
        .tpl-download-btn, .tpl-replace-btn, .tpl-remove-btn { display:inline-flex; align-items:center; justify-content:center; padding:8px 11px; border-radius:8px; font:inherit; font-size:0.8rem; font-weight:700; text-decoration:none; cursor:pointer; }
        .tpl-preview-btn, .tpl-download-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-width:124px; min-height:36px; padding:0 14px; border-radius:8px; font:inherit; font-size:14px; font-weight:500; line-height:1; white-space:nowrap; }
        .tpl-preview-btn { border:1px solid #087c5b; background:#fff; color:#087c5b; }
        .tpl-preview-btn:hover { background:#ecfdf5; }
        .tpl-download-btn { border:1px solid #087c5b; background:#087c5b; color:#fff; }
        .tpl-download-btn:hover { background:#066348; border-color:#066348; color:#fff; }
        .tpl-replace-btn { border:1px solid #dce4e8; background:#fff; color:#334155; }
        .tpl-replace-btn:hover { border-color:#cbd5e1; background:#f8fafc; }
        .tpl-remove-btn { border:1px solid #fecaca; background:#fff; color:#b91c1c; }
        .tpl-remove-btn:hover { background:#fef2f2; }
        .tpl-empty { padding:34px 20px; border:1px dashed #d5e4dc; border-radius:12px; background:#f9fcfa; color:#52665d; text-align:center; }
        @media(max-width:700px) {
            .tpl-summary { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
            .tpl-summary-card { align-items:flex-start; flex-direction:column; gap:9px; padding:13px; }
            .tpl-summary-icon { width:34px; height:34px; flex-basis:34px; }
            .tpl-toolbar { align-items:stretch; flex-direction:column; }
            .tpl-filter-select { width:100%; }
        }
        @media(max-width:480px) {
            .tpl-summary { grid-template-columns:1fr; }
            .tpl-summary-card { align-items:center; flex-direction:row; }
            .tpl-upload-card { padding:15px; }
            .tpl-row { align-items:flex-start; }
            .tpl-row-main { min-width:0; }
            .tpl-actions { width:100%; grid-template-columns:minmax(0,1fr) minmax(0,1fr) 36px; }
            .tpl-preview-btn, .tpl-download-btn, .tpl-replace-btn, .tpl-remove-btn { width:auto; min-width:0; flex:none; }
        }
        @media(prefers-reduced-motion:reduce) {
            .tpl-row-icon { transition:none; }
            .tpl-row:hover .tpl-row-icon { transform:none; box-shadow:none; }
        }
    </style>

    @if(session('status'))
        <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:16px 20px; margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif

    <div class="tpl-manage">
        <section class="tpl-summary" aria-label="Template summary">
            <div class="tpl-summary-card">
                <span class="tpl-summary-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><rect x="5" y="5" width="13" height="15" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3h9a2 2 0 0 1 2 2v13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                <div><div class="tpl-summary-value">{{ $templateCount }}</div><div class="tpl-summary-label">{{ $archived ? 'Archived templates' : 'Active templates' }}</div></div>
            </div>
            <div class="tpl-summary-card">
                <span class="tpl-summary-icon" aria-hidden="true"><x-document-type-icon file-name="summary.pdf" :size="40" /></span>
                <div><div class="tpl-summary-value">{{ $pdfCount }}</div><div class="tpl-summary-label">PDF files</div></div>
            </div>
            <div class="tpl-summary-card">
                <span class="tpl-summary-icon" aria-hidden="true"><x-document-type-icon file-name="summary.docx" :size="40" /></span>
                <div><div class="tpl-summary-value">{{ $wordCount }}</div><div class="tpl-summary-label">Word documents</div></div>
            </div>
            <div class="tpl-summary-card">
                <span class="tpl-summary-icon" aria-hidden="true"><x-document-type-icon file-name="summary.xlsx" :size="40" /></span>
                <div><div class="tpl-summary-value">{{ $excelCount }}</div><div class="tpl-summary-label">Excel spreadsheets</div></div>
            </div>
        </section>

        @if($errors->any())
            <div class="tpl-lifecycle-alert" role="alert"><strong>Please check your request.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <nav class="tpl-tabs" aria-label="Template status">
            <a href="{{ route('templates.manage') }}" @unless($archived) aria-current="page" @endunless>Active <span>{{ $activeCount }}</span></a>
            <a href="{{ route('templates.manage', ['archived' => 1]) }}" @if($archived) aria-current="page" @endif>Archived <span>{{ $archivedCount }}</span></a>
        </nav>
        <p class="tpl-lifecycle-note">{{ $archived ? 'Archived forms are retained for office records. Restore a form to make it available to organizations and participants again.' : 'CELP Head, Secretary, and CELP Coordinator share management of CELP forms. Replacing a form preserves its previous version in History.' }}</p>

        @unless($archived)
        <section class="tpl-upload-card" aria-labelledby="tpl-upload-title">
            <div class="tpl-section-heading">
                <span class="tpl-section-heading-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7 9m5-5 5 5M5 15v4a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <div><h3 id="tpl-upload-title">Upload a template</h3><p>PDF, DOC, DOCX, XLS, or XLSX · Maximum 10 MB</p></div>
            </div>
            <form method="post" action="{{ route('templates.store') }}" enctype="multipart/form-data">
                @csrf
                <input id="tpl-file-input" type="file" name="template" accept=".pdf,.doc,.docx,.xls,.xlsx" style="display:none">
                <div id="tpl-dropzone" class="tpl-dropzone" tabindex="0" role="button" aria-label="Choose or drop a template file">
                    <div class="tpl-dropzone-inner">
                        <x-ui-icon name="cloud-upload" :size="24" class="tpl-dropzone-icon" />
                        <div><strong>Drag and drop your file here</strong><p class="tpl-dropzone-text">or click to browse your computer</p></div>
                        <div class="tpl-file-types"><span class="tpl-file-type">PDF</span><span class="tpl-file-type">DOC</span><span class="tpl-file-type">DOCX</span><span class="tpl-file-type">XLS</span><span class="tpl-file-type">XLSX</span></div>
                    </div>
                </div>
                <div id="tpl-selected-file" class="tpl-selected-file">
                    <div class="tpl-selected-icon" id="tpl-selected-icon" aria-hidden="true"></div>
                    <div class="tpl-selected-info"><strong id="tpl-selected-name"></strong><div class="tpl-selected-meta"><span id="tpl-selected-type" class="tpl-file-type"></span><span id="tpl-selected-size"></span></div></div>
                    <button type="button" class="tpl-upload-preview-btn" id="tpl-upload-preview" data-template-upload-preview disabled><x-ui-icon name="eye" :size="17" /> <span>Preview</span></button>
                    <button type="button" class="tpl-selected-remove" id="tpl-selected-remove">Clear selection</button>
                </div>
                @error('template')<div role="alert" style="color:#b91c1c; font-size:0.88rem; margin-top:10px">{{ $message }}</div>@enderror
                <button type="submit" id="tpl-upload-btn" class="tpl-upload-btn">Upload template</button>
            </form>
        </section>
        @endunless

        <section class="tpl-existing" aria-labelledby="tpl-existing-title">
            <div class="tpl-existing-head">
                <h3 id="tpl-existing-title">{{ $archived ? 'Archived templates' : 'Existing templates' }}</h3>
                <span class="tpl-existing-count">{{ $templateCount }} {{ \Illuminate\Support\Str::plural('template', $templateCount) }}</span>
            </div>
            <form class="tpl-toolbar" method="GET" action="{{ route('templates.manage') }}">
                @if($archived)<input type="hidden" name="archived" value="1">@endif
                <label class="tpl-search-wrap" for="tpl-search">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <input class="tpl-search" id="tpl-search" name="q" type="search" value="{{ $term }}" placeholder="Search templates..." autocomplete="off">
                </label>
                <select class="tpl-filter-select" id="tpl-source-filter" name="source" aria-label="Filter templates by source">
                    <option value="all" @selected($source === 'all')>All offices</option>
                    <option value="celp" @selected($source === 'celp')>CELP</option>
                    <option value="csa" @selected($source === 'csa')>CSA</option>
                </select>
                <input type="hidden" id="tpl-sort-value" name="sort" value="{{ $sort }}">
                <label class="tpl-sort-wrap" style="display:flex;align-items:center;gap:6px"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 20V4m-3 3 3-3 3 3M17 4v16m-3-3 3 3 3-3"/></svg><select class="tpl-filter-select" id="tpl-sort" aria-label="Sort templates"><option value="newest">Newest first</option><option value="oldest">Oldest first</option><option value="name_asc">File name (A-Z)</option><option value="name_desc">File name (Z-A)</option></select></label>
            </form>

            @if($templates->isEmpty())
                <div class="tpl-empty"><div style="font-size:1.8rem; margin-bottom:9px">📁</div>{{ $archived ? 'No archived templates are available to your office.' : 'No active templates. Upload a form or restore one from Archived.' }}</div>
            @else
                <div style="display:grid; gap:10px">
                    @foreach($templates as $t)
                        @php
                            $ext = strtoupper(pathinfo($t->original_name, PATHINFO_EXTENSION));
                            $sourceClass = $t->source ? 'tpl-source-' . $t->source : 'tpl-source-unknown';
                            $sourceValue = $t->source ?: 'unknown';
                            $searchValue = \Illuminate\Support\Str::lower($t->original_name . ' ' . ($t->uploader->name ?? ''));
                        @endphp
                        <div class="tpl-row" data-template-row data-source="{{ $sourceValue }}" data-search="{{ $searchValue }}" data-name="{{ $t->original_name }}" data-date="{{ $t->created_at->format('Y-m-d H:i:s') }}" data-id="{{ $t->id }}">
                            <div class="tpl-row-main">
                                <div @class(['tpl-row-icon', 'is-word' => in_array($ext, ['DOC', 'DOCX'], true), 'is-excel' => in_array($ext, ['XLS', 'XLSX'], true)]) aria-hidden="true">
                                    <x-document-type-icon :file-name="$t->original_name" :size="40" />
                                </div>
                                <div style="min-width:0">
                                    <div class="tpl-row-title">{{ $t->original_name }}</div>
                                    <div class="tpl-row-meta">Uploaded by {{ $t->uploader->name ?? '—' }} · {{ $t->created_at->diffForHumans() }}</div>
                                    <div class="tpl-row-meta">Version {{ $t->current_version ?? 1 }}@if($t->last_replaced_at) · Last updated by {{ $t->last_replaced_by_name }} · {{ $t->last_replaced_at->diffForHumans() }}@endif</div>
                                    @if($archived)
                                        <div class="tpl-row-meta">Archived by {{ $t->archived_by_name }} · {{ $t->archived_at->format('M j, Y g:i A') }}</div>
                                        <div class="tpl-row-meta"><strong>Reason:</strong> {{ $t->archive_reason }}</div>
                                    @endif
                                    <div class="tpl-row-tags">
                                        <span class="tpl-source-badge {{ $sourceClass }}">{{ $t->sourceLabel() }}</span>
                                        <span class="tpl-file-badge">{{ $ext }}</span>
                                        @if($archived)<span class="tpl-archive-badge">Archived</span>@endif
                                    </div>
                                </div>
                            </div>
                            <div class="tpl-actions">
                                <a href="{{ route('templates.preview', $t->id) }}" class="tpl-preview-btn" data-template-preview
                                   data-preview-name="{{ $t->original_name }}" data-preview-url="{{ route('templates.preview.content', $t) }}"
                                   data-download-url="{{ route('templates.download', $t) }}">
                                    <x-ui-icon name="eye" :size="18" />
                                    <span>Preview</span>
                                </a>
                                <a href="{{ route('templates.download', $t->id) }}" class="tpl-download-btn">
                                    <x-ui-icon name="download" :size="18" />
                                    <span>Download</span>
                                </a>
                                @if($t->canBeManagedBy(auth()->user()))
                                    <div class="tpl-more-actions" data-template-menu>
                                        <button type="button" class="tpl-more-toggle" data-template-menu-toggle aria-label="More actions" aria-haspopup="menu" aria-expanded="false" aria-controls="tpl-more-menu-{{ $t->id }}">
                                            <x-ui-icon name="more-horizontal" :size="18" />
                                        </button>
                                        <div class="tpl-more-menu" id="tpl-more-menu-{{ $t->id }}" role="menu" hidden>
                                            <a class="tpl-menu-item" role="menuitem" tabindex="-1" data-template-menu-item href="{{ route('templates.history', $t) }}">
                                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M3 4v7h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                                <span>History</span>
                                            </a>
                                            @if($archived)
                                                <form method="POST" action="{{ route('templates.restore', $t) }}" role="none" data-confirm data-confirm-title="Restore template?" data-confirm-body="{name} will be available to organizations and participants again." data-confirm-name="{{ $t->original_name }}" data-confirm-ok="Restore template" data-confirm-cancel="Keep archived">
                                                    @csrf
                                                    <button type="submit" class="tpl-menu-item" role="menuitem" tabindex="-1" data-template-menu-item>
                                                        <x-ui-icon name="restore" :size="18" />
                                                        <span>Restore</span>
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('templates.replace', $t->id) }}" enctype="multipart/form-data" role="none" id="tpl-replace-{{ $t->id }}" data-confirm data-confirm-title="Replace this template?" data-confirm-body="The selected file will become the current version of {name}. The previous version will remain in History." data-confirm-name="{{ $t->original_name }}" data-confirm-ok="Replace template">
                                                    @csrf
                                                    <input type="hidden" name="current_version" value="{{ $t->current_version ?? 1 }}">
                                                    <input type="file" name="template" accept=".pdf,.doc,.docx,.xls,.xlsx" style="display:none" onchange="if (this.files.length) this.form.requestSubmit()">
                                                    <button type="button" class="tpl-menu-item" role="menuitem" tabindex="-1" data-template-menu-item title="The previous version will be preserved in History" onclick="document.querySelector('#tpl-replace-{{ $t->id }} input[type=file]').click()">
                                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h7m0 0-3-3m3 3-3 3M20 17h-7m0 0 3 3m-3-3 3-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                        <span>Replace file</span>
                                                    </button>
                                                </form>
                                                <div class="tpl-menu-divider" role="separator"></div>
                                                <button type="button" class="tpl-menu-item tpl-menu-item--archive" role="menuitem" tabindex="-1" data-template-menu-item data-open-archive data-archive-url="{{ route('templates.archive', $t) }}" data-template-name="{{ $t->original_name }}" data-template-id="{{ $t->id }}">
                                                    <x-ui-icon name="archive" :size="18" />
                                                    <span>Archive</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="tpl-more-actions tpl-more-actions--placeholder" aria-hidden="true"></span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="tpl-empty" id="tpl-no-results" hidden>No templates match your search or filter. Try changing your search.</div>
            @endif
            <div style="margin-top:16px">{{ $templates->links('partials.pagination') }}</div>
        </section>
    </div>

    <dialog class="tpl-archive-dialog" id="tpl-archive-dialog" aria-labelledby="tpl-archive-title" aria-describedby="tpl-archive-description">
        <form method="POST" id="tpl-archive-form" data-confirm-handled>
            @csrf
            <input type="hidden" name="archive_template" id="tpl-archive-template">
            <h2 id="tpl-archive-title">Archive template?</h2>
            <p id="tpl-archive-description"><strong id="tpl-archive-name"></strong> will be hidden from current forms. Its file and history will be kept, and authorized staff can restore it.</p>
            <label for="tpl-archive-reason">Reason for archiving <span>(required)</span></label>
            <textarea id="tpl-archive-reason" name="archive_reason" rows="3" required maxlength="500" placeholder="For example, this form has been superseded by an updated office form.">{{ old('archive_reason') }}</textarea>
            <div class="tpl-dialog-actions"><button type="button" class="tpl-replace-btn" id="tpl-archive-cancel">Cancel</button><button type="submit" class="tpl-archive-btn">Archive template</button></div>
        </form>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fileInput = document.getElementById('tpl-file-input');
            const dropzone = document.getElementById('tpl-dropzone');
            const selectedFile = document.getElementById('tpl-selected-file');
            const selectedName = document.getElementById('tpl-selected-name');
            const selectedSize = document.getElementById('tpl-selected-size');
            const selectedType = document.getElementById('tpl-selected-type');
            const selectedIcon = document.getElementById('tpl-selected-icon');
            const previewButton = document.getElementById('tpl-upload-preview');
            const removeBtn = document.getElementById('tpl-selected-remove');
            const uploadBtn = document.getElementById('tpl-upload-btn');
            const searchInput = document.getElementById('tpl-search');
            const sourceFilter = document.getElementById('tpl-source-filter');
            const sortSelect = document.getElementById('tpl-sort');
            const templateRows = Array.from(document.querySelectorAll('[data-template-row]'));
            const noResults = document.getElementById('tpl-no-results');

            const filterRows = () => {
                const term = searchInput.value.trim().toLowerCase();
                const source = sourceFilter.value;
                let visibleCount = 0;

                templateRows.forEach((row) => {
                    const matchesSearch = row.dataset.search.includes(term);
                    const matchesSource = source === 'all' || row.dataset.source === source;
                    row.hidden = !matchesSearch || !matchesSource;
                    if (!row.hidden) visibleCount++;
                });

                if (noResults) noResults.hidden = visibleCount > 0;
            };

            const toolbarForm = sortSelect?.closest('form');
            const sortValue = document.getElementById('tpl-sort-value');
            if (sortValue) sortSelect.value = sortValue.value;
            searchInput?.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    toolbarForm?.requestSubmit();
                }
            });
            sourceFilter?.addEventListener('change', () => toolbarForm?.requestSubmit());
            sortSelect?.addEventListener('change', () => {
                if (sortValue) sortValue.value = sortSelect.value;
                toolbarForm?.requestSubmit();
            });

            const archiveDialog = document.getElementById('tpl-archive-dialog');
            const archiveForm = document.getElementById('tpl-archive-form');
            const openArchive = (button) => {
                archiveForm.action = button.dataset.archiveUrl;
                document.getElementById('tpl-archive-name').textContent = button.dataset.templateName;
                document.getElementById('tpl-archive-template').value = button.dataset.templateId;
                archiveDialog.showModal();
                document.getElementById('tpl-archive-reason').focus();
            };
            document.querySelectorAll('[data-open-archive]').forEach((button) => button.addEventListener('click', () => openArchive(button)));
            document.getElementById('tpl-archive-cancel').addEventListener('click', () => archiveDialog.close());
            @if($errors->has('archive_reason') && old('archive_template'))
                const previousArchive = Array.from(document.querySelectorAll('[data-open-archive]')).find((button) => button.dataset.templateId === @json((string) old('archive_template')));
                if (previousArchive) openArchive(previousArchive);
            @endif

            if (!fileInput) return;

            const documentIconAssets = {
                pdf: @json(asset('images/document-icons/pdf.png')),
                word: @json(asset('images/document-icons/word.png')),
                excel: @json(asset('images/document-icons/excel.svg')),
            };

            const iconFor = (name) => {
                const extension = name.split('.').pop().toLowerCase();
                if (extension === 'pdf') return 'pdf';
                return ['xls', 'xlsx'].includes(extension) ? 'excel' : 'word';
            };
            const documentIconLabels = {pdf: 'PDF document', word: 'Word document', excel: 'Excel spreadsheet'};
            const formatBytes = (bytes) => bytes < 1024 * 1024
                ? `${Math.max(1, Math.round(bytes / 1024))} KB`
                : `${(bytes / 1024 / 1024).toFixed(2)} MB`;
            const displayFileName = (name) => {
                try { return decodeURIComponent(name); } catch (_) { return name; }
            };

            const showFile = (file) => {
                const iconType = iconFor(file.name);
                const extension = file.name.split('.').pop()?.toUpperCase() || 'FILE';
                selectedIcon.innerHTML = '';
                const iconImage = document.createElement('img');
                iconImage.src = documentIconAssets[iconType];
                iconImage.alt = documentIconLabels[iconType];
                iconImage.width = 42;
                iconImage.height = 42;
                iconImage.style.cssText = 'display:block;width:42px;height:42px;object-fit:contain;';
                selectedIcon.appendChild(iconImage);
                selectedName.textContent = displayFileName(file.name);
                selectedType.textContent = extension;
                selectedSize.textContent = `${extension} · ${formatBytes(file.size)}`;
                selectedFile.style.display = 'flex';
                dropzone.style.display = 'none';
                uploadBtn.classList.add('enabled');
                previewButton.disabled = false;
            };

            const clearFile = () => {
                window.ProjectLinkTemplatePreview?.clearUpload();
                const dt = new DataTransfer();
                fileInput.files = dt.files;
                selectedFile.style.display = 'none';
                dropzone.style.display = 'flex';
                uploadBtn.classList.remove('enabled');
                previewButton.disabled = true;
            };

            dropzone.addEventListener('click', () => fileInput.click());
            dropzone.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    fileInput.click();
                }
            });
            dropzone.addEventListener('dragenter', (event) => { event.preventDefault(); dropzone.classList.add('active'); });
            dropzone.addEventListener('dragover', (event) => { event.preventDefault(); dropzone.classList.add('active'); });
            dropzone.addEventListener('dragleave', () => dropzone.classList.remove('active'));
            dropzone.addEventListener('drop', (event) => {
                event.preventDefault();
                dropzone.classList.remove('active');
                if (event.dataTransfer.files.length) {
                    const dt = new DataTransfer();
                    dt.items.add(event.dataTransfer.files[0]);
                    fileInput.files = dt.files;
                    showFile(fileInput.files[0]);
                }
            });

            fileInput.addEventListener('change', () => {
                if (fileInput.files.length) showFile(fileInput.files[0]);
            });

            removeBtn.addEventListener('click', clearFile);

            fileInput.closest('form').addEventListener('submit', () => {
                if (!window.ProjectLinkConfirm?.isConfirmed(fileInput.form)) return;
                if (uploadBtn.classList.contains('enabled')) {
                    uploadBtn.textContent = 'Uploading...';
                    uploadBtn.style.pointerEvents = 'none';
                }
            });
        });
    </script>
@endsection
