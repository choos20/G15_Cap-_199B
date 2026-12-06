@extends('layouts.admin')
@section('title', 'My calendar')
@section('topbar-title', 'ProjectLink')
@section('content')
@php
    $calendarToday = \Carbon\CarbonImmutable::parse($today, 'Asia/Manila');
    $calendarMonths = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
@endphp
<div class="pl-cal" aria-label="ProjectLink calendar" data-personal-calendar data-entries-url="{{ route('calendar.entries') }}" data-summary-url="{{ route('calendar.summary') }}" data-today="{{ $today }}" data-theme-url="{{ route('calendar.theme.update') }}" data-photo-url="{{ route('calendar.theme.photo') }}" data-saved-theme="{{ $themePreference->theme ?? 'auto' }}" data-saved-accent="{{ $themePreference->accent ?? '#24553c' }}" data-has-photo="{{ !empty($themePreference->photo_path) ? '1' : '0' }}" data-crop-x="{{ $themePreference->crop_x ?? 50 }}" data-crop-y="{{ $themePreference->crop_y ?? 50 }}" data-crop-zoom="{{ $themePreference->crop_zoom ?? 1 }}">
    <label class="pl-cal-theme-select">Theme <select data-cal-theme aria-label="Calendar theme"><option value="auto">Follow month</option><option value="christmas">Christmas</option><option value="newyear">New Year</option><option value="spring">Spring</option><option value="summer">Summer</option><option value="rainy">Rainy season</option><option value="autumn">Autumn</option><option value="standard">Standard</option><option value="custom" @if(empty($themePreference->photo_path)) hidden @endif>My theme</option><option value="edit">Customize theme…</option></select></label>
    <header class="pl-cal-heading">
        <div class="pl-cal-hero-copy"><span class="pl-cal-private"><x-ui-icon name="lock" :size="17" /> Private calendar · Philippine Time</span><h1>My calendar</h1>
        <button type="button" class="pl-cal-button pl-cal-button-primary" data-cal-add><x-ui-icon name="plus" :size="18" /> Add schedule</button>
        </div>
    </header>
    <dialog class="pl-cal-dialog" data-cal-theme-dialog aria-labelledby="cal-theme-title">
        <div class="pl-cal-dialog-heading"><h2 id="cal-theme-title">My calendar theme</h2><button type="button" class="pl-calendar-close" data-theme-cancel aria-label="Close theme editor">×</button></div>
        <form data-cal-theme-form>
            <div class="pl-cal-theme-preview pl-cal-photo-frame" data-theme-preview><span>Private calendar · Philippine Time</span><strong>My calendar</strong></div>
            <div class="pl-cal-photo-actions">
                <button type="button" class="pl-cal-button" data-theme-crop @if(empty($themePreference->photo_path)) hidden @endif>Crop</button>
                <label class="pl-cal-button pl-cal-photo-upload">
                    <span data-theme-upload>Upload photo</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="cal-theme-photo-help">
                </label>
            </div>
            <p class="pl-cal-muted" id="cal-theme-photo-help">JPG, PNG, or WebP up to 10 MB. A landscape photo works best.</p>
            <label>Accent color <input type="color" name="accent" value="{{ $themePreference->accent ?? '#24553c' }}"></label>
            <p class="pl-cal-error" data-theme-error role="alert" hidden></p>
            <div class="pl-cal-dialog-actions"><button type="button" class="pl-cal-button" data-theme-cancel>Cancel</button><button type="submit" class="pl-cal-button pl-cal-button-primary">Save theme</button></div>
        </form>
    </dialog>
    <dialog class="pl-cal-dialog" data-cal-crop-dialog aria-labelledby="cal-crop-title"><div class="pl-cal-dialog-heading"><h2 id="cal-crop-title">Crop banner photo</h2><button type="button" class="pl-calendar-close" data-crop-cancel aria-label="Close crop editor">×</button></div><div class="pl-cal-theme-preview pl-cal-photo-frame pl-cal-crop-frame" data-crop-preview tabindex="0" aria-label="Photo crop preview; use arrow keys to reposition"><span>Private calendar · Philippine Time</span><strong>My calendar</strong></div><p class="pl-cal-muted">Drag the photo or use the arrow keys to reposition it.</p><label class="pl-cal-crop-zoom">Zoom <input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom><output data-crop-output>100%</output></label><button type="button" class="pl-cal-button" data-crop-reset>Reset</button><div class="pl-cal-dialog-actions"><button type="button" class="pl-cal-button" data-crop-cancel>Cancel</button><button type="button" class="pl-cal-button pl-cal-button-primary" data-crop-apply>Apply crop</button></div></dialog>
    <div class="pl-cal-status" data-cal-status role="status" hidden><x-ui-icon name="check-circle" :size="20" /><span data-cal-status-message></span><button type="button" data-cal-status-dismiss aria-label="Dismiss message">×</button></div>
    <div class="pl-cal-layout">
        <section class="pl-cal-panel pl-cal-main-panel" aria-label="Personal calendar">
            <div class="pl-cal-toolbar">
                <h2 class="pl-cal-sr-only" data-cal-month-title aria-live="polite" aria-atomic="true">{{ $calendarToday->format('F Y') }}</h2>
                <div class="pl-cal-period" role="group" aria-label="Jump to a month and year">
                    <label class="pl-cal-period-field"><span class="pl-cal-sr-only">Month</span><select data-cal-month aria-label="Month">@foreach($calendarMonths as $number => $monthLabel)<option value="{{ $number }}" @selected($calendarToday->month === $number + 1)>{{ $monthLabel }}</option>@endforeach</select></label>
                    <label class="pl-cal-period-field pl-cal-year-field"><span class="pl-cal-sr-only">Year</span><select data-cal-year aria-label="Year">@for($year = 1900; $year <= 2100; $year++)<option value="{{ $year }}" @selected($calendarToday->year === $year)>{{ $year }}</option>@endfor</select></label>
                </div>
                <div class="pl-cal-navigation" role="group" aria-label="Navigate calendar months">
                    <button type="button" class="pl-cal-button" data-cal-prev aria-label="Previous month"><x-ui-icon name="chevron-left" :size="15" /><span>Previous</span></button>
                    <button type="button" class="pl-cal-button pl-cal-today-button" data-cal-today>Today</button>
                    <button type="button" class="pl-cal-button" data-cal-next aria-label="Next month"><span>Next</span><x-ui-icon name="chevron-right" :size="15" /></button>
                </div>
                <div class="pl-cal-view" role="group" aria-label="Calendar view"><button type="button" data-cal-view="month" aria-pressed="true"><x-ui-icon name="calendar" :size="16" /> Month</button><button type="button" data-cal-view="agenda" aria-pressed="false"><x-ui-icon name="clipboard" :size="16" /> Agenda</button></div>
            </div>
            <div class="pl-cal-tools">
                <label class="pl-cal-search"><x-ui-icon name="search" :size="17" /><input type="search" placeholder="Find a schedule…" aria-label="Search your schedules" data-cal-search maxlength="120"></label>
                <div class="pl-cal-filters" role="group" aria-label="Schedule categories"><button type="button" data-cal-filter="all" aria-pressed="true">All</button>@foreach(\App\Models\CalendarEntry::CATEGORIES as $category => $label)<button type="button" data-cal-filter="{{ $category }}" aria-pressed="false"><i class="pl-cal-dot pl-cal-tone-{{ $category }}" aria-hidden="true"></i>{{ $category === 'personal' ? 'Personal' : $label }}</button>@endforeach</div>
                <label class="pl-cal-checkbox"><input type="checkbox" data-cal-completed checked> Show completed</label>
            </div>
            <div class="pl-cal-grid" data-cal-grid></div>
            <div class="pl-cal-agenda" data-cal-agenda hidden></div>
            <footer class="pl-cal-grid-footer"><span data-cal-grid-key><i class="pl-cal-today-dot" aria-hidden="true"></i> Today</span><span data-cal-loading role="status" hidden>Updating calendar…</span><span data-cal-grid-hint>Choose a date to add a schedule</span></footer>
        </section>
        <aside class="pl-cal-rail">
            <section class="pl-cal-panel pl-cal-upcoming-panel" aria-labelledby="cal-upcoming-title"><div class="pl-cal-rail-heading"><x-ui-icon name="calendar" :size="23" /><h2 id="cal-upcoming-title">Coming up</h2></div><div data-cal-upcoming><p class="pl-cal-upcoming-message" role="status">Loading your next schedules…</p></div></section>
            <section class="pl-cal-panel pl-cal-summary">
                <div class="pl-cal-rail-heading"><x-ui-icon name="chart" :size="22" /><h2>Month summary</h2></div>
                <p class="pl-cal-muted" data-cal-summary-month>{{ $calendarToday->format('F Y') }}</p>
                <div data-cal-counts></div>
                <p class="pl-cal-summary-total"><strong data-cal-total>0</strong> <span data-cal-total-label>schedules in view</span></p>
            </section>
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
