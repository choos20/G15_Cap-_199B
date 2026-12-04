@extends('layouts.admin')
@section('title', 'CSA document')
@section('subtitle', $document->original_name)
@section('content')
    <x-document-viewer :name="$document->original_name" :extension="strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION))" :preview-kind="$previewKind"
        :content-url="route('csa.documents.content', $document)" :download-url="route('csa.documents.download', $document)"
        :back-url="route('projects.csa_compliance.show', ['project' => $project, 'version' => $document->submission->version])" back-label="Back to CSA compliance">
        <span class="tpl-viewer-meta-item"><strong>Proposal:</strong> {{ $project->reference() }} &middot; {{ $project->title }}</span>
        <span class="tpl-viewer-meta-item"><strong>Document:</strong> {{ $document->requirement?->title ?? 'CELP-endorsed proposal' }}</span>
    </x-document-viewer>
@endsection
