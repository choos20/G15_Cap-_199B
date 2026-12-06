@extends('layouts.admin')

@section('title','Privacy Notice')
@section('subtitle','Privacy Notice and Acceptable Use')

@section('content')
<style>
.privacy-notice{max-width:880px;margin:0 auto}
.privacy-notice-card{border:1px solid #d8e5df;border-radius:18px;background:#fff;overflow:hidden}
.privacy-notice-head{padding:22px 24px;border-bottom:1px solid #e7eee9;background:#f7fbf9}
.privacy-notice-head h2{margin:0;color:#12372b;font-size:1.35rem}
.privacy-notice-head p{margin:5px 0 0;color:#607068;font-size:.86rem}
.privacy-notice-body{max-height:62vh;overflow:auto;padding:24px;color:#20342c;line-height:1.65;font-size:.92rem}
.privacy-notice-body h3{margin:18px 0 6px;color:#12372b;font-size:.98rem}
.privacy-notice-body h3:first-child{margin-top:0}
.privacy-notice-body ul{margin:6px 0 14px;padding-left:22px}
.privacy-notice-actions{display:flex;justify-content:flex-end;gap:10px;padding:18px 24px;border-top:1px solid #e7eee9;background:#f8faf9}
.privacy-notice-btn{min-height:42px;padding:10px 16px;border-radius:10px;border:1px solid #cbd8d1;background:#fff;color:#263b32;font-weight:700;cursor:pointer}
.privacy-notice-btn-primary{border-color:#087c5b;background:#087c5b;color:#fff}
.privacy-notice-agreement{padding:20px 24px;border-top:1px solid #e7eee9;color:#20342c}
</style>
<div class="privacy-notice">
    <div class="privacy-notice-card">
        <div class="privacy-notice-head">
            <h2>Privacy Notice and Acceptable Use</h2>
            <p>Version 1.0 · Draft for university review</p>
        </div>
        <div class="privacy-notice-body">
            <h3>1. Purpose</h3>
            <p>ProjectLink helps Holy Name University coordinate community extension activities. Authorized users submit proposals, review endorsements, register volunteers, record attendance, and evaluate activities. Account and activity records help the responsible offices resolve errors and investigate suspected misuse.</p>
            <h3>2. Information we handle</h3>
            <ul>
                <li><strong>Account and affiliation.</strong> Your name, registered email, user or participant ID, organization, and assigned role identify your account.</li>
                <li><strong>Project documents.</strong> Proposals, attachments, reviewer comments, decisions, and dates support project review.</li>
                <li><strong>Participation.</strong> Activity registration and attendance entries come from QR check-in or an authorized attendance import.</li>
                <li><strong>Evaluations.</strong> Ratings and feedback may be submitted by you or recorded on your behalf by an authorized officer.</li>
                <li><strong>Security activity.</strong> Sign-in times, authentication events, and records of actions such as attendance corrections support account security and accountability.</li>
            </ul>
            <h3>3. Who can access records</h3>
            <p><strong>Participants and volunteers</strong> can view their own registration and attendance information. <strong>Project initiators and assigned officers</strong> handle records for the activities they manage.</p>
            <p>The <strong>CELP Secretary, CELP Coordinator, CELP Head, and CSA Director</strong> access records for their assigned review, endorsement, approval, monitoring, and reporting duties. Anyone exporting an attendance list must protect the copy and share it only with authorized recipients.</p>
            <h3>4. Acceptable use</h3>
            <ul>
                <li>Use your own account and protect passwords, authentication codes, and recovery codes.</li>
                <li>Submit accurate information. Record attendance, evaluations, or approvals only when authorized.</li>
                <li>Check attachments and include only personal details needed for the activity.</li>
                <li>Protect participant lists, QR credentials, evaluation responses, and exported reports. Use University-approved sharing channels.</li>
                <li>Report lost devices, exposed records, and suspected unauthorized access to CELP, CSA, or the University Data Protection Officer.</li>
            </ul>
            <h3>5. Record retention</h3>
            <p>Retention and disposal follow the University's applicable records schedule. Archived records are accessible only to authorized personnel. The published notice should identify how long attendance, proposals, identifiable evaluations, and security logs are kept.</p>
            <p><strong>Draft status:</strong> ProjectLink-specific retention periods are pending institutional confirmation.</p>
            <h3>6. Your rights and contact</h3>
            <p>You may request access to your personal records or ask for a correction. For an attendance error, send the organizer the activity name, date, and the entry you want checked.</p>
            <p>For formal requests, privacy concerns, or questions about erasure or blocking where applicable, contact the Holy Name University Data Protection Officer at <a href="mailto:dpo@hnu.edu.ph">dpo@hnu.edu.ph</a>. You may also raise a privacy complaint with the Philippine National Privacy Commission.</p>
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
            <a class="privacy-notice-btn privacy-notice-btn-primary" href="{{ route('account.security') }}" style="text-decoration:none;display:inline-flex;align-items:center">Back to account security</a>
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
    </div>
</div>
@endsection
