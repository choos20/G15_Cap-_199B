@props(['projects', 'title', 'description', 'allUrl', 'total'])

<section class="sd-panel sd-review-panel" aria-label="{{ $title }}">
    <header class="sd-panel-heading">
        <div>
            <h2><x-ui-icon name="clipboard" :size="21" /> {{ $title }} <span class="sd-count">{{ number_format($total) }}</span></h2>
            <p>{{ $description }}</p>
        </div>
        <a class="sd-text-link" href="{{ $allUrl }}">View review queue <x-ui-icon name="arrow-right" :size="16" /></a>
    </header>
    @if($projects->isEmpty())
        <div class="sd-empty">
            <x-ui-icon name="check-circle" :size="25" />
            <div><strong>Your review queue is clear</strong><p>Proposals will appear here when they reach your review stage.</p></div>
        </div>
    @else
        <table class="sd-review-table">
            <caption class="sd-sr-only">{{ $title }}. Proposals are ordered by submission date.</caption>
            <thead><tr><th scope="col">Proposal</th><th scope="col">Organization / initiator</th><th scope="col">Submitted</th><th scope="col"><span class="sd-sr-only">Review action</span></th></tr></thead>
            <tbody>
                @foreach($projects as $project)
                    <tr>
                        <td class="sd-proposal-cell">
                            <strong class="sd-record-title">{{ $project->title }}</strong>
                            <span class="sd-record-reference">{{ $project->reference() }}</span>
                            @if($loop->first && $projects->count() > 1)<span class="sd-oldest"><x-ui-icon name="clock" :size="14" /> Oldest submission</span>@endif
                        </td>
                        <td class="sd-organization-cell">
                            <span class="sd-record-organization">{{ $project->creator?->organization_name ?: ($project->creator?->name ?? 'Unknown organization') }}</span>
                            @if($project->creator?->organization_name)<span class="sd-record-meta">{{ $project->creator->name }}</span>@endif
                            <span class="sd-record-meta">{{ $project->attachments_count }} {{ \Illuminate\Support\Str::plural('attachment', $project->attachments_count) }}</span>
                        </td>
                        <td class="sd-date-cell">
                            @if($project->created_at)
                                <time datetime="{{ $project->created_at->toIso8601String() }}">{{ $project->created_at->copy()->timezone('Asia/Manila')->format('M j, Y') }}</time>
                                <span class="sd-record-meta">{{ $project->created_at->diffForHumans() }}</span>
                            @else
                                <span class="sd-record-meta">Date unavailable</span>
                            @endif
                        </td>
                        <td class="sd-action-cell"><a class="sd-button sd-button--primary" href="{{ route('projects.show_review', $project) }}" aria-label="Review proposal: {{ $project->title }}"><x-ui-icon name="file" :size="17" /> Review proposal</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
