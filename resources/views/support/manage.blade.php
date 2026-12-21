@extends('layouts.admin')

@section('title', 'Support Ticket Queue')
@section('topbar-title', 'Support Ticket Queue')
@section('subtitle', 'Manage assigned and escalated support tickets')

@section('content')
<div class="support-page">
    @include('support._tabs')

    @if(session('status'))
        <div class="support-alert support-alert--success" role="status">{{ session('status') }}</div>
    @endif

    <section class="support-kpi-grid" aria-label="Support ticket summary">
        <div class="support-kpi-card">
            <div class="support-kpi-card__label">Total Tickets</div>
            <div class="support-kpi-card__value">{{ $counts['total'] }}</div>
        </div>
        <div class="support-kpi-card">
            <div class="support-kpi-card__label">Open / Assigned</div>
            <div class="support-kpi-card__value">{{ $counts['open'] }}</div>
        </div>
        <div class="support-kpi-card">
            <div class="support-kpi-card__label">In Progress</div>
            <div class="support-kpi-card__value">{{ $counts['in_progress'] }}</div>
        </div>
        <div class="support-kpi-card">
            <div class="support-kpi-card__label">Waiting for User</div>
            <div class="support-kpi-card__value">{{ $counts['waiting_for_user'] }}</div>
        </div>
        <div class="support-kpi-card">
            <div class="support-kpi-card__label">Escalated</div>
            <div class="support-kpi-card__value" style="color:#b91c1c;">{{ $counts['escalated'] }}</div>
        </div>
        <div class="support-kpi-card">
            <div class="support-kpi-card__label">Resolved</div>
            <div class="support-kpi-card__value" style="color:#047857;">{{ $counts['resolved'] }}</div>
        </div>
    </section>

    <section class="support-panel">
        <div class="support-panel__header">
            <div>
                <h1 class="support-panel__title" style="font-size:1.18rem;">
                    @if($isCelpHead && $scope === 'all')
                        All ProjectLink Support Tickets (Oversight View)
                    @elseif($isCelpHead)
                        Escalated &amp; Technical Support Queue
                    @else
                        Assigned Support Tickets
                    @endif
                </h1>
            </div>
            @if($isCelpHead)
                <div style="display:flex; gap:8px;">
                    <a href="{{ route('support.manage', ['scope' => 'assigned']) }}" class="support-btn support-btn--sm{{ $scope === 'assigned' ? ' support-btn--primary' : '' }}">Escalated &amp; Technical</a>
                    <a href="{{ route('support.manage', ['scope' => 'all']) }}" class="support-btn support-btn--sm{{ $scope === 'all' ? ' support-btn--primary' : '' }}">All Tickets</a>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('support.manage') }}" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
            @if($isCelpHead)
                <input type="hidden" name="scope" value="{{ $scope }}">
            @endif
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search ticket #, requester, or subject..."
                style="flex:1 1 220px; padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;"
            >
            <select name="category" style="padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;">
                <option value="">All categories</option>
                @foreach($rulesByCategory as $slug => $rule)
                    <option value="{{ $slug }}" @selected($categoryFilter === $slug)>{{ $rule->label }}</option>
                @endforeach
            </select>
            <select name="status" style="padding:9px 12px; border:1px solid #cbd5e1; border-radius:10px;">
                <option value="">All statuses</option>
                @foreach($statuses as $slug => $label)
                    <option value="{{ $slug }}" @selected($statusFilter === $slug)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="support-btn support-btn--sm">Filter</button>
            @if($search !== '' || $categoryFilter !== '' || $statusFilter !== '')
                <a href="{{ route('support.manage', $isCelpHead ? ['scope' => $scope] : []) }}" class="support-btn support-btn--sm">Reset</a>
            @endif
        </form>

        @if($tickets->isEmpty())
            <div style="padding:26px; text-align:center; border:1px dashed #cbd5e1; border-radius:12px; color:#475569;">
                No support tickets match the current view.
            </div>
        @else
            <div class="support-table-wrap">
                <table class="support-table">
                    <thead>
                        <tr>
                            <th>Ticket Number</th>
                            <th>Requester</th>
                            <th>Category</th>
                            <th>Subject</th>
                            <th>Assigned Personnel</th>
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
                                    <div style="font-weight:700; color:#0f2b23;">{{ $ticket->requester_name }}</div>
                                    <small style="color:#64748b;">{{ $ticket->requester_email }}</small>
                                </td>
                                <td>{{ $rulesByCategory->get($ticket->category)?->label ?? ucwords(str_replace('_', ' ', $ticket->category)) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($ticket->subject, 65) }}</td>
                                <td>
                                    <div>{{ $ticket->assignee?->name ?? $ticket->assigned_office }}</div>
                                    @if($ticket->assignee)
                                        <small style="color:#64748b;">{{ $ticket->assigned_office }}</small>
                                    @endif
                                </td>
                                <td>{{ $ticket->created_at?->format('M d, Y') }}</td>
                                <td><span class="support-status support-status--{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                                <td>
                                    <a href="{{ route('support.tickets.show', $ticket) }}" class="support-btn support-btn--sm">Manage</a>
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
