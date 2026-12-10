const motion = matchMedia('(prefers-reduced-motion: reduce)');

function formatterFor(element) {
    const decimals = Math.max(0, Number.parseInt(element.dataset.countUpDecimals || '0', 10) || 0);

    return new Intl.NumberFormat(document.documentElement.lang || 'en', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
}

function valueFor(element) {
    return Number.parseFloat(String(element.dataset.countUp).replaceAll(',', ''));
}

function renderValue(element, value) {
    const prefix = element.dataset.countUpPrefix || '';
    const suffix = element.dataset.countUpSuffix || '';
    return `${prefix}${formatterFor(element).format(value)}${suffix}`;
}

export function initCountUp() {
    const active = new Map();
    const elements = [...document.querySelectorAll('[data-count-up]')].filter(element => {
        if (element.dataset.countUpReady) return false;

        const value = valueFor(element);
        if (!Number.isFinite(value)) return false;

        element.dataset.countUpReady = 'true';
        return true;
    });

    const finish = element => {
        element.textContent = renderValue(element, valueFor(element));
    };

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;

            observer.unobserve(entry.target);
            const element = entry.target;
            const value = valueFor(element);

            if (motion.matches || value === 0) {
                finish(element);
                return;
            }

            const start = performance.now();
            const tick = now => {
                const progress = Math.min(1, (now - start) / 650);
                const eased = 1 - (1 - progress) ** 3;
                element.textContent = renderValue(element, value * eased);

                if (progress < 1) {
                    active.set(element, requestAnimationFrame(tick));
                } else {
                    active.delete(element);
                    finish(element);
                }
            };

            active.set(element, requestAnimationFrame(tick));
        });
    }, {threshold: .15});

    elements.forEach(element => observer.observe(element));

    motion.addEventListener('change', () => {
        if (!motion.matches) return;

        active.forEach((frame, element) => {
            cancelAnimationFrame(frame);
            finish(element);
        });
        active.clear();
    }, {once: true});
}

const boot = () => initCountUp();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, {once: true});
} else {
    boot();
}
