<div class="pl-calendar-header" data-calendar-header data-summary-url="{{ route('calendar.summary') }}" data-calendar-url="{{ route('calendar.index') }}">
    <button class="header-icon-button" type="button" data-calendar-trigger aria-label="Calendar" title="My calendar" aria-controls="calendar-quick-panel" aria-expanded="false">
        <img class="pl-calendar-trigger-icon" src="{{ asset('images/calendar.png') }}" alt="" aria-hidden="true" />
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
