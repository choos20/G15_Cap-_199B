@extends('layouts.admin')

@section('title', 'Narrative report')
@section('subtitle', $announcement->title)

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/narrative-reports.css')">

    <div class="nr-page nr-form-page">
        <a class="nr-back" href="{{ route('narrative_reports.index', ['ay' => $academicYear]) }}"><x-ui-icon name="arrow-left" :size="17" /> Back to Narrative Reports &amp; Certification</a>
        <header class="nr-header nr-header--compact">
            <div>
                <span class="nr-eyebrow"><x-ui-icon name="file" :size="16" /> Narrative report</span>
                <h1>{{ $announcement->title }}</h1>
                <p>{{ $announcement->event_date?->format('M j, Y g:i A') }} · {{ $announcement->event_location ?: 'Location not recorded' }} · A.Y. {{ $academicYear }}</p>
            </div>
            <span class="nr-status nr-status--complete"><x-ui-icon name="check-circle" :size="15" /> Activity completed</span>
        </header>

        <form method="POST" action="{{ route('narrative_reports.store', $announcement) }}" class="nr-form" enctype="multipart/form-data">
            @csrf
            @if($errors->any())
                <div class="nr-alert" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif

            <section class="nr-form-card">
                <div class="nr-section__heading"><div><h2>Activity narrative</h2><p>Describe what was implemented and how the community benefited.</p></div></div>
                <label for="narrative">Narrative of implementation <span>*</span></label>
                <textarea id="narrative" name="narrative" rows="9" maxlength="20000" placeholder="Describe the activity, implementation steps, and participation.">{{ old('narrative', $report?->narrative) }}</textarea>
                <label for="outcomes">Outcomes and accomplishments <span>*</span></label>
                <textarea id="outcomes" name="outcomes" rows="6" maxlength="12000" placeholder="What changed or was achieved through this outreach activity?">{{ old('outcomes', $report?->outcomes) }}</textarea>
            </section>

            <section class="nr-form-card">
                <div class="nr-section__heading"><div><h2>Activity summary</h2><p>Add measurable details that help CELP review the report.</p></div></div>
                <label for="beneficiaries_count">Number of beneficiaries reached</label>
                <input id="beneficiaries_count" name="beneficiaries_count" type="number" min="0" max="100000" value="{{ old('beneficiaries_count', $report?->beneficiaries_count) }}">
                <label for="challenges">Challenges encountered</label>
                <textarea id="challenges" name="challenges" rows="4" maxlength="12000" placeholder="Describe any implementation challenges.">{{ old('challenges', $report?->challenges) }}</textarea>
                <label for="recommendations">Recommendations</label>
                <textarea id="recommendations" name="recommendations" rows="4" maxlength="12000" placeholder="Share recommendations for future activities.">{{ old('recommendations', $report?->recommendations) }}</textarea>
            </section>

            @if($report?->review_comments)
                <section class="nr-form-card nr-form-card--returned">
                    <div class="nr-section__heading"><div><h2>Reviewer feedback</h2><p>{{ $report->statusLabel() }}. Address these comments before resubmitting the report.</p></div></div>
                    <div class="nr-review-comment">{{ $report->review_comments }}</div>
                </section>
            @endif

            <section class="nr-form-card">
                <div class="nr-section__heading"><div><h2>Supporting documents</h2><p>Attach evidence that helps CELP verify the activity. You may add up to five files.</p></div></div>
                <input id="attachments" name="attachments[]" type="file" multiple accept="{{ \App\Support\CertificateUploadLimits::ACCEPT }}">
                <p class="nr-upload-hint">PDF, DOCX, or image files up to 10 MB each. You may keep up to 5 supporting documents.</p>
                @if($report?->attachments?->isNotEmpty())
                    <div class="nr-existing-files">
                        @foreach($report->attachments as $attachment)
                            <label class="nr-existing-file">
                                <input type="checkbox" name="remove_attachments[]" value="{{ $attachment->id }}">
                                <span><strong>{{ $attachment->original_name }}</strong><small>{{ number_format($attachment->size / 1024, 1) }} KB · Remove</small></span>
                                <span class="nr-existing-file__actions">
                                    <a href="{{ route('narrative_reports.attachments.preview', $attachment) }}" target="_blank" rel="noopener">Preview</a>
                                    <a href="{{ route('narrative_reports.attachments.download', $attachment) }}">Download</a>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="nr-form-actions">
                <button class="nr-button nr-button--secondary" type="submit" name="action" value="draft">Save draft</button>
                <button class="nr-button nr-button--primary" type="submit" name="action" value="submit" data-confirm
                        data-confirm-title="Submit narrative report?"
                        data-confirm-body="After submission, the CELP Secretary will check this report before it moves to the next review stage."
                        data-confirm-ok="Submit report" data-confirm-cancel="Keep editing">Submit to CELP Secretary</button>
            </div>
        </form>
    </div>
@endsection
