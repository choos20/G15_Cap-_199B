@extends('layouts.admin')
@section('title', 'Proposal Tracking')
@section('subtitle', $project->reference())

@section('content')
    @php
        $isInitiator = in_array(auth()->user()?->role, ['student_org', 'college_department'], true);
        $submittedAt = $project->created_at?->copy()->timezone('Asia/Manila');
        $updatedAt = $project->updated_at?->copy()->timezone('Asia/Manila');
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
    <link rel="stylesheet" href="{{ asset('css/proposal-tracking.css') }}?v={{ substr(md5_file(public_path('css/proposal-tracking.css')), 0, 12) }}">
    <div class="pt-page pt-detail-page">
        <div class="pt-detail-topline">
            <a class="pt-back" href="{{ route($isInitiator ? 'student_org.proposals' : 'projects.tracking.index', $isInitiator && $project->trashed() ? ['archived' => 1] : []) }}"><x-ui-icon name="arrow-left" :size="17" /> {{ $isInitiator ? 'Back to My Proposals' : 'Back to proposal tracking' }}</a>
            <span class="pt-timezone"><x-ui-icon name="clock" :size="15" /> Philippine time (PHT)</span>
        </div>

        <header class="pt-header pt-header--detail">
            <div>
                <span class="pt-eyebrow"><x-ui-icon name="file" :size="16" /> {{ $project->reference() }}</span>
                <h1>{{ $project->title }}</h1>
                <p>{{ $project->creator?->organization_name ?: ($project->creator?->name ?? 'Unknown initiator') }}@if($project->creator?->organization_name)<span class="pt-header-separator"> · </span>{{ $project->creator->name }}@endif</p>
            </div>
            <div class="pt-status-summary"><span class="pt-status-label">{{ $project->trashed() ? 'Saved review status' : 'Current status' }}</span>@include('projects.tracking.partials.status', ['project' => $project])</div>
        </header>

        <section class="pt-next pt-next--{{ $project->trackingTone() }}" aria-label="Current status and next step">
            <div class="pt-next-icon"><x-ui-icon :name="$project->trashed() ? 'archive' : ($project->status === 'csa_cleared' ? 'check-circle' : ($returned ? 'arrow-left' : 'send'))" :size="25" /></div>
            <div>
                <span class="pt-eyebrow">{{ $project->trashed() ? 'Archived proposal' : ($project->status === 'csa_cleared' ? 'Review complete' : 'Next responsible office') }}</span>
                <h2>{{ $project->nextOffice() }}</h2>
                <p>{{ $project->nextAction() }}</p>
                @if($project->archived_at)<p class="pt-archived-date">Archived <time datetime="{{ $project->archived_at->toIso8601String() }}">{{ $project->archived_at->copy()->timezone('Asia/Manila')->format('M d, Y · g:i A') }} PHT</time></p>@endif
            </div>
            @if($canAct)
                <a class="pt-button pt-button--primary" href="{{ route('projects.show_review', $project) }}"><x-ui-icon name="clipboard" :size="17" /> Open {{ \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] }}</a>
            @elseif($canResubmit)
                <a class="pt-button pt-button--primary" href="{{ route('projects.edit', $project) }}"><x-ui-icon name="pencil" :size="17" /> Revise and resubmit</a>
            @elseif($isInitiator && $project->trashed())
                <form class="pt-restore-form" method="POST" action="{{ route('student_org.projects.restore', $project) }}">@csrf<button class="pt-button pt-button--primary" type="submit"><x-ui-icon name="restore" :size="17" /> Restore proposal</button></form>
            @else
                <span class="pt-readonly"><x-ui-icon name="eye" :size="16" /> Tracking view</span>
            @endif
        </section>
        @if($returned && filled($project->review_comments))
            <div class="pt-notice pt-notice--returned"><strong>Changes requested</strong><p class="pt-remarks">{{ $project->review_comments }}</p></div>
        @endif

        <section class="pt-card pt-workflow" aria-labelledby="workflow-title">
            <div class="pt-section-heading">
                <div><h2 id="workflow-title"><x-ui-icon name="clipboard" :size="20" /> Current review cycle</h2><p>{{ $project->trashed() ? 'Review is paused while this proposal is archived.' : 'Returned proposals restart with the Secretary after resubmission.' }}</p></div>
                @if($stageIndex >= 0)<span class="pt-count">{{ min($stageIndex, 4) }} of 4 steps passed</span>@endif
            </div>
            <ol class="pt-stages">
                @foreach(['Secretary endorsement', 'Coordinator endorsement', 'CELP Head approval', 'CSA clearance'] as $stage)
                    <li @class(['pt-stage', 'pt-stage--done' => $loop->index < $stageIndex, 'pt-stage--current' => $loop->index === $stageIndex, 'pt-stage--returned' => $returned && $loop->index === $stageIndex]) @if($loop->index === $stageIndex) aria-current="step" @endif>
                        <span class="pt-stage-number">@if($loop->index < $stageIndex)<x-ui-icon name="check-circle" :size="20" />@else{{ $loop->iteration }}@endif</span>
                        <div><strong>{{ $stage }}</strong><span>{{ $loop->index < $stageIndex ? 'Passed' : ($loop->index === $stageIndex ? ($project->trashed() ? 'Paused while archived' : ($returned ? 'Returned for revision' : 'Awaiting review')) : 'Pending') }}</span></div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="pt-detail-grid">
            <section class="pt-card pt-history-card" aria-labelledby="history-title">
                <div class="pt-section-heading"><div><h2 id="history-title"><x-ui-icon name="clock" :size="20" /> Proposal history</h2><p>Recorded actions from submission through final clearance.</p></div><span class="pt-count">{{ $history->count() }} {{ $history->count() === 1 ? 'event' : 'events' }}</span></div>
                @unless($history->contains('action', 'project.submitted'))
                    <div class="pt-notice"><strong>Earlier history is incomplete</strong><p>Only recorded events are shown. Reviewer names and decision dates for missing steps are unavailable.</p></div>
                @endunless
                <ol class="pt-timeline">
                    @forelse($history as $entry)
                        @php
                            $eventStatus = $entry->context['to_status'] ?? null;
                            $eventAt = $entry->created_at?->copy()->timezone('Asia/Manila');
                        @endphp
                        <li @class(['pt-event', 'pt-event--returned' => $entry->action === 'project.returned', 'pt-event--cleared' => $eventStatus === 'csa_cleared', 'pt-event--archived' => $entry->action === 'project.archived'])>
                            <span class="pt-event-dot"><x-ui-icon :name="match ($entry->action) { 'project.archived' => 'archive', 'project.returned' => 'arrow-left', 'project.resubmitted', 'project.restored' => 'restore', default => 'check-circle' }" :size="17" /></span>
                            <div class="pt-event-content">
                                <div class="pt-event-heading">
                                    <h3>{{ $tracking->eventLabel($entry->action, $eventStatus) }}</h3>
                                    @if($loop->last)<span class="pt-latest">Latest</span>@endif
                                </div>
                                @if($eventAt)<time class="pt-event-time" datetime="{{ $eventAt->toIso8601String() }}">{{ $eventAt->format('M d, Y · g:i A') }} PHT</time>@else<span class="pt-event-time">Date not recorded</span>@endif
                                <p class="pt-event-actor">{{ $entry->actor_name ?: 'Reviewer not recorded' }}@if($entry->actor_role)<span> · {{ $roleNames[$entry->actor_role] ?? ucwords(str_replace('_', ' ', $entry->actor_role)) }}</span>@endif</p>
                                @if(filled($entry->context['comments'] ?? null))<blockquote class="pt-remarks">{{ $entry->context['comments'] }}</blockquote>@endif
                                @if(filled($entry->context['previous_return_comments'] ?? null))<div class="pt-previous-remarks"><strong>Previous return reason</strong><p class="pt-remarks">{{ $entry->context['previous_return_comments'] }}</p></div>@endif
                            </div>
                        </li>
                    @empty
                        <li class="pt-empty"><x-ui-icon name="clock" :size="30" /><p>No workflow events were recorded for this proposal.</p></li>
                    @endforelse
                </ol>
            </section>

            <aside class="pt-detail-aside">
                <section class="pt-card" aria-labelledby="details-title">
                    <div class="pt-section-heading"><h2 id="details-title"><x-ui-icon name="file" :size="19" /> Proposal details</h2></div>
                    <dl class="pt-details">
                        <div><dt>Reference</dt><dd>{{ $project->reference() }}</dd></div>
                        <div><dt>Initiator</dt><dd>{{ $project->creator?->name ?? 'Not recorded' }}</dd></div>
                        @if($project->creator?->organization_name)<div><dt>Organization</dt><dd>{{ $project->creator->organization_name }}</dd></div>@endif
                        <div><dt>Submitted</dt><dd>@if($submittedAt)<time datetime="{{ $submittedAt->toIso8601String() }}">{{ $submittedAt->format('M d, Y · g:i A') }} PHT</time>@else Not recorded @endif</dd></div>
                        <div><dt>Last update</dt><dd>@if($updatedAt)<time datetime="{{ $updatedAt->toIso8601String() }}">{{ $updatedAt->format('M d, Y · g:i A') }} PHT</time>@else Not recorded @endif</dd></div>
                    </dl>
                    @if($project->description)<div class="pt-description"><h3>Description</h3><p>{{ $project->description }}</p></div>@endif
                </section>
                <section class="pt-card" aria-labelledby="attachments-title">
                    <div class="pt-section-heading"><h2 id="attachments-title"><x-ui-icon name="paperclip" :size="19" /> Current attachments</h2><span class="pt-count">{{ $project->attachments->count() }}</span></div>
                    <div class="pt-documents">
                        @forelse($project->attachments as $attachment)
                            <div class="pt-document">
                                <x-document-type-icon :file-name="$attachment->file_name" :size="35" />
                                <div>
                                    <strong>{{ $attachment->file_name }}</strong>
                                    <div class="pt-document-actions">
                                        <a href="{{ route('projects.attachments.preview', ['attachment' => $attachment, 'from' => 'tracking']) }}" aria-label="Preview {{ $attachment->file_name }}"><x-ui-icon name="eye" :size="15" /> Preview</a>
                                        <a href="{{ route('projects.attachments.download', $attachment) }}" aria-label="Download {{ $attachment->file_name }}"><x-ui-icon name="download" :size="15" /> Download</a>
                                    </div>
                                </div>
                            </div>
                        @empty<p class="pt-muted">No attachments are available.</p>@endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection
