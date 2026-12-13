(() => {
    const shell = document.querySelector('.pl-holocity-shell');
    if (!shell || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    let frame = 0;
    let nextX = 16;
    let nextY = 8;

    shell.addEventListener('pointermove', event => {
        nextX = (event.clientX / Math.max(window.innerWidth, 1)) * 100;
        nextY = (event.clientY / Math.max(window.innerHeight, 1)) * 100;
        if (frame) return;
        frame = requestAnimationFrame(() => {
            shell.style.setProperty('--holo-pointer-x', `${nextX}%`);
            shell.style.setProperty('--holo-pointer-y', `${nextY}%`);
            frame = 0;
        });
    }, {passive: true});
})();
