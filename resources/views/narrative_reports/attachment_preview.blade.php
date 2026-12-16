@extends('layouts.admin')

@section('title', 'Supporting document')
@section('subtitle', $attachment->original_name)

@section('content')
    <x-document-viewer
        :name="$attachment->original_name"
        :extension="pathinfo($attachment->original_name, PATHINFO_EXTENSION)"
        :preview-kind="$previewKind"
        :content-url="$contentUrl"
        :download-url="$downloadUrl"
        :back-url="route('narrative_reports.index', ['ay' => $report->academic_year])"
        back-label="Back to Narrative Reports"
    >
        <span class="tpl-viewer-meta-item"><strong>Activity:</strong> {{ $report->announcement?->title ?? 'Completed activity' }}</span>
        <span class="tpl-viewer-meta-item"><strong>Submitted:</strong> {{ $report->submitted_at ? $report->submitted_at->timezone('Asia/Manila')->format('M j, Y g:i A').' PHT' : 'Not recorded' }}</span>
    </x-document-viewer>
@endsection
