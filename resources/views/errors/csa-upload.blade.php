@extends('layouts.app')
@section('title', 'Upload request too large')
@section('content')
    <div class="page-card">
        <h1>The documents could not be uploaded</h1>
        <p role="alert">{{ $uploadMessage }}</p>
        <a href="{{ route('projects.csa_compliance.show', $projectId) }}">Return to the CSA checklist</a>
    </div>
@endsection
