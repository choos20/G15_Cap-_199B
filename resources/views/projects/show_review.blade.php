@extends('layouts.admin')

@section('title', \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] ?? 'Proposal Review')
@section('subtitle', $project->reference())

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/project-review.css')">

    <div class="review-page">
        <a href="{{ route('projects.tracking.show', $project) }}" class="review-button" style="display:inline-flex; margin-bottom:16px; background:#fff; color:#155b43; border:1px solid #d1e1d7"><x-ui-icon name="clock" :size="17" /> View proposal tracking and history</a>
        @if($errors->any())
            <div class="review-card" role="alert" style="border-left:4px solid #b45309; color:#92400e; margin-bottom:16px;">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        <div class="review-card">
            <div class="review-header">
                <div>
                    <div class="review-title-row">
                        <span class="review-project-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14v16H5zM8 8h8M8 12h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <div>
                            <h3>{{ $project->title }}</h3>
                            <div class="review-meta">
                                <x-organization-avatar :organization="$project->creator" :size="28" />
                                <span>{{ $project->creator->organization_name ?? $project->creator->name ?? 'Unknown organization' }}</span>
                                <span class="review-meta-separator">|</span>
                                <x-ui-icon name="clock" :size="15" />
                                <span>Submitted {{ $project->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <x-proposal-workflow-status :project="$project" />
            </div>

            @if($project->description)
                <div class="review-description">{{ $project->description }}</div>
            @endif
            <div class="review-description"><strong>CSA activity category:</strong> {{ ['in_campus' => 'In-campus', 'within_province' => 'Out-campus within the province', 'outside_province' => 'Out-campus outside the province'][$project->csa_location] ?? 'Not specified (older proposal)' }}
                @if($project->csa_location)<br>Overnight or physical activity: {{ $project->csa_overnight_physical ? 'Yes' : 'No' }} · Speaker data: {{ $project->csa_has_speaker ? 'Yes' : 'No' }} · Budget applicable: {{ $project->csa_budget_applicable ? 'Yes' : 'No' }}@endif
            </div>

            <div class="review-section">
                <h4 class="review-section-heading">
                    <x-ui-icon name="paperclip" :size="18" />
                    <span>Attachments ({{ $project->attachments->count() }})</span>
                </h4>

                @if($project->attachments->isEmpty())
                    <div class="review-empty">No files were attached to this submission.</div>
                @else
                    <div class="review-attachments">
                        @foreach($project->attachments as $attachment)
                            <div class="review-attachment">
                                <div class="review-attachment-icon">
                                    <x-document-type-icon :file-name="$attachment->file_name" :size="42" />
                                </div>
                                <div class="review-attachment-info">
                                    <div class="review-attachment-name" title="{{ $attachment->file_name }}">{{ $attachment->file_name }}</div>
                                    <div class="review-attachment-meta">{{ strtoupper(pathinfo($attachment->file_name, PATHINFO_EXTENSION)) }} · {{ number_format($attachment->file_size / 1024 / 1024, 2) }} MB</div>
                                </div>
                                <div class="review-attachment-actions">
                                    <a href="{{ route('projects.attachments.preview', $attachment) }}" class="review-attachment-action review-attachment-action--preview">
                                        <x-ui-icon name="eye" :size="15" />
                                        <span>Preview</span>
                                    </a>
                                    <a href="{{ route('projects.attachments.download', $attachment) }}" class="review-attachment-action review-attachment-action--download">
                                        <x-ui-icon name="download" :size="15" />
                                        <span>Download</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="review-decision">
                @if($canAct)
                @if(auth()->user()->role === 'celp_secretary')
                    <form method="post" data-confirm-processing action="{{ route('projects.secretary_review.update', $project->id) }}">
                        @csrf
                        <label class="review-label" for="review-comments">Comments (optional)</label>
                        <textarea id="review-comments" class="review-textarea" name="comments" rows="4" placeholder="Add a comment, feedback, or instruction (optional)..."></textarea>
                        <div class="review-actions" style="margin-top:14px">
                            <button name="action" value="endorse" class="review-button review-button--primary" data-confirm data-confirm-tone="success" data-confirm-title="Endorse this proposal?" data-confirm-body="Endorse this proposal to the CELP Coordinator for review? CELP Head approval and CSA compliance clearance follow endorsement." data-confirm-note="Please ensure that all requirements have been reviewed before proceeding." data-confirm-ok="Confirm Endorsement" data-confirm-cancel="Cancel"><x-ui-icon name="check-circle" :size="16" /> {{ \App\Services\ProjectTrackingService::REVIEW_ACTIONS['celp_secretary'] }}</button>
                            <button name="action" value="return" class="review-button review-button--return" data-confirm data-confirm-tone="warning" data-confirm-title="Return this proposal?" data-confirm-body="Are you sure you want to return this proposal to the applicant for revision?" data-confirm-ok="Confirm Return" data-confirm-cancel="Cancel"><x-ui-icon name="arrow-left" :size="16" /> Return to applicant</button>
                        </div>
                    </form>
                @elseif(auth()->user()->role === 'coordinator')
                    <form method="post" data-confirm-processing action="{{ route('projects.coordinator_review.update', $project->id) }}">
                        @csrf
                        <label class="review-label" for="review-comments">Comments (optional)</label>
                        <textarea id="review-comments" class="review-textarea" name="comments" rows="4" placeholder="Add a comment, feedback, or instruction (optional)..."></textarea>
                        <div class="review-actions" style="margin-top:14px">
                            <button name="action" value="endorse" class="review-button review-button--primary" data-confirm data-confirm-tone="success" data-confirm-title="Endorse this proposal?" data-confirm-body="Endorse this proposal to the CELP Head for approval? CSA clearance follows CELP Head approval." data-confirm-note="Please ensure that all requirements have been reviewed before proceeding." data-confirm-ok="Confirm Endorsement" data-confirm-cancel="Cancel"><x-ui-icon name="check-circle" :size="16" /> {{ \App\Services\ProjectTrackingService::REVIEW_ACTIONS['coordinator'] }}</button>
                            <button name="action" value="return" class="review-button review-button--return" data-confirm data-confirm-tone="warning" data-confirm-title="Return this proposal?" data-confirm-body="Are you sure you want to return this proposal to the applicant for revision?" data-confirm-ok="Confirm Return" data-confirm-cancel="Cancel"><x-ui-icon name="arrow-left" :size="16" /> Return to applicant</button>
                        </div>
                    </form>
                @elseif(auth()->user()->role === 'celp_head')
                    <form method="post" data-confirm-processing action="{{ route('projects.celp_head_review.update', $project->id) }}">
                        @csrf
                        <label class="review-label" for="review-comments">Comments (optional)</label>
                        <textarea id="review-comments" class="review-textarea" name="comments" rows="4" placeholder="Add a comment, feedback, or instruction (optional)..."></textarea>
                        <div class="review-actions" style="margin-top:14px">
                            <button name="action" value="approve" class="review-button review-button--primary" data-confirm data-confirm-tone="success" data-confirm-title="Approve this proposal for CSA review?" data-confirm-body="Approve this proposal at the CELP Head stage and forward it to the CSA Director for compliance review? The activity may proceed after CSA clearance." data-confirm-note="Please ensure that all requirements have been reviewed before proceeding." data-confirm-ok="Confirm Approval" data-confirm-cancel="Cancel"><x-ui-icon name="check-circle" :size="16" /> {{ \App\Services\ProjectTrackingService::REVIEW_ACTIONS['celp_head'] }}</button>
                            <button name="action" value="return" class="review-button review-button--return" data-confirm data-confirm-tone="warning" data-confirm-title="Return this proposal?" data-confirm-body="Are you sure you want to return this proposal to the applicant for revision?" data-confirm-ok="Confirm Return" data-confirm-cancel="Cancel"><x-ui-icon name="arrow-left" :size="16" /> Return to applicant</button>
                        </div>
                    </form>
                @elseif(auth()->user()->role === 'csa_director')
                    <form method="post" data-confirm-processing action="{{ route('projects.csa_review.update', $project->id) }}" style="margin-bottom:14px">
                        @csrf
                        <button name="action" value="clear" class="review-button review-button--primary" data-confirm data-confirm-tone="success" data-confirm-title="Clear this proposal?" data-confirm-body="Are you sure you want to clear this proposal for compliance? The activity will be fully approved." data-confirm-note="Please ensure that all requirements have been reviewed before proceeding." data-confirm-ok="Confirm Clearance" data-confirm-cancel="Cancel"><x-ui-icon name="check-circle" :size="16" /> {{ \App\Services\ProjectTrackingService::REVIEW_ACTIONS['csa_director'] }}</button>
                    </form>
                    <form method="post" data-confirm-processing action="{{ route('projects.csa_review.update', $project->id) }}">
                        @csrf
                        <label class="review-label" for="csa-return-comments">Required return reason</label>
                        <textarea id="csa-return-comments" class="review-textarea" name="comments" rows="4" required maxlength="2000" placeholder="Explain what changes are needed before returning this proposal.">{{ old('comments') }}</textarea>
                        @error('comments')
                            <div class="review-error">{{ $message }}</div>
                        @enderror
                        <div class="review-actions" style="margin-top:14px">
                            <button name="action" value="return" class="review-button review-button--return" data-confirm data-confirm-tone="warning" data-confirm-title="Return this proposal?" data-confirm-body="Are you sure you want to return this proposal to the applicant for revision?" data-confirm-ok="Confirm Return" data-confirm-cancel="Cancel"><x-ui-icon name="arrow-left" :size="16" /> Return to applicant</button>
                        </div>
                    </form>
                @else
                    <div style="color:#52665d">You are not authorized to review this submission.</div>
                @endif
                @else
                    @if(isset($isCurrentAssignee) && ! $isCurrentAssignee)
                        <div class="review-card" style="border-left:4px solid #d8e5dc;color:#52665d;padding:14px 16px"><strong>This review stage belongs to the currently assigned reviewer.</strong><div style="margin-top:5px">Your account remains active. You can view this proposal and its history, but cannot change its review decision.</div><a href="{{ route('workflow-assignments.index') }}" style="display:inline-flex;margin-top:9px;color:#0b6a4a;font-weight:700;text-decoration:none">View workflow assignments</a></div>
                    @else
                        <div style="color:#52665d"><strong>Tracking only at this stage.</strong> {{ $project->nextAction() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
