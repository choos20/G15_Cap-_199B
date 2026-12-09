@extends('layouts.admin')

@section('title', \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] ?? 'Proposal Review')
@section('subtitle', 'Review proposals awaiting your office decision')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/project-review.css')">
    <script src="@versionedAsset('js/proposal-review-queue.js')" defer></script>
    @php
        $queueKey = match (auth()->user()->role) {
            'coordinator' => 'coordinator',
            'celp_head' => 'celp_head',
            'csa_director' => 'csa_director',
            default => 'secretary',
        };
        $isCsa = $queueKey === 'csa_director';
        $queueTitles = [
            'secretary' => 'Proposals awaiting CELP Secretary endorsement',
            'coordinator' => 'Proposals awaiting CELP Coordinator endorsement',
            'celp_head' => 'Proposals awaiting CELP Head approval',
            'csa_director' => 'Proposals awaiting CSA compliance clearance',
        ];
        $queueBlurbs = [
            'secretary' => 'Check baseline requirements before endorsing a proposal to the coordinator.',
            'coordinator' => 'Review proposals endorsed by the CELP Secretary and endorse them to the CELP Head or return them for revision.',
            'celp_head' => 'Review Coordinator-endorsed proposals and approve them for CSA compliance review or return them for revision.',
            'csa_director' => 'Review packages submitted by initiators, or open an activity to request its compliance documents.',
        ];
        $actionLabel = $isCsa ? 'Open Checklist' : 'Open Proposal';
    @endphp

    <div class="proposal-queue" data-proposal-queue="{{ $queueKey }}">
        <header class="proposal-queue-heading">
            <div>
                <span class="proposal-queue-eyebrow"><x-ui-icon name="clipboard" :size="15" /> {{ $isCsa ? 'COMPLIANCE WORKFLOW' : 'PROPOSAL WORKFLOW' }}</span>
                <h1>{{ \App\Services\ProjectTrackingService::REVIEW_LABELS[auth()->user()->role] }}</h1>
                <p>{{ $queueBlurbs[$queueKey] }}</p>
            </div>
            <div class="proposal-queue-links">
                @unless($isCsa)<a href="{{ route('projects.tracking.index') }}" aria-label="Track forwarded, returned, and completed proposals"><x-ui-icon name="clock" :size="17" /> Proposal tracking</a>@endunless
                @if($isCsa)<a href="{{ route('csa.requirements.index') }}"><x-ui-icon name="clipboard" :size="17" /> Manage standard checklist</a>@endif
            </div>
        </header>

        @if(session('status'))<div class="proposal-queue-notice" role="status"><x-ui-icon name="check-circle" :size="19" /><span>{{ session('status') }}</span></div>@endif
        @error('review')<div class="proposal-queue-notice proposal-queue-notice--warning" role="alert"><x-ui-icon name="circle-help" :size="19" /><span>{{ $message }}</span></div>@enderror
        @if(isset($isCurrentAssignee) && ! $isCurrentAssignee)
            <div class="proposal-queue-notice proposal-queue-notice--warning" role="status"><x-ui-icon name="users" :size="19" /><span>This stage is currently assigned to another {{ \App\Services\WorkflowAssignmentService::STAGES[auth()->user()->role]['role_label'] ?? 'reviewer' }} account. You can still use your account and view proposal history; only the assigned person can take review action. <a href="{{ route('workflow-assignments.index') }}" style="color:inherit;font-weight:750;text-decoration:underline">View current assignments</a></span></div>
        @endif

        <section class="proposal-queue-panel" aria-labelledby="proposal-queue-title">
            <div class="proposal-queue-panel-heading">
                <div>
                    <h2 id="proposal-queue-title">{{ $queueTitles[$queueKey] }}</h2>
                    <p class="proposal-queue-count" data-queue-count role="status" aria-live="polite">{{ $projects->count() }} {{ \Illuminate\Support\Str::plural('proposal', $projects->count()) }}</p>
                </div>
                <label class="proposal-queue-search" for="proposal-queue-search">
                    <x-ui-icon name="search" :size="18" />
                    <span class="review-sr-only">Search proposals</span>
                    <input id="proposal-queue-search" type="search" placeholder="Search proposals" aria-controls="proposal-review-table" data-queue-search @disabled($projects->isEmpty())>
                </label>
            </div>
            <p class="proposal-queue-scroll-hint" id="proposal-queue-scroll-hint">Scroll horizontally to see all six columns on smaller screens.</p>
            <div class="proposal-queue-table-scroll" role="region" aria-label="Proposal review table" aria-describedby="proposal-queue-scroll-hint" tabindex="0">
                <table class="proposal-queue-table" id="proposal-review-table">
                    <caption class="review-sr-only">{{ $queueTitles[$queueKey] }}. Ordered by most recent submission.</caption>
                    <thead><tr><th scope="col">Proposal</th><th scope="col">Organization</th><th scope="col">{{ $isCsa ? 'Compliance status' : 'Current status' }}</th><th scope="col">Files</th><th scope="col">Submitted</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @forelse($projects as $project)
                            @php
                                $organization = $project->creator?->organization_name ?: ($project->creator?->name ?? 'Unknown organization');
                                $status = $isCsa ? $project->csaStatusLabel() : $project->trackingStatusLabel();
                            @endphp
                            <tr data-proposal-row data-search-text="{{ $project->reference().' '.$project->title.' '.$organization.' '.$status }}">
                                <td class="proposal-queue-proposal"><span class="proposal-queue-reference">{{ $project->reference() }}</span><strong>{{ $project->title }}</strong></td>
                                <td class="proposal-queue-organization">{{ $organization }}</td>
                                <td><x-proposal-workflow-status :project="$project" :compliance="$isCsa" /></td>
                                <td><span class="proposal-queue-files"><x-ui-icon name="paperclip" :size="17" /> {{ $project->attachments_count }} {{ \Illuminate\Support\Str::plural('file', $project->attachments_count) }}</span></td>
                                <td class="proposal-queue-submitted">@if($project->created_at)<time datetime="{{ $project->created_at->toIso8601String() }}" title="{{ $project->created_at->copy()->timezone('Asia/Manila')->format('M j, Y · g:i A') }} PHT">{{ $project->created_at->diffForHumans() }}</time>@else Date unavailable @endif</td>
                                <td class="proposal-queue-action"><a href="{{ route($isCsa ? 'projects.csa_compliance.show' : 'projects.show_review', $project) }}" class="proposal-queue-open" aria-label="{{ $actionLabel }}: {{ $project->title }}"><x-ui-icon name="external-link" :size="17" /> {{ $actionLabel }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="proposal-queue-empty"><x-ui-icon name="inbox" :size="28" /><strong>Your review queue is clear</strong><span>Nothing is waiting in this queue right now.</span></td></tr>
                        @endforelse
                        <tr data-queue-no-results hidden><td colspan="6" class="proposal-queue-empty"><x-ui-icon name="search" :size="25" /><strong>No matching proposals</strong><span>Try another proposal title, reference, organization, or status.</span></td></tr>
                    </tbody>
                </table>
            </div>
        </section>
        @if($projects->hasPages())
            <div style="margin-top:18px">{{ $projects->links('partials.pagination') }}</div>
        @endif
    </div>
@endsection
