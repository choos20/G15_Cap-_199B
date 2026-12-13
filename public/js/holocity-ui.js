(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reducedMotion.matches) return;

    let frame = 0;
    document.addEventListener('pointermove', event => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = 0;
            document.body.style.setProperty('--holo-pointer-x', event.clientX + 'px');
            document.body.style.setProperty('--holo-pointer-y', event.clientY + 'px');
        });
    }, { passive: true });
})();
