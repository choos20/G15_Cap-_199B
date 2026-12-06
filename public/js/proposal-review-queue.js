(() => {
    'use strict';
    const queue = document.querySelector('[data-proposal-queue]');
    if (!queue) return;
    const search = queue.querySelector('[data-queue-search]');
    const count = queue.querySelector('[data-queue-count]');
    const empty = queue.querySelector('[data-queue-no-results]');
    const rows = [...queue.querySelectorAll('[data-proposal-row]')];
    const normalize = value => value.toLocaleLowerCase().replace(/\s+/g, ' ').trim();
    const records = rows.map(row => ({row, text:normalize(row.dataset.searchText)}));
    const update = () => {
        const term = normalize(search.value);
        let visible = 0;
        for (const record of records) {
            record.row.hidden = !record.text.includes(term);
            if (!record.row.hidden) visible++;
        }
        const total = `${rows.length} ${rows.length === 1 ? 'proposal' : 'proposals'}`;
        count.textContent = term ? `${visible} of ${total}` : total;
        empty.hidden = !rows.length || visible > 0;
    };
    search.addEventListener('input', update);
    update();
})();
