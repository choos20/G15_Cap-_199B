@extends('layouts.admin')
@section('title', 'Document Preview')
@section('subtitle', $document->original_name)
@section('content')
    <x-document-viewer :name="$document->original_name" :extension="$extension" :preview-kind="$previewKind"
        :content-url="$contentUrl" :download-url="$downloadUrl"
        :back-url="$backUrl" back-label="Back to Forms">
        <span class="tpl-viewer-meta-item"><strong>Uploaded by:</strong> {{ $uploaderName }}</span>
        <span class="tpl-viewer-meta-item"><strong>Responsible office:</strong> {{ $template->sourceLabel() }}</span>
        <span class="tpl-viewer-meta-item"><strong>Version:</strong> {{ $document->version_number ?? $template->current_version ?? 1 }}</span>
        @if($template->trashed())<span class="tpl-viewer-meta-item"><strong>Status:</strong> Archived</span>@endif
    </x-document-viewer>
@endsection
