(() => {
    const menus = Array.from(document.querySelectorAll('[data-template-menu]'));
    if (!menus.length) return;

    const itemsFor = (menu) => Array.from(menu.querySelectorAll('[data-template-menu-item]'))
        .filter((item) => !item.hidden && item.offsetParent !== null);

    const scrollBoundary = (element) => {
        let parent = element.parentElement;
        while (parent && parent !== document.body) {
            const style = window.getComputedStyle(parent);
            if (/(auto|scroll|overlay)/.test(`${style.overflow}${style.overflowY}${style.overflowX}`)) return parent.getBoundingClientRect();
            parent = parent.parentElement;
        }
        return {top: 0, bottom: window.innerHeight};
    };

    const close = (menu, returnFocus = false) => {
        if (!menu) return;
        const toggle = menu.querySelector('[data-template-menu-toggle]');
        menu.setAttribute('hidden', '');
        menu.classList.remove('is-open');
        menu.classList.remove('is-upward');
        toggle?.setAttribute('aria-expanded', 'false');
        if (returnFocus) toggle?.focus({preventScroll: true});
    };

    const closeOthers = (except) => menus.forEach((menu) => { if (menu !== except) close(menu); });

    const open = (menu, focusFirst = false) => {
        const toggle = menu.querySelector('[data-template-menu-toggle]');
        closeOthers(menu);
        menu.removeAttribute('hidden');
        menu.classList.add('is-open');
        menu.classList.remove('is-upward');
        toggle?.setAttribute('aria-expanded', 'true');

        const menuRect = menu.getBoundingClientRect();
        const toggleRect = toggle.getBoundingClientRect();
        const boundary = scrollBoundary(menu);
        const opensDown = toggleRect.bottom + menuRect.height <= boundary.bottom - 8;
        const fitsUp = toggleRect.top - menuRect.height >= boundary.top + 8;
        if (!opensDown && fitsUp) menu.classList.add('is-upward');

        if (focusFirst) itemsFor(menu)[0]?.focus({preventScroll: true});
    };

    const moveFocus = (menu, direction) => {
        const items = itemsFor(menu);
        if (!items.length) return;
        const current = items.indexOf(document.activeElement);
        const next = current < 0 ? 0 : (current + direction + items.length) % items.length;
        items[next].focus({preventScroll: true});
    };

    menus.forEach((menu) => {
        const toggle = menu.querySelector('[data-template-menu-toggle]');
        toggle?.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            menu.hasAttribute('hidden') ? open(menu) : close(menu);
        });
        toggle?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                menu.hasAttribute('hidden') ? open(menu, true) : close(menu, true);
            }
        });
        menu.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') { event.preventDefault(); moveFocus(menu, 1); }
            if (event.key === 'ArrowUp') { event.preventDefault(); moveFocus(menu, -1); }
            if (event.key === 'Escape') { event.preventDefault(); close(menu, true); }
            if (event.key === 'Tab') close(menu);
        });
        menu.addEventListener('click', (event) => {
            if (event.target.closest?.('[data-template-menu-item]')) close(menu);
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest?.('[data-template-menu]')) menus.forEach((menu) => close(menu));
    });
})();
