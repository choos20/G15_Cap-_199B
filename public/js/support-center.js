(() => {
    const wrapper = document.querySelector('.support-wrapper');
    const trigger = document.getElementById('support-trigger');
    const dropdown = document.getElementById('support-dropdown');

    if (wrapper && trigger && dropdown) {
        const closeDropdown = (restoreFocus = false) => {
            if (dropdown.hidden) return;
            dropdown.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (restoreFocus) trigger.focus();
        };

        const openDropdown = () => {
            const notifDropdown = document.getElementById('notif-dropdown');
            const notifBell = document.getElementById('notif-bell');
            if (notifDropdown && notifDropdown.classList.contains('active')) {
                notifDropdown.classList.remove('active');
                notifBell?.setAttribute('aria-expanded', 'false');
            }

            const announcementDropdown = document.getElementById('announcement-dropdown');
            const announcementTrigger = document.getElementById('announcement-trigger');
            if (announcementDropdown && !announcementDropdown.hidden) {
                announcementDropdown.hidden = true;
                announcementTrigger?.setAttribute('aria-expanded', 'false');
            }

            dropdown.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
        };

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            if (dropdown.hidden) {
                openDropdown();
            } else {
                closeDropdown();
            }
        });

        document.addEventListener('click', (event) => {
            if (!wrapper.contains(event.target)) {
                closeDropdown();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !dropdown.hidden) {
                closeDropdown(true);
            }
        });
    }

    // Dynamic Assigned Office preview on Contact Support form
    const categorySelect = document.getElementById('support-category-select');
    const officeOutput = document.getElementById('support-assigned-office-value');
    if (categorySelect && officeOutput) {
        const syncOffice = () => {
            const selected = categorySelect.options[categorySelect.selectedIndex];
            const office = selected?.dataset?.office || 'Automatically determined based on your concern';
            officeOutput.textContent = office;
        };
        categorySelect.addEventListener('change', syncOffice);
        syncOffice();
    }
})();
