(() => {
    'use strict';
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[char]));
    const categories = {personal:'Personal schedule', meeting:'Meeting', deadline:'Deadline', reminder:'Reminder'};
    const date = (value, options = {}) => new Intl.DateTimeFormat('en-PH', {timeZone:'UTC', month:'short', day:'numeric', year:'numeric', ...options}).format(new Date(value + 'T12:00:00Z'));
    const stamp = entry => `<span class="pl-cal-stamp"><small>${esc(date(entry.start_date, {month:'short', day:undefined, year:undefined}))}</small>${Number(entry.start_date.slice(8))}</span>`;
    const when = entry => `${date(entry.start_date)}${entry.end_date !== entry.start_date ? ' – ' + date(entry.end_date) : ''}${entry.all_day ? ' · All day' : ' · ' + entry.start_time + '–' + entry.end_time + ' PHT'}`;
    const request = async (url, options = {}) => {
        const response = await fetch(url, {credentials:'same-origin', ...options, headers:{Accept:'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':$('meta[name=csrf-token]')?.content || '', ...options.headers}});
        if (response.status === 204) return null;
        let body;
        try { body = await response.json(); } catch { body = null; }
        if (!response.ok || !body) {
            const message = response.status === 401 || response.status === 419 || response.redirected ? 'Your session expired. Sign in again to continue.' : (body?.errors ? Object.values(body.errors).flat().join(' ') : body?.message) || 'We could not load your calendar. Please try again.';
            const error = new Error(message); error.status = response.status; throw error;
        }
        return body;
    };
    const agendaItem = entry => `<button type="button" class="pl-cal-agenda-item" data-cal-entry="${entry.id}">${stamp(entry)}<span class="pl-cal-agenda-copy"><strong>${entry.is_complete ? '✓ ' : ''}${esc(entry.title)}</strong><small>${esc(when(entry))}${entry.location ? '<br>' + esc(entry.location) : ''}</small></span><span class="pl-cal-tag pl-cal-tone-${entry.category}">${esc(categories[entry.category])}</span></button>`;

    const header = $('[data-calendar-header]');
    if (header) {
        const trigger = $('[data-calendar-trigger]', header), panel = $('.pl-calendar-popup', header), list = $('[data-calendar-quick-list]', header);
        let headerRequest = 0;
        const close = () => { panel.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
        document.addEventListener('projectlink:header-panel-open', event => {
            if (event.detail !== 'calendar') close();
        });
        const load = async () => {
            const current = ++headerRequest;
            list.innerHTML = '<p class="pl-calendar-message">Loading your schedules…</p>';
            try {
                const data = await request(header.dataset.summaryUrl);
                if (current !== headerRequest) return;
                $('[data-calendar-today-count]', header).textContent = data.today_count ? `${data.today_count} ${data.today_count === 1 ? 'schedule' : 'schedules'} today` : 'No schedules today';
                list.innerHTML = data.entries.length ? data.entries.map(entry => `<a class="pl-calendar-quick-item" href="${esc(header.dataset.calendarUrl)}?date=${encodeURIComponent(entry.start_date)}&entry=${encodeURIComponent(entry.id)}">${stamp(entry)}<span class="pl-calendar-quick-copy"><strong>${esc(entry.title)}</strong><small>${esc(when(entry))}</small></span></a>`).join('') : '<p class="pl-calendar-message">No upcoming schedules. Add something you want to remember.</p>';
            } catch (error) {
                if (current === headerRequest) list.innerHTML = `<p class="pl-calendar-message">${esc(error.message)}</p><button type="button" class="pl-calendar-retry" data-calendar-retry>Try again</button>`;
            }
        };
        trigger.addEventListener('click', () => {
            if (!panel.hidden) { close(); return; }
            panel.style.setProperty('--calendar-popup-top', `${Math.max(8, trigger.getBoundingClientRect().bottom + 10)}px`);
            document.dispatchEvent(new CustomEvent('projectlink:header-panel-open', {detail: 'calendar'}));
            panel.hidden = false; trigger.setAttribute('aria-expanded', 'true'); load();
        });
        $('[data-calendar-close]', header).addEventListener('click', () => { close(); trigger.focus(); });
        header.addEventListener('click', event => { if (event.target.closest('[data-calendar-retry]')) load(); });
        document.addEventListener('click', event => { if (!header.contains(event.target)) close(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) { close(); trigger.focus(); } });
        window.addEventListener('resize', close);
        window.addEventListener('calendar:changed', () => { if (!panel.hidden) load(); });
    }

    const root = $('[data-personal-calendar]');
    if (!root) return;
    const endpoint = root.dataset.entriesUrl, today = root.dataset.today;
    const params = new URLSearchParams(location.search);
    const dateParam = /^\d{4}-\d{2}-\d{2}$/.test(params.get('date') || '') ? params.get('date') : today;
    let month = new Date(`${dateParam.slice(0,7)}-01T12:00:00Z`);
    if (!Number.isFinite(month.getTime()) || month.getUTCFullYear() < 1900 || month.getUTCFullYear() > 2100) month = new Date(`${today.slice(0,7)}-01T12:00:00Z`);
    let entries = [], category = 'all', view = matchMedia('(max-width:700px)').matches ? 'agenda' : 'month', currentEntry = null, editing = null, feedRequest = 0, openedFromLink = false;
    const themeSelect = $('[data-cal-theme]', root), themeDialog = $('[data-cal-theme-dialog]', root), themeForm = $('[data-cal-theme-form]', root), themePreview = $('[data-theme-preview]', root);
    let selectedTheme = root.dataset.savedTheme || 'auto', savedAccent = root.dataset.savedAccent || '#24553c', hasPhoto = root.dataset.hasPhoto === '1', previewUrl = null;
    let savedCrop = {x:Number(root.dataset.cropX || 50), y:Number(root.dataset.cropY || 50), zoom:Number(root.dataset.cropZoom || 1)}, draftCrop = {...savedCrop}, crop = {...savedCrop}, draftFile = null, candidateFile = null, candidateUrl = null;
    const cropDialog = $('[data-cal-crop-dialog]', root), cropPreview = $('[data-crop-preview]', root), photoInput = themeForm.elements.photo;
    const applyCropStyle = (node, value) => { node.style.setProperty('--crop-x', `${value.x}%`); node.style.setProperty('--crop-y', `${value.y}%`); node.style.setProperty('--crop-zoom', value.zoom); node.style.setProperty('--crop-shift-x', `${(50-value.x)*(value.zoom-1)/value.zoom}%`); node.style.setProperty('--crop-shift-y', `${(50-value.y)*(value.zoom-1)/value.zoom}%`); };
    themeSelect.value = selectedTheme;
    const photoUrl = () => `${root.dataset.photoUrl}?v=${Date.now()}`;
    const setTheme = () => {
        const m = month.getUTCMonth() + 1, currentDecember = m === 12 && iso(new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth(), 1, 12))).slice(0, 7) === today.slice(0, 7);
        const automatic = m === 1 || (currentDecember && Number(today.slice(8)) >= 26) ? 'newyear' : m <= 3 ? 'spring' : m <= 5 ? 'summer' : m <= 8 ? 'rainy' : m <= 11 ? 'autumn' : 'christmas';
        root.dataset.season = selectedTheme === 'auto' ? automatic : selectedTheme;
        root.style.setProperty('--custom-accent', savedAccent);
        applyCropStyle(root, savedCrop);
        if (hasPhoto) root.style.setProperty('--custom-scene', `url("${photoUrl()}")`);
    };
    const saveTheme = async data => {
        const response = await fetch(root.dataset.themeUrl, {method:'POST', credentials:'same-origin', headers:{Accept:'application/json', 'X-CSRF-TOKEN':$('meta[name=csrf-token]')?.content || ''}, body:data});
        const body = await response.json();
        if (!response.ok) throw new Error(body.errors ? Object.values(body.errors).flat().join(' ') : body.message || 'Could not save your theme.');
        return body;
    };
    const updatePreview = () => { themePreview.style.setProperty('--preview-accent', themeForm.elements.accent.value); themePreview.style.setProperty('--frame-image', previewUrl ? `url("${previewUrl}")` : hasPhoto ? `url("${photoUrl()}")` : 'none'); applyCropStyle(themePreview, draftCrop); $('[data-theme-crop]', root).hidden = !(draftFile || hasPhoto); $('[data-theme-upload]', root).textContent = draftFile || hasPhoto ? 'Replace photo' : 'Upload photo'; };
    const cancelTheme = () => { themeDialog.close(); themeSelect.value = selectedTheme; if (previewUrl) URL.revokeObjectURL(previewUrl); previewUrl = null; draftFile = null; draftCrop = {...savedCrop}; themeForm.reset(); };
    themeSelect.addEventListener('change', async () => {
        if (themeSelect.value === 'edit') { draftCrop = {...savedCrop}; themeForm.elements.accent.value = savedAccent; $('[data-theme-error]', root).hidden = true; updatePreview(); themeDialog.showModal(); return; }
        const prior = selectedTheme, data = new FormData(); data.set('theme', themeSelect.value);
        themeSelect.disabled = true;
        try {
            if (!await window.ProjectLinkConfirm.ask({title:'Change calendar theme?', body:'Are you sure you want to save this calendar theme?', ok:'Save theme'})) { themeSelect.value = prior; return; }
            const result = await saveTheme(data); selectedTheme = result.theme; setTheme();
        }
        catch (error) { themeSelect.value = prior; notify(error.message, true); }
        finally { themeSelect.disabled = false; }
    });
    $$('[data-theme-cancel]', root).forEach(button => button.addEventListener('click', cancelTheme));
    themeDialog.addEventListener('cancel', event => { event.preventDefault(); cancelTheme(); });
    const renderCrop = () => { applyCropStyle(cropPreview, crop); $('[data-crop-zoom]', root).value = crop.zoom; $('[data-crop-output]', root).textContent = `${Math.round(crop.zoom * 100)}%`; };
    const openCrop = (file = null) => { candidateFile = file; candidateUrl = file ? URL.createObjectURL(file) : null; crop = file ? {x:50,y:50,zoom:1} : {...draftCrop}; cropPreview.style.setProperty('--frame-image', `url("${candidateUrl || previewUrl || photoUrl()}")`); renderCrop(); themeDialog.close(); cropDialog.showModal(); };
    const cancelCrop = () => { cropDialog.close(); if (candidateUrl) URL.revokeObjectURL(candidateUrl); candidateUrl = null; candidateFile = null; photoInput.value = ''; themeDialog.showModal(); };
    $('[data-theme-crop]', root).addEventListener('click', () => openCrop());
    photoInput.addEventListener('change', () => { const file = photoInput.files[0]; if (file) openCrop(file); });
    $$('[data-crop-cancel]', root).forEach(button => button.addEventListener('click', cancelCrop));
    cropDialog.addEventListener('cancel', event => { event.preventDefault(); cancelCrop(); });
    $('[data-crop-reset]', root).addEventListener('click', () => { crop = {x:50,y:50,zoom:1}; renderCrop(); });
    $('[data-crop-zoom]', root).addEventListener('input', event => { crop.zoom = Number(event.target.value); renderCrop(); });
    $('[data-crop-apply]', root).addEventListener('click', () => { if (candidateFile) { if (previewUrl) URL.revokeObjectURL(previewUrl); draftFile = candidateFile; previewUrl = candidateUrl; candidateUrl = null; } draftCrop = {...crop}; cropDialog.close(); photoInput.value = ''; updatePreview(); themeDialog.showModal(); });
    let drag = null;
    cropPreview.addEventListener('pointerdown', event => { drag = {x:event.clientX,y:event.clientY,startX:crop.x,startY:crop.y}; cropPreview.setPointerCapture(event.pointerId); });
    cropPreview.addEventListener('pointermove', event => { if (!drag) return; crop.x = Math.max(0,Math.min(100,drag.startX - (event.clientX-drag.x)/cropPreview.clientWidth*100)); crop.y = Math.max(0,Math.min(100,drag.startY - (event.clientY-drag.y)/cropPreview.clientHeight*100)); renderCrop(); });
    cropPreview.addEventListener('pointerup', () => { drag = null; }); cropPreview.addEventListener('pointercancel', () => { drag = null; });
    cropPreview.addEventListener('keydown', event => { const delta = {ArrowLeft:[-2,0],ArrowRight:[2,0],ArrowUp:[0,-2],ArrowDown:[0,2]}[event.key]; if (!delta) return; event.preventDefault(); crop.x = Math.max(0,Math.min(100,crop.x + delta[0])); crop.y = Math.max(0,Math.min(100,crop.y + delta[1])); renderCrop(); });
    themeForm.elements.accent.addEventListener('input', updatePreview);
    let savingTheme = false;
    themeForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (savingTheme || !themeForm.reportValidity()) return;
        savingTheme = true;
        const error = $('[data-theme-error]', root), button = $('button[type=submit]', themeForm);
        try {
            if (!await window.ProjectLinkConfirm.ask({title:'Save calendar theme?', body:'Are you sure you want to save your photo, crop, and accent color?', ok:'Save theme'})) return;
            const data = new FormData(themeForm); data.set('theme', 'custom'); data.delete('photo'); if (draftFile) data.set('photo', draftFile); data.set('crop_x', draftCrop.x); data.set('crop_y', draftCrop.y); data.set('crop_zoom', draftCrop.zoom); error.hidden = true; button.disabled = true;
            const result = await saveTheme(data); selectedTheme = result.theme; savedAccent = result.accent; savedCrop = {...draftCrop}; hasPhoto = result.has_photo; themeSelect.querySelector('[value=custom]').hidden = false; cancelTheme(); themeSelect.value = selectedTheme; setTheme(); notify('Theme saved.');
        }
        catch (err) { error.textContent = err.message; error.hidden = false; }
        finally { savingTheme = false; button.disabled = false; }
    });
    let noticeTimer, viewAnimation, upcomingRequest = 0;
    const reducedMotion = matchMedia('(prefers-reduced-motion:reduce)');
    const editor = $('[data-cal-editor]', root), form = $('[data-cal-form]', root), detail = $('[data-cal-detail]', root), deletion = $('[data-cal-delete-dialog]', root), dayDialog = $('[data-cal-day-dialog]', root);
    const iso = value => value.toISOString().slice(0,10);
    const shiftDate = (value, days) => { const result = new Date(value); result.setUTCDate(result.getUTCDate() + days); return result; };
    const overlapsDay = (entry, day) => entry.start_date <= day && (entry.end_date > day || entry.end_date === day && (entry.all_day || entry.end_time !== '00:00'));
    const filtered = () => entries.filter(entry => (category === 'all' || entry.category === category) && ($('[data-cal-completed]', root).checked || !entry.is_complete) && `${entry.title} ${entry.location || ''} ${entry.notes || ''}`.toLowerCase().includes($('[data-cal-search]', root).value.trim().toLowerCase()));
    const notify = (message, error = false) => {
        clearTimeout(noticeTimer);
        const box = $('[data-cal-status]', root);
        $('[data-cal-status-message]', box).textContent = message;
        box.hidden = !message;
        box.classList.toggle('is-error', error);
        box.setAttribute('role', error ? 'alert' : 'status');
        if (message && !error) noticeTimer = setTimeout(() => { box.hidden = true; }, 6000);
    };
    const range = () => {
        const first = new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth(), 1, 12));
        const last = new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth() + 1, 0, 12));
        return {first, last, start:shiftDate(first, -first.getUTCDay()), end:shiftDate(last, 6-last.getUTCDay())};
    };
    const closeAll = () => $$('dialog[open]', root).forEach(dialog => dialog.close());
    const openDetails = entry => {
        currentEntry = entry; closeAll();
        $('[data-cal-detail-title]', root).textContent = entry.title;
        const tag = $('[data-cal-detail-category]', root); tag.textContent = categories[entry.category]; tag.className = `pl-cal-tag pl-cal-tone-${entry.category}`;
        $('[data-cal-detail-body]', root).innerHTML = `<dt>When</dt><dd>${esc(when(entry))}</dd><dt>Visibility</dt><dd>Private · Only you</dd><dt>Status</dt><dd>${entry.is_complete ? 'Completed' : 'Scheduled'}</dd>${entry.location ? '<dt>Location</dt><dd>' + esc(entry.location) + '</dd>' : ''}${entry.notes ? '<dt>Notes</dt><dd>' + esc(entry.notes) + '</dd>' : ''}`;
        $('[data-cal-complete]', root).textContent = entry.is_complete ? 'Reopen schedule' : 'Mark complete';
        detail.showModal();
    };
    const openDay = day => { closeAll(); $('#cal-day-title', root).textContent = date(day, {weekday:'long'}); $('[data-cal-day-list]', root).innerHTML = filtered().filter(entry => overlapsDay(entry, day)).map(agendaItem).join('') || '<p class="pl-cal-empty">No schedules for this date.</p>'; dayDialog.showModal(); };
    const render = () => {
        const {first, last, start, end} = range();
        setTheme();
        $('[data-cal-month-title]', root).textContent = date(iso(first), {month:'long', day:undefined});
        $('[data-cal-summary-month]', root).textContent = date(iso(first), {month:'long', day:undefined});
        $('[data-cal-month]', root).value = String(month.getUTCMonth());
        $('[data-cal-year]', root).value = String(month.getUTCFullYear());
        $('[data-cal-prev]', root).disabled = month.getUTCFullYear() === 1900 && month.getUTCMonth() === 0;
        $('[data-cal-next]', root).disabled = month.getUTCFullYear() === 2100 && month.getUTCMonth() === 11;
        const visible = filtered(), inMonth = visible.filter(entry => entry.start_date <= iso(last) && (entry.end_date > iso(first) || entry.end_date === iso(first) && (entry.all_day || entry.end_time !== '00:00')));
        $('[data-cal-total]', root).textContent = inMonth.length;
        $('[data-cal-total-label]', root).textContent = `${inMonth.length === 1 ? 'schedule' : 'schedules'} in view`;
        const grid = $('[data-cal-grid]', root), agenda = $('[data-cal-agenda]', root);
        grid.hidden = view !== 'month'; agenda.hidden = view !== 'agenda';
        $('[data-cal-grid-key]', root).hidden = view !== 'month';
        $('[data-cal-grid-hint]', root).hidden = view !== 'month';
        $$('[data-cal-view]', root).forEach(button => button.setAttribute('aria-pressed', String(button.dataset.calView === view)));
        let html = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map((day, index) => `<div class="pl-cal-weekday${index === 0 || index === 6 ? ' is-weekend' : ''}">${day}</div>`).join('');
        for (let cursor = start; cursor <= end; cursor = shiftDate(cursor, 1)) {
            const day = iso(cursor), items = visible.filter(entry => overlapsDay(entry, day));
            const inSupportedRange = day >= '1900-01-01' && day <= '2100-12-31';
            html += `<div class="pl-cal-cell${cursor.getUTCDay() === 0 || cursor.getUTCDay() === 6 ? ' is-weekend' : ''}${cursor.getUTCMonth() !== month.getUTCMonth() ? ' is-outside' : ''}${day === today ? ' is-today' : ''}"><button type="button" class="pl-cal-date" data-cal-date="${day}" aria-label="Add schedule on ${esc(date(day, {weekday:'long'}))}"${inSupportedRange ? '' : ' disabled'}${day === today ? ' aria-current="date"' : ''}>${cursor.getUTCDate()}</button>${items.slice(0,3).map(entry => `<button type="button" class="pl-cal-entry pl-cal-tone-${entry.category}${entry.is_complete ? ' is-complete' : ''}" data-cal-entry="${entry.id}" title="${esc(entry.title + ' · ' + categories[entry.category] + ' · ' + when(entry))}" aria-label="${esc(entry.title + ' · ' + categories[entry.category] + ' · ' + when(entry))}"><span class="pl-cal-entry-time">${entry.all_day ? 'All day' : esc(entry.start_time)}</span><span class="pl-cal-entry-title">${esc(entry.title)}</span></button>`).join('')}${items.length > 3 ? `<button type="button" class="pl-cal-more" data-cal-day="${day}">+${items.length-3} more</button>` : ''}</div>`;
        }
        grid.innerHTML = html;
        agenda.innerHTML = inMonth.length ? inMonth.map(agendaItem).join('') : '<p class="pl-cal-empty">No schedules match this month. Add a schedule or choose another category.</p>';
        $('[data-cal-counts]', root).innerHTML = Object.entries(categories).map(([key, label]) => `<div class="pl-cal-stat"><i class="pl-cal-dot pl-cal-tone-${key}" aria-hidden="true"></i>${esc(key === 'personal' ? 'Personal' : label)}<strong>${inMonth.filter(entry => entry.category === key).length}</strong></div>`).join('');
    };
    const changeView = value => {
        if (view === value) return;
        viewAnimation?.cancel();
        view = value;
        render();
        const panel = $(view === 'month' ? '[data-cal-grid]' : '[data-cal-agenda]', root);
        if (!reducedMotion.matches && panel.animate) viewAnimation = panel.animate([{opacity:0.45}, {opacity:1}], {duration:160, easing:'ease-out'});
    };
    const loadUpcoming = async () => {
        const current = ++upcomingRequest;
        const box = $('[data-cal-upcoming]', root);
        try {
            const data = await request(root.dataset.summaryUrl);
            if (current !== upcomingRequest) return;
            const [next, ...following] = data.entries;
            if (!next) { box.innerHTML = '<p class="pl-cal-upcoming-message">Nothing coming up in the next 90 days. Your next schedule will appear here.</p>'; return; }
            const time = next.all_day ? 'All day · PHT' : `${next.start_time}–${next.end_time} PHT`;
            box.innerHTML = `<a class="pl-cal-upcoming-feature" href="?date=${next.start_date}&entry=${next.id}" aria-label="${esc('View ' + next.title + ' · ' + when(next))}"><time class="pl-cal-upcoming-date" datetime="${next.start_date}"><strong>${Number(next.start_date.slice(8))}</strong><span>${esc(date(next.start_date, {month:'short', day:undefined, year:undefined}))}</span></time><span class="pl-cal-upcoming-copy"><strong class="pl-cal-upcoming-title">${esc(next.title)}</strong><span class="pl-cal-upcoming-category"><i class="pl-cal-dot pl-cal-tone-${next.category}" aria-hidden="true"></i>${esc(next.category === 'personal' ? 'Personal' : categories[next.category])}</span><span class="pl-cal-upcoming-time">${esc(time)}</span>${next.end_date !== next.start_date ? `<small class="pl-cal-upcoming-range">${esc(date(next.start_date) + ' – ' + date(next.end_date))}</small>` : ''}</span></a>${following.slice(0,2).map(entry => `<a class="pl-cal-upcoming-following" href="?date=${entry.start_date}&entry=${entry.id}"><strong>${esc(entry.title)}</strong><small>${esc(when(entry))}</small></a>`).join('')}`;
        } catch {
            if (current === upcomingRequest) box.innerHTML = '<p class="pl-cal-upcoming-message">Your next schedules could not be loaded.</p><button type="button" class="pl-cal-upcoming-retry" data-cal-upcoming-retry>Try again</button>';
        }
    };
    const load = async () => {
        const current = ++feedRequest, {start, end} = range();
        $('[data-cal-loading]', root).hidden = false;
        try {
            const data = await request(`${endpoint}?from=${iso(start)}&to=${iso(end)}`);
            if (current !== feedRequest) return;
            entries = data.entries; render();
            if (data.truncated) notify('Showing the first 2,000 schedules in this date range.');
            if (!openedFromLink && /^\d+$/.test(params.get('entry') || '')) {
                openedFromLink = true; const entry = entries.find(item => String(item.id) === params.get('entry')); if (entry) openDetails(entry);
            }
        } catch (error) { if (current === feedRequest) { entries = []; render(); notify(error.message, true); } }
        finally { if (current === feedRequest) $('[data-cal-loading]', root).hidden = true; }
    };
    const changeMonth = value => {
        if (!Number.isFinite(value.getTime()) || value.getUTCFullYear() < 1900 || value.getUTCFullYear() > 2100) return;
        month = value; notify(''); entries = []; render(); load();
    };
    const toggleAllDay = () => { const enabled = !form.elements.all_day.checked; $('[data-cal-time-fields]', root).hidden = !enabled; ['start_time','end_time'].forEach(name => { form.elements[name].disabled = !enabled; form.elements[name].required = enabled; }); };
    const toggleReminderHelp = () => {
        const isReminder = form.elements.category.value === 'reminder';
        const allDay = form.elements.all_day;
        if (isReminder && allDay.checked) { allDay.checked = false; toggleAllDay(); }
        allDay.disabled = isReminder;
        $('[data-cal-reminder-help]', root).hidden = !isReminder;
    };
    const openEditor = (entry = null, day = today) => {
        editing = entry; closeAll(); form.reset();
        $('#cal-editor-title', root).textContent = entry ? 'Edit schedule' : 'Add schedule';
        const defaults = entry || {title:'', category:'personal', start_date:day, end_date:day, start_time:'09:00', end_time:'10:00', all_day:false, location:'', notes:''};
        ['title','category','start_date','end_date','start_time','end_time','location','notes'].forEach(name => { form.elements[name].value = defaults[name] || ''; });
        form.elements.all_day.checked = !!defaults.all_day;
        $('[data-cal-form-error]', root).hidden = true; toggleAllDay(); toggleReminderHelp(); editor.showModal(); form.elements.title.focus();
    };
    const payload = entry => ({title:entry.title, category:entry.category, start_date:entry.start_date, end_date:entry.end_date, start_time:entry.start_time, end_time:entry.end_time, all_day:entry.all_day, location:entry.location, notes:entry.notes, version:entry.version, is_complete:entry.is_complete});
    const changed = async message => { closeAll(); notify(message); window.dispatchEvent(new Event('calendar:changed')); await load(); loadUpcoming(); };
    let savingSchedule = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (savingSchedule || !form.reportValidity()) return;
        savingSchedule = true;
        const button = $('button[type=submit]', form), errorBox = $('[data-cal-form-error]', root);
        try {
            if (!await window.ProjectLinkConfirm.ask({title:editing ? 'Update this schedule?' : 'Save this schedule?', body:'Are you sure you want to save {name} to your calendar? Review the dates and times before confirming.', name:form.elements.title.value, ok:'Save schedule'})) return;
            const body = Object.fromEntries(new FormData(form)); body.all_day = form.elements.all_day.checked;
            if (editing) { body.version = editing.version; body.is_complete = editing.is_complete; }
            button.disabled = true; button.textContent = 'Saving…'; errorBox.hidden = true;
            const data = await request(editing ? `${endpoint}/${editing.id}` : endpoint, {method:editing ? 'PUT' : 'POST', body:JSON.stringify(body)});
            month = new Date(`${data.entry.start_date.slice(0,7)}-01T12:00:00Z`); category = 'all'; $('[data-cal-search]', root).value = '';
            $$('[data-cal-filter]', root).forEach(item => item.setAttribute('aria-pressed', String(item.dataset.calFilter === 'all')));
            await changed(editing ? 'Schedule updated.' : 'Schedule added to your calendar.');
        } catch (error) { errorBox.textContent = error.message; errorBox.hidden = false; }
        finally { savingSchedule = false; button.disabled = false; button.textContent = 'Save schedule'; }
    });
    form.elements.all_day.addEventListener('change', toggleAllDay);
    form.elements.category.addEventListener('change', toggleReminderHelp);
    form.elements.start_date.addEventListener('change', () => { if (form.elements.end_date.value < form.elements.start_date.value) form.elements.end_date.value = form.elements.start_date.value; });
    $$('[data-cal-dismiss]', root).forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
    $('[data-cal-status-dismiss]', root).addEventListener('click', () => { const restoreFocus = $('[data-cal-status]', root).contains(document.activeElement); notify(''); if (restoreFocus) $('[data-cal-add]', root).focus({preventScroll:true}); });
    $('[data-cal-add]', root).addEventListener('click', () => openEditor());
    $('[data-cal-edit]', root).addEventListener('click', () => openEditor(currentEntry));
    $('[data-cal-delete]', root).addEventListener('click', () => { closeAll(); $('[data-cal-delete-name]', root).textContent = currentEntry.title; $('[data-cal-delete-error]', root).hidden = true; deletion.showModal(); });
    $('[data-cal-confirm-delete]', root).addEventListener('click', async event => {
        const button = event.currentTarget; if (button.disabled) return; button.disabled = true;
        try { await request(`${endpoint}/${currentEntry.id}`, {method:'DELETE', body:JSON.stringify({version:currentEntry.version})}); await changed('Schedule deleted.'); }
        catch (error) { $('[data-cal-delete-error]', root).textContent = error.message; $('[data-cal-delete-error]', root).hidden = false; }
        finally { button.disabled = false; }
    });
    $('[data-cal-complete]', root).addEventListener('click', async event => {
        const button = event.currentTarget; if (button.disabled) return; button.disabled = true;
        try {
            if (!await window.ProjectLinkConfirm.ask({title:currentEntry.is_complete ? 'Reopen this schedule?' : 'Mark this schedule complete?', body:'Are you sure you want to update the completion status of {name}?', name:currentEntry.title, ok:currentEntry.is_complete ? 'Reopen schedule' : 'Mark complete'})) return;
            await request(`${endpoint}/${currentEntry.id}`, {method:'PUT', body:JSON.stringify({...payload(currentEntry), is_complete:!currentEntry.is_complete})}); await changed(currentEntry.is_complete ? 'Schedule reopened.' : 'Schedule marked complete.');
        }
        catch (error) { closeAll(); notify(error.message, true); }
        finally { button.disabled = false; }
    });
    root.addEventListener('click', event => {
        if (event.target.closest('[data-cal-upcoming-retry]')) { loadUpcoming(); return; }
        const entryButton = event.target.closest('[data-cal-entry]'), dateButton = event.target.closest('[data-cal-date]'), dayButton = event.target.closest('[data-cal-day]');
        if (entryButton) { const entry = entries.find(item => String(item.id) === entryButton.dataset.calEntry); if (entry) openDetails(entry); }
        else if (dateButton) openEditor(null, dateButton.dataset.calDate);
        else if (dayButton) openDay(dayButton.dataset.calDay);
    });
    $('[data-cal-prev]', root).addEventListener('click', () => changeMonth(new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth()-1, 1, 12))));
    $('[data-cal-next]', root).addEventListener('click', () => changeMonth(new Date(Date.UTC(month.getUTCFullYear(), month.getUTCMonth()+1, 1, 12))));
    $('[data-cal-today]', root).addEventListener('click', () => changeMonth(new Date(`${today.slice(0,7)}-01T12:00:00Z`)));
    const selectPeriod = () => changeMonth(new Date(Date.UTC(Number($('[data-cal-year]', root).value), Number($('[data-cal-month]', root).value), 1, 12)));
    $('[data-cal-month]', root).addEventListener('change', selectPeriod);
    $('[data-cal-year]', root).addEventListener('change', selectPeriod);
    $$('[data-cal-filter]', root).forEach(button => button.addEventListener('click', () => { category = button.dataset.calFilter; $$('[data-cal-filter]', root).forEach(item => item.setAttribute('aria-pressed', String(item === button))); render(); }));
    $$('[data-cal-view]', root).forEach(button => button.addEventListener('click', () => changeView(button.dataset.calView)));
    $('[data-cal-search]', root).addEventListener('input', render);
    $('[data-cal-completed]', root).addEventListener('change', render);
    matchMedia('(max-width:700px)').addEventListener('change', event => { if (event.matches) changeView('agenda'); });
    reducedMotion.addEventListener('change', event => { if (event.matches) viewAnimation?.cancel(); });
    render(); load(); loadUpcoming();
    if (params.get('add') === '1') openEditor();
})();
