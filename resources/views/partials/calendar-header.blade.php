<div class="pl-calendar-header" data-calendar-header data-summary-url="{{ route('calendar.summary') }}" data-calendar-url="{{ route('calendar.index') }}">
    <button class="header-icon-button" type="button" data-calendar-trigger aria-label="Calendar" title="My calendar" aria-controls="calendar-quick-panel" aria-expanded="false">
        <svg width="24" height="24" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
            <path d="M9 8h19l2 19a1.5 1.5 0 0 1-1.5 1.7H9.2a1.5 1.5 0 0 1-1.5-1.7L9 15" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            <path d="M27.8 8 30 26.7a1.6 1.6 0 0 1-1.6 2h-3.1L27.8 8Z" fill="currentColor"/>
            <rect x="8.5" y="4.5" width="19.5" height="4.5" rx="1" stroke="currentColor" stroke-width="2"/>
            <path d="M12.5 6V4a2 2 0 0 1 4 0v2m2-2a2 2 0 0 1 4 0v2m2-2a2 2 0 0 1 4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <path d="M3 12h15a2 2 0 0 1 2 2v.3a2.5 2.5 0 0 0 4.7 1.2L28 9l-3.5 9H5a3 3 0 0 1-3-3v-2a1 1 0 0 1 1-1Z" fill="currentColor"/>
            <path d="M12 21h1m3 0h1m3 0h1m-9 3h1m3 0h1m3 0h1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </button>
    <section class="pl-calendar-popup" id="calendar-quick-panel" aria-labelledby="calendar-quick-title" hidden>
        <div class="pl-calendar-popup-heading"><div><h3 id="calendar-quick-title">My schedule</h3><p><x-ui-icon name="lock" :size="14" /> Only you</p></div><x-ui-icon name="calendar" :size="96" class="pl-calendar-heading-art" /><button type="button" class="pl-calendar-close" data-calendar-close aria-label="Close calendar panel">×</button></div>
        <div class="pl-calendar-popup-body">
            <p class="pl-calendar-today" data-calendar-today-count aria-live="polite">Loading today's schedules…</p>
            <h4 class="pl-calendar-upcoming-title">Upcoming</h4>
            <div data-calendar-quick-list aria-live="polite"><p class="pl-calendar-message">Open your calendar to view your schedules.</p></div>
            <div class="pl-calendar-popup-actions"><a href="{{ route('calendar.index', ['add' => 1]) }}">+ Add schedule</a></div>
            <a class="pl-calendar-open" href="{{ route('calendar.index') }}">Open full calendar <span aria-hidden="true">→</span></a>
        </div>
    </section>
</div>
