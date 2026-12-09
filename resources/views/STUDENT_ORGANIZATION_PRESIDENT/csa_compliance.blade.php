@extends('layouts.admin')

@section('title', 'CSA Compliance')
@section('subtitle', 'Complete compliance requirements for endorsed activities')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/csa-compliance.css')">

    <div class="cc-page">
        <x-back-button href="{{ route('projects.create') }}">Back to submit proposal</x-back-button>

        <header class="cc-heading">
            <div>
                <span class="cc-reference">PI WORKSPACE</span>
                <h1>CSA compliance requirements</h1>
                <p>Choose an endorsed activity to attach or review its CSA documents.</p>
            </div>
        </header>

        <section class="cc-card" aria-labelledby="csa-activity-list-title">
            <div class="cc-section-head">
                <div>
                    <h2 id="csa-activity-list-title">Endorsed activities</h2>
                    <p class="cc-intro">Each activity has its own checklist, submission version, and review history.</p>
                </div>
            </div>

            @if($projects->isEmpty())
                <div class="cc-empty">
                    <x-ui-icon name="shield" :size="30" />
                    <h3>No CSA requirements yet</h3>
                    <p>CSA compliance becomes available after CELP Head endorsement of one of your proposals.</p>
                    <a class="cc-button" href="{{ route('student_org.proposals') }}"><x-ui-icon name="clipboard" :size="16" /> Open My Proposals</a>
                </div>
            @else
                <div class="cc-choice-list">
                    @foreach($projects as $project)
                        <article class="cc-choice">
                            <div class="cc-choice-copy">
                                <span class="cc-reference">{{ $project->reference() }}</span>
                                <h3>{{ $project->title }}</h3>
                                <p>{{ $project->trackingStatusLabel() }}</p>
                                <span class="cc-status cc-status--{{ $project->csa_state ?: 'awaiting_submission' }}">{{ $project->csaStatusLabel() }}</span>
                            </div>
                            <a class="cc-button cc-button--primary" href="{{ route('projects.csa_compliance.show', $project) }}">
                                <x-ui-icon name="shield" :size="16" />
                                {{ $project->status === 'csa_cleared' ? 'Open CSA record' : 'Open CSA requirements' }}
                            </a>
                        </article>
                    @endforeach
                </div>
                @if($projects->hasPages())
                    <div style="margin-top:18px">{{ $projects->links('partials.pagination') }}</div>
                @endif
            @endif
        </section>
    </div>
@endsection
