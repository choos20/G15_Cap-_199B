@extends('layouts.admin')

@section('title', 'Ticket ' . $ticket->ticket_number)
@section('topbar-title', 'Support Ticket')
@section('subtitle', $ticket->ticket_number)

@section('content')
<div class="support-page">
    @include('support._tabs')

    @if(session('status'))
        <div class="support-alert support-alert--success" role="status">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="support-alert support-alert--error" role="alert">
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="support-detail-grid">
        {{-- Left Column: Original Concern + Conversation Thread + Reply Form --}}
        <div style="display:grid; gap:18px;">
            <section class="support-panel">
                <div class="support-panel__header" style="align-items:flex-start;">
                    <div>
                        <span class="support-ticket-code">{{ $ticket->ticket_number }}</span>
                        <h1 style="margin:6px 0 4px; font-size:1.3rem; color:#0f2b23;">{{ $ticket->subject }}</h1>
                        <div style="font-size:.86rem; color:#475569;">
                            Submitted by <strong>{{ $ticket->requester_name }}</strong> ({{ $ticket->requester_email }}) · {{ $ticket->created_at?->format('M d, Y g:i A') }}
                        </div>
                    </div>
                    <span class="support-status support-status--{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span>
                </div>

                <div class="support-message__body">{{ $ticket->description }}</div>

                @if($initialAttachments->isNotEmpty())
                    <div class="support-attachment-list">
                        @foreach($initialAttachments as $attachment)
                            <a href="{{ route('support.attachments.download', $attachment) }}" class="support-attachment-chip">
                                <x-ui-icon name="paperclip" :size="15" />
                                <span>{{ $attachment->original_name }} ({{ $attachment->humanSize() }})</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            @if($isRequester && $ticket->isResolved())
                <section class="support-cta-banner">
                    <div>
                        <strong style="display:block; color:#0f2b23;">This ticket has been marked as Resolved.</strong>
                        <small style="color:#334155;">If your concern is addressed, confirm to close it. Otherwise, you can reopen it within {{ $reopenWindowDays }} days of resolution.</small>
                    </div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                        <form method="POST" action="{{ route('support.tickets.confirm', $ticket) }}" data-confirm-skip>
                            @csrf
                            <button type="submit" class="support-btn support-btn--primary support-btn--sm">Confirm &amp; Close</button>
                        </form>
                        @if($canReopen)
                            <form method="POST" action="{{ route('support.tickets.reopen', $ticket) }}" data-confirm-skip>
                                @csrf
                                <button type="submit" class="support-btn support-btn--amber support-btn--sm">Reopen Ticket</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            <section class="support-panel">
                <div class="support-panel__header">
                    <h2 class="support-panel__title">Conversation History ({{ $ticket->messages->count() }})</h2>
                </div>

                @if($ticket->messages->isEmpty())
                    <p style="margin:0; color:#64748b; font-size:.92rem;">No replies yet. Updates from support personnel or your follow-ups will appear here.</p>
                @else
                    <div class="support-thread">
                        @foreach($ticket->messages as $message)
                            @php $isStaffMessage = (int) $message->user_id !== (int) $ticket->requester_id; @endphp
                            <article class="support-message{{ $isStaffMessage ? ' support-message--staff' : '' }}">
                                <div class="support-message__meta">
                                    <span>
                                        <span class="support-message__author">{{ $message->author?->name ?? 'User' }}</span>
                                        · {{ $isStaffMessage ? 'Support Personnel' : 'Requester' }}
                                    </span>
                                    <time datetime="{{ $message->created_at?->toIso8601String() }}">
                                        {{ $message->created_at?->format('M d, Y g:i A') }}
                                    </time>
                                </div>
                                <div class="support-message__body">{{ $message->body }}</div>

                                @if($message->attachments->isNotEmpty())
                                    <div class="support-attachment-list">
                                        @foreach($message->attachments as $attachment)
                                            <a href="{{ route('support.attachments.download', $attachment) }}" class="support-attachment-chip">
                                                <x-ui-icon name="paperclip" :size="15" />
                                                <span>{{ $attachment->original_name }} ({{ $attachment->humanSize() }})</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            @if($canReply)
                <section class="support-panel">
                    <h2 class="support-panel__title" style="margin-bottom:12px;">Post a Reply</h2>
                    <form method="POST" action="{{ route('support.tickets.reply', $ticket) }}" enctype="multipart/form-data" class="support-form-grid">
                        @csrf
                        <div class="support-field">
                            <label for="reply-body">Message <span style="color:#dc2626;">*</span></label>
                            <textarea id="reply-body" name="body" rows="4" maxlength="5000" placeholder="Write your response or provide additional details..." required>{{ old('body') }}</textarea>
                        </div>
                        <div class="support-field">
                            <label for="reply-attachment">Attach Supporting File (Optional)</label>
                            <input type="file" id="reply-attachment" name="attachment" accept=".{{ implode(',.', $allowedExtensions) }}">
                            <small style="display:block; margin-top:4px; color:#64748b;">Max {{ $maxAttachmentMb }} MB ({{ strtoupper(implode(', ', $allowedExtensions)) }})</small>
                        </div>
                        @if($canManage)
                            <label style="display:inline-flex; align-items:center; gap:8px; font-size:.88rem; color:#334155; cursor:pointer;">
                                <input type="checkbox" name="request_more_info" value="1" style="width:auto;">
                                <span>Mark ticket as <strong>Waiting for User</strong> (request additional information)</span>
                            </label>
                        @endif
                        <div style="display:flex; justify-content:flex-end;">
                            <button type="submit" class="support-btn support-btn--primary">
                                <x-ui-icon name="send" :size="16" />
                                <span>Send Reply</span>
                            </button>
                        </div>
                    </form>
                </section>
            @else
                <div class="support-panel" style="color:#475569; font-size:.92rem;">
                    This ticket is <strong>Closed</strong>. If you have a new concern, please <a href="{{ route('support.create') }}" style="color:#087c5b; font-weight:700;">submit a new support request</a>.
                </div>
            @endif
        </div>

        {{-- Right Column: Ticket Metadata, Staff Actions & Audit Histories --}}
        <aside style="display:grid; gap:16px;">
            <section class="support-panel">
                <h2 class="support-panel__title" style="margin-bottom:14px;">Ticket Details</h2>
                <dl class="support-meta-list">
                    <div>
                        <dt>Reference</dt>
                        <dd><span class="support-ticket-code">{{ $ticket->ticket_number }}</span></dd>
                    </div>
                    <div>
                        <dt>Category</dt>
                        <dd>{{ $categoryLabel }}</dd>
                    </div>
                    <div>
                        <dt>Assigned Office</dt>
                        <dd>{{ $ticket->assigned_office }}</dd>
                    </div>
                    <div>
                        <dt>Assigned Personnel</dt>
                        <dd>{{ $ticket->assignee?->name ?? 'Office Queue' }}</dd>
                    </div>
                    <div>
                        <dt>Requester Role</dt>
                        <dd>{{ function_exists('role_label') ? role_label($ticket->requester_role) : ucwords(str_replace('_', ' ', $ticket->requester_role)) }}</dd>
                    </div>
                    <div>
                        <dt>Last Updated</dt>
                        <dd>{{ $ticket->updated_at?->diffForHumans() }}</dd>
                    </div>
                </dl>
            </section>

            @if($canManage)
                <section class="support-panel" style="display:grid; gap:16px;">
                    <h2 class="support-panel__title">Support Actions</h2>

                    <form method="POST" action="{{ route('support.tickets.status', $ticket) }}" class="support-form-grid" data-confirm-skip>
                        @csrf
                        @method('PATCH')
                        <div class="support-field">
                            <label for="manage-status">Update Status</label>
                            <select id="manage-status" name="status">
                                @foreach($statuses as $slug => $label)
                                    <option value="{{ $slug }}" @selected($ticket->status === $slug)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="support-field">
                            <input type="text" name="note" maxlength="500" placeholder="Optional status note...">
                        </div>
                        <button type="submit" class="support-btn support-btn--primary support-btn--sm">Save Status</button>
                    </form>

                    <hr style="border:0; border-top:1px solid #e2e8f0; margin:0;">

                    <form method="POST" action="{{ route('support.tickets.reassign', $ticket) }}" class="support-form-grid" data-confirm-skip>
                        @csrf
                        @method('PATCH')
                        <div class="support-field">
                            <label for="reassign-role">Reassign Office</label>
                            <select id="reassign-role" name="assigned_role">
                                @foreach($supportRoles as $roleSlug => $roleLabel)
                                    <option value="{{ $roleSlug }}" @selected($ticket->assigned_role === $roleSlug)>{{ $roleLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="support-field">
                            <label for="reassign-user">Specific Personnel (Optional)</label>
                            <select id="reassign-user" name="assigned_to_user_id">
                                <option value="">Any active staff in office</option>
                                @foreach($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" @selected((int) $ticket->assigned_to_user_id === (int) $staff->id)>
                                        {{ $staff->name }} ({{ $supportRoles[$staff->role] ?? $staff->role }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="support-field">
                            <input type="text" name="note" maxlength="500" placeholder="Reason for reassignment...">
                        </div>
                        <button type="submit" class="support-btn support-btn--sm">Reassign Ticket</button>
                    </form>

                    @if($ticket->assigned_role !== 'celp_head' && ! $ticket->isClosed())
                        <hr style="border:0; border-top:1px solid #e2e8f0; margin:0;">
                        <form method="POST" action="{{ route('support.tickets.escalate', $ticket) }}" class="support-form-grid" data-confirm-skip>
                            @csrf
                            <div class="support-field">
                                <label for="escalate-note">Escalate to Higher Authority</label>
                                <input type="text" id="escalate-note" name="note" maxlength="500" placeholder="Reason for escalation...">
                            </div>
                            <button type="submit" class="support-btn support-btn--amber support-btn--sm">Escalate Ticket</button>
                        </form>
                    @endif
                </section>
            @endif

            <section class="support-panel">
                <details open>
                    <summary style="font-weight:750; color:#0f2b23; cursor:pointer; margin-bottom:10px;">Status History</summary>
                    <ul class="support-timeline">
                        @foreach($ticket->statusHistories as $entry)
                            <li>
                                <strong>{{ \App\Models\SupportTicket::STATUSES[$entry->to_status] ?? $entry->to_status }}</strong>
                                <div style="color:#64748b; font-size:.78rem;">{{ $entry->actor?->name ?? 'System' }} · {{ $entry->created_at?->format('M d, Y g:i A') }}</div>
                                @if($entry->note)
                                    <div style="margin-top:2px;">{{ $entry->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            </section>

            <section class="support-panel">
                <details>
                    <summary style="font-weight:750; color:#0f2b23; cursor:pointer; margin-bottom:10px;">Assignment History</summary>
                    <ul class="support-timeline">
                        @foreach($ticket->assignmentHistories as $entry)
                            <li>
                                <strong>{{ ucwords(str_replace('_', ' ', $entry->action)) }}</strong> → {{ $supportRoles[$entry->to_role] ?? $entry->to_role }}
                                @if($entry->toUser)
                                    ({{ $entry->toUser->name }})
                                @endif
                                <div style="color:#64748b; font-size:.78rem;">{{ $entry->actor?->name ?? 'System' }} · {{ $entry->created_at?->format('M d, Y g:i A') }}</div>
                                @if($entry->note)
                                    <div style="margin-top:2px;">{{ $entry->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            </section>
        </aside>
    </div>
</div>
@endsection
