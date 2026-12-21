@extends('layouts.admin')

@section('title', 'Help & Support Center')
@section('topbar-title', 'Help & Support')
@section('subtitle', 'Browse guides, FAQs, or submit a support request')

@section('content')
<div class="support-page">
    @include('support._tabs')

    @if(session('status'))
        <div class="support-alert support-alert--success" role="status">{{ session('status') }}</div>
    @endif

    <section class="support-hero">
        <div class="support-hero__top">
            <div>
                <h1 class="support-hero__title">How can we help you?</h1>
                <p class="support-hero__subtitle">Find answers, browse help topics by module, or submit a tracked support ticket routed automatically to the responsible office.</p>
            </div>
            <div class="support-hero__actions">
                <a href="{{ route('support.create') }}" class="support-btn support-btn--primary">
                    <x-ui-icon name="send" :size="17" />
                    <span>Contact Support</span>
                </a>
                <a href="{{ route('support.my_tickets') }}" class="support-btn">
                    <x-ui-icon name="clipboard" :size="17" />
                    <span>My Support Requests ({{ $myTicketCount }})</span>
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('support.index') }}" class="support-search-form" role="search">
            @if($selectedCategory !== '')
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <div class="support-search-box">
                <x-ui-icon name="search" :size="18" />
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Search FAQs and help topics (e.g., proposal, certificate, attendance, password)..."
                    aria-label="Search help articles and FAQs"
                >
            </div>
            <button type="submit" class="support-btn support-btn--primary">Search</button>
            @if($search !== '' || $selectedCategory !== '')
                <a href="{{ route('support.index') }}" class="support-btn">Clear</a>
            @endif
        </form>
    </section>

    <section aria-labelledby="support-topics-heading">
        <div class="support-panel__header" style="margin-bottom:12px;">
            <h2 id="support-topics-heading" class="support-panel__title">Browse Support Categories</h2>
            <span style="font-size:.86rem; color:#475569;">Select a category to filter FAQs and guides</span>
        </div>

        <div class="support-category-grid">
            @foreach($categories as $category)
                @php
                    $isSelected = $selectedCategory === $category['slug'];
                    $officeLabel = $routingRules->get($category['slug'])?->office_label ?? $category['office'];
                @endphp
                <a
                    href="{{ route('support.index', array_filter(['category' => $isSelected ? null : $category['slug'], 'q' => $search ?: null])) }}"
                    class="support-category-card{{ $isSelected ? ' is-selected' : '' }}"
                >
                    <span class="support-category-card__icon" aria-hidden="true">
                        <x-ui-icon :name="$category['icon']" :size="20" />
                    </span>
                    <h3 class="support-category-card__title">{{ $category['title'] }}</h3>
                    <p class="support-category-card__summary">{{ $category['summary'] }}</p>
                    <span class="support-category-card__office">Routed to: {{ $officeLabel }}</span>
                </a>
            @endforeach
        </div>
    </section>

    @if($selectedCategory !== '')
        @php $activeTopic = $categories->firstWhere('slug', $selectedCategory); @endphp
        @if($activeTopic)
            <section class="support-panel">
                <div class="support-panel__header">
                    <h2 class="support-panel__title">Quick Guide: {{ $activeTopic['full_title'] }}</h2>
                    <a href="{{ route('support.create', ['category' => $activeTopic['slug']]) }}" class="support-btn support-btn--primary support-btn--sm">
                        Open a {{ $activeTopic['title'] }} Ticket
                    </a>
                </div>
                <ul style="margin:0; padding-left:20px; display:grid; gap:8px; color:#1e293b;">
                    @foreach($activeTopic['guides'] as $guide)
                        <li>{{ $guide }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif

    <section class="support-panel" aria-labelledby="support-faq-heading">
        <div class="support-panel__header">
            <h2 id="support-faq-heading" class="support-panel__title">Frequently Asked Questions</h2>
            <span style="font-size:.85rem; color:#475569;">{{ $faqs->count() }} {{ \Illuminate\Support\Str::plural('article', $faqs->count()) }}</span>
        </div>

        @if($faqs->isEmpty())
            <p style="margin:0; color:#475569;">No FAQ articles matched your search. You can submit a support request directly and our team will assist you.</p>
        @else
            <div class="support-faq-list">
                @foreach($faqs as $index => $faq)
                    <details class="support-faq-item" @if($index === 0 && ($search !== '' || $selectedCategory !== '')) open @endif>
                        <summary>{{ $faq['question'] }}</summary>
                        <div class="support-faq-item__body">{{ $faq['answer'] }}</div>
                    </details>
                @endforeach
            </div>
        @endif
    </section>

    @if($recentMyTickets->isNotEmpty())
        <section class="support-panel">
            <div class="support-panel__header">
                <h2 class="support-panel__title">Your Recent Support Requests</h2>
                <a href="{{ route('support.my_tickets') }}" class="support-btn support-btn--sm">View All Requests</a>
            </div>
            <div class="support-table-wrap">
                <table class="support-table">
                    <thead>
                        <tr>
                            <th>Ticket Number</th>
                            <th>Subject</th>
                            <th>Assigned Office</th>
                            <th>Date Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentMyTickets as $ticket)
                            <tr>
                                <td><span class="support-ticket-code">{{ $ticket->ticket_number }}</span></td>
                                <td>{{ $ticket->subject }}</td>
                                <td>{{ $ticket->assigned_office }}</td>
                                <td>{{ $ticket->created_at?->format('M d, Y') }}</td>
                                <td><span class="support-status support-status--{{ $ticket->status }}">{{ $ticket->statusLabel() }}</span></td>
                                <td><a href="{{ route('support.tickets.show', $ticket) }}" class="support-btn support-btn--sm">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="support-cta-banner">
        <div>
            <h2 style="margin:0; font-size:1.12rem; color:#0f2b23;">Still need assistance?</h2>
            <p style="margin:4px 0 0; font-size:.92rem; color:#334155;">Send a support request and our assigned office will review and reply directly inside ProjectLink.</p>
        </div>
        <a href="{{ route('support.create', array_filter(['category' => $selectedCategory ?: null])) }}" class="support-btn support-btn--primary">
            <x-ui-icon name="send" :size="17" />
            <span>Contact Support</span>
        </a>
    </section>
</div>
@endsection
