@extends('layouts.admin')

@section('title','Privacy Notice')
@section('subtitle','Privacy Notice and Acceptable Use')

@section('content')
{{-- [DATE] placeholder: update this centralized effective-date value when needed. --}}
@php($privacyNoticeEffectiveDate = 'December 11')
<style>
.privacy-notice{width:100%;max-width:760px;margin:0 auto;padding:0 24px;color:#111827;font-size:17px;line-height:1.7}
.privacy-notice-card{border:1px solid #d8e5df;border-radius:18px;background:#fff;overflow:hidden}
.privacy-notice-head{padding:22px 24px;border-bottom:1px solid #e7eee9;background:#f7fbf9;text-align:left}
.privacy-notice-head h1{margin:0;color:#111827;font-size:1.5rem;font-weight:600;line-height:1.3}
.privacy-notice-head .privacy-notice-version{margin:8px 0 0;color:#374151;font-size:16px;line-height:1.5}
.privacy-notice-body{padding:24px;color:#111827;font-size:17px;line-height:1.7}
.privacy-notice-toc{margin:0 0 28px;padding:18px 20px;border:1px solid #d1d5db;border-radius:12px;background:#f9fafb;text-align:left}
.privacy-notice-toc h2{margin:0 0 8px;color:#111827;font-size:18px;font-weight:600;line-height:1.4}
.privacy-notice-toc ol{margin:0;padding-left:24px}
.privacy-notice-toc li{margin:4px 0;text-align:left}
.privacy-notice a{color:#111827;text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:3px}
.privacy-notice a:hover{color:#000}
.privacy-notice a:focus-visible{outline:3px solid #1d4ed8;outline-offset:3px;border-radius:2px}
.privacy-notice-section{scroll-margin-top:88px;break-inside:avoid;page-break-inside:avoid}
.privacy-notice-section h2{margin:30px 0 10px;color:#111827;font-size:1.2rem;font-weight:600;line-height:1.4;text-align:left}
.privacy-notice-section:first-of-type h2{margin-top:0}
.privacy-notice-section p,.privacy-notice-section li{color:#111827;font-size:17px;line-height:1.7;text-align:justify;hyphens:auto}
.privacy-notice-section p{margin:0 0 14px}
.privacy-notice-section ul{margin:8px 0 18px;padding-left:26px}
.privacy-notice-section li{padding-left:3px;margin:0 0 9px}
.privacy-notice-section li:last-child{margin-bottom:0}
.privacy-notice-section strong{color:#111827;font-weight:700}
.privacy-notice-contact{ text-align:left!important;hyphens:none!important}
.privacy-notice-agreement{padding:20px 24px;border-top:1px solid #e7eee9;color:#111827;font-size:16px;line-height:1.6;text-align:left}
.privacy-notice-agreement p{margin:6px 0 0;color:#111827;font-size:16px;line-height:1.6}
.privacy-notice-actions{display:flex;justify-content:flex-end;gap:10px;padding:18px 24px;border-top:1px solid #e7eee9;background:#f8faf9}
.privacy-notice-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 16px;border-radius:10px;border:1px solid #cbd8d1;background:#fff;color:#111827;font-size:16px;font-weight:700;line-height:1.4;text-decoration:none;cursor:pointer}
.privacy-notice-btn-primary{border-color:#087c5b;background:#087c5b;color:#fff}
.privacy-notice-btn:focus-visible{outline:3px solid #1d4ed8;outline-offset:3px}
.privacy-notice-top{text-align:left;margin:24px 0 0;font-size:16px}
@media (max-width:639px){
    .privacy-notice{padding-right:16px;padding-left:16px;font-size:16px}
    .privacy-notice-head,.privacy-notice-agreement{padding-right:18px;padding-left:18px}
    .privacy-notice-body{padding:20px 18px;font-size:16px}
    .privacy-notice-section p,.privacy-notice-section li{font-size:16px;text-align:left;hyphens:none}
    .privacy-notice-section h2{font-size:1.15rem}
    .privacy-notice-actions{padding:16px 18px;flex-wrap:wrap}
}
@media print{
    .sidebar,.topbar,.privacy-notice-toc,.privacy-notice-actions{display:none!important}
    html,body,.main,.content,.privacy-notice,.privacy-notice-card,.privacy-notice-head,.privacy-notice-body,.privacy-notice-agreement{background:#fff!important;color:#000!important;box-shadow:none!important}
    .main{width:100%!important;margin:0!important;padding:0!important}
    .privacy-notice{max-width:none;padding:0;color:#000;font-size:12pt}
    .privacy-notice-head,.privacy-notice-body,.privacy-notice-agreement{padding:12pt 0;border-color:#000}
    .privacy-notice-head h1,.privacy-notice-head .privacy-notice-version,.privacy-notice-section h2,.privacy-notice-section p,.privacy-notice-section li,.privacy-notice-section strong,.privacy-notice-agreement,.privacy-notice-agreement p{color:#000!important}
    .privacy-notice-section p,.privacy-notice-section li{font-size:12pt}
    .privacy-notice a{color:#000!important}
    .privacy-notice-toc{break-inside:avoid}
    .privacy-notice-section{break-inside:avoid;page-break-inside:avoid}
}
</style>
<main class="privacy-notice" id="privacy-notice-top" lang="en">
    <article class="privacy-notice-card" aria-labelledby="privacy-notice-title">
        <header class="privacy-notice-head">
            <h1 id="privacy-notice-title">Privacy Notice and Acceptable Use</h1>
            <p class="privacy-notice-version">Version 1.0 · Effective {{ $privacyNoticeEffectiveDate }}</p>
        </header>
        <div class="privacy-notice-body">
            <nav class="privacy-notice-toc" aria-label="Table of contents">
                <h2>On this page</h2>
                <ol>
                    <li><a href="#purpose">Purpose</a></li>
                    <li><a href="#information-we-handle">Information we handle</a></li>
                    <li><a href="#who-can-access-records">Who can access records</a></li>
                    <li><a href="#acceptable-use">Acceptable use</a></li>
                    <li><a href="#record-retention">Record retention</a></li>
                    <li><a href="#rights-and-contact">Your rights and contact</a></li>
                </ol>
            </nav>

            <section class="privacy-notice-section" id="purpose" aria-labelledby="purpose-heading">
                <h2 id="purpose-heading">1. Purpose</h2>
                <p>ProjectLink helps Holy Name University coordinate community extension activities. Authorized users submit proposals, review endorsements, register volunteers, record attendance, and evaluate activities. Account and activity records help the responsible offices resolve errors and investigate suspected misuse.</p>
            </section>
            <section class="privacy-notice-section" id="information-we-handle" aria-labelledby="information-heading">
                <h2 id="information-heading">2. Information we handle</h2>
                <ul>
                    <li><strong>Account and affiliation.</strong> Your name, registered email, user or participant ID, organization, and assigned role identify your account.</li>
                    <li><strong>Project documents.</strong> Proposals, attachments, reviewer comments, decisions, and dates support project review.</li>
                    <li><strong>Participation.</strong> Activity registration and attendance entries come from QR check-in or an authorized attendance import.</li>
                    <li><strong>Evaluations.</strong> Ratings and feedback may be submitted by you or recorded on your behalf by an authorized officer.</li>
                    <li><strong>Security activity.</strong> Sign-in times, authentication events, and records of actions such as attendance corrections support account security and accountability.</li>
                </ul>
            </section>
            <section class="privacy-notice-section" id="who-can-access-records" aria-labelledby="access-heading">
                <h2 id="access-heading">3. Who can access records</h2>
                <p><strong>Participants and volunteers</strong> can view their own registration and attendance information. <strong>Project initiators and assigned officers</strong> handle records for the activities they manage.</p>
                <p>The <strong>CELP Secretary, CELP Coordinator, CELP Head, and Center for Student Affairs (CSA) Director</strong> access records for their assigned review, endorsement, approval, monitoring, and reporting duties. Anyone exporting an attendance list must protect the copy and share it only with authorized recipients.</p>
            </section>
            <section class="privacy-notice-section" id="acceptable-use" aria-labelledby="acceptable-heading">
                <h2 id="acceptable-heading">4. Acceptable use</h2>
                <ul>
                    <li>Use your own account and protect passwords, authentication codes, and recovery codes.</li>
                    <li>Submit accurate information. Record attendance, evaluations, or approvals only when authorized.</li>
                    <li>Check attachments and include only personal details needed for the activity.</li>
                    <li>Protect participant lists, QR credentials, evaluation responses, and exported reports. Use University-approved sharing channels.</li>
                    <li>Report lost devices, exposed records, and suspected unauthorized access to CELP, CSA, or the University Data Protection Officer.</li>
                </ul>
            </section>
            <section class="privacy-notice-section" id="record-retention" aria-labelledby="retention-heading">
                <h2 id="retention-heading">5. Record retention</h2>
                <p>Retention and disposal follow the University's applicable records schedule. Archived records are accessible only to authorized personnel. Attendance records, proposals, identifiable evaluations, and security logs are kept only as long as needed for their purpose and as required by the University's records schedule.</p>
            </section>
            <section class="privacy-notice-section" id="rights-and-contact" aria-labelledby="rights-heading">
                <h2 id="rights-heading">6. Your rights and contact</h2>
                <p>You may request access to your personal records or ask for a correction. For an attendance error, send the organizer the activity name, date, and the entry you want checked.</p>
                <p class="privacy-notice-contact">For formal requests, privacy concerns, or questions about erasure or blocking where applicable, contact the Holy Name University Data Protection Officer at <a href="mailto:dpo@hnu.edu.ph">dpo@hnu.edu.ph</a>. You may also raise a privacy complaint with the Philippine National Privacy Commission.</p>
            </section>
            <p class="privacy-notice-top"><a href="#privacy-notice-top">Back to top</a></p>
        </div>
        <div class="privacy-notice-agreement">
            @if($privacyAccepted)
            <strong>Notice accepted</strong>
            <p>You accepted version {{ auth()->user()->privacy_notice_version ?: '1.0' }} on {{ auth()->user()->privacy_notice_accepted_at->format('M d, Y') }}. You can review this notice at any time.</p>
            @else
            <strong>Your acknowledgment</strong>
            <p>I have read the Privacy Notice and agree to follow the Acceptable Use Rules.</p>
            @endif
        </div>
        <div class="privacy-notice-actions">
            @if($privacyAccepted)
            <a class="privacy-notice-btn privacy-notice-btn-primary" href="{{ route('account.security') }}">Back to account security</a>
            @else
            <form method="POST" action="{{ route('privacy.disagree') }}">
                @csrf
                <button type="submit" class="privacy-notice-btn">Disagree and sign out</button>
            </form>
            <form method="POST" action="{{ route('privacy.accept') }}">
                @csrf
                <button type="submit" class="privacy-notice-btn privacy-notice-btn-primary">Agree and continue</button>
            </form>
            @endif
        </div>
    </article>
</main>
@endsection
