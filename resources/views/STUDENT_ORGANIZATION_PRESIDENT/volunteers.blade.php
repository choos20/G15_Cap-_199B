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
        <section class="volunteer-management-table-card" aria-labelledby="volunteer-activities-heading">
            <header class="volunteer-management-table-header">
                <div>
                    <span class="volunteer-management-eyebrow">Recruitment posts</span>
                    <h3 id="volunteer-activities-heading">Volunteer activities</h3>
                    <p>Review your recruitment posts, available slots, and applicant progress in one place.</p>
                </div>
                <a class="volunteer-management-create" href="{{ route('announcement_center.create') }}">
                    <x-ui-icon name="plus" :size="17" />
                    Create announcement
                </a>
            </header>
            <div class="volunteer-management-table-summary" role="status" aria-live="polite">
                <span>Showing {{ $announcements->firstItem() }}–{{ $announcements->lastItem() }} of {{ number_format($announcements->total()) }} activities</span>
                <span>Use the action in each row to manage the recruitment.</span>
            </div>
            <div class="volunteer-management-table-scroll">
                <table class="volunteer-management-table">
                    <caption class="sr-only">Volunteer recruitment activities</caption>
                    <thead>
                        <tr>
                            <th scope="col">Activity</th>
                            <th scope="col">Activity date</th>
                            <th scope="col">Slots</th>
                            <th scope="col">Status</th>
                            <th scope="col">Applicants</th>
                            <th scope="col" class="volunteer-management-table__action">Action</th>
                        </tr>
                    </thead>
                    <tbody>
            @foreach($announcements as $announcement)
                @php
                    $remaining = $announcement->remainingSlots();
                    $enrollmentOpen = $announcement->recruitmentIsOpen();
                    $eventStartsAt = $announcement->eventStartsAt();
                @endphp
                <tr>
                    <td class="volunteer-management-table__activity">
                        <strong>{{ $announcement->title }}</strong>
                        <span>{{ $announcement->project->title ?? 'No linked project' }}</span>
                    </td>
                    <td class="volunteer-management-table__date">
                        @if($eventStartsAt)
                            <time datetime="{{ $eventStartsAt->toIso8601String() }}">
                                <span class="sr-only">Activity: {{ $eventStartsAt->format('M j, Y · g:i A') }} PHT</span>
                                <strong>{{ $eventStartsAt->format('M j, Y') }}</strong>
                                <span>{{ $eventStartsAt->format('g:i A') }} PHT</span>
                            </time>
                        @else
                            <span class="volunteer-management-table__muted">Not scheduled</span>
                        @endif
                    </td>
                    <td class="volunteer-management-table__slots" aria-label="{{ $enrollmentOpen ? $remaining.' of '.$announcement->slots_needed.' slots remaining' : $announcement->slots_needed.' total slots' }}">
                        <strong>{{ $enrollmentOpen ? $remaining : $announcement->slots_needed }}</strong>
                        <span>{{ $enrollmentOpen ? 'slots remaining' : 'total slots' }}</span>
                    </td>
                    <td>
                        <span @class(['volunteer-table-status', 'is-open' => $enrollmentOpen, 'is-closed' => !$enrollmentOpen])>
                            <span class="volunteer-table-status__dot" aria-hidden="true"></span>
                            {{ $enrollmentOpen ? 'Recruitment open' : 'Recruitment closed' }}
                        </span>
                    </td>
                    <td class="volunteer-management-table__applicants">
                        <strong>{{ number_format($announcement->approved_count) }} approved</strong>
                        <span>{{ number_format($announcement->pending_count) }} pending</span>
                        @if($announcement->waitlisted_count > 0)
                            <span>{{ number_format($announcement->waitlisted_count) }} waitlisted</span>
                        @endif
                    </td>
                    <td class="volunteer-management-table__action">
                        <a href="{{ route('student_org.volunteers.show', $announcement) }}"
                           @class(['volunteer-review-link', 'volunteer-review-link--readonly' => !$enrollmentOpen])
                           aria-label="{{ ($enrollmentOpen ? 'Review applicants for ' : 'View applicants for ').$announcement->title }}">
                            <x-ui-icon :name="$enrollmentOpen ? 'clipboard' : 'eye'" :size="17" />
                            {{ $enrollmentOpen ? 'Review applicants' : 'View applicants' }}
                        </a>
                    </td>
                </tr>
            @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <div style="margin-top:18px">{{ $announcements->links('partials.pagination') }}</div>
    @endif
@endsection
