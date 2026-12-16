@extends('layouts.admin')

@section('title', 'Review narrative report')
@section('subtitle', $report->announcement?->title ?? 'Narrative report')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/narrative-reports.css')">
    <div class="nr-page nr-review-page">
        <a class="nr-back" href="{{ route($backRoute) }}"><x-ui-icon name="arrow-left" :size="17" /> Back to review queue</a>
        <header class="nr-header nr-header--compact">
            <div>
                <span class="nr-eyebrow"><x-ui-icon name="file" :size="16" /> {{ $reviewRole === 'coordinator' ? 'CELP Coordinator review' : 'CELP Secretary review' }}</span>
                <h1>{{ $report->announcement?->title ?? 'Activity unavailable' }}</h1>
                <p>{{ $report->initiator?->organization_name ?: ($report->initiator?->name ?? 'Unknown initiator') }} · {{ $report->academic_year }} · {{ \App\Support\AcademicPeriod::termLabel($report->term) }}</p>
            </div>
            <span class="nr-status nr-status--submitted"><x-ui-icon name="clock" :size="15" /> {{ $report->statusLabel() }}</span>
        </header>

        @if(session('status'))<div class="nr-success" role="status"><x-ui-icon name="check-circle" :size="17" /> {{ session('status') }}</div>@endif
        @error('review')<div class="nr-alert" role="alert">{{ $message }}</div>@enderror
        @if($report->review_comments)<div class="nr-alert" role="status"><strong>Latest reviewer comment:</strong> {{ $report->review_comments }}</div>@endif

        @include('narrative_reports.partials.progress', ['report' => $report])

        <section class="nr-form-card">
            <div class="nr-section__heading"><div><h2>Activity details</h2><p>Confirm that the report is attached to the correct completed activity.</p></div></div>
            <div class="nr-detail-grid">
                <div><span>Activity date</span><strong>{{ $report->announcement?->event_date?->format('M j, Y g:i A') ?? 'Not recorded' }}</strong></div>
                <div><span>Location</span><strong>{{ $report->announcement?->event_location ?: 'Not recorded' }}</strong></div>
                <div><span>Beneficiaries</span><strong>{{ $report->beneficiaries_count ?? 'Not recorded' }}</strong></div>
                <div><span>Submitted</span><strong>{{ $report->submitted_at?->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT' }}</strong></div>
            </div>
        </section>

        <section class="nr-form-card">
            <div class="nr-section__heading"><div><h2>Narrative content</h2><p>Read the submitted report before deciding whether it is complete.</p></div></div>
            <div class="nr-report-copy"><h3>Narrative of implementation</h3><p>{{ $report->narrative ?: 'No narrative supplied.' }}</p></div>
            <div class="nr-report-copy"><h3>Outcomes and accomplishments</h3><p>{{ $report->outcomes ?: 'No outcomes supplied.' }}</p></div>
            @if($report->challenges)<div class="nr-report-copy"><h3>Challenges</h3><p>{{ $report->challenges }}</p></div>@endif
            @if($report->recommendations)<div class="nr-report-copy"><h3>Recommendations</h3><p>{{ $report->recommendations }}</p></div>@endif
        </section>

        <section class="nr-form-card">
            <div class="nr-section__heading"><div><h2>Supporting documents</h2><p>Preview or download the files submitted with this report.</p></div><span class="nr-count">{{ $report->attachments->count() }} files</span></div>
            @if($report->attachments->isEmpty())
                <div class="nr-table-empty nr-table-empty--small"><x-ui-icon name="paperclip" :size="25" /><span>No supporting documents were attached.</span></div>
            @else
                <div class="nr-existing-files">
                    @foreach($report->attachments as $attachment)
                        <div class="nr-existing-file">
                            <x-document-type-icon :file-name="$attachment->original_name" :size="34" />
                            <span><strong>{{ $attachment->original_name }}</strong><small>{{ number_format($attachment->size / 1024, 1) }} KB</small></span>
                            <span class="nr-existing-file__actions"><a href="{{ route('narrative_reports.attachments.preview', $attachment) }}" target="_blank" rel="noopener">Preview</a><a href="{{ route('narrative_reports.attachments.download', $attachment) }}">Download</a></span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="nr-form-card nr-review-decision-card">
            @if($report->status === $reviewStatus && $isCurrentAssignee)
                <form method="POST" action="{{ route($reviewRoute, $report) }}" data-confirm-processing>
                    @csrf
                    <label for="secretary-comments">Comments <span class="nr-muted">(required when returning)</span></label>
                    <textarea id="secretary-comments" name="comments" rows="4" maxlength="2000" placeholder="Add completeness feedback or instructions for the initiator."></textarea>
                    <div class="nr-form-actions">
                        <button class="nr-button nr-button--secondary" type="submit" name="action" value="return" data-confirm data-confirm-tone="warning" data-confirm-title="Return this report?" data-confirm-body="Return the report to the initiator with the comments provided?" data-confirm-ok="Return report" data-confirm-cancel="Cancel"><x-ui-icon name="arrow-left" :size="16" /> Return for correction</button>
                        <button class="nr-button nr-button--primary" type="submit" name="action" value="endorse" data-confirm data-confirm-title="Endorse this report?" data-confirm-body="Forward this narrative report to the next CELP review stage?" data-confirm-ok="Endorse report" data-confirm-cancel="Cancel"><x-ui-icon name="check-circle" :size="16" /> {{ $forwardLabel }}</button>
                    </div>
                </form>
            @elseif($report->status === \App\Models\NarrativeReport::STATUS_SUBMITTED)
                <div class="nr-alert">This report is assigned to another CELP Secretary account. You can view it, but cannot change the review decision.</div>
            @else
                <div class="nr-success"><x-ui-icon name="check-circle" :size="17" /> This report has already moved from the Secretary queue.</div>
            @endif
        </section>

        @if($reviewRole === 'celp_head' && isset($eligibleReports) && $eligibleReports->count() >= 2)
            <section class="nr-form-card nr-certificate-panel">
                <div class="nr-section__heading"><div><h2>Annual certificate</h2><p>Two CELP Head-approved narrative reports have been found for {{ $report->academic_year }}.</p></div><span class="nr-status nr-status--complete"><x-ui-icon name="check-circle" :size="15" /> Certificate eligible</span></div>
                @if($certificate)
                    <div class="nr-success"><x-ui-icon name="check-circle" :size="17" /> Certificate {{ $certificate->certificate_number }} has been issued.</div>
                    <div class="nr-form-actions"><a class="nr-button nr-button--secondary" target="_blank" rel="noopener" href="{{ route('narrative_reports.certificates.preview', $certificate) }}"><x-ui-icon name="eye" :size="16" /> Preview certificate</a><a class="nr-button nr-button--primary" href="{{ route('narrative_reports.certificates.download', $certificate) }}"><x-ui-icon name="download" :size="16" /> Download certificate</a></div>
                @else
                    <form method="POST" action="{{ route('narrative_reports.head.issue_certificate', $report) }}" enctype="multipart/form-data" data-confirm-processing>
                        @csrf
                        <p class="nr-report-copy"><span>Upload the certificate prepared for this organization and academic year. The file will be sent to the project initiator after the CELP Head confirms it.</span></p>
                        <label for="narrative-certificate-file">Certificate file <span class="nr-muted">(PDF, DOCX, JPG, JPEG, PNG, or WEBP up to 10 MB)</span></label>
                        <input id="narrative-certificate-file" name="certificate" type="file" required accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}">
                        <div class="nr-form-actions"><button class="nr-button nr-button--primary" type="submit" data-confirm data-confirm-title="Upload and send annual certificate?" data-confirm-body="Upload this certificate and send it to the project initiator?" data-confirm-ok="Upload and send" data-confirm-cancel="Cancel"><x-ui-icon name="check-circle" :size="16" /> Upload and send certificate</button></div>
                    </form>
                @endif
            </section>
        @endif
    </div>
@endsection
