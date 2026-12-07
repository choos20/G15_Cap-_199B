<div class="pl-calendar-header" data-calendar-header data-summary-url="{{ route('calendar.summary') }}" data-calendar-url="{{ route('calendar.index') }}">
    <button class="header-icon-button" type="button" data-calendar-trigger aria-label="Calendar" title="My calendar" aria-controls="calendar-quick-panel" aria-expanded="false">
        <svg class="pl-calendar-trigger-icon" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <rect x="4.5" y="7" width="23" height="21" rx="2.5" />
            <path d="M10.5 4.5v5M21.5 4.5v5M4.5 12h23M10 17h.1M16 17h.1M22 17h.1M10 22h.1M16 22h.1M22 22h.1" />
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
