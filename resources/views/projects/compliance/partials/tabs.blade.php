<nav class="cc-tabs" aria-label="Proposal sections">
    <a href="{{ route('projects.tracking.show', $project) }}" @if($activeTab === 'proposal') aria-current="page" @endif><x-ui-icon name="file" :size="17" /> Proposal &amp; endorsement</a>
    <a href="{{ route('projects.csa_compliance.show', $project) }}" @if($activeTab === 'compliance') aria-current="page" @endif><x-ui-icon name="shield" :size="17" /> CSA compliance</a>
</nav>
