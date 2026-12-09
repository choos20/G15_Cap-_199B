@extends('layouts.admin')

@section('title', 'Volunteer Management')
@section('subtitle', 'Review applications and manage slots for your volunteer recruitment posts')

@section('content')
    <link rel="stylesheet" href="@versionedAsset('css/volunteer-management.css')">
    @if(session('status'))
        <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:16px 20px; margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif

    @if($announcements->isEmpty())
        <div class="card" style="padding:40px; text-align:center; color:#52665d">
            <div style="font-size:2rem; margin-bottom:10px">📢</div>
            You haven't posted a volunteer recruitment announcement yet.
            <div style="margin-top:14px"><a href="{{ route('announcement_center.create') }}" style="color:#2563eb; text-decoration:none; font-weight:700;">Create an announcement</a></div>
        </div>
    @else
        <div style="display:grid; gap:14px">
            @foreach($announcements as $announcement)
                @php
                    $remaining = $announcement->remainingSlots();
                    $enrollmentOpen = $announcement->recruitmentIsOpen();
                @endphp
                <div class="card" style="display:flex; justify-content:space-between; align-items:center; gap:16px; padding:20px 22px; flex-wrap:wrap">
                    <div>
                        <div style="font-weight:700; color:#0f172a; font-size:1.02rem">{{ $announcement->title }}</div>
                        <div style="font-size:0.88rem; color:#52665d; margin-top:6px">
                            {{ $announcement->project->title ?? '—' }}
                            @if($enrollmentOpen)
                                · {{ $remaining }} of {{ $announcement->slots_needed }} slots remaining
                            @else
                                · {{ $announcement->slots_needed }} total slots
                            @endif
                        </div>
                        <x-volunteer-recruitment-status :announcement="$announcement" :open="$enrollmentOpen" />
                        <div style="margin-top:8px; display:flex; gap:10px; flex-wrap:wrap">
                            @if($announcement->pending_count > 0)
                                <span style="font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:999px; background:#fffbeb; color:#92400e">{{ $announcement->pending_count }} pending</span>
                            @endif
                            <span style="font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:999px; background:#ecfdf5; color:#065f46">{{ $announcement->approved_count }} approved</span>
                            @if($announcement->waitlisted_count > 0)
                                <span style="font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:999px; background:#eef2ff; color:#3730a3">{{ $announcement->waitlisted_count }} waitlisted</span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('student_org.volunteers.show', $announcement) }}"
                       @class(['volunteer-review-link', 'volunteer-review-link--readonly' => !$enrollmentOpen])
                       aria-label="{{ ($enrollmentOpen ? 'Review applicants for ' : 'View applicants for ').$announcement->title }}">
                        <x-ui-icon :name="$enrollmentOpen ? 'clipboard' : 'eye'" :size="18" />
                        {{ $enrollmentOpen ? 'Review applicants' : 'View applicants' }}
                    </a>
                </div>
            @endforeach
        </div>
        @if($announcements->hasPages())
            <div style="margin-top:18px">{{ $announcements->links('partials.pagination') }}</div>
        @endif
    @endif
@endsection
