@extends('layouts.admin')
@section('title', 'Proposal Tracking')
@section('subtitle', $project->reference())

@section('content')
    <link rel="stylesheet" href="{{ asset('css/proposal-tracking.css') }}?v={{ substr(md5_file(public_path('css/proposal-tracking.css')), 0, 12) }}">
    <div class="pt-page">
        <a class="pt-back" href="{{ route('projects.tracking.index') }}"><x-ui-icon name="arrow-left" :size="17" /> Back to proposal tracking</a>
        <header class="pt-header pt-header--detail">
            <div><span class="pt-eyebrow">{{ $project->reference() }}</span><h1>{{ $project->title }}</h1><p>{{ $project->creator?->organization_name ?: ($project->creator?->name ?? 'Unknown initiator') }} @if($project->creator?->organization_name) · {{ $project->creator->name }} @endif</p></div>
            @include('projects.tracking.partials.status', ['project' => $project])
        </header>

        <section class="pt-next pt-next--{{ $project->trackingTone() }}" aria-label="Current status and next step">
            <div class="pt-next-icon"><x-ui-icon :name="$project->status === 'csa_cleared' ? 'check-circle' : ($project->trackingTone() === 'returned' ? 'arrow-left' : 'send')" :size="25" /></div>
            <div><span class="pt-eyebrow">{{ $project->status === 'csa_cleared' ? 'Review complete' : 'Next responsible office' }}</span><h2>{{ $project->nextOffice() }}</h2><p>{{ $project->nextAction() }}</p></div>
            @if($canAct)<a class="pt-button pt-button--primary" href="{{ route('projects.show_review', $project) }}"><x-ui-icon name="clipboard" :size="17" /> Open {{ \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] }}</a>@elseif($canResubmit)<a class="pt-button pt-button--primary" href="{{ route('projects.edit', $project) }}"><x-ui-icon name="pencil" :size="17" /> Revise and resubmit</a>@else<span class="pt-readonly"><x-ui-icon name="eye" :size="16" /> Tracking view</span>@endif
        </section>
        @if(str_starts_with($project->status, 'returned_by_') && filled($project->review_comments))
            <div class="pt-notice pt-notice--returned"><strong>Changes requested</strong><p class="pt-remarks">{{ $project->review_comments }}</p></div>
        @endif

        @php
            $stageIndex = match ($project->status) {
                'submitted', 'returned_by_secretary' => 0,
                'endorsed_by_secretary', 'returned_by_coordinator' => 1,
                'endorsed_by_coordinator', 'returned_by_celp_head' => 2,
                'approved', 'returned_by_csa' => 3,
                'csa_cleared' => 4,
                default => -1,
            };
            $returned = str_starts_with($project->status, 'returned_by_');
            $roleNames = ['celp_secretary' => 'CELP Secretary', 'coordinator' => 'CELP Coordinator', 'celp_head' => 'CELP Head', 'csa_director' => 'CSA Director', 'student_org' => 'Project initiator', 'college_department' => 'Project initiator'];
        @endphp
        <section class="pt-card pt-workflow" aria-labelledby="workflow-title">
            <div class="pt-section-heading"><div><h2 id="workflow-title">Current review cycle</h2><p>Returned proposals restart with the Secretary after resubmission.</p></div></div>
            <ol class="pt-stages">
                @foreach(['Secretary endorsement', 'Coordinator endorsement', 'CELP Head approval', 'CSA clearance'] as $stage)
                    <li @class(['pt-stage', 'pt-stage--done' => $loop->index < $stageIndex, 'pt-stage--current' => $loop->index === $stageIndex, 'pt-stage--returned' => $returned && $loop->index === $stageIndex]) @if($loop->index === $stageIndex) aria-current="step" @endif>
                        <span class="pt-stage-number">@if($loop->index < $stageIndex)<x-ui-icon name="check-circle" :size="20" />@else{{ $loop->iteration }}@endif</span><div><strong>{{ $stage }}</strong><span>{{ $loop->index < $stageIndex ? 'Passed' : ($loop->index === $stageIndex ? ($returned ? 'Returned for revision' : 'Awaiting review') : 'Pending') }}</span></div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="pt-detail-grid">
            <section class="pt-card" aria-labelledby="history-title">
                <div class="pt-section-heading"><div><h2 id="history-title"><x-ui-icon name="clock" :size="20" /> Proposal history</h2><p>Recorded actions from submission through final clearance.</p></div><span class="pt-count">{{ $history->count() }} events</span></div>
                @unless($history->contains('action', 'project.submitted'))
                    <div class="pt-notice"><strong>Earlier history is incomplete</strong><p>Only recorded events are shown. Reviewer names and decision dates for missing steps are unavailable.</p></div>
                @endunless
                <ol class="pt-timeline">
                    @forelse($history as $entry)
                        @php($eventStatus = $entry->context['to_status'] ?? null)
                        <li @class(['pt-event', 'pt-event--returned' => $entry->action === 'project.returned', 'pt-event--cleared' => $eventStatus === 'csa_cleared'])>
                            <span class="pt-event-dot"><x-ui-icon :name="$entry->action === 'project.returned' ? 'arrow-left' : ($entry->action === 'project.resubmitted' ? 'restore' : 'check-circle')" :size="17" /></span>
                            <div class="pt-event-heading"><h3>{{ $tracking->eventLabel($entry->action, $eventStatus) }}</h3>@if($entry->created_at)<time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('M d, Y · g:i A T') }}</time>@else<span>Date not recorded</span>@endif</div>
                            <p class="pt-event-actor">{{ $entry->actor_name ?: 'Reviewer not recorded' }}@if($entry->actor_role)<span> · {{ $roleNames[$entry->actor_role] ?? ucwords(str_replace('_', ' ', $entry->actor_role)) }}</span>@endif</p>
                            @if(filled($entry->context['comments'] ?? null))<blockquote class="pt-remarks">{{ $entry->context['comments'] }}</blockquote>@endif
                            @if(filled($entry->context['previous_return_comments'] ?? null))<div class="pt-previous-remarks"><strong>Previous return reason</strong><p class="pt-remarks">{{ $entry->context['previous_return_comments'] }}</p></div>@endif
                        </li>
                    @empty
                        <li class="pt-empty"><x-ui-icon name="clock" :size="30" /><p>No workflow events were recorded for this proposal.</p></li>
                    @endforelse
                </ol>
            </section>
            <aside class="pt-detail-aside">
                <section class="pt-card" aria-labelledby="details-title">
                    <div class="pt-section-heading"><h2 id="details-title">Proposal details</h2></div>
                    <dl class="pt-details"><div><dt>Reference</dt><dd>{{ $project->reference() }}</dd></div><div><dt>Initiator</dt><dd>{{ $project->creator?->name ?? 'Not recorded' }}</dd></div><div><dt>Submitted</dt><dd>{{ $project->created_at?->format('M d, Y · g:i A T') ?? 'Not recorded' }}</dd></div><div><dt>Last update</dt><dd>{{ $project->updated_at?->format('M d, Y · g:i A T') ?? 'Not recorded' }}</dd></div></dl>
                    @if($project->description)<div class="pt-description"><h3>Description</h3><p>{{ $project->description }}</p></div>@endif
                </section>
                <section class="pt-card" aria-labelledby="attachments-title">
                    <div class="pt-section-heading"><h2 id="attachments-title"><x-ui-icon name="paperclip" :size="19" /> Current attachments</h2><span class="pt-count">{{ $project->attachments->count() }}</span></div>
                    <div class="pt-documents">
                        @forelse($project->attachments as $attachment)
                            <div class="pt-document"><x-document-type-icon :file-name="$attachment->file_name" :size="35" /><div><strong>{{ $attachment->file_name }}</strong><div class="pt-document-actions"><a href="{{ route('projects.attachments.preview', ['attachment' => $attachment, 'from' => 'tracking']) }}"><x-ui-icon name="eye" :size="15" /> Preview</a><a href="{{ route('projects.attachments.download', $attachment) }}"><x-ui-icon name="download" :size="15" /> Download</a></div></div></div>
                        @empty<p class="pt-muted">No attachments are available.</p>@endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection
