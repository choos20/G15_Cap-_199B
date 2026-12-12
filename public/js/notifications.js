(() => {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const bell = document.getElementById('notif-bell');
    const dropdown = document.getElementById('notif-dropdown');

    const closeMenus = (restoreFocus = false) => {
        document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
            menu.hidden = true;
            menu.previousElementSibling?.setAttribute('aria-expanded', 'false');
        });
        if (restoreFocus) document.querySelector('[data-notification-menu-toggle]:focus')?.focus();
    };

    const fitDropdown = () => {
        if (!dropdown || !dropdown.classList.contains('active')) return;
        const availableHeight = window.innerHeight - dropdown.getBoundingClientRect().top - 12;
        dropdown.style.maxHeight = Math.max(0, Math.min(420, availableHeight)) + 'px';
    };

    if (bell && dropdown) {
        document.addEventListener('projectlink:header-panel-open', (event) => {
            if (event.detail === 'notifications') return;
            dropdown.classList.remove('active');
            bell.setAttribute('aria-expanded', 'false');
            closeMenus();
        });
        bell.addEventListener('click', (event) => {
            event.stopPropagation();
            if (!dropdown.classList.contains('active')) {
                document.dispatchEvent(new CustomEvent('projectlink:header-panel-open', {detail: 'notifications'}));
            }
            const open = dropdown.classList.toggle('active');
            bell.setAttribute('aria-expanded', String(open));
            fitDropdown();
        });
        window.addEventListener('resize', fitDropdown);
    }

    const requestJson = async (url, method = 'POST', body = null) => {
        const response = await fetch(url, {
            method,
            body,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        let payload = {};
        try { payload = await response.json(); } catch (_) { /* handled below */ }
        if (!response.ok) throw new Error(payload.message || 'Unable to update notification. Please try again.');
        return payload;
    };

    const updateBadge = (count) => {
        if (!bell || !Number.isFinite(Number(count))) return;
        let badge = bell.querySelector('[data-notification-badge]');
        if (Number(count) <= 0) {
            badge?.remove();
            return;
        }
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'notification-badge header-unread-badge';
            badge.dataset.notificationBadge = '';
            bell.appendChild(badge);
        }
        badge.textContent = Number(count) > 99 ? '99+' : String(count);
    };

    const itemNodes = (id) => Array.from(document.querySelectorAll('[data-notification-item]'))
        .filter((item) => String(item.dataset.notificationId) === String(id));

    const syncDropdownEmptyState = () => {
        if (!dropdown) return;
        const hasItems = dropdown.querySelector('[data-notification-preview-item], .notification-preview-item');
        const existing = dropdown.querySelector('[data-notification-empty]');
        if (!hasItems && !existing) {
            const empty = document.createElement('div');
            empty.className = 'search-empty';
            empty.dataset.notificationEmpty = '';
            empty.textContent = 'No notifications yet.';
            dropdown.appendChild(empty);
        } else if (hasItems) {
            existing?.remove();
        }
    };

    const updateReadVisuals = (id, read) => {
        itemNodes(id).forEach((item) => {
            item.dataset.notificationUnread = read ? '0' : '1';
            item.classList.toggle('is-unread', !read);
            item.querySelectorAll('.notification-preview').forEach((preview) => preview.classList.toggle('is-unread', !read));
            item.querySelectorAll('.notification-unread-dot').forEach((dot) => dot.remove());
            if (!read && item.querySelector('.notification-preview, .notification-row')) {
                const dot = document.createElement('span');
                dot.className = 'notification-unread-dot';
                dot.innerHTML = '<span class="notification-sr-only">Unread</span>';
                item.querySelector('.notification-row__right, .notification-preview')?.appendChild(dot);
            }
            const label = item.querySelector('[data-read-action-label] span:last-child');
            if (label) label.textContent = read ? 'Mark as unread' : 'Mark as read';
        });
    };

    const syncCaughtUpState = () => {
        const container = document.getElementById('notification-results');
        if (!container) return;
        const shouldShow = Number(container.dataset.unreadCount) === 0 && container.dataset.hasNotifications === '1';
        let status = document.querySelector('.notification-caught-up');
        if (shouldShow && !status) {
            status = document.createElement('div');
            status.className = 'notification-caught-up';
            status.setAttribute('role', 'status');
            status.innerHTML = '<span aria-hidden="true">✓</span> You’re all caught up. All notifications have been read.';
            container.parentNode.insertBefore(status, container);
        } else if (!shouldShow) {
            status?.remove();
        }
    };

    window.projectLinkSyncNotificationStatus = syncCaughtUpState;

    const refreshResults = async () => {
        const container = document.getElementById('notification-results');
        if (!container) return false;
        const response = await fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error('Unable to refresh notifications.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const replacement = page.getElementById('notification-results');
        if (!replacement) throw new Error('Missing notification results.');
        container.innerHTML = replacement.innerHTML;
        container.dataset.unreadCount = replacement.dataset.unreadCount || '0';
        container.dataset.hasNotifications = replacement.dataset.hasNotifications || '0';
        syncCaughtUpState();
        return true;
    };

    window.projectLinkRefreshNotifications = refreshResults;

    const showToast = (message, undo) => {
        document.querySelector('.notification-toast')?.remove();
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.setAttribute('role', 'status');
        const text = document.createElement('span');
        text.textContent = message;
        toast.appendChild(text);

        let timer = window.setTimeout(() => toast.remove(), 8000);
        if (undo) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Undo';
            button.addEventListener('click', async () => {
                button.disabled = true;
                window.clearTimeout(timer);
                try {
                    await undo();
                    toast.remove();
                } catch (error) {
                    toast.classList.add('is-error');
                    text.textContent = error.message || 'Unable to restore notification.';
                    button.remove();
                    timer = window.setTimeout(() => toast.remove(), 5000);
                }
            });
            toast.appendChild(button);
        }
        document.body.appendChild(toast);
    };

    const setFormPending = (form, pending) => {
        form.dataset.pending = pending ? '1' : '0';
        form.querySelectorAll('button').forEach((button) => { button.disabled = pending; });
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest?.('[data-notification-menu-toggle]');
        if (trigger) {
            event.preventDefault();
            event.stopPropagation();
            const panel = trigger.nextElementSibling;
            const shouldOpen = panel?.hidden !== false;
            closeMenus();
            if (panel) {
                panel.hidden = !shouldOpen;
                trigger.setAttribute('aria-expanded', String(shouldOpen));
                if (shouldOpen) panel.querySelector('button')?.focus();
            }
            return;
        }
        if (!event.target.closest?.('.notification-menu')) closeMenus();
        if (dropdown && !event.target.closest?.('.notif-wrapper')) {
            dropdown.classList.remove('active');
            bell?.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const openPanel = document.querySelector('[data-notification-menu]:not([hidden])');
        if (openPanel) {
            closeMenus(true);
            return;
        }
        if (dropdown?.classList.contains('active')) {
            dropdown.classList.remove('active');
            bell?.setAttribute('aria-expanded', 'false');
            bell?.focus();
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest?.('[data-notification-action]');
        if (!form) return;
        event.preventDefault();
        if (form.dataset.pending === '1') return;

        const item = form.closest('[data-notification-item]');
        const id = item?.dataset.notificationId;
        if (!id) return;
        setFormPending(form, true);

        try {
            const payload = await requestJson(form.action, 'POST', new FormData(form));
            const action = form.dataset.notificationAction;
            closeMenus();
            updateBadge(payload.unread_count);

            if (action === 'toggle-read') {
                updateReadVisuals(id, Boolean(payload.read));
                if (document.getElementById('notification-results')) {
                    await refreshResults();
                }
            } else if (action === 'dismiss') {
                const removed = itemNodes(id).map((node) => ({
                    node,
                    parent: node.parentNode,
                    nextSibling: node.nextSibling,
                }));
                removed.forEach(({ node }) => node.remove());
                syncDropdownEmptyState();
                try { await refreshResults(); } catch (_) { /* the database change already succeeded */ }
                showToast(payload.message || 'Notification removed.', async () => {
                    const restoreAction = form.dataset.restoreAction;
                    const restored = await requestJson(restoreAction, 'POST');
                    updateBadge(restored.unread_count);
                    try { await refreshResults(); } catch (_) { /* fall back to restoring connected dropdown nodes */ }
                    removed.forEach(({ node, parent, nextSibling }) => {
                        if (parent?.isConnected && !node.isConnected) parent.insertBefore(node, nextSibling);
                    });
                    syncDropdownEmptyState();
                });
            }
        } catch (error) {
            showToast(error.message || 'Unable to update notification. Please try again.');
        } finally {
            setFormPending(form, false);
        }
    });
})();
