@extends('layouts.admin')

@section('title', 'Supporting document')
@section('subtitle', $attachment->original_name)

@section('content')
    <x-document-viewer :name="$attachment->original_name" :extension="$extension" :preview-kind="$previewKind"
        :content-url="$contentUrl" :download-url="$downloadUrl" :back-url="$backUrl" :back-label="$backLabel">
        <span class="tpl-viewer-meta-item"><strong>Applicant:</strong> {{ $application->applicant->name ?? 'Applicant' }}</span>
        <span class="tpl-viewer-meta-item"><strong>Activity:</strong> {{ $application->announcement->title ?? 'Volunteer activity' }}</span>
    </x-document-viewer>
@endsection
