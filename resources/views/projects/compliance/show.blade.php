@extends('layouts.admin')
@section('title', 'CSA Compliance')
@section('subtitle', $project->reference())
@section('content')
<link rel="stylesheet" href="@versionedAsset('css/csa-compliance.css')">
<link rel="stylesheet" href="@versionedAsset('css/document-viewer.css')">
<div class="cc-page">
    <div class="cc-page-links">
        <a class="cc-back" href="{{ route($isOwner ? 'student_org.proposals' : ($isCsa ? 'projects.csa_review' : 'projects.tracking.index')) }}"><x-ui-icon name="arrow-left" :size="16" /> {{ $isOwner ? 'Back to My Proposals' : ($isCsa ? 'Back to compliance review' : 'Back to proposal tracking') }}</a>
        <a class="cc-button cc-button--small" href="{{ route('projects.tracking.show', $project) }}"><x-ui-icon name="clock" :size="16" /> View proposal tracking and history</a>
    </div>
    <header class="cc-heading">
        <div><span class="cc-reference">{{ $project->reference() }}</span><h1>{{ $project->title }}</h1><p>{{ $project->creator?->organization_name ?: $project->creator?->name }}</p></div>
        <span class="cc-status cc-status--{{ $project->csa_state }}">{{ $project->status === 'csa_cleared' ? 'CSA cleared' : ($project->status === 'approved' ? 'CELP endorsed · '.$project->csaStatusLabel() : $project->trackingStatusLabel()) }}</span>
    </header>
    @include('projects.compliance.partials.tabs', ['activeTab' => 'compliance'])
    @include('projects.compliance.partials.feedback')
    @if($isCsa && ! $isCurrentCsaAssignee)
        <div class="cc-notice cc-notice--neutral"><x-ui-icon name="users" :size="18" /><span>This compliance stage is assigned to another CSA reviewer. Your account remains active and this proposal stays available for reference, but only the assigned reviewer can update its checklist or make a decision. <a href="{{ route('workflow-assignments.index') }}">View current assignments</a>.</span></div>
    @endif
    @if($submission && ! $isCurrent)
        <div class="cc-notice cc-notice--neutral"><x-ui-icon name="clock" :size="18" /><span>You are viewing the saved record for version {{ $submission->version }}. <a href="{{ route('projects.csa_compliance.show', $project) }}">Return to the current checklist</a>.</span></div>
    @endif
    @if($project->trashed())<div class="cc-notice cc-notice--neutral"><x-ui-icon name="archive" :size="18" /><span>This proposal is archived. Its documents and review history are kept here for reference.</span></div>@endif

    <div class="cc-grid">
        <div class="cc-main">
            <section class="cc-card" aria-labelledby="compliance-title">
                <div class="cc-section-head"><div><h2 id="compliance-title">CSA compliance</h2><p class="cc-intro">{{ $canReview ? 'Review the submitted documents before granting final clearance.' : 'Submit the required documents for CSA clearance.' }}</p></div>@if($submission)<span>Version {{ $submission->version }}@if($isCurrent) &middot; {{ $submission->label() }}@endif</span>@endif</div>

                @if(! $submission)
                    <div class="cc-empty">
                        <x-ui-icon :name="$project->status === 'approved' ? 'clipboard' : 'shield'" :size="30" />
                        @if($project->status === 'approved' && ! $project->trashed())
                            <h3>Prepare the CSA checklist</h3><p>The endorsed proposal and its review record will be kept with this compliance submission.</p>
                            @if($isOwner || $canManage)<form method="POST" action="{{ route('projects.csa_compliance.start', $project) }}">@csrf<button class="cc-button cc-button--primary" type="submit"><x-ui-icon name="clipboard" :size="17" /> Prepare checklist</button></form>@endif
                        @elseif($project->status === 'csa_cleared')
                            <h3>CSA clearance is recorded</h3><p>This activity was cleared before the compliance checklist was introduced. Its existing clearance and proposal history are retained.</p>
                        @else
                            <h3>CELP endorsement comes first</h3><p>The CSA checklist becomes available after the CELP Head endorses this proposal.</p>
                        @endif
                    </div>
                @else
                    @if($submission->review_comments && in_array($submission->status, ['changes_requested', 'amendment_required'], true))
                        <div class="cc-notice cc-notice--warning"><x-ui-icon name="circle-help" :size="18" /><div><strong>{{ $submission->status === 'amendment_required' ? 'Proposal amendment requested' : 'CSA requested an update' }}</strong><p style="white-space:pre-line">{{ $submission->review_comments }}</p></div></div>
                    @elseif($submission->review_comments && in_array($submission->status, ['awaiting_signed_loi', 'signed_loi_submitted', 'signed_loi_correction', 'cleared'], true))
                        <div class="cc-notice cc-notice--neutral"><x-ui-icon name="mail-open" :size="18" /><div><strong>Message from CSA</strong><p style="white-space:pre-line">{{ $submission->review_comments }}</p></div></div>
                    @endif
                    @if($project->csa_state === 'submitted' && $isOwner && $isCurrent)<div class="cc-notice cc-notice--neutral"><x-ui-icon name="clock" :size="18" /><span>Your documents are with CSA for review. You can update them if CSA requests corrections.</span></div>@endif
                    @if($submission->submitted_at === null && ! $isOwner)<div class="cc-notice cc-notice--neutral"><x-ui-icon name="lock" :size="18" /><span>Draft attachments become available to reviewers after submission.</span></div>@endif

                    @if($canEdit || $canReview)
                        <form method="POST" action="{{ route($canEdit ? 'projects.csa_compliance.save' : 'projects.csa_compliance.review', $project) }}" data-confirm-processing data-confirm-navigation data-confirm-title="Leave this checklist?" data-confirm-body="You have unsaved changes. Save your draft or review before leaving." data-confirm-ok="Leave page" data-confirm-cancel="Keep editing" @if($canEdit) enctype="multipart/form-data" data-cc-upload-form data-max-file-bytes="{{ $uploadLimits['file_bytes'] }}" data-max-post-bytes="{{ $uploadLimits['post_bytes'] }}" data-max-files="{{ $uploadLimits['files'] }}" @endif>
                            @csrf<input type="hidden" name="edit_token" value="{{ $submission->edit_token }}">
                    @endif

                    @if($requirements->isEmpty())
                        <div class="cc-empty"><x-ui-icon name="clipboard" :size="28" /><h3>{{ $isCsa ? 'Set this activity’s requirements' : 'Waiting for the CSA checklist' }}</h3><p>{{ $isCsa ? 'Add the documents this activity needs below, or configure a standard checklist for future endorsements.' : 'CSA has not published the document checklist for this activity yet. You will be notified when requirements are added.' }}</p>@if($canManage)<a href="{{ route('csa.requirements.index') }}">Manage the standard checklist</a>@endif</div>
                    @else
                    <table class="cc-table">
                        <caption class="cc-sr-only">CSA requirements and attachments for {{ $project->reference() }}</caption>
                        <thead><tr><th scope="col">Document</th><th scope="col">Status</th><th scope="col">Attachment</th><th scope="col">{{ $canReview ? 'Review' : 'Action' }}</th></tr></thead>
                        <tbody>
                            @foreach($requirements as $requirement)
                                @php($document = $documents->get($requirement->id))
                                <tr id="cc-row-{{ $requirement->id }}">
                                    <td>
                                        <div @class(['cc-document-title', 'is-accepted' => $document?->review_status === 'accepted'])><x-ui-icon :name="$document?->review_status === 'accepted' ? 'check-circle' : 'file'" :size="18" /> {{ $requirement->title }}</div>
                                        @if($requirement->instructions)<span class="cc-document-info">{{ $requirement->instructions }}</span>@endif
                                        <div class="cc-document-meta"><span>{{ $requirement->is_required ? 'Required' : 'Optional' }}</span>@if($requirement->due_date)<strong>Due {{ $requirement->due_date->format('M j, Y') }} PHT</strong>@endif @if($requirement->template_id)<a class="cc-form-link" href="{{ route('csa.requirements.form', $requirement) }}"><x-ui-icon name="download" :size="12" /> Download form</a>@endif</div>
                                        <p id="cc-error-{{ $requirement->id }}" class="cc-upload-error" data-cc-error="documents.{{ $requirement->id }}" role="alert" @if(! $errors->has('documents.'.$requirement->id)) hidden @endif>{{ $errors->first('documents.'.$requirement->id) }}</p>
                                    </td>
                                    <td data-label="Status"><span class="cc-status cc-status--{{ $document?->review_status }}">{{ $document?->label() ?? 'Not submitted' }}</span>@if($document?->review_comments)<span class="cc-review-note">{{ $document->review_comments }}</span>@endif</td>
                                    <td data-label="Attachment">
                                        @if($document)
                                            <span class="cc-file-name">{{ $document->original_name }}</span><span class="cc-file-meta">{{ number_format(($document->file_size ?? 0) / 1024) }} KB</span>
                                            <div class="cc-file-actions"><a href="{{ route('csa.documents.preview', $document) }}" aria-label="Preview {{ $document->original_name }}"><x-ui-icon name="eye" :size="14" /> Preview</a><a href="{{ route('csa.documents.download', $document) }}" aria-label="Download {{ $document->original_name }}"><x-ui-icon name="download" :size="14" /> Download</a></div>
                                        @else<span class="cc-dash">&mdash;</span>@endif
                                    </td>
                                    <td data-label="{{ $canReview ? 'Review' : 'Action' }}">
                                        @if($canEdit)
                                            <div class="cc-upload-actions"><label class="cc-button cc-button--small cc-file-picker"><x-ui-icon name="paperclip" :size="14" /> {{ $document ? 'Replace' : 'Attach' }}<input id="cc-file-{{ $requirement->id }}" type="file" name="documents[{{ $requirement->id }}]" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip" aria-label="Attach {{ $requirement->title }}" aria-describedby="cc-error-{{ $requirement->id }} selected-{{ $requirement->id }}" @if($errors->has('documents.'.$requirement->id)) aria-invalid="true" @endif data-cc-file="selected-{{ $requirement->id }}" data-requirement-id="{{ $requirement->id }}" data-document-title="{{ $requirement->title }}"></label><input type="hidden" name="selected_documents[{{ $requirement->id }}]" data-cc-selected="{{ $requirement->id }}" disabled><button type="button" class="cc-button cc-button--small cc-preview-selected" data-cc-preview-trigger="cc-file-{{ $requirement->id }}" data-cc-preview-requirement="{{ $requirement->title }}" hidden><x-ui-icon name="eye" :size="14" /> Preview new file</button><span class="cc-selected-file" id="selected-{{ $requirement->id }}" aria-live="polite"></span></div>
                                        @elseif($canReview && $document)
                                            <div class="cc-review-control"><label class="cc-sr-only" for="decision-{{ $document->id }}">Review {{ $requirement->title }}</label><select id="decision-{{ $document->id }}" name="decisions[{{ $document->id }}][status]"><option value="pending" @selected($document->review_status === 'pending')>Awaiting review</option><option value="accepted" @selected($document->review_status === 'accepted')>Accept document</option><option value="needs_correction" @selected($document->review_status === 'needs_correction')>Needs correction</option></select><label class="cc-sr-only" for="note-{{ $document->id }}">Correction instructions for {{ $requirement->title }}</label><textarea id="note-{{ $document->id }}" name="decisions[{{ $document->id }}][comments]" maxlength="2000" placeholder="Note (required for corrections)">{{ $document->review_comments }}</textarea></div>
                                        @else<span class="cc-dash">&mdash;</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif

                    @if($canEdit)
                        <div class="cc-footer"><div class="cc-footer-note"><x-ui-icon name="circle-help" :size="16" /><span>Attach every required document before submitting. Saved drafts stay with your organization.</span></div><div class="cc-footer-actions"><button class="cc-button" name="action" value="save" type="submit">Save draft</button><button class="cc-button cc-button--primary" name="action" value="submit" type="submit" @disabled($requirements->isEmpty())><x-ui-icon name="send" :size="17" /> Submit for CSA clearance</button></div></div>
                        <p class="cc-help">PDF, Word, Excel, images, or ZIP &middot; Up to 5 MB per document.
                            This server accepts {{ $uploadLimits['files'] }} files per request{{ $uploadLimits['post_bytes'] ? ', up to '.app(\App\Support\CsaUploadLimits::class)->label($uploadLimits['post_bytes']).' total' : '' }}.
                            Save smaller batches as drafts if needed.</p>
                    @elseif($canReview)
                        <div class="cc-field cc-review-comments"><label for="csa-review-comments">Message to the project initiator</label><textarea id="csa-review-comments" name="comments" maxlength="2000" required placeholder="Tell the project initiator what to do next. Example: Print the LOI, obtain the required signatures, attach a photo, and upload it for final verification.">{{ old('comments') }}</textarea></div>
                        <div class="cc-footer"><div class="cc-footer-note"><span>Accept all required documents. The accepted Letter of Intent will be identified automatically and this message will guide the project initiator.</span></div><div class="cc-footer-actions"><button class="cc-button" type="submit" name="action" value="save_review">Save review</button><button class="cc-button cc-button--warning" type="submit" name="action" value="request_documents">Request corrections</button><button class="cc-button cc-button--primary" type="submit" name="action" value="accept_initial">Accept initial documents</button></div></div>
                    @else
                        <div class="cc-footer"><div class="cc-footer-note"><x-ui-icon name="shield" :size="16" /><span>{{ $project->status === 'csa_cleared' ? 'CSA clearance is complete. This submission is kept as the approved record.' : 'CELP endorsements remain recorded while compliance documents are reviewed.' }}</span></div></div>
                    @endif
                    @if($canEdit || $canReview)</form>@endif

                    @if($submission)
                    <section class="cc-loi-sample" aria-labelledby="sample-loi-title">
                        <div class="cc-loi-sample-heading">
                            <span class="cc-loi-icon"><x-ui-icon name="file" :size="20" /></span>
                            <div><span class="cc-loi-eyebrow">Provided by CSA · Optional</span><h2 id="sample-loi-title">Sample Letter of Intent</h2><p>Use this sample as a guide when preparing your signed LOI. It is not required.</p></div>
                        </div>
                        @if($sampleLoiDocument)
                            <div class="cc-loi-sample-file">
                                <span class="cc-file-name">{{ $sampleLoiDocument->original_name }}</span>
                                <div class="cc-loi-sample-actions">
                                    <a class="cc-button cc-button--small" href="{{ route('csa.documents.preview', $sampleLoiDocument) }}"><x-ui-icon name="eye" :size="15" /> Preview sample</a>
                                    <a class="cc-button cc-button--small" href="{{ route('csa.documents.download', $sampleLoiDocument) }}"><x-ui-icon name="download" :size="15" /> Download sample</a>
                                </div>
                            </div>
                        @elseif($loiTemplate && $loiRequirement)
                            <div class="cc-loi-sample-file">
                                <span class="cc-file-name">{{ $loiTemplate->original_name }}</span>
                                <div class="cc-loi-sample-actions">
                                    <a class="cc-button cc-button--small" href="{{ route('templates.preview', $loiRequirement->template_id) }}"><x-ui-icon name="eye" :size="15" /> Preview sample</a>
                                    <a class="cc-button cc-button--small" href="{{ route('csa.requirements.form', $loiRequirement) }}"><x-ui-icon name="download" :size="15" /> Download sample</a>
                                </div>
                            </div>
                        @else
                            <p class="cc-loi-sample-empty">No sample provided by CSA for this project.</p>
                        @endif

                        @if($canManageLoiTemplate)
                        <form class="cc-loi-upload cc-loi-sample-upload" method="POST" enctype="multipart/form-data" action="{{ route('projects.csa_compliance.loi_template', $project) }}">
                            @csrf
                            <input type="hidden" name="edit_token" value="{{ $submission->edit_token }}">
                            <div class="cc-loi-upload-copy">
                                <label for="loi-template-file">{{ $sampleLoiDocument || $loiTemplate ? 'Replace the sample LOI' : 'Provide a sample LOI' }}</label>
                                <p id="loi-template-help">Optional reference for the project initiator. PDF, Word or Excel, up to 10 MB.</p>
                                <input id="loi-template-file" name="loi_template" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx" aria-describedby="loi-template-help" required>
                                @error('loi_template')<span class="cc-upload-error" role="alert">{{ $message }}</span>@enderror
                            </div>
                            <button class="cc-button cc-button--primary" type="submit"><x-ui-icon name="cloud-upload" :size="16" /> {{ $sampleLoiDocument || $loiTemplate ? 'Replace sample LOI' : 'Upload sample LOI' }}</button>
                        </form>
                        @endif
                    </section>
                    @endif

                    @if($loiReview)
                    <section class="cc-loi" aria-labelledby="signed-loi-title">
                        @php($loiState = $submission->status)
                        @php($loiDone = $loiState === 'cleared')
                        @php($loiSubmitted = in_array($loiState, ['signed_loi_submitted', 'cleared'], true))
                        <div class="cc-loi-heading"><span class="cc-loi-icon"><x-ui-icon name="file" :size="21" /></span><div><span class="cc-loi-eyebrow">CSA clearance</span><h2 id="signed-loi-title">Signed Letter of Intent</h2><p>Follow the instructions below to complete the final verification.</p></div></div>
                        <ol class="cc-loi-steps" aria-label="CSA clearance progress">
                            <li class="is-complete"><span class="cc-loi-step-number">1</span><span><strong>Document review</strong><small>Complete</small></span></li>
                            <li @class(['is-complete' => $loiSubmitted, 'is-current' => ! $loiSubmitted && ! $loiDone])><span class="cc-loi-step-number">2</span><span><strong>Signed LOI</strong><small>{{ $loiState === 'signed_loi_correction' ? 'Correction requested' : ($loiSubmitted ? 'Submitted' : 'Awaiting upload') }}</small></span></li>
                            <li @class(['is-complete' => $loiDone, 'is-current' => $loiSubmitted && ! $loiDone])><span class="cc-loi-step-number">3</span><span><strong>Final verification</strong><small>{{ $loiDone ? 'Complete' : 'Pending' }}</small></span></li>
                        </ol>
                        <div class="cc-loi-actions">
                            @if($loiReview->signedDocument)
                                <span class="cc-file-name">Submitted signed LOI: {{ $loiReview->signedDocument->original_name }}</span>
                                <a class="cc-button cc-button--small" href="{{ route('csa.documents.preview', $loiReview->signedDocument) }}"><x-ui-icon name="eye" :size="15" /> Preview signed LOI</a>
                                <a class="cc-button cc-button--small" href="{{ route('csa.documents.download', $loiReview->signedDocument) }}"><x-ui-icon name="download" :size="15" /> Download signed LOI</a>
                            @endif
                        </div>
                        @if($loiReview->correction_reason)<div class="cc-notice cc-notice--warning">{{ $loiReview->correction_reason }}</div>@endif
                        @if($isCurrent && $isOwner && $project->status === 'approved' && in_array($project->csa_state, ['awaiting_signed_loi', 'signed_loi_correction', 'signed_loi_submitted'], true))
                        <form class="cc-loi-upload" method="POST" enctype="multipart/form-data" action="{{ route('projects.csa_compliance.signed_loi', $project) }}">
                            @csrf
                            <input type="hidden" name="edit_token" value="{{ $submission->edit_token }}">
                            <div class="cc-loi-upload-copy">
                                <label for="signed-loi-file">{{ $loiReview->signedDocument ? 'Replace the submitted signed letter' : 'Upload the signed letter' }}</label>
                                @if($project->csa_state === 'signed_loi_submitted')
                                    <p id="signed-loi-help">CSA is reviewing this LOI. Replacing it submits the new file for verification.</p>
                                @else
                                    <p id="signed-loi-help">Choose a PDF, Word document or image, up to 5 MB.</p>
                                @endif
                                <input id="signed-loi-file" name="signed_loi" type="file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.webp" aria-describedby="signed-loi-help" required>
                            </div>
                            <button class="cc-button cc-button--primary" type="submit"><x-ui-icon name="send" :size="16" /> {{ $loiReview->signedDocument ? 'Replace submitted LOI' : 'Submit signed LOI' }}</button>
                        </form>
                        @elseif($isCurrent && $isCurrentCsaAssignee && $project->status === 'approved' && $project->csa_state === 'signed_loi_submitted')
                        <form method="POST" action="{{ route('projects.csa_compliance.final_verification', $project) }}">@csrf<input type="hidden" name="edit_token" value="{{ $submission->edit_token }}"><div class="cc-field"><label for="loi-correction">Reason if requesting a corrected LOI</label><textarea id="loi-correction" name="reason" maxlength="2000"></textarea></div><label><input type="checkbox" name="signature_verified" value="1"> I verified the signature and signatory.</label><br><label><input type="checkbox" name="printed_received" value="1"> I confirm receipt of the required printed copies.</label><div class="cc-footer"><button class="cc-button cc-button--warning" name="action" value="correct">Request corrected LOI</button><button class="cc-button cc-button--primary" name="action" value="clear">Grant final clearance</button></div></form>
                        @elseif($project->csa_state === 'signed_loi_submitted')<p>Signed LOI submitted · Awaiting CSA verification.</p>@endif
                    </section>
                    @endif

                    @if($canChangeRequirements && $requirements->isNotEmpty())
                        <details class="cc-disclosure"><summary><x-ui-icon name="pencil" :size="17" /> Correct Required/Optional settings</summary>
                            <p class="cc-help">Changes here apply only to this activity. If a missing document becomes required during review, the checklist returns to the initiator for submission.</p>
                            @foreach($requirements as $requirement)
                                <details class="cc-requirement-edit"><summary>{{ $requirement->title }} <span class="cc-status">{{ $requirement->is_required ? 'Required' : 'Optional' }}</span></summary>
                                    <form method="POST" action="{{ route('projects.csa_compliance.requirements.update', [$project, $requirement]) }}">@csrf @method('PATCH')
                                        <input type="hidden" name="edit_token" value="{{ $currentSubmission->edit_token }}">
                                        <div class="cc-field-grid">
                                            <div class="cc-field cc-full"><label for="requirement-{{ $requirement->id }}-required">Required for clearance</label><select id="requirement-{{ $requirement->id }}-required" name="is_required"><option value="1" @selected($requirement->is_required)>Required</option><option value="0" @selected(! $requirement->is_required)>Optional</option></select></div>
                                            <div class="cc-field cc-full"><label for="requirement-{{ $requirement->id }}-reason">Reason for change</label><textarea id="requirement-{{ $requirement->id }}-reason" name="change_reason" required maxlength="2000" placeholder="Tell the initiator why this setting is changing."></textarea></div>
                                        </div>
                                        <div class="cc-footer"><button class="cc-button cc-button--small" type="submit">Save Required/Optional setting</button></div>
                                    </form>
                                </details>
                            @endforeach
                        </details>
                    @endif
                    @if($canManage && $currentSubmission)
                        <form method="POST" action="{{ route('projects.csa_compliance.apply_standard', $project) }}" class="cc-disclosure">@csrf<input type="hidden" name="edit_token" value="{{ $currentSubmission->edit_token }}"><div class="cc-inline-actions"><button class="cc-button cc-button--small" type="submit"><x-ui-icon name="clipboard" :size="15" /> Add standard requirements</button><a class="cc-button cc-button--small" href="{{ route('csa.requirements.index') }}">Manage standard checklist</a></div><p class="cc-help">Add newly published standard items to this activity. Existing requirements and document reviews are kept.</p></form>
                        <details class="cc-disclosure"><summary><x-ui-icon name="plus" :size="17" /> Request another document</summary>
                            <form method="POST" action="{{ route('projects.csa_compliance.requirements', $project) }}">@csrf<input type="hidden" name="edit_token" value="{{ $currentSubmission->edit_token }}">
                                @include('projects.compliance.partials.requirement-fields', ['prefix' => 'additional', 'additional' => true, 'item' => null])
                                <div class="cc-footer"><div class="cc-footer-note">This request goes directly to the initiator. CELP endorsements are preserved.</div><button class="cc-button" type="submit"><x-ui-icon name="send" :size="16" /> Send requirement request</button></div>
                            </form>
                        </details>
                    @endif
                @endif
            </section>

            @if($canManage && $currentSubmission)
                <details class="cc-card cc-amendment"><summary>Does the endorsed activity itself need to change?</summary><div class="cc-disclosure">
                    <h3>Request a proposal amendment</h3><p>Use this for changes to the activity’s scope, date, venue, or budget. The PI must revise the proposal and obtain a new CELP endorsement. Additional compliance documents belong in the checklist above.</p>
                    <form method="POST" action="{{ route('projects.csa_compliance.review', $project) }}" data-confirm data-confirm-processing data-confirm-title="Return for proposal amendment?" data-confirm-body="The initiator must revise {name} and obtain a new CELP endorsement. Previous documents and decisions will remain in the history." data-confirm-name="{{ $project->title }}" data-confirm-ok="Confirm amendment request" data-confirm-cancel="Keep reviewing" data-confirm-tone="warning">@csrf<input type="hidden" name="edit_token" value="{{ $currentSubmission->edit_token }}"><input type="hidden" name="action" value="amendment"><div class="cc-field"><label for="amendment-reason">What must change in the proposal?</label><textarea id="amendment-reason" name="comments" required maxlength="2000"></textarea></div><div class="cc-footer"><button class="cc-button cc-button--warning" type="submit"><x-ui-icon name="restore" :size="16" /> Return for proposal amendment</button></div></form>
                </div></details>
            @endif

            @if($project->status === 'returned_by_csa' && $isOwner && ! $project->trashed())<div class="cc-notice cc-notice--warning cc-amendment"><x-ui-icon name="pencil" :size="18" /><div><strong>Revise the proposal for a new CELP review.</strong><p>The previous endorsement and CSA submissions remain in the history.</p><a class="cc-button cc-button--small" href="{{ route('projects.edit', $project) }}">Revise proposal</a></div></div>@endif
        </div>

        <aside class="cc-aside">
            <section class="cc-card" aria-labelledby="submission-history-title"><h2 id="submission-history-title">Submission history</h2>
                <ol class="cc-timeline">
                    @forelse($history->reject(fn($event) => $event->action === 'project.csa_review_saved')->take(-8) as $event)
                        @php($isRequest = in_array($event->action, ['project.returned', 'project.csa_documents_requested', 'project.csa_requirement_requested'], true))
                        <li @class(['is-request' => $isRequest, 'is-complete' => ! $isRequest])><span class="cc-timeline-marker"><x-ui-icon :name="$isRequest ? 'circle-help' : 'check-circle'" :size="13" /></span><div><strong>{{ $tracking->eventLabel($event->action, $event->context['to_status'] ?? null) }}</strong><small>{{ $event->actor_name }}</small><time datetime="{{ $event->created_at?->toIso8601String() }}">{{ $event->created_at?->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT</time>@if($event->action === 'project.csa_requirement_updated')<p>{{ $event->context['comments'] }}</p>@elseif($event->context['requirement_title'] ?? null)<p>{{ $event->context['requirement_title'] }}</p>@endif</div></li>
                    @empty<li><span class="cc-timeline-marker"><x-ui-icon name="clock" :size="12" /></span><div><strong>Earlier history is unavailable</strong><small>Only recorded actions are shown.</small></div></li>@endforelse
                    <li><span class="cc-timeline-marker"><x-ui-icon name="shield" :size="12" /></span><div><strong>CSA clearance</strong><small>{{ $project->status === 'csa_cleared' ? 'Clearance complete' : $project->csaStatusLabel() }}</small></div></li>
                </ol>
                <a class="cc-history-link" href="{{ route('projects.tracking.show', $project) }}">View complete proposal history</a>
            </section>
            @if($versions->isNotEmpty())<section class="cc-card"><h2>Submission versions</h2><ul class="cc-version-list">@foreach($versions as $version)<li><a href="{{ route('projects.csa_compliance.show', ['project' => $project, 'version' => $version->version]) }}" @if($submission?->id === $version->id) aria-current="page" @endif>Version {{ $version->version }}</a> <span class="cc-status cc-status--{{ $version->status }}">{{ $version->label() }}</span><small>{{ $version->submitted_at ? $version->submitted_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A').' PHT' : 'Not submitted' }}</small></li>@endforeach</ul></section>@endif
            @if($submission)<section class="cc-card cc-endorsement"><h2>CELP-endorsed proposal</h2><p>The proposal files recorded for this endorsement are preserved here.</p>@forelse($endorsedDocuments as $endorsed)<div class="cc-endorsement-file"><span class="cc-file-name">{{ $endorsed->original_name }}</span><div class="cc-file-actions"><a href="{{ route('csa.documents.preview', $endorsed) }}" aria-label="Preview {{ $endorsed->original_name }}"><x-ui-icon name="eye" :size="14" /> Preview</a><a href="{{ route('csa.documents.download', $endorsed) }}" aria-label="Download {{ $endorsed->original_name }}"><x-ui-icon name="download" :size="14" /> Download</a></div></div>@empty<p>No proposal attachment was recorded for this endorsement.</p>@endforelse</section>@endif
        </aside>
    </div>
 </div>
<dialog class="cc-preview-dialog" data-cc-preview-dialog aria-labelledby="cc-preview-title">
    <div class="cc-preview-shell">
        <header class="cc-preview-header">
            <div>
                <span class="cc-reference">DOCUMENT PREVIEW</span>
                <h2 id="cc-preview-title" data-cc-preview-title>Preview</h2>
            </div>
            <button type="button" class="cc-preview-close" data-cc-preview-close aria-label="Close preview">&times;</button>
        </header>
        <div class="cc-preview-meta" aria-label="Selected document details">
            <span class="cc-status" data-cc-preview-kind></span>
            <span data-cc-preview-requirement></span>
        </div>
        <div class="cc-preview-loading" data-cc-preview-loading role="status" aria-live="polite">
            <span class="tpl-viewer-spinner" aria-hidden="true"></span>
            <span>Loading document preview...</span>
        </div>
        <div class="cc-preview-stage" data-cc-preview-stage hidden>
            <div class="cc-preview-paper">
                <div data-cc-preview-docx-styles aria-hidden="true"></div>
                <div class="tpl-viewer-docx-body" data-cc-preview-docx-body hidden></div>
                <iframe class="tpl-viewer-native" data-cc-preview-pdf title="PDF preview" hidden></iframe>
                <img class="tpl-viewer-image" data-cc-preview-image alt="Selected image preview" hidden>
                <div class="tpl-viewer-spreadsheet" data-cc-preview-spreadsheet hidden></div>
            </div>
        </div>
        <div class="cc-preview-error" data-cc-preview-error role="alert" hidden>
            <x-ui-icon name="circle-help" :size="22" />
            <p data-cc-preview-error-message>We could not render this file in the browser.</p>
        </div>
    </div>
</dialog>

@vite('resources/js/csa-compliance.js')
@endsection
