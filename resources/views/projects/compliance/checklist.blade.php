@extends('layouts.admin')
@section('title', 'CSA requirements')
@section('subtitle', 'Manage the standard compliance checklist')
@section('content')
<link rel="stylesheet" href="{{ asset('css/csa-compliance.css') }}?v={{ substr(md5_file(public_path('css/csa-compliance.css')), 0, 12) }}">
<div class="cc-page">
    <a class="cc-back" href="{{ route('projects.csa_review') }}"><x-ui-icon name="arrow-left" :size="16" /> Back to compliance review</a>
    <header class="cc-heading"><div><span class="cc-reference">CSA OFFICE</span><h1>Standard requirements</h1><p>Set the checklist project initiators receive after CELP Head endorsement.</p></div></header>
    @include('projects.compliance.partials.feedback')
    <div class="cc-notice cc-notice--neutral"><x-ui-icon name="file" :size="18" /><span>Changes apply to future checklists. To request another document for an existing activity, open that activity’s CSA compliance tab.</span></div>
    <div class="cc-standards-layout">
        <section class="cc-standards" aria-label="Standard checklist items">
            @forelse($requirements as $requirement)
                <details class="cc-standard"><summary><x-ui-icon name="file" :size="18" /> {{ $requirement->title }} <span class="cc-status">{{ ! $requirement->is_active ? 'Inactive' : ($requirement->is_required ? 'Required' : 'Optional') }}</span><x-ui-icon name="pencil" :size="15" /></summary>
                    <form method="POST" action="{{ route('csa.requirements.update', $requirement) }}">@csrf @method('PUT')
                        @include('projects.compliance.partials.requirement-fields', ['prefix' => 'standard-'.$requirement->id, 'item' => $requirement])
                        <div class="cc-footer"><button class="cc-button" type="submit"><x-ui-icon name="check-circle" :size="16" /> Save requirement</button></div>
                    </form>
                </details>
            @empty<div class="cc-card cc-empty"><x-ui-icon name="clipboard" :size="28" /><h3>No standard requirements yet</h3><p>Add the documents your office actually requires. You can link an existing CSA form to each item.</p><a href="{{ route('templates.manage') }}">Manage CSA forms</a></div>@endforelse
        </section>
        <section class="cc-card" aria-labelledby="new-requirement-title"><h2 id="new-requirement-title">Add a requirement</h2><p class="cc-intro">Use a clear document name and tell initiators what to provide.</p>
            <form method="POST" action="{{ route('csa.requirements.store') }}">@csrf
                @include('projects.compliance.partials.requirement-fields', ['prefix' => 'new-standard', 'item' => null])
                <div class="cc-footer"><button class="cc-button cc-button--primary" type="submit"><x-ui-icon name="plus" :size="17" /> Add to standard checklist</button></div>
            </form>
        </section>
    </div>
</div>
<script src="{{ asset('js/csa-compliance.js') }}" defer></script>
@endsection
