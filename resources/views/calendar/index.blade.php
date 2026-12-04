@extends('layouts.admin')
@section('title', 'My Calendar')
@section('subtitle', 'Your personal schedules, meetings, and deadlines')
@section('content')
@php
    $calendarToday = \Carbon\CarbonImmutable::parse($today, 'Asia/Manila');
    $calendarMonths = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
@endphp
<div class="pl-cal" data-personal-calendar data-entries-url="{{ route('calendar.entries') }}" data-summary-url="{{ route('calendar.summary') }}" data-today="{{ $today }}">
    <header class="pl-cal-hero">
        <div class="pl-cal-hero-copy">
            <span class="pl-cal-eyebrow"><x-ui-icon name="calendar" :size="17" /> ProjectLink calendar</span>
            <h1>Make time for what matters.</h1>
            <p>A little clarity for your days. Keep your plans, meetings, and deadlines together.</p>
            <span class="pl-cal-private"><x-ui-icon name="user-lock" :size="15" /> Private · Only you can see these entries</span>
        </div>
        <div class="pl-cal-hero-side">
            <div class="pl-cal-today-card">
                <span class="pl-cal-today-number">{{ $calendarToday->format('d') }}</span>
                <div><span class="pl-cal-today-label">Today · {{ $calendarToday->format('l') }}</span><strong>{{ $calendarToday->format('F Y') }}</strong><span>Philippine time · PHT</span></div>
            </div>
            <button type="button" class="pl-cal-button pl-cal-button-primary" data-cal-add><x-ui-icon name="plus" :size="18" /> Add schedule</button>
        </div>
    </header>
    <p class="pl-cal-status" data-cal-status role="status" hidden></p>
    <div class="pl-cal-layout">
        <section class="pl-cal-panel pl-cal-main-panel" aria-label="Personal calendar">
            <div class="pl-cal-toolbar">
                <div class="pl-cal-month-heading"><span class="pl-cal-section-label">Your month, at a glance</span><h2 data-cal-month-title aria-live="polite" aria-atomic="true">{{ $calendarToday->format('F Y') }}</h2></div>
                <div class="pl-cal-navigation" role="group" aria-label="Navigate calendar months">
                    <button type="button" class="pl-cal-button pl-cal-arrow" data-cal-prev aria-label="Previous month"><x-ui-icon name="chevron-left" :size="18" /></button>
                    <button type="button" class="pl-cal-button pl-cal-today-button" data-cal-today>Today</button>
                    <button type="button" class="pl-cal-button pl-cal-arrow" data-cal-next aria-label="Next month"><x-ui-icon name="chevron-right" :size="18" /></button>
                </div>
            </div>
            <div class="pl-cal-period-row">
                <div class="pl-cal-period" role="group" aria-label="Jump to a month and year">
                    <label class="pl-cal-period-field"><span>Month</span><select data-cal-month aria-label="Month">@foreach($calendarMonths as $number => $monthLabel)<option value="{{ $number }}" @selected($calendarToday->month === $number + 1)>{{ $monthLabel }}</option>@endforeach</select></label>
                    <label class="pl-cal-period-field pl-cal-year-field"><span>Year</span><select data-cal-year aria-label="Year">@for($year = 1900; $year <= 2100; $year++)<option value="{{ $year }}" @selected($calendarToday->year === $year)>{{ $year }}</option>@endfor</select></label>
                </div>
                <div class="pl-cal-view" role="group" aria-label="Calendar view"><button type="button" data-cal-view="month" aria-pressed="true"><x-ui-icon name="calendar" :size="16" /> Month</button><button type="button" data-cal-view="agenda" aria-pressed="false"><x-ui-icon name="clipboard" :size="16" /> Agenda</button></div>
            </div>
            <div class="pl-cal-tools"><div class="pl-cal-filters" role="group" aria-label="Schedule categories"><button type="button" data-cal-filter="all" aria-pressed="true">All schedules</button>@foreach(\App\Models\CalendarEntry::CATEGORIES as $category => $label)<button type="button" data-cal-filter="{{ $category }}" aria-pressed="false"><i class="pl-cal-dot pl-cal-tone-{{ $category }}" aria-hidden="true"></i>{{ $label }}</button>@endforeach</div></div>
            <div class="pl-cal-search-row"><label class="pl-cal-search"><x-ui-icon name="search" :size="18" /><input type="search" placeholder="Find a schedule…" aria-label="Search your schedules" data-cal-search maxlength="120"></label><label class="pl-cal-checkbox"><input type="checkbox" data-cal-completed checked> Show completed</label></div>
            <p class="pl-cal-muted" data-cal-loading role="status">Loading your calendar…</p>
            <div class="pl-cal-grid" data-cal-grid></div>
            <div class="pl-cal-agenda" data-cal-agenda hidden></div>
            <footer class="pl-cal-grid-footer"><span><i class="pl-cal-today-dot" aria-hidden="true"></i> Today</span><span>Choose a date to add a schedule</span></footer>
        </section>
        <aside class="pl-cal-rail">
            <section class="pl-cal-panel pl-cal-summary">
                <div class="pl-cal-rail-heading"><span class="pl-cal-rail-icon"><x-ui-icon name="chart" :size="20" /></span><h2>Month at a glance</h2></div>
                <p class="pl-cal-muted" data-cal-summary-month>{{ $calendarToday->format('F Y') }}</p>
                <div class="pl-cal-month-total"><strong data-cal-total>0</strong><span data-cal-total-label>schedules in view</span></div>
                <div data-cal-counts></div>
            </section>
            <section class="pl-cal-panel pl-cal-upcoming-panel"><div class="pl-cal-rail-heading"><span class="pl-cal-rail-icon"><x-ui-icon name="clock" :size="20" /></span><h2>Coming up</h2></div><p class="pl-cal-muted">Your next plans in the next 90 days</p><div data-cal-upcoming></div></section>
            <p class="pl-cal-rail-note"><x-ui-icon name="user-lock" :size="16" /> A little space that's just for you.<br>Your schedules stay private to your account.</p>
        </aside>
    </div>

    <dialog class="pl-cal-dialog" data-cal-editor aria-labelledby="cal-editor-title">
        <div class="pl-cal-dialog-heading"><h2 id="cal-editor-title">Add schedule</h2><button type="button" class="pl-calendar-close" data-cal-dismiss aria-label="Close schedule editor">×</button></div>
        <p class="pl-cal-muted">Private · Saved to your ProjectLink account</p>
        <form data-cal-form>
            <label>Title <input name="title" maxlength="120" required placeholder="For example, activity planning meeting"></label>
            <label>Category <select name="category">@foreach(\App\Models\CalendarEntry::CATEGORIES as $category => $label)<option value="{{ $category }}">{{ $label }}</option>@endforeach</select></label>
            <p class="pl-cal-muted" data-cal-reminder-help hidden>Timed reminders appear in your notification bell at the start time (Philippine time). All-day reminders are not supported.</p>
            <label class="pl-cal-checkbox"><input type="checkbox" name="all_day"> All-day schedule</label>
            <div class="pl-cal-fields"><label>Start date <input type="date" name="start_date" min="1900-01-01" max="2100-12-31" required></label><label>End date <input type="date" name="end_date" min="1900-01-01" max="2100-12-31" required></label></div>
            <div class="pl-cal-fields" data-cal-time-fields><label>Start time <input type="time" name="start_time" required></label><label>End time <input type="time" name="end_time" required></label></div>
            <label>Location <span class="pl-cal-optional">(optional)</span><input name="location" maxlength="255" placeholder="Room, venue, or online meeting"></label>
            <label>Notes <span class="pl-cal-optional">(optional)</span><textarea name="notes" maxlength="2000" rows="3" placeholder="Anything you want to remember"></textarea></label>
            <p class="pl-cal-error" data-cal-form-error role="alert" hidden></p>
            <div class="pl-cal-dialog-actions"><button type="button" class="pl-cal-button" data-cal-dismiss>Cancel</button><button type="submit" class="pl-cal-button pl-cal-button-primary">Save schedule</button></div>
        </form>
    </dialog>
    <dialog class="pl-cal-dialog" data-cal-detail aria-labelledby="cal-detail-title"><div class="pl-cal-dialog-heading"><span class="pl-cal-tag" data-cal-detail-category></span><button type="button" class="pl-calendar-close" data-cal-dismiss aria-label="Close schedule details">×</button></div><h2 id="cal-detail-title" data-cal-detail-title></h2><dl data-cal-detail-body></dl><div class="pl-cal-dialog-actions"><button type="button" class="pl-cal-button pl-cal-danger" data-cal-delete>Delete</button><button type="button" class="pl-cal-button" data-cal-complete>Mark complete</button><button type="button" class="pl-cal-button pl-cal-button-primary" data-cal-edit>Edit schedule</button></div></dialog>
    <dialog class="pl-cal-dialog" data-cal-delete-dialog aria-labelledby="cal-delete-title"><h2 id="cal-delete-title">Delete this schedule?</h2><p data-cal-delete-name></p><p class="pl-cal-muted">This entry will be removed from your personal calendar.</p><p class="pl-cal-error" data-cal-delete-error role="alert" hidden></p><div class="pl-cal-dialog-actions"><button type="button" class="pl-cal-button" data-cal-dismiss>Keep schedule</button><button type="button" class="pl-cal-button pl-cal-danger" data-cal-confirm-delete>Delete schedule</button></div></dialog>
    <dialog class="pl-cal-dialog" data-cal-day-dialog aria-labelledby="cal-day-title"><div class="pl-cal-dialog-heading"><h2 id="cal-day-title"></h2><button type="button" class="pl-calendar-close" data-cal-dismiss aria-label="Close day schedule">×</button></div><div data-cal-day-list></div></dialog>
    <noscript><p class="pl-cal-error">Enable JavaScript to view and manage your personal calendar.</p></noscript>
</div>
@endsection
