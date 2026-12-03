const root = document.querySelector('[data-calendar-import]');
if (root) {
    const $ = selector => root.querySelector(selector);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[char]));
    const fields = ['title','category','start_date','start_time','end_date','end_time','all_day','location','notes'];
    const fileInput = $('[data-cal-import-file]'), errorBox = $('[data-cal-import-error]'), progress = $('[data-cal-import-progress]'), preview = $('[data-cal-import-preview]'), confirmButton = $('[data-cal-import-confirm]');
    let previewId = null, requestNumber = 0, spreadsheet;
    const library = async () => spreadsheet || (spreadsheet = await import('xlsx'));
    const post = async (url, body) => {
        const response = await fetch(url, {method:'POST', credentials:'same-origin', headers:{Accept:'application/json', 'Content-Type':'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content || ''}, body:JSON.stringify(body)});
        let data; try { data = await response.json(); } catch { data = null; }
        if (!response.ok || !data) throw new Error(response.status === 401 || response.status === 419 || response.redirected ? 'Your session expired. Sign in again to continue.' : data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message || 'The import could not be completed. Please try again.');
        return data;
    };
    const showError = message => { errorBox.textContent = message; errorBox.hidden = !message; };
    const normalizeHeader = value => String(value ?? '').replace(/^\uFEFF/, '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
    const pad = value => String(value).padStart(2, '0');
    const displaySchedule = entry => !entry ? '—' : `${entry.start_date}${entry.end_date !== entry.start_date ? ' – ' + entry.end_date : ''}${entry.all_day ? ' · All day' : ' · ' + entry.start_time + '–' + entry.end_time}`;
    $('[data-cal-excel-template]').addEventListener('click', async event => {
        const button = event.currentTarget; button.disabled = true; showError('');
        try {
            const XLSX = await library(), day = new Intl.DateTimeFormat('sv-SE', {timeZone:'Asia/Manila'}).format(new Date());
            const workbook = XLSX.utils.book_new(), sheet = XLSX.utils.aoa_to_sheet([JSON.parse(root.dataset.templateHeaders), ['Planning meeting', 'meeting', day, '09:00', '', '10:00', 'no', 'Meeting room', 'Replace this example with your own schedule.']]);
            sheet['!cols'] = [30,16,16,14,16,14,12,25,55].map(wch => ({wch}));
            XLSX.utils.book_append_sheet(workbook, sheet, 'My schedules');
            XLSX.writeFile(workbook, 'projectlink-schedule-template.xlsx');
        } catch { showError('The Excel template could not be generated. Try the CSV template instead.'); }
        finally { button.disabled = false; }
    });
    fileInput.addEventListener('change', async () => {
        const current = ++requestNumber, file = fileInput.files[0];
        previewId = null; preview.hidden = true; confirmButton.disabled = true; $('[data-cal-import-success]').hidden = true; showError('');
        if (!file) return;
        if (!/\.(xlsx|xls|csv)$/i.test(file.name)) { showError('Choose an Excel (.xlsx or .xls) or CSV file.'); return; }
        if (file.size > 2 * 1024 * 1024) { showError('Schedule files must be 2 MB or smaller.'); return; }
        progress.textContent = 'Reading your file and checking schedules…'; progress.hidden = false;
        try {
            const XLSX = await library();
            let workbook;
            try { workbook = XLSX.read(await file.arrayBuffer(), {type:'array', sheetRows:502, cellDates:false, cellHTML:false, cellFormula:false, cellNF:false, cellText:false, raw:true}); }
            catch { throw new Error('This file could not be read. Open it in Excel and save a fresh Excel or CSV copy.'); }
            if (!workbook.SheetNames.length) throw new Error('This file has no worksheets to import.');
            const sheet = workbook.Sheets[workbook.SheetNames[0]], bounds = XLSX.utils.decode_range(sheet['!fullref'] || sheet['!ref'] || 'A1');
            if (bounds.e.r > 500) throw new Error('Use a maximum of 500 schedule rows plus the header. Remove extra rows and try again.');
            const values = XLSX.utils.sheet_to_json(sheet, {header:1, raw:true, defval:'', blankrows:true});
            const headers = (values.shift() || []).map(normalizeHeader);
            if (!headers.includes('title') || !headers.includes('start_date')) throw new Error('The first row must contain Title and Start date headings. Download a template to get started.');
            const supportedHeaders = headers.filter(header => fields.includes(header));
            if (new Set(supportedHeaders).size !== supportedHeaders.length) throw new Error('Some column headings appear more than once. Keep one column for each heading.');
            const convert = (value, field) => {
                if (typeof value === 'number' && ['start_date','end_date'].includes(field)) {
                    const parts = XLSX.SSF.parse_date_code(value, {date1904:!!workbook.Workbook?.WBProps?.date1904});
                    return parts ? `${parts.y}-${pad(parts.m)}-${pad(parts.d)}` : String(value);
                }
                if (typeof value === 'number' && ['start_time','end_time'].includes(field) && value >= 0 && value < 1) {
                    const minutes = Math.round(value * 1440); return `${pad(Math.floor(minutes/60))}:${pad(minutes%60)}`;
                }
                if (field === 'all_day' && typeof value === 'boolean') return value ? 'yes' : 'no';
                const text = String(value ?? '').trim();
                return field === 'category' ? (text.toLowerCase() === 'personal schedule' ? 'personal' : text.toLowerCase()) || 'personal' : text;
            };
            const rows = values.map((cells, index) => {
                if (cells.every(value => String(value ?? '').trim() === '')) return null;
                const row = {row_number:index+2};
                fields.forEach(field => { const index = headers.indexOf(field); if (index >= 0) row[field] = convert(cells[index], field); });
                return row;
            }).filter(Boolean);
            if (!rows.length) throw new Error('No schedule rows were found below the headings.');
            if (current !== requestNumber) return;
            const result = await post(root.dataset.previewUrl, {source_name:file.name, rows});
            if (current !== requestNumber) return;
            previewId = result.id;
            const ready = result.counts.ready || 0, duplicate = result.counts.duplicate || 0, invalid = result.counts.invalid || 0;
            $('[data-cal-import-source]').textContent = `${file.name} · ${workbook.SheetNames[0]} · Nothing has been saved yet.`;
            $('[data-cal-import-counts]').innerHTML = `<span><strong>${ready}</strong> ready to import</span><span><strong>${duplicate}</strong> duplicates</span><span><strong>${invalid}</strong> need correction</span>`;
            $('[data-cal-import-rows]').innerHTML = result.rows.map(row => `<tr><td>${row.row}</td><td>${esc(row.title)}${row.schedule ? '<small>' + esc(row.schedule.category_label) + '</small>' : ''}</td><td>${esc(displaySchedule(row.schedule))}</td><td><strong>${{ready:'Ready to import', duplicate:'Duplicate · will skip', invalid:'Invalid · will skip'}[row.status]}</strong>${row.messages.map(message => '<small>' + esc(message) + '</small>').join('')}</td></tr>`).join('');
            confirmButton.textContent = `Import ${ready} ${ready === 1 ? 'schedule' : 'schedules'}`; confirmButton.disabled = ready === 0; preview.hidden = false;
        } catch (error) { if (current === requestNumber) showError(error.message || 'The file could not be read.'); }
        finally { if (current === requestNumber) progress.hidden = true; }
    });
    confirmButton.addEventListener('click', async () => {
        if (!previewId) return;
        confirmButton.disabled = true; fileInput.disabled = true; showError('');
        try {
            const result = await post(`${root.dataset.confirmBase}/${previewId}/confirm`, {});
            previewId = null; preview.hidden = true; fileInput.value = '';
            $('[data-cal-import-result]').textContent = `${result.created} ${result.created === 1 ? 'schedule was' : 'schedules were'} saved to your personal calendar.${result.skipped ? ' ' + result.skipped + ' invalid or duplicate rows were skipped.' : ''}`;
            $('[data-cal-import-success]').hidden = false; window.dispatchEvent(new Event('calendar:changed'));
        } catch (error) { showError(error.message); confirmButton.disabled = false; }
        finally { fileInput.disabled = false; }
    });
}
