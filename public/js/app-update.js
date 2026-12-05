(() => {
    const notice = document.querySelector('[data-app-update]');
    if (!notice || notice.dataset.initialized) return;
    notice.dataset.initialized = 'true';

    const loadedVersion = notice.dataset.version;
    const versionUrl = notice.dataset.versionUrl;
    let pending = false;
    let lastCheck = 0;
    let availableVersion = null;
    let dismissedVersion = null;

    const check = async () => {
        if (pending || document.visibilityState !== 'visible' || navigator.onLine === false
            || Date.now() - lastCheck < 15000) return;

        pending = true;
        lastCheck = Date.now();
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(versionUrl, {
                cache: 'no-store', credentials: 'omit', redirect: 'error',
                headers: { 'Accept': 'application/json' }, signal: controller.signal,
            });
            if (!response.ok) return;
            const result = await response.json();
            if (typeof result.version !== 'string' || !/^[a-f0-9]{64}$/.test(result.version)
                || result.version === loadedVersion || result.version === dismissedVersion) return;

            availableVersion = result.version;
            notice.hidden = false;
        } catch (_error) {
            // Offline requests and deployments in progress are retried quietly.
        } finally {
            clearTimeout(timeout);
            pending = false;
        }
    };

    notice.querySelector('[data-app-update-refresh]').addEventListener('click', () => {
        window.location.reload();
    });
    notice.querySelector('[data-app-update-later]').addEventListener('click', () => {
        dismissedVersion = availableVersion;
        notice.hidden = true;
    });

    setInterval(check, 60000);
    document.addEventListener('visibilitychange', check);
    window.addEventListener('focus', check);
    window.addEventListener('online', check);
    check();
})();
