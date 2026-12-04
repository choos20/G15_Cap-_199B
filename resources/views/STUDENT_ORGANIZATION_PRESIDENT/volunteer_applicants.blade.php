@extends('layouts.admin')

@section('title', $announcement->title)
@section('subtitle', $enrollmentOpen ? 'Review volunteer applications' : 'View volunteer application records')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/volunteer-documents.css') }}?v={{ substr(md5_file(public_path('css/volunteer-documents.css')), 0, 12) }}">
    <link rel="stylesheet" href="{{ asset('css/volunteer-management.css') }}?v={{ substr(md5_file(public_path('css/volunteer-management.css')), 0, 12) }}">
    @php
        $statusColors = [
            'pending' => ['#fffbeb', '#92400e'],
            'waitlisted' => ['#eef2ff', '#3730a3'],
            'approved' => ['#ecfdf5', '#065f46'],
            'declined' => ['#fef2f2', '#991b1b'],
            'withdrawn' => ['#f1f5f9', '#475569'],
        ];
        $remaining = $announcement->remainingSlots();
    @endphp

    <x-back-button href="{{ route('student_org.volunteers') }}">Back to volunteer management</x-back-button>

    @if(session('status'))
        <div class="card" style="border-left:4px solid #16a34a; background:#ecfdf5; color:#134e4a; padding:16px 20px; margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="card" style="border-left:4px solid #dc2626; background:#fef2f2; color:#7f1d1d; padding:16px 20px; margin-bottom:20px">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card" style="padding:24px; margin-bottom:20px">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap">
            <div>
                <h3 style="margin:0">{{ $announcement->title }}</h3>
                <div style="color:#52665d; margin-top:6px">{{ $announcement->project->title ?? '—' }}</div>
                <x-volunteer-recruitment-status :announcement="$announcement" :open="$enrollmentOpen" />
            </div>
            <span style="font-size:0.9rem; font-weight:700; padding:8px 16px; border-radius:999px; background:{{ !$enrollmentOpen ? '#edf1f5' : ($remaining > 0 ? '#ecfdf5' : '#fef2f2') }}; color:{{ !$enrollmentOpen ? '#415467' : ($remaining > 0 ? '#065f46' : '#b91c1c') }}">{{ $enrollmentOpen ? $remaining.' of '.$announcement->slots_needed.' slots remaining' : $announcement->slots_needed.' total slots' }}</span>
        </div>
        @if(!$enrollmentOpen)
            <div class="volunteer-recruitment-notice" role="status">
                <x-ui-icon name="lock" :size="18" />
                <div>
                    <strong>Recruitment closed — applications are read-only.</strong>
                    <p>Approval and decline actions are unavailable. You can still view applicant records and supporting documents.</p>
                </div>
            </div>
        @endif
        @if($enrollmentOpen && $waitlistPositions->isNotEmpty())
            <div style="margin-top:16px; padding:14px 16px; border-radius:12px; background:#eef2ff; color:#3730a3" role="status">
                <strong>{{ $waitlistPositions->count() }} {{ \Illuminate\Support\Str::plural('applicant', $waitlistPositions->count()) }} on the waitlist.</strong>
                @if($remaining > 0)
                    A slot is available. Review the applicant marked Next in queue and their documents before approving.
                @else
                    When a participant withdraws, review applicants in queue order. Approval is required to confirm a place.
                @endif
            </div>
        @endif
    </div>

    @if($applications->isEmpty())
        <div class="card" style="padding:40px; text-align:center; color:#52665d">
            No applications yet.
        </div>
    @else
        <div style="display:grid; gap:12px">
            @foreach($applications as $application)
                @php
                    [$bg, $color] = $statusColors[$application->status] ?? ['#f1f5f9', '#475569'];
                    $canApprove = $enrollmentOpen && $remaining > 0 && (!$nextWaitlistedId || $nextWaitlistedId === $application->id);
                @endphp
                <div class="card" style="padding:18px 20px">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap">
                        <div>
                            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap">
                                <div style="font-weight:700; color:#0f172a">{{ $application->applicant->name ?? 'Unknown' }}</div>
                                <span style="font-size:0.78rem; font-weight:700; padding:4px 10px; border-radius:999px; background:{{ $bg }}; color:{{ $color }}">{{ ucfirst($application->status) }}</span>
                                @if($application->status === 'waitlisted')
                                    <span style="font-size:.82rem; color:#3730a3; font-weight:700">Queue #{{ $waitlistPositions->get($application->id) }}{{ $enrollmentOpen && $nextWaitlistedId === $application->id ? ' · Next in queue' : '' }}</span>
                                @endif
                            </div>
                            <div style="font-size:0.85rem; color:#52665d; margin-top:4px">
                                {{ $application->applicant->email ?? '' }} · Applied {{ $application->created_at->diffForHumans() }}
                                @if($application->decision_notes)
                                    · {{ $application->decision_notes }}
                                @endif
                            </div>
                        </div>
                        @if($enrollmentOpen && in_array($application->status, ['pending', 'waitlisted'], true))
                            <div style="display:flex; gap:10px; flex-shrink:0">
                                <form method="post" action="{{ route('student_org.volunteers.approve', $application) }}">
                                    @csrf
                                    <button type="submit" @disabled(!$canApprove) title="{{ !$enrollmentOpen ? 'Enrollment has closed' : ($remaining < 1 ? 'All slots are filled' : (!$canApprove ? 'Review the next waitlisted applicant first' : 'Approve this applicant')) }}" style="background:#0b6a4a; color:#fff; border:none; padding:9px 16px; border-radius:10px; font-weight:700; cursor:{{ $canApprove ? 'pointer' : 'not-allowed' }}; opacity:{{ $canApprove ? '1' : '.5' }}">Approve</button>
                                </form>
                                <form method="post" action="{{ route('student_org.volunteers.decline', $application) }}" data-confirm
                                      data-confirm-title="Decline application?"
                                      data-confirm-body="{name} will be notified that their application was not accepted."
                                      data-confirm-name="{{ $application->applicant->name ?? 'This applicant' }}"
                                      data-confirm-note="If they reapply before enrollment closes, they join the end of any waitlist."
                                      data-confirm-ok="Decline"
                                      data-confirm-cancel="Go back">
                                    @csrf
                                    <button type="submit" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; padding:9px 16px; border-radius:10px; font-weight:700; cursor:pointer;">Decline</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div style="margin-top:14px; padding-top:14px; border-top:1px solid #f1f5f9;">
                        <div style="font-size:0.78rem; font-weight:700; color:#5b7067; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:10px;">Supporting documents</div>
                        @if($application->attachments->isEmpty())
                            <div style="color:#b91c1c; font-size:0.88rem;">⚠️ No documents submitted.</div>
                        @else
                            <div class="volunteer-documents">
                                @foreach($application->attachments as $doc)
                                    @php
                                        $extension = strtolower(pathinfo($doc->original_name, PATHINFO_EXTENSION));
                                        $canPreview = in_array($extension, ['pdf', 'docx', 'xls', 'xlsx'], true);
                                        $fileSize = $doc->size >= 1048576
                                            ? number_format($doc->size / 1048576, 1).' MB'
                                            : number_format($doc->size / 1024, 1).' KB';
                                    @endphp
                                    <div class="volunteer-document">
                                        <div class="volunteer-document__info">
                                            <x-document-type-icon :file-name="$doc->original_name" :size="36" />
                                            <div class="volunteer-document__description">
                                                <div class="volunteer-document__name">{{ $doc->original_name }}</div>
                                                <div class="volunteer-document__meta">
                                                    {{ strtoupper($extension) ?: 'File' }} &middot; {{ $fileSize }}
                                                    @unless($canPreview) <span>&middot; Download to open</span> @endunless
                                                </div>
                                            </div>
                                        </div>
                                        <div class="volunteer-document__actions">
                                            @if($canPreview)
                                                <a class="volunteer-document__action volunteer-document__action--view"
                                                   href="{{ route('volunteer_applications.documents.view', $doc) }}"
                                                   target="_blank" rel="noopener noreferrer"
                                                   aria-label="View {{ $doc->original_name }} (opens in a new tab)">
                                                    <x-ui-icon name="eye" :size="17" />
                                                    <span>View</span>
                                                </a>
                                            @endif
                                            <a class="volunteer-document__action"
                                               href="{{ route('volunteer_applications.documents.download', $doc) }}"
                                               aria-label="Download {{ $doc->original_name }}">
                                                <x-ui-icon name="download" :size="17" />
                                                <span>Download</span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
