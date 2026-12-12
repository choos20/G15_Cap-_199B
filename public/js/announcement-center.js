(() => {
    'use strict';

    const trigger = document.getElementById('announcement-trigger');
    const dropdown = document.getElementById('announcement-dropdown');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!trigger || !dropdown) return;

    const updateBadge = (count) => {
        const numericCount = Number(count);
        let badge = trigger.querySelector('[data-announcement-badge]');
        const label = numericCount > 0
            ? `Announcements, ${numericCount} unread`
            : 'Announcements';
        trigger.setAttribute('aria-label', label);

        if (!Number.isFinite(numericCount) || numericCount <= 0) {
            badge?.remove();
            return;
        }

        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'announcement-badge header-unread-badge';
            badge.dataset.announcementBadge = '';
            trigger.appendChild(badge);
        }
        badge.textContent = numericCount > 99 ? '99+' : String(numericCount);
    };

    const close = (restoreFocus = false) => {
        dropdown.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) trigger.focus();
    };

    const open = () => {
        document.dispatchEvent(new CustomEvent('projectlink:header-panel-open', {detail: 'announcements'}));
        dropdown.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        dropdown.querySelector('a, button')?.focus();
    };

    document.addEventListener('projectlink:header-panel-open', (event) => {
        if (event.detail !== 'announcements') close();
    });

    trigger.addEventListener('click', (event) => {
        event.stopPropagation();
        dropdown.hidden ? open() : close();
    });

    dropdown.querySelectorAll('[data-announcement-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const selected = tab.dataset.announcementTab;
            dropdown.querySelectorAll('[data-announcement-tab]').forEach((candidate) => {
                candidate.setAttribute('aria-selected', String(candidate === tab));
            });
            dropdown.querySelectorAll('[data-announcement-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.announcementPanel !== selected;
            });
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest?.('.announcement-wrapper')) close();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !dropdown.hidden) close(true);
    });

    const markAll = dropdown.querySelector('[data-announcement-mark-all]');
    markAll?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitButton = markAll.querySelector('button');
        if (submitButton) submitButton.disabled = true;

        try {
            const response = await fetch(markAll.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(markAll),
            });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Unable to update announcements.');

            updateBadge(payload.unread_count || 0);
            dropdown.querySelectorAll('[data-announcement-item]').forEach((item) => {
                item.classList.remove('is-unread');
                item.dataset.announcementUnread = '0';
                item.querySelector('.announcement-dropdown__unread-dot')?.remove();
            });
        } catch (error) {
            window.alert(error.message || 'Unable to update announcements.');
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });

    const summaryUrl = document.querySelector('[data-announcement-summary-url]')?.dataset.announcementSummaryUrl;
    const refreshCount = async () => {
        if (!summaryUrl || document.hidden) return;
        try {
            const response = await fetch(summaryUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) return;
            const payload = await response.json();
            updateBadge(payload.unread_count || 0);
        } catch (_) {
            // A transient refresh failure should not interrupt page navigation.
        }
    };

    window.setInterval(refreshCount, 60000);
})();
