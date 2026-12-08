(() => {
    const records = Array.from(document.querySelectorAll('[data-template-menu]')).map((root) => {
        const toggle = root.querySelector('[data-template-menu-toggle]');
        const menu = root.querySelector('.tpl-more-menu');
        if (!toggle || !menu) return null;
        menu.classList.add('tpl-more-menu--portal');
        document.body.appendChild(menu);
        return {root, toggle, menu};
    }).filter(Boolean);
    if (!records.length) return;

    let active = null;

    const itemsFor = (record) => Array.from(record.menu.querySelectorAll('[data-template-menu-item]'))
        .filter((item) => !item.hidden && item.offsetParent !== null);

    const close = (record, returnFocus = false) => {
        if (!record) return;
        record.menu.setAttribute('hidden', '');
        record.menu.classList.remove('is-open', 'is-upward');
        record.toggle.setAttribute('aria-expanded', 'false');
        if (active === record) active = null;
        if (returnFocus) record.toggle.focus({preventScroll: true});
    };

    const closeOthers = (except) => records.forEach((record) => {
        if (record !== except) close(record);
    });

    const position = (record) => {
        if (!record || record.menu.hasAttribute('hidden')) return;
        const rect = record.toggle.getBoundingClientRect();
        const menuRect = record.menu.getBoundingClientRect();
        const gap = 6;
        const margin = 8;
        const spaceBelow = window.innerHeight - rect.bottom - gap;
        const spaceAbove = rect.top - gap;
        const openUpward = spaceBelow < menuRect.height + margin && spaceAbove >= menuRect.height + margin;
        const top = openUpward ? rect.top - menuRect.height - gap : rect.bottom + gap;
        const rightAlignedLeft = rect.right - menuRect.width;
        const left = Math.min(Math.max(margin, rightAlignedLeft), Math.max(margin, window.innerWidth - menuRect.width - margin));

        record.menu.style.top = `${Math.max(margin, top)}px`;
        record.menu.style.left = `${left}px`;
        record.menu.style.right = 'auto';
        record.menu.classList.toggle('is-upward', openUpward);
    };

    const open = (record, focusFirst = false) => {
        closeOthers(record);
        active = record;
        record.menu.removeAttribute('hidden');
        record.menu.classList.add('is-open');
        record.toggle.setAttribute('aria-expanded', 'true');
        position(record);
        if (focusFirst) itemsFor(record)[0]?.focus({preventScroll: true});
    };

    const moveFocus = (record, direction) => {
        const items = itemsFor(record);
        if (!items.length) return;
        const current = items.indexOf(document.activeElement);
        const next = current < 0 ? 0 : (current + direction + items.length) % items.length;
        items[next].focus({preventScroll: true});
    };

    records.forEach((record) => {
        record.toggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            record.menu.hasAttribute('hidden') ? open(record) : close(record);
        });
        record.toggle.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            record.menu.hasAttribute('hidden') ? open(record, true) : close(record, true);
        });
        record.menu.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') { event.preventDefault(); moveFocus(record, 1); }
            if (event.key === 'ArrowUp') { event.preventDefault(); moveFocus(record, -1); }
            if (event.key === 'Escape') { event.preventDefault(); close(record, true); }
            if (event.key === 'Tab') close(record);
        });
        record.menu.addEventListener('click', (event) => {
            if (event.target.closest?.('[data-template-menu-item]')) close(record);
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (!active || !(event.target instanceof Node)) return;
        if (active.toggle.contains(event.target) || active.menu.contains(event.target)) return;
        close(active);
    }, true);

    window.addEventListener('scroll', () => { if (active) position(active); }, true);
    window.addEventListener('resize', () => { if (active) position(active); });
})();
