@extends('layouts.admin')

@section('title', 'My Support Requests')
@section('topbar-title', 'My Support Requests')
@section('subtitle', 'Track the status and replies of your submitted tickets')

@section('content')
<div class="support-page">
    @include('support._tabs')

    @if(session('status'))
        <div class="support-alert support-alert--success" role="status">{{ session('status') }}</div>
    @endif

    <section class="support-panel">
        <div class="support-panel__header">
            <div>
                <h1 class="support-panel__title" style="font-size:1.2rem;">My Support Requests</h1>
                <p style="margin:4px 0 0; font-size:.88rem; color:#475569;">{{ $tickets->total() }} {{ \Illuminate\Support\Str::plural('ticket', $tickets->total()) }} submitted under your account</p>
            </div>
            <a href="{{ route('support.create') }}" class="support-btn support-btn--primary support-btn--sm">
                <x-ui-icon name="send" :size="15" />
                <span>New Support Request</span>
            </a>
        </div>

        <form method="GET" action="{{ route('support.my_tickets') }}" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search by ticket number or subject..."
                style="flex:1 1 220px; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;"
            >
            <select name="status" style="padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;">
                <option value="">All statuses</option>
                @foreach($statuses as $slug => $label)
                    <option value="{{ $slug }}" @selected($statusFilter === $slug)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="support-btn support-btn--sm">Filter</button>
            @if($search !== '' || $statusFilter !== '')
                <a href="{{ route('support.my_tickets') }}" class="support-btn support-btn--sm">Reset</a>
            @endif
        </form>

        @if($tickets->isEmpty())
            <div style="padding:26px; text-align:center; border:1px dashed #cbd5e1; border-radius:12px; color:#475569;">
                <p style="margin:0 0 12px;">You have not submitted any support requests yet.</p>
                <a href="{{ route('support.create') }}" class="support-btn support-btn--primary support-btn--sm">Submit Your First Request</a>
            </div>
        @else
            <div class="support-table-wrap">
                <table class="support-table">
                    <thead>
                        <tr>
                            <th>Ticket Number</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Date Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                            <tr>
                                <td><span class="support-ticket-code">{{ $ticket->ticket_number }}</span></td>
                                <td>
                                    <div style="font-weight:700; color:#0f2b23;">{{ $ticket->subject }}</div>
                                    <small style="color:#64748b;">Assigned to: {{ $ticket->assigned_office }}</small>
                                </td>
                                <td>{{ $rulesByCategory->get($ticket->category)?->label ?? ucwords(str_replace('_', ' ', $ticket->category)) }}</td>
                                <td>{{ $ticket->created_at?->format('M d, Y') }}</td>
                                <td><span class="support-status support-status--{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                                <td>
                                    <a href="{{ route('support.tickets.show', $ticket) }}" class="support-btn support-btn--sm">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($tickets->hasPages())
                <div style="margin-top:16px;">{{ $tickets->links() }}</div>
            @endif
        @endif
    </section>
</div>
@endsection
