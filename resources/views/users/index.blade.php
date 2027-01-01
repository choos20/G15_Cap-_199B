@extends('layouts.admin')

@section('title', 'User Accounts')
@section('subtitle', auth()->user()->role === 'csa_director' ? 'Manage your organization accounts' : 'Manage system accounts')

@section('content')
    @php
        // Declaration order drives the filter menu: CELP staff by seniority, then CSA,
        // then the two project initiators (student org + college/department) together,
        // then participants.
        $roleLabels = [
            'celp_head' => 'CELP Head',
            'coordinator' => 'CELP Coordinator',
            'celp_secretary' => 'CELP Secretary',
            'csa_director' => 'CSA Director',
            'student_org' => 'Student Organization',
            'college_department' => 'College / Department',
            'participant' => 'Participant',
        ];
        $roleColors = [
            'student_org' => ['#eff6ff', '#1d4ed8'],
            'college_department' => ['#eef2ff', '#4338ca'],
            'celp_secretary' => ['#fff7ed', '#9a3412'],
            'coordinator' => ['#f0fdf4', '#166534'],
            'csa_director' => ['#fdf2f8', '#9d174d'],
            'celp_head' => ['#f1f5f9', '#334155'],
        ];
    @endphp

    <style>
        .ua-table { width:100%; border-collapse:collapse; }
        .ua-table th { text-align:left; padding:12px 16px; font-size:0.82rem; line-height:1.4; text-transform:uppercase; letter-spacing:0.04em; color:#334155; font-weight:700; border-bottom:1px solid #e5e7eb; }
        .ua-table td { padding:14px 16px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:#1f2937; font-size:0.92rem; line-height:1.5; }
        .ua-table tr:last-child td { border-bottom:none; }
        .ua-table tr:hover td { background:#f8fafc; }
        .ua-group-row td { padding:16px 16px 8px; border-bottom:0; background:#f8fafc; }
        .ua-group-row[hidden] { display:none !important; }
        .ua-group-heading { display:flex; align-items:center; gap:10px; }
        .ua-group-name { color:#0f172a; font-size:0.86rem; font-weight:800; letter-spacing:0.02em; }
        .ua-group-count { display:inline-flex; align-items:center; min-height:22px; padding:2px 9px; border-radius:999px; background:#e2e8f0; color:#475569; font-size:0.72rem; font-weight:800; }
        .ua-group-heading { flex-wrap:wrap; }
        .ua-group-page-note { color:#64756d; font-size:.76rem; }
        .ua-group-page-note[hidden], .ua-row[hidden] { display:none !important; }
        .ua-search { display:flex; align-items:center; gap:8px; flex:1 1 240px; max-width:420px; min-height:42px; padding:0 12px; border:1px solid #dbe4df; border-radius:10px; background:#fff; color:#64756d; }
        .ua-search:focus-within { outline:2px solid #0b6a4a; outline-offset:2px; }
        .ua-search input { width:100%; min-width:0; min-height:40px; border:0; outline:0; background:transparent; color:#1f2937; font:inherit; font-size:.9rem; }
        .ua-table-scroll { overflow-x:auto; }
        .ua-pagination { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:16px; padding:16px; border-top:1px solid #e5e7eb; background:#fff; border-radius:0 0 14px 14px; }
        .ua-page-range { color:#52665d; font-size:.82rem; font-variant-numeric:tabular-nums; }
        .ua-page-buttons { display:flex; align-items:center; flex-wrap:wrap; gap:6px; }
        .ua-page-button { display:inline-flex; align-items:center; justify-content:center; min-width:36px; min-height:36px; padding:6px 10px; border:1px solid #dbe4df; border-radius:999px; background:#fff; color:#334155; font:inherit; font-size:.82rem; cursor:pointer; }
        .ua-page-button:hover:not(:disabled) { background:#f0fdf7; border-color:#0b6a4a; }
        .ua-page-button[aria-current="page"] { background:#0b6a4a; border-color:#0b6a4a; color:#fff; font-weight:700; }
        .ua-page-button:disabled { color:#94a3b8; cursor:default; background:#f8fafc; }
        .ua-page-button:focus-visible { outline:3px solid #0b6a4a; outline-offset:2px; }
        .ua-page-ellipsis { padding:0 4px; color:#64756d; }
        @media(max-width:760px) {
            .ua-table-scroll { overflow:visible; }
            .ua-pagination { justify-content:center; gap:10px; }
            .ua-page-buttons { justify-content:center; }
        }
        .ua-avatar { width:38px; height:38px; border-radius:50%; background:#0b6a4a; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.85rem; flex-shrink:0; }
        .ua-name-cell { display:flex; align-items:center; gap:12px; }
        .ua-pill { display:inline-flex; padding:5px 12px; border-radius:999px; font-size:0.8rem; font-weight:700; white-space:nowrap; }
        .ua-status-active { background:#dcfce7; color:#166534; }
        .ua-status-inactive { background:#fff1f2; color:#b91c1c; border:1px solid #fecaca; }
        .ua-action-link { color:#2563eb; text-decoration:none; font-weight:700; font-size:0.9rem; }
        .ua-action-btn { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; padding:7px 14px; border-radius:10px; font-weight:700; font-size:0.85rem; cursor:pointer; margin-left:10px; white-space:nowrap; }
        .ua-action-btn-activate { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
        .ua-actions { display:flex; align-items:center; gap:8px; }
        .ua-actions form { margin:0; }
        .ua-actions .ua-action-btn { min-height:38px; margin-left:0; }
        .ua-action-edit { display:inline-flex; align-items:center; justify-content:center; min-height:38px; padding:7px 14px; border:1px solid #bfdbfe; border-radius:10px; background:#eff6ff; color:#1d4ed8; text-decoration:none; font-size:0.85rem; font-weight:700; white-space:nowrap; }
        .ua-action-edit:hover { background:#dbeafe; }
        .ua-actions :focus-visible { outline:3px solid rgba(37,99,235,0.32); outline-offset:2px; }
        .ua-logo-thumb { width:34px; height:34px; border-radius:8px; object-fit:cover; }
        .ua-email, .ua-organization, .ua-created-by { overflow-wrap:anywhere; word-break:normal; }
        .ua-assignment-label { display:inline-flex; align-items:center; padding:5px 9px; border:1px solid #d8e9dd; border-radius:999px; background:#f2faf4; color:#246344; font-size:.78rem; font-weight:700; line-height:1.35; }
        .ua-assignment-empty { color:#75837c; font-size:.84rem; }
        .ua-list-controls { display:flex; align-items:center; gap:10px; margin-left:auto; }
        .ua-sort { display:flex; align-items:center; gap:8px; color:#52665d; font-size:.82rem; font-weight:700; }
        .ua-sort select { min-height:40px; padding:7px 32px 7px 12px; border:1px solid #dbe4df; border-radius:10px; background:#fff; color:#334155; font:inherit; font-size:.86rem; }
        .ua-assignment-filter { margin:0 0 16px; border:1px solid #dfe9e3; border-radius:14px; background:#fff; box-shadow:0 4px 14px rgba(15,23,42,.035); }
        .ua-assignment-filter-head { display:flex; align-items:center; justify-content:space-between; gap:14px; padding:13px 16px; }
        .ua-assignment-filter-copy { min-width:0; }
        .ua-assignment-filter-title { display:block; color:#153c2f; font-size:.88rem; font-weight:800; }
        .ua-assignment-filter-help { display:block; margin-top:3px; color:#64756d; font-size:.78rem; }
        .ua-assignment-filter-actions { display:flex; align-items:center; gap:10px; flex-shrink:0; }
        .ua-assignment-summary { color:#64756d; font-size:.78rem; font-weight:700; }
        .ua-assignment-toggle, .ua-assignment-clear { border:0; background:none; color:#0b6a4a; font:inherit; font-size:.82rem; font-weight:800; cursor:pointer; }
        .ua-assignment-toggle { display:inline-flex; align-items:center; gap:7px; padding:7px 10px; border:1px solid #cfe2d7; border-radius:9px; background:#f5fbf7; }
        .ua-assignment-toggle:hover { background:#eaf6ef; }
        .ua-assignment-toggle.is-on { border-color:#0b6a4a; background:#e8f5ed; }
        .ua-assignment-toggle svg { transition:transform 150ms ease; }
        .ua-assignment-toggle[aria-expanded="true"] svg { transform:rotate(180deg); }
        .ua-assignment-clear { padding:6px 8px; }
        .ua-assignment-clear[disabled] { color:#89978f; cursor:default; }
        .ua-assignment-panel { padding:0 16px 14px; border-top:1px solid #edf2ee; }
        .ua-assignment-panel[hidden] { display:none; }
        .ua-assignment-options { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:7px 10px; padding-top:12px; }
        .ua-assignment-option { display:flex; align-items:center; gap:9px; min-width:0; padding:9px 10px; border:1px solid #edf2ee; border-radius:10px; color:#263b32; cursor:pointer; }
        .ua-assignment-option:hover { border-color:#cfe2d7; background:#f8fcf9; }
        .ua-assignment-option input { width:16px; height:16px; margin:0; accent-color:#0b6a4a; flex-shrink:0; }
        .ua-assignment-option-name { min-width:0; overflow-wrap:anywhere; font-size:.84rem; font-weight:700; }
        .ua-assignment-option-role { margin-left:auto; color:#64756d; font-size:.74rem; text-align:right; }
        .ua-assignment-option-empty { color:#64756d; font-size:.82rem; }

        @media(min-width:761px) {
            .ua-table { min-width:1320px; table-layout:auto; }
            .ua-table th, .ua-table td { min-width:0; }
            .ua-table th:nth-child(1), .ua-table td:nth-child(1) { min-width:190px; }
            .ua-table th:nth-child(2), .ua-table td:nth-child(2) { min-width:170px; }
            .ua-table th:nth-child(3), .ua-table td:nth-child(3) { min-width:150px; }
            .ua-table th:nth-child(4), .ua-table td:nth-child(4) { min-width:190px; }
            .ua-table th:nth-child(5), .ua-table td:nth-child(5) { min-width:185px; }
            .ua-table th:nth-child(6), .ua-table td:nth-child(6) { min-width:100px; }
            .ua-table th:nth-child(7), .ua-table td:nth-child(7) { min-width:135px; }
            .ua-table th:nth-child(8), .ua-table td:nth-child(8) { min-width:160px; }
            .ua-actions { flex-wrap:nowrap; }
        }

        .ua-modal-overlay {
            display:none; position:fixed; inset:0; background:rgba(17,24,39,0.55); backdrop-filter:blur(3px); z-index:1000;
            align-items:center; justify-content:center; padding:20px;
        }
        .ua-modal-overlay.active { display:flex; }
        .ua-modal { background:#fff; border-radius:16px; padding:28px; max-width:440px; width:100%; max-height:calc(100dvh - 40px); overflow-y:auto; box-shadow:0 24px 56px rgba(17,24,39,0.28); }
        .ua-modal-heading { display:flex; align-items:center; gap:16px; margin-bottom:16px; }
        .ua-modal-icon { width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex:0 0 48px; background:#fee2e2; color:#b91c1c; }
        .ua-modal-icon.is-success { background:#dcfce7; color:#166534; }
        .ua-modal-icon svg { width:26px; height:26px; }
        .ua-modal-title { margin:0; font-size:20px; font-weight:700; color:#111827; line-height:1.35; }
        .ua-modal-account { margin:0 0 18px; padding:12px; border:1px solid #d1d5db; border-radius:12px; background:#f3f4f6; }
        .ua-modal-account-name { display:block; color:#111827; font-size:16px; font-weight:700; line-height:1.45; overflow-wrap:anywhere; }
        .ua-modal-account-email { display:block; margin-top:3px; color:#374151; font-size:14px; line-height:1.45; overflow-wrap:anywhere; }
        .ua-modal-account[hidden], .ua-modal-account-email[hidden], .ua-modal-note[hidden] { display:none !important; }
        .ua-modal-desc { margin:0; color:#374151; font-size:16px; line-height:1.5; }
        .ua-modal-note { display:flex; align-items:flex-start; gap:9px; margin-top:14px; color:#374151; font-size:15px; line-height:1.5; }
        .ua-modal-note svg { width:19px; height:19px; flex:0 0 19px; margin-top:1px; color:#374151; }
        .ua-modal-actions { display:flex; justify-content:flex-end; gap:12px; margin-top:22px; padding-top:18px; border-top:1px solid #d1d5db; }
        .ua-modal-cancel, .ua-modal-confirm { min-height:44px; padding:9px 20px; border-radius:10px; font-size:16px; font-weight:600; cursor:pointer; }
        .ua-modal-cancel { background:#fff; color:#111827; border:2px solid #374151; }
        .ua-modal-cancel:hover { background:#f3f4f6; }
        .ua-modal-confirm { border:2px solid #b91c1c; background:#b91c1c; color:#fff; }
        .ua-modal-confirm:hover { background:#991b1b; border-color:#991b1b; }
        .ua-modal-confirm:active { background:#7f1d1d; border-color:#7f1d1d; }
        .ua-modal-cancel:focus-visible, .ua-modal-confirm:focus-visible { outline:3px solid #1d4ed8; outline-offset:2px; }
        .ua-modal-confirm:focus-visible { outline-color:#fca5a5; }
        .ua-modal-confirm-activate { background:#166534; border-color:#166534; color:#fff; }
        .ua-modal-confirm-activate:hover { background:#14532d; border-color:#14532d; }
        .ua-modal-confirm-activate:active { background:#052e16; border-color:#052e16; }
        .ua-modal-confirm-activate:focus-visible { outline-color:#1d4ed8; }
        .ua-modal-confirm:disabled { cursor:wait; opacity:.8; }
        @media(max-width:480px) {
            .ua-modal-overlay { padding:14px; }
            .ua-modal { padding:22px; }
            .ua-modal-actions { flex-direction:column; }
            .ua-modal-actions button { width:100%; }
        }

        /* Role filter — scopes the table below it. Options are built from the roles
           actually present, so a CSA Director never sees roles it cannot manage. */
        .uf-wrap { position:relative; }
        .uf-btn { display:inline-flex; align-items:center; gap:8px; padding:8px 14px; border-radius:999px;
                  background:#fff; color:#334155; border:1px solid #e2e8f0; font:inherit; font-size:0.9rem;
                  font-weight:700; cursor:pointer; transition:border-color 150ms ease, background 150ms ease; }
        .uf-btn:hover { border-color:#cbd5e1; background:#f8fafc; }
        .uf-btn.is-on { border-color:#0b6a4a; color:#0b6a4a; background:#f0fdf7; }
        .uf-badge { display:inline-flex; align-items:center; justify-content:center; min-width:19px; height:19px;
                    padding:0 5px; border-radius:999px; background:#0b6a4a; color:#fff; font-size:0.72rem; }
        /* An author display rule outranks the UA stylesheet's [hidden], so restore it. */
        .uf-badge[hidden] { display:none; }
        .uf-panel { position:absolute; top:calc(100% + 8px); left:0; z-index:40; min-width:262px; padding:8px;
                    background:#fff; border:1px solid #e5e7eb; border-radius:14px;
                    box-shadow:0 18px 40px rgba(15,23,42,0.14); display:none; max-height:min(420px,calc(100dvh - 200px)); overflow-y:auto; }
        .uf-panel.active { display:block; }
        .uf-panel-head { display:flex; align-items:center; justify-content:space-between; gap:12px;
                         padding:8px 10px 10px; border-bottom:1px solid #f1f5f9; margin-bottom:6px; }
        .uf-panel-title { font-size:0.78rem; font-weight:700; color:#5b7067; text-transform:uppercase; letter-spacing:0.04em; }
        .uf-clear { background:none; border:none; padding:0; color:#2563eb; font:inherit; font-size:0.82rem; font-weight:700; cursor:pointer; }
        .uf-clear:hover { text-decoration:underline; }
        .uf-clear[disabled] { color:#52665d; cursor:default; text-decoration:none; }
        .uf-opt { display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:10px; cursor:pointer; }
        .uf-opt:hover { background:#f8fafc; }
        .uf-opt input { width:16px; height:16px; accent-color:#0b6a4a; cursor:pointer; flex-shrink:0; margin:0; }
        .uf-opt-count { margin-left:auto; color:#5b7067; font-size:0.82rem; font-variant-numeric:tabular-nums; }
        .uf-subfilter { margin-top:8px; padding-top:8px; border-top:1px solid #edf2ef; }
        .uf-subfilter[hidden] { display:none !important; }
        .uf-subfilter-title { padding:8px 10px 3px; color:#5b7067; font-size:.74rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; }
        .uf-subfilter-help { margin:4px 10px 9px; color:#71827a; font-size:.76rem; line-height:1.4; }
        .ua-no-match td { padding:34px; text-align:center; color:#52665d; }
        .ua-no-match[hidden] { display:none; }
        @media(max-width:640px) {
            .uf-wrap { position:static; }
            .uf-panel { left:0; min-width:0; width:min(300px,100%); }
            .ua-list-controls { width:100%; margin-left:0; justify-content:space-between; flex-wrap:wrap; }
            .ua-assignment-filter-head { align-items:flex-start; }
            .ua-assignment-filter-actions { flex-wrap:wrap; justify-content:flex-end; }
            .ua-assignment-summary { display:none; }
        }
        @media(max-width:420px) {
            .ua-assignment-filter-head { flex-direction:column; }
            .ua-assignment-filter-actions { width:100%; justify-content:space-between; }
            .ua-assignment-options { grid-template-columns:minmax(0,1fr); }
            .ua-assignment-option-role { max-width:45%; }
        }
        @media(max-width:760px) {
            .ua-table-wrap { overflow:visible !important; background:transparent; box-shadow:none; }
            .ua-table, .ua-table tbody { display:block; width:100%; white-space:normal; }
            .ua-table thead { display:none; }
            .ua-table tr.ua-group-row { display:block; margin:0; padding:0; border:0; background:transparent; box-shadow:none; }
            .ua-table tr.ua-group-row td { display:block; padding:14px 15px 8px; border-bottom:0; background:#f8fafc; }
            .ua-table tr.ua-row {
                display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:0 14px;
                margin-bottom:12px; padding:13px 15px; overflow:hidden;
                border:1px solid #e5eaf0; border-radius:14px; background:#fff;
                box-shadow:0 4px 12px rgba(15,23,42,0.04);
            }
            .ua-table tr.ua-row:hover td { background:transparent; }
            .ua-table tr.ua-row td {
                display:flex; flex-direction:column; align-items:flex-start; justify-content:center;
                min-width:0; padding:9px 0; border-bottom:1px solid #f1f5f9;
                overflow-wrap:normal; word-break:normal; font-size:0.92rem; line-height:1.5;
            }
            .ua-table tr.ua-row td::before {
                content:attr(data-label); margin-bottom:5px; color:#475569; font-size:0.7rem;
                font-weight:800; letter-spacing:0.06em; text-transform:uppercase;
            }
            .ua-table tr.ua-row td:first-child { grid-column:1 / -1; }
            .ua-table tr.ua-row td:first-child::before { content:none; }
            .ua-table tr.ua-row td:nth-child(3), .ua-table tr.ua-row td:nth-child(5) { align-items:flex-start; }
            .ua-table tr.ua-row td:last-child { grid-column:1 / -1; border-bottom:0; }
            .ua-name-cell { width:100%; }
            .ua-actions { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); width:100%; gap:10px; }
            .ua-actions > a, .ua-actions > form, .ua-actions > form > button { width:100%; }
            .ua-action-edit, .ua-actions .ua-action-btn { min-height:44px; padding:10px 12px; margin:0; text-align:center; font-size:0.9rem; }
            .ua-no-match { display:block; }
            .ua-no-match td { display:block; padding:24px 12px; }
        }
        @media(max-width:420px) {
            .ua-table tr.ua-row { grid-template-columns:minmax(0,1fr); }
            .ua-table tr.ua-row td:first-child, .ua-table tr.ua-row td:last-child { grid-column:1; }
            .ua-actions { grid-template-columns:minmax(0,1fr); }
        }
        @media(max-width:640px) {
            .ua-toolbar { align-items:stretch !important; gap:10px !important; margin-bottom:16px !important; }
            .ua-toolbar > #ua-count { order:1; flex:0 0 100%; width:max-content; align-self:flex-start; }
            .ua-toolbar > .ua-search { order:3; flex:0 0 100%; width:100%; max-width:none; min-height:46px; }
            .ua-list-controls { display:contents; }
            .ua-list-controls .ua-create-account { order:2; flex:0 0 100%; width:100%; min-height:46px; justify-content:center; padding:10px 14px !important; }
            .ua-toolbar > .uf-wrap { order:4; flex:1 1 calc(50% - 5px); min-width:0; width:auto; }
            .ua-toolbar > .uf-wrap .uf-btn { width:100%; min-height:46px; justify-content:center; border-radius:10px; }
            .ua-list-controls .ua-sort { order:5; flex:1 1 calc(50% - 5px); min-width:0; width:auto; flex-direction:column; align-items:stretch; gap:4px; }
            .ua-list-controls .ua-sort span { font-size:.72rem; line-height:1; }
            .ua-list-controls .ua-sort select { width:100%; min-height:46px; font-size:16px; }
            .ua-toolbar > .uf-wrap:only-child,
            .ua-toolbar:not(:has(.uf-wrap)) .ua-list-controls .ua-sort { flex-basis:100%; }
            .ua-list-controls .ua-action-edit { order:6; flex:0 0 100%; width:100%; min-height:46px; justify-content:center; }

            .ua-assignment-filter-head { flex-direction:column; align-items:stretch; padding:14px; }
            .ua-assignment-filter-actions { width:100%; display:grid; grid-template-columns:minmax(0,1fr); gap:8px; }
            .ua-assignment-summary, .ua-assignment-clear, .ua-assignment-toggle { width:100%; min-height:44px; display:flex; align-items:center; justify-content:center; }
            .ua-assignment-summary { padding:8px 10px; border-radius:9px; background:#f8fafc; }
            .ua-assignment-clear, .ua-assignment-toggle { padding:10px 12px; }

            .ua-table tr.ua-row td:nth-child(2) { grid-column:1 / -1; }
            .ua-name-cell > span { min-width:0; overflow-wrap:anywhere; word-break:break-word; }
            .ua-table tr.ua-row td { overflow-wrap:anywhere; word-break:break-word; }
            .ua-pill { max-width:100%; white-space:normal; overflow-wrap:anywhere; text-align:left; }
            .ua-actions { grid-template-columns:minmax(0,1fr); }
            .ua-actions > a, .ua-actions > form, .ua-actions > form > button { width:100%; }
            .ua-action-edit, .ua-actions .ua-action-btn { min-height:46px; white-space:nowrap; }

            .ua-modal-overlay { align-items:flex-end; padding:0; }
            .ua-modal { width:100%; max-width:none; max-height:100dvh; min-height:min(100dvh, 420px); padding:20px 16px 16px; border-radius:16px 16px 0 0; }
            .ua-modal-actions { position:sticky; bottom:0; flex-direction:column; gap:8px; margin:20px -16px -16px; padding:14px 16px 16px; background:#fff; }
            .ua-modal-actions button { width:100%; min-height:46px; }
        }
    </style>

    @if(session('status'))
        <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:16px 20px; margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="card" role="status" style="border-left:4px solid #d97706; background:#fffbeb; color:#785722; padding:16px 20px; margin-bottom:20px">
            {{ session('error') }}
        </div>
    @endif

    @php
        // Only offer roles that exist in this list, ordered by the label map above so
        // the menu reads the same way every time.
        $roleCounts = $users->groupBy('role')->map->count();
        $filterRoles = collect($roleLabels)->keys()
            ->filter(fn($r) => $roleCounts->has($r))
            ->merge($roleCounts->keys())
            ->unique()
            ->values();
        $roleGroups = collect($roleLabels)->keys()
            ->merge($users->pluck('role')->unique())
            ->unique()
            ->mapWithKeys(fn($role) => [
                $role => $users->where('role', $role)
                    ->sortBy(fn($account) => mb_strtolower((string) $account->name))
                    ->values(),
            ])
            ->filter(fn($group) => $group->isNotEmpty());
        $classificationCounts = $users->where('role', 'student_org')
            ->groupBy('org_classification')
            ->map->count();
        $participantDepartments = $users->where('role', 'participant')
            ->groupBy(fn ($participant) => filled($participant->affiliation)
                ? mb_strtolower(trim((string) $participant->affiliation))
                : '_unspecified')
            ->map(fn ($group, $key) => [
                'key' => $key,
                'label' => $key === '_unspecified' ? 'Not specified' : trim((string) $group->first()->affiliation),
                'count' => $group->count(),
            ])
            ->sortBy(fn ($entry) => mb_strtolower($entry['label']))
            ->values();
        $catalogPrograms = app(\App\Support\AcademicCatalog::class)->programs()
            ->filter(fn ($program) => (bool) $program->is_active && (bool) $program->department_active);
        $activeProgramKeys = $catalogPrograms->map(fn ($program) => \App\Support\AcademicCatalog::key($program->code));
        $participantPrograms = $catalogPrograms->map(function ($program) use ($users) {
            $key = \App\Support\AcademicCatalog::key($program->code);

            return [
                'key' => $key,
                'departments' => collect([$program->department, $program->department_name])
                    ->filter()->map(fn ($department) => \App\Support\AcademicCatalog::key($department))->unique()->values()->all(),
                'label' => $program->code.' — '.$program->name.' ('.$program->department.')',
                'count' => $users->where('role', 'participant')->filter(
                    fn ($participant) => \App\Support\AcademicCatalog::key($participant->program) === $key
                )->count(),
            ];
        });
        // Keep existing accounts filterable when their program has since been archived.
        $legacyPrograms = $users->where('role', 'participant')
            ->filter(fn ($participant) => filled($participant->program)
                && ! $activeProgramKeys->contains(\App\Support\AcademicCatalog::key($participant->program)))
            ->groupBy(fn ($participant) => \App\Support\AcademicCatalog::key($participant->program))
            ->map(fn ($group, $key) => [
                'key' => $key,
                'departments' => $group->map(fn ($participant) => filled($participant->affiliation)
                    ? \App\Support\AcademicCatalog::key($participant->affiliation)
                    : '_unspecified')->unique()->values()->all(),
                'label' => trim((string) $group->first()->program).' (archived / legacy)',
                'count' => $group->count(),
            ]);
        $participantPrograms = $participantPrograms->concat($legacyPrograms)
            ->sortBy(fn ($entry) => mb_strtolower($entry['label']))
            ->values();
        $assignmentByUserId = $workflowAssignments
            ->filter(fn ($assignment) => $assignment['assignee'] !== null)
            ->mapWithKeys(fn ($assignment) => [(int) $assignment['assignee']->id => $assignment['label']]);
        $currentAssignedPersonnel = $workflowAssignments
            ->filter(fn ($assignment) => $assignment['assignee'] !== null)
            ->groupBy(fn ($assignment) => (int) $assignment['assignee']->id)
            ->map(function ($assignments) {
                $person = $assignments->first()['assignee'];

                return [
                    'assignee' => $person,
                    'role_label' => $assignments->pluck('role_label')->unique()->implode(' · '),
                ];
            })
            ->sortBy(fn ($assignment) => mb_strtolower((string) $assignment['assignee']->name))
            ->values();
    @endphp

    <div class="ua-toolbar" style="display:flex; align-items:center; gap:14px; margin-bottom:18px; flex-wrap:wrap; position:relative">
        <span id="ua-count" class="ua-count" style="background:#f1f5f9; color:#334155; font-weight:700; padding:8px 16px; border-radius:999px; font-size:0.9rem">{{ $users->count() }} {{ \Illuminate\Support\Str::plural('account', $users->count()) }}</span>

        <label class="ua-search">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="2"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <input type="search" id="ua-search" aria-label="Search accounts by name or email" placeholder="Search name or email" autocomplete="off">
        </label>

        @if($filterRoles->count() > 1 || $roleCounts->has('student_org'))
            <div class="uf-wrap">
                <button type="button" class="uf-btn" id="uf-btn" aria-haspopup="true" aria-expanded="false" aria-controls="uf-panel">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                    Filter
                    <span class="uf-badge" id="uf-badge" hidden></span>
                </button>
                <div class="uf-panel" id="uf-panel">
                    <div class="uf-panel-head">
                        <span class="uf-panel-title">Filter accounts</span>
                        <button type="button" class="uf-clear" id="uf-clear" disabled>Clear</button>
                    </div>
                    @foreach($filterRoles as $role)
                        @php [$optBg, $optColor] = $roleColors[$role] ?? ['#f1f5f9', '#334155']; @endphp
                        <label class="uf-opt">
                            <input type="checkbox" class="uf-check" value="{{ $role }}">
                            <span class="ua-pill" style="background:{{ $optBg }}; color:{{ $optColor }}">{{ $roleLabels[$role] ?? ucfirst($role) }}</span>
                            <span class="uf-opt-count">{{ $roleCounts[$role] }}</span>
                        </label>
                    @endforeach
                    @if($roleCounts->has('student_org'))
                        <div class="uf-subfilter" id="uf-org-type" hidden>
                            <div class="uf-subfilter-title">Student Organization type</div>
                            <label class="uf-opt">
                                <input type="radio" name="org_classification_filter" class="uf-classification-check uf-classification-all" value="" checked>
                                <span class="ua-pill" style="background:#f1f5f9; color:#334155">All</span>
                                <span class="uf-opt-count">{{ $roleCounts['student_org'] }}</span>
                            </label>
                            @foreach(\App\Models\User::ORG_CLASSIFICATIONS as $classification => $label)
                                <label class="uf-opt">
                                    <input type="radio" name="org_classification_filter" class="uf-classification-check" value="{{ $classification }}">
                                    <span class="ua-pill" style="background:#f0fdf4; color:#166534">{{ $label }}</span>
                                    <span class="uf-opt-count">{{ $classificationCounts->get($classification, 0) }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @if($roleCounts->has('participant'))
                        <div class="uf-subfilter" id="uf-participant-department" hidden>
                            <div class="uf-subfilter-title">Participant department</div>
                            @foreach($participantDepartments as $department)
                                <label class="uf-opt">
                                    <input type="checkbox" class="uf-department-check" value="{{ $department['key'] }}">
                                    <span>{{ $department['label'] }}</span>
                                    <span class="uf-opt-count">{{ $department['count'] }}</span>
                                </label>
                            @endforeach
                            <p class="uf-subfilter-help">Select a department to see its programs.</p>
                        </div>
                        <div class="uf-subfilter" id="uf-participant-program" hidden>
                            <div class="uf-subfilter-title">Participant program</div>
                            @foreach($participantPrograms as $program)
                                <label class="uf-opt uf-program-option" data-departments="{{ implode('|', array_values((array) ($program['departments'] ?? []))) }}">
                                    <input type="checkbox" class="uf-program-check" value="{{ $program['key'] }}">
                                    <span>{{ $program['label'] }}</span>
                                    <span class="uf-opt-count">{{ $program['count'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="ua-list-controls">
            <label class="ua-sort" for="ua-sort">
                <span>Sort</span>
                <select id="ua-sort">
                    <option value="name-asc">Name (A-Z)</option>
                    <option value="name-desc">Name (Z-A)</option>
                    <option value="newest">Newest first</option>
                    <option value="oldest">Oldest first</option>
                </select>
            </label>
            @if(\App\Support\AcademicCatalog::canManage(auth()->user()))
                <a href="{{ route('academic-catalog.index') }}" class="ua-action-edit">Colleges &amp; programs</a>
            @endif
            @if(count(creatable_roles_for(auth()->user())))
                <a href="{{ route('users.create') }}" class="ua-create-account" style="display:inline-flex; align-items:center; gap:8px; background:#0b6a4a; color:#fff; padding:12px 20px; border-radius:12px; text-decoration:none; font-weight:700;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    {{ auth()->user()->role === 'csa_director' ? 'Create Organization' : 'Create account' }}
                </a>
            @endif
        </div>
    </div>

    @if($workflowAssignments->isNotEmpty())
        <section class="ua-assignment-filter" aria-label="Filter by current assigned personnel">
            <div class="ua-assignment-filter-head">
                <div class="ua-assignment-filter-copy">
                    <span class="ua-assignment-filter-title">Current Assigned Personnel</span>
                    <span class="ua-assignment-filter-help">Filter the account list by the staff responsible for each workflow stage.</span>
                </div>
                <div class="ua-assignment-filter-actions">
                    <span class="ua-assignment-summary" id="ua-assignment-summary" data-total="{{ $currentAssignedPersonnel->count() }}">{{ $currentAssignedPersonnel->count() }} {{ \Illuminate\Support\Str::plural('person', $currentAssignedPersonnel->count()) }} assigned</span>
                    <button type="button" class="ua-assignment-clear" id="ua-assignment-clear" disabled>Clear</button>
                    <button type="button" class="ua-assignment-toggle" id="ua-assignment-toggle" aria-expanded="false" aria-controls="ua-assignment-panel">
                        Filter personnel
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
            <div class="ua-assignment-panel" id="ua-assignment-panel" hidden>
                <div class="ua-assignment-options">
                    @foreach($currentAssignedPersonnel as $person)
                        <label class="ua-assignment-option">
                            <input type="checkbox" class="uf-assignment-check" value="{{ $person['assignee']->id }}">
                            <span class="ua-assignment-option-name">{{ $person['assignee']->name }}</span>
                            <span class="ua-assignment-option-role">{{ $person['role_label'] }}</span>
                        </label>
                    @endforeach
                    <label class="ua-assignment-option">
                        <input type="checkbox" class="uf-assignment-check" value="none">
                        <span class="ua-assignment-option-empty">Not assigned</span>
                    </label>
                </div>
            </div>
        </section>
    @endif

    <div class="card ua-table-wrap" style="padding:0">
        @if($users->isEmpty())
            <div style="padding:40px; text-align:center; color:#52665d">
                <div style="font-size:2rem; margin-bottom:10px">👤</div>
                No accounts yet.
            </div>
        @else
            <div class="ua-table-scroll">
            <table class="ua-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Organization / Offices</th>
                        <th>Current Assignment</th>
                        <th>Status</th>
                        <th>Created by</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roleGroups as $role => $groupUsers)
                        <tr class="ua-group-row" data-role="{{ $role }}">
                            <td colspan="8">
                                <div class="ua-group-heading">
                                    <span class="ua-group-name">{{ $roleLabels[$role] ?? ucwords(str_replace('_', ' ', $role)) }}</span>
                                    <span class="ua-group-count" data-total="{{ $groupUsers->count() }}">{{ $groupUsers->count() }} {{ \Illuminate\Support\Str::plural('account', $groupUsers->count()) }}</span>
                                    <span class="ua-group-page-note" hidden></span>
                                </div>
                            </td>
                        </tr>
                        @foreach($groupUsers as $u)
                            @php
                                [$roleBg, $roleColor] = $roleColors[$u->role] ?? ['#f1f5f9', '#334155'];
                            @endphp
                        <tr class="ua-row" data-role="{{ $u->role }}" data-name="{{ mb_strtolower((string) $u->name) }}" data-created-at="{{ optional($u->created_at)->timestamp ?? 0 }}" data-org-classification="{{ $u->role === 'student_org' ? ($u->org_classification ?? '') : '' }}" data-affiliation="{{ $u->role === 'participant' ? (filled($u->affiliation) ? mb_strtolower(trim((string) $u->affiliation)) : '_unspecified') : '' }}" data-program="{{ $u->role === 'participant' ? \App\Support\AcademicCatalog::key($u->program) : '' }}" data-assignment="{{ $assignmentByUserId->has((int) $u->id) ? $u->id : 'none' }}">
                            <td data-label="Name">
                                <div class="ua-name-cell">
                                    <x-profile-avatar
                                        :name="$u->name"
                                        :photo-url="$u->accountAvatarUrl()"
                                        :role="$roleLabels[$u->role] ?? ucfirst($u->role)"
                                        :email="$u->email"
                                        :size="38"
                                        :viewable="true"
                                    />
                                    <span style="font-weight:600; color:#0f172a">{{ $u->name }}</span>
                                </div>
                            </td>
                            <td data-label="Email" class="ua-email" style="color:#475569">{{ $u->email }}</td>
                            <td data-label="Role"><span class="ua-pill" style="background:{{ $roleBg }}; color:{{ $roleColor }}">{{ $roleLabels[$u->role] ?? ucfirst($u->role) }}</span></td>
                            <td data-label="Organization / Offices" class="ua-organization" style="color:#475569">
                                @if($u->role === 'participant')
                                    @if(filled($u->affiliation))
                                        <strong style="color:#0f172a">{{ $u->affiliation }}</strong>
                                    @else
                                        College / department not specified
                                    @endif
                                    <div style="font-size:.8rem;color:#5b7067;margin-top:3px">{{ $u->program ?: ($u->participant_type === 'employee' ? 'Program not applicable' : 'Program not specified') }}</div>
                                @else
                                    @php
                                        $unitAcronym = $u->role === 'student_org' ? $u->org_acronym : $u->office_acronym;
                                    @endphp
                                    @if(filled($unitAcronym))
                                        <strong style="color:#0f172a">{{ $unitAcronym }}</strong>
                                        <div style="font-size:.8rem;color:#5b7067;margin-top:3px">{{ $u->organization_name ?? '—' }}</div>
                                    @else
                                        {{ $u->organization_name ?? '—' }}
                                    @endif
                                @endif
                            </td>
                            <td data-label="Current Assignment" class="ua-current-assignment">
                                @if($assignmentByUserId->has((int) $u->id))
                                    <span class="ua-assignment-label">{{ $assignmentByUserId->get((int) $u->id) }}</span>
                                @else
                                    <span class="ua-assignment-empty">Not assigned</span>
                                @endif
                            </td>
                            <td data-label="Status">
                                @if(array_key_exists('is_active', $u->getAttributes()))
                                    <span class="ua-pill {{ $u->is_active ? 'ua-status-active' : 'ua-status-inactive' }}">{{ $u->is_active ? 'Active' : 'Deactivated' }}</span>
                                @else
                                    <span class="ua-pill ua-status-active">Active</span>
                                @endif
                            </td>
                            <td data-label="Created by" class="ua-created-by" style="color:#475569">{{ optional($u->creator)->name ?? 'System' }}</td>
                            <td data-label="Actions">
                                @php
                                    $auth = auth()->user();
                                    $canEdit = can_edit_account($auth, $u);
                                    $canSetStatus = can_manage_account_status($auth, $u);
                                @endphp

                                <div class="ua-actions">
                                    @if($canEdit)
                                        <a href="{{ route('users.edit', $u) }}" class="ua-action-edit">Edit</a>
                                    @endif

                                    @if($canSetStatus)
                                        @if($u->is_active)
                                            <form method="POST" action="{{ route('users.deactivate', $u) }}">
                                                @csrf
                                                <button type="button" class="ua-action-btn" data-confirm-action="deactivate" data-confirm-name="{{ $u->organization_name ?? $u->name }}" data-confirm-email="{{ $u->email }}">Deactivate</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('users.activate', $u) }}">
                                                @csrf
                                                <button type="button" class="ua-action-btn ua-action-btn-activate" data-confirm-action="activate" data-confirm-name="{{ $u->organization_name ?? $u->name }}" data-confirm-email="{{ $u->email }}">Reactivate</button>
                                            </form>
                                        @endif
                                    @endif

                                    @unless($canEdit || $canSetStatus)
                                        <span style="color:#cbd5e1">—</span>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    @endforeach
                    <tr class="ua-no-match" id="ua-no-match" hidden>
                        <td colspan="8">No accounts match your search and filters.</td>
                    </tr>
                </tbody>
            </table>
            </div>
        @endif
        <nav class="ua-pagination" aria-label="Account pagination">
            <span class="ua-page-range" id="ua-page-range" role="status" aria-live="polite" aria-atomic="true"></span>
            <div class="ua-page-buttons" id="ua-page-buttons"></div>
        </nav>
    </div>

    <div id="ua-confirm-modal" class="ua-modal-overlay" aria-hidden="true">
        <div class="ua-modal" role="alertdialog" aria-modal="true" aria-labelledby="ua-modal-title" aria-describedby="ua-modal-desc">
            <div class="ua-modal-heading">
                <div class="ua-modal-icon" id="ua-modal-icon" aria-hidden="true"></div>
                <h3 class="ua-modal-title" id="ua-modal-title"></h3>
            </div>
            <div class="ua-modal-account" id="ua-modal-account">
                <span class="ua-modal-account-name" id="ua-modal-account-name"></span>
                <span class="ua-modal-account-email" id="ua-modal-account-email"></span>
            </div>
            <p class="ua-modal-desc" id="ua-modal-desc"></p>
            <div class="ua-modal-note" id="ua-modal-note">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span id="ua-modal-note-text"></span>
            </div>
            <div class="ua-modal-actions">
                <button type="button" class="ua-modal-cancel" id="ua-modal-cancel">Cancel</button>
                <button type="button" class="ua-modal-confirm" id="ua-modal-confirm"></button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterBtn = document.getElementById('uf-btn');
            const panel = document.getElementById('uf-panel');
            const badge = document.getElementById('uf-badge');
            const clearBtn = document.getElementById('uf-clear');
            const assignmentToggle = document.getElementById('ua-assignment-toggle');
            const assignmentPanel = document.getElementById('ua-assignment-panel');
            const assignmentClear = document.getElementById('ua-assignment-clear');
            const assignmentSummary = document.getElementById('ua-assignment-summary');
            const checks = Array.from(document.querySelectorAll('.uf-check'));
            const classificationPanel = document.getElementById('uf-org-type');
            const classificationChecks = Array.from(document.querySelectorAll('.uf-classification-check'));
            const participantDepartmentPanel = document.getElementById('uf-participant-department');
            const departmentChecks = Array.from(document.querySelectorAll('.uf-department-check'));
            const participantProgramPanel = document.getElementById('uf-participant-program');
            const programChecks = Array.from(document.querySelectorAll('.uf-program-check'));
            const programOptions = Array.from(document.querySelectorAll('.uf-program-option'));
            const assignmentChecks = Array.from(document.querySelectorAll('.uf-assignment-check'));
            const rows = Array.from(document.querySelectorAll('.ua-row'));
            const groupRows = Array.from(document.querySelectorAll('.ua-group-row'));
            const noMatch = document.getElementById('ua-no-match');
            const countChip = document.getElementById('ua-count');
            const sortSelect = document.getElementById('ua-sort');
            const tableBody = document.querySelector('.ua-table tbody');
            const searchInput = document.getElementById('ua-search');
            const pageRange = document.getElementById('ua-page-range');
            const pageButtons = document.getElementById('ua-page-buttons');
            const pageSize = 10;
            let currentPage = 1;
            let matchingRows = [];
            rows.forEach((row) => {
                row.dataset.email = (row.querySelector('.ua-email')?.textContent || '').trim().toLocaleLowerCase();
            });

            const renderPage = () => {
                const total = matchingRows.length;
                const pageCount = Math.max(1, Math.ceil(total / pageSize));
                currentPage = Math.max(1, Math.min(currentPage, pageCount));
                const start = (currentPage - 1) * pageSize;
                const visibleRows = new Set(matchingRows.slice(start, start + pageSize));
                rows.forEach((row) => { row.hidden = !visibleRows.has(row); });
                groupRows.forEach((group) => {
                    const role = group.dataset.role;
                    const groupTotal = matchingRows.filter((row) => row.dataset.role === role).length;
                    const visibleCount = Array.from(visibleRows).filter((row) => row.dataset.role === role).length;
                    group.hidden = visibleCount === 0;
                    const count = group.querySelector('.ua-group-count');
                    if (count) count.textContent = `${groupTotal} ${groupTotal === 1 ? 'account' : 'accounts'}`;
                    const note = group.querySelector('.ua-group-page-note');
                    if (note) {
                        note.hidden = visibleCount === 0 || visibleCount === groupTotal;
                        note.textContent = `Showing ${visibleCount} on this page`;
                    }
                });
                if (noMatch) noMatch.hidden = total > 0;
                if (countChip) countChip.textContent = `${total} ${total === 1 ? 'account' : 'accounts'}`;
                if (pageRange) pageRange.textContent = `${total ? start + 1 : 0}\u2013${Math.min(start + pageSize, total)} of ${total}`;
                if (!pageButtons) return;
                const focusedButton = pageButtons.contains(document.activeElement)
                    ? document.activeElement.dataset.pageKey : null;
                pageButtons.replaceChildren();
                const addButton = (label, page, key, disabled = false, active = false) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'ua-page-button';
                    button.textContent = label;
                    if (key === 'prev' || key === 'next') {
                        const path = key === 'prev' ? 'm14 6-6 6 6 6' : 'm10 6 6 6-6 6';
                        button.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="${path}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
                    }
                    button.disabled = disabled;
                    button.dataset.pageKey = key;
                    button.setAttribute('aria-label', key === 'prev' ? 'Previous page' : key === 'next' ? 'Next page' : `Page ${page}`);
                    if (active) button.setAttribute('aria-current', 'page');
                    button.addEventListener('click', () => {
                        currentPage = page;
                        renderPage();
                    });
                    pageButtons.appendChild(button);
                };
                addButton('Prev', currentPage - 1, 'prev', currentPage === 1);
                const pages = new Set([1, pageCount]);
                for (let page = Math.max(1, currentPage - 1); page <= Math.min(pageCount, currentPage + 1); page++) pages.add(page);
                if (currentPage <= 2) pages.add(Math.min(3, pageCount));
                if (currentPage >= pageCount - 1) pages.add(Math.max(1, pageCount - 2));
                let previous = 0;
                Array.from(pages).sort((a, b) => a - b).forEach((page) => {
                    if (page - previous === 2) addButton(String(previous + 1), previous + 1, String(previous + 1));
                    else if (page - previous > 2) {
                        const ellipsis = document.createElement('span');
                        ellipsis.className = 'ua-page-ellipsis';
                        ellipsis.textContent = '\u2026';
                        ellipsis.setAttribute('aria-hidden', 'true');
                        pageButtons.appendChild(ellipsis);
                    }
                    addButton(String(page), page, String(page), false, page === currentPage);
                    previous = page;
                });
                addButton('Next', currentPage + 1, 'next', currentPage === pageCount);
                if (focusedButton) {
                    const buttons = Array.from(pageButtons.querySelectorAll('button'));
                    const target = buttons.find((button) => button.dataset.pageKey === focusedButton && !button.disabled)
                        || buttons.find((button) => button.getAttribute('aria-current') === 'page');
                    target?.focus();
                }
            };

            const closeFilterPanel = () => {
                if (!filterBtn || !panel) return;
                panel.classList.remove('active');
                filterBtn.setAttribute('aria-expanded', 'false');
            };

            const closeAssignmentPanel = () => {
                if (!assignmentToggle || !assignmentPanel) return;
                assignmentPanel.hidden = true;
                assignmentToggle.setAttribute('aria-expanded', 'false');
            };

            const applySort = () => {
                if (!tableBody || !sortSelect) return;

                const sortMode = sortSelect.value;
                groupRows.forEach((group, index) => {
                    const accountRows = rows
                        .filter((row) => row.dataset.role === group.dataset.role)
                        .sort((a, b) => {
                            if (sortMode === 'newest' || sortMode === 'oldest') {
                                const difference = Number(a.dataset.createdAt || 0) - Number(b.dataset.createdAt || 0);
                                return sortMode === 'newest' ? -difference : difference;
                            }

                            const difference = (a.dataset.name || '').localeCompare(b.dataset.name || '', undefined, { sensitivity: 'base' });
                            return sortMode === 'name-desc' ? -difference : difference;
                        });
                    const boundary = groupRows[index + 1] || noMatch;
                    accountRows.forEach((row) => tableBody.insertBefore(row, boundary));
                });
            };

            const syncParticipantPrograms = (participantSelected, selectedDepartments) => {
                const showPrograms = participantSelected && selectedDepartments.length > 0;

                if (participantProgramPanel) participantProgramPanel.hidden = !showPrograms;

                programOptions.forEach((option) => {
                    const input = option.querySelector('.uf-program-check');
                    const departments = (option.dataset.departments || '').split('|').filter(Boolean);
                    const matchesDepartment = showPrograms && departments.some((department) => selectedDepartments.includes(department));

                    option.hidden = !matchesDepartment;
                    if (!matchesDepartment && input) input.checked = false;
                });
            };

            const apply = () => {
                currentPage = 1;
                const search = (searchInput?.value || '').trim().toLocaleLowerCase();
                const pickedRoles = checks.filter((c) => c.checked).map((c) => c.value);
                const studentOrgSelected = pickedRoles.includes('student_org');
                const participantSelected = pickedRoles.includes('participant');
                if (!studentOrgSelected) {
                    classificationChecks.forEach((c) => { c.checked = c.classList.contains('uf-classification-all'); });
                }
                if (!participantSelected) {
                    departmentChecks.forEach((c) => { c.checked = false; });
                    programChecks.forEach((c) => { c.checked = false; });
                }
                const pickedClassifications = studentOrgSelected
                    ? classificationChecks.filter((c) => c.checked && c.value !== '').map((c) => c.value)
                    : [];
                const pickedDepartments = participantSelected
                    ? departmentChecks.filter((c) => c.checked).map((c) => c.value)
                    : [];
                syncParticipantPrograms(participantSelected, pickedDepartments);
                const pickedPrograms = participantSelected
                    ? programChecks.filter((c) => c.checked).map((c) => c.value)
                    : [];
                const pickedAssignments = assignmentChecks.filter((c) => c.checked).map((c) => c.value);
                const activeFilters = pickedRoles.length + pickedClassifications.length + pickedDepartments.length + pickedPrograms.length + pickedAssignments.length;
                const matches = new Set();

                if (classificationPanel) classificationPanel.hidden = !studentOrgSelected;
                if (participantDepartmentPanel) participantDepartmentPanel.hidden = !participantSelected;

                rows.forEach((row) => {
                    const roleMatch = pickedRoles.length === 0 || pickedRoles.includes(row.dataset.role);
                    const classificationMatch = pickedClassifications.length === 0
                        || row.dataset.role !== 'student_org'
                        || pickedClassifications.includes(row.dataset.orgClassification);
                    const departmentMatch = pickedDepartments.length === 0
                        || row.dataset.role !== 'participant'
                        || pickedDepartments.includes(row.dataset.affiliation);
                    const programMatch = pickedPrograms.length === 0
                        || row.dataset.role !== 'participant'
                        || pickedPrograms.includes(row.dataset.program);
                    const assignmentMatch = pickedAssignments.length === 0 || pickedAssignments.includes(row.dataset.assignment);
                    const searchMatch = !search || (row.dataset.name || '').toLocaleLowerCase().includes(search) || row.dataset.email.includes(search);
                    if (roleMatch && classificationMatch && departmentMatch && programMatch && assignmentMatch && searchMatch) matches.add(row);
                });

                applySort();
                matchingRows = tableBody ? Array.from(tableBody.querySelectorAll('.ua-row')).filter((row) => matches.has(row)) : [];
                renderPage();

                if (filterBtn && badge && clearBtn) {
                    filterBtn.classList.toggle('is-on', activeFilters > 0);
                    badge.hidden = activeFilters === 0;
                    badge.textContent = String(activeFilters);
                    clearBtn.disabled = activeFilters === 0;
                }

                if (assignmentToggle && assignmentClear && assignmentSummary) {
                    assignmentToggle.classList.toggle('is-on', pickedAssignments.length > 0);
                    assignmentClear.disabled = pickedAssignments.length === 0;
                    assignmentSummary.textContent = pickedAssignments.length > 0
                        ? `${pickedAssignments.length} selected`
                        : `${assignmentSummary.dataset.total} assigned`;
                }
            };

            if (filterBtn && panel) {
                filterBtn.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const open = !panel.classList.contains('active');
                    panel.classList.toggle('active', open);
                    filterBtn.setAttribute('aria-expanded', String(open));
                });
                panel.addEventListener('click', (event) => event.stopPropagation());
            }

            if (assignmentToggle && assignmentPanel) {
                assignmentToggle.addEventListener('click', () => {
                    const open = assignmentPanel.hidden;
                    assignmentPanel.hidden = !open;
                    assignmentToggle.setAttribute('aria-expanded', String(open));
                });
            }

            checks.forEach((c) => c.addEventListener('change', apply));
            classificationChecks.forEach((c) => c.addEventListener('change', apply));
            departmentChecks.forEach((c) => c.addEventListener('change', apply));
            programChecks.forEach((c) => c.addEventListener('change', apply));
            assignmentChecks.forEach((c) => c.addEventListener('change', apply));
            if (sortSelect) sortSelect.addEventListener('change', apply);
            if (searchInput) searchInput.addEventListener('input', apply);

            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    checks.forEach((c) => { c.checked = false; });
                    assignmentChecks.forEach((c) => { c.checked = false; });
                    classificationChecks.forEach((c) => { c.checked = c.classList.contains('uf-classification-all'); });
                    departmentChecks.forEach((c) => { c.checked = false; });
                    programChecks.forEach((c) => { c.checked = false; });
                    apply();
                });
            }

            if (assignmentClear) {
                assignmentClear.addEventListener('click', () => {
                    assignmentChecks.forEach((c) => { c.checked = false; });
                    apply();
                });
            }

            document.addEventListener('click', (event) => {
                if (filterBtn && !event.target.closest('.uf-wrap')) closeFilterPanel();
                if (assignmentToggle && !event.target.closest('.ua-assignment-filter')) closeAssignmentPanel();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;

                if (panel && panel.classList.contains('active')) {
                    closeFilterPanel();
                    filterBtn.focus();
                }
                if (assignmentPanel && !assignmentPanel.hidden) {
                    closeAssignmentPanel();
                    assignmentToggle.focus();
                }
            });
            apply();

            const modal = document.getElementById('ua-confirm-modal');
            const iconEl = document.getElementById('ua-modal-icon');
            const titleEl = document.getElementById('ua-modal-title');
            const descEl = document.getElementById('ua-modal-desc');
            const accountNameEl = document.getElementById('ua-modal-account-name');
            const accountEmailEl = document.getElementById('ua-modal-account-email');
            const noteEl = document.getElementById('ua-modal-note');
            const noteTextEl = document.getElementById('ua-modal-note-text');
            const confirmBtn = document.getElementById('ua-modal-confirm');
            const cancelBtn = document.getElementById('ua-modal-cancel');
            let pendingForm = null;
            let lastTrigger = null;
            const warningIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5 21 19a1.7 1.7 0 0 1-1.5 2.5h-15A1.7 1.7 0 0 1 3 19l7.5-15.5a1.7 1.7 0 0 1 3 0Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M12 9v5m0 3h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
            const reactivateIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5"/><path d="m8 12 2.5 2.5L16.5 9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

            const copy = {
                deactivate: {
                    title: 'Deactivate this account?',
                    desc: "They will lose access right away and can't log in until the account is reactivated.",
                    note: 'You can reactivate this account anytime.',
                    confirmLabel: 'Deactivate account',
                    confirmClass: 'ua-modal-confirm-danger',
                },
                activate: {
                    title: 'Reactivate this account?',
                    desc: 'They will regain access and can log in again right away.',
                    confirmLabel: 'Reactivate account',
                    confirmClass: 'ua-modal-confirm-activate',
                },
            };

            const closeModal = () => {
                modal.classList.remove('active');
                modal.setAttribute('aria-hidden', 'true');
                pendingForm = null;
                if (lastTrigger) lastTrigger.focus();
            };

            document.querySelectorAll('[data-confirm-action]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const c = copy[btn.dataset.confirmAction];
                    const name = btn.dataset.confirmName;

                    lastTrigger = btn;
                    const isDeactivation = btn.dataset.confirmAction === 'deactivate';
                    iconEl.innerHTML = isDeactivation ? warningIcon : reactivateIcon;
                    iconEl.classList.toggle('is-success', !isDeactivation);
                    titleEl.textContent = c.title;
                    accountNameEl.textContent = name || 'Account';
                    document.getElementById('ua-modal-account').hidden = false;
                    accountEmailEl.textContent = btn.dataset.confirmEmail || '';
                    accountEmailEl.hidden = !btn.dataset.confirmEmail;
                    descEl.textContent = c.desc;
                    noteTextEl.textContent = c.note || '';
                    noteEl.hidden = !c.note;
                    confirmBtn.textContent = c.confirmLabel;
                    confirmBtn.disabled = false;
                    confirmBtn.classList.toggle('ua-modal-confirm-danger', c.confirmClass === 'ua-modal-confirm-danger');
                    confirmBtn.classList.toggle('ua-modal-confirm-activate', c.confirmClass === 'ua-modal-confirm-activate');

                    pendingForm = btn.closest('form');
                    modal.classList.add('active');
                    modal.setAttribute('aria-hidden', 'false');
                    cancelBtn.focus();
                });
            });

            cancelBtn.addEventListener('click', closeModal);
            document.addEventListener('keydown', (event) => {
                if (!modal.classList.contains('active')) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeModal();
                    return;
                }
                if (event.key !== 'Tab') return;
                const focusable = [cancelBtn, confirmBtn].filter((button) => !button.disabled);
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            });
            modal.addEventListener('focusin', (event) => {
                if (modal.classList.contains('active') && !modal.querySelector('.ua-modal').contains(event.target)) {
                    cancelBtn.focus();
                }
            });
            confirmBtn.addEventListener('click', () => {
                if (pendingForm && window.ProjectLinkConfirm.submit(pendingForm)) {
                    confirmBtn.disabled = true;
                    confirmBtn.textContent = 'Processing...';
                }
            });
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    closeModal();
                    confirmBtn.disabled = false;
                }
            });
        });
    </script>
@endsection
