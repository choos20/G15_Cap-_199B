(() => {
    const setupFilter = (root) => {
        const tablist = root.querySelector('[data-rating-tablist]');
        if (!tablist) return;

        const tabs = Array.from(tablist.querySelectorAll('[data-rating-filter]'));
        const rows = Array.from(root.querySelectorAll('[data-rating-item]'));

        const activateTab = (tab, moveFocus = false) => {
            const role = tab.dataset.ratingFilter;
            tabs.forEach((candidate) => {
                const selected = candidate === tab;
                candidate.setAttribute('aria-selected', String(selected));
                candidate.tabIndex = selected ? 0 : -1;
            });
            rows.forEach((row) => {
                row.hidden = role !== 'all' && row.dataset.ratingType !== role;
            });
            if (moveFocus) tab.focus();
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tab));
            tab.addEventListener('keydown', (event) => {
                let nextIndex = index;
                if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
                else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = tabs.length - 1;
                else return;

                event.preventDefault();
                activateTab(tabs[nextIndex], true);
            });
        });

        activateTab(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);
    };

    const start = (root) => {
        root.querySelectorAll('.evaluation-ratings__row').forEach((row, index) => {
            row.style.setProperty('--rating-reveal-delay', `${index * 65}ms`);
        });
        root.classList.add('is-animated');
        root.querySelectorAll('[data-rating-value]').forEach((element) => {
            const target = Number(element.dataset.ratingValue);
            if (!Number.isFinite(target)) return;
            const started = performance.now();
            const tick = (now) => {
                const progress = Math.min((now - started) / 700, 1);
                element.textContent = (target * progress).toFixed(2);
                if (progress < 1) requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        });
    };
    const roots = document.querySelectorAll('[data-evaluation-ratings]');
    roots.forEach(setupFilter);
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (!('IntersectionObserver' in window)) { roots.forEach(start); return; }
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) { observer.unobserve(entry.target); start(entry.target); }
    }), { threshold: 0.1 });
    roots.forEach((root) => observer.observe(root));
})();
