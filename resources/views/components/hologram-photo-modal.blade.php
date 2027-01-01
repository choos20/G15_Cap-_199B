<style>
    .holo-photo-dialog {
        width: min(460px, calc(100vw - 28px));
        max-width: none;
        max-height: calc(100dvh - 28px);
        margin: auto;
        padding: 0;
        border: 0;
        background: transparent;
        color: #f0fdf8;
        font-family: var(--font-sans, system-ui, -apple-system, sans-serif);
        overflow: visible;
    }

    .holo-photo-dialog::backdrop {
        background: rgba(3, 14, 12, 0.76);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .holo-photo-dialog:not([open]) {
        display: none;
    }

    .holo-card {
        position: relative;
        display: flex;
        flex-direction: column;
        border-radius: 22px;
        background:
            radial-gradient(ellipse 90% 55% at 50% 0%, rgba(46, 230, 160, 0.09) 0%, transparent 65%),
            linear-gradient(180deg, rgba(8, 34, 29, 0.96) 0%, rgba(5, 22, 19, 0.98) 100%);
        border: 1px solid rgba(255, 255, 255, 0.1);
        box-shadow:
            0 32px 80px rgba(0, 0, 0, 0.58),
            0 0 0 1px rgba(46, 230, 160, 0.08),
            inset 0 1px 0 rgba(255, 255, 255, 0.09);
        overflow: hidden;
        animation: holo-card-enter 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    @keyframes holo-card-enter {
        from {
            opacity: 0;
            transform: translateY(10px) scale(0.97);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* Subtle 2px top light-sweep during open, fades out cleanly */
    .holo-top-sweep {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        overflow: hidden;
        pointer-events: none;
        z-index: 5;
        opacity: 0;
        transition: opacity 280ms ease;
    }

    .holo-card.is-revealing .holo-top-sweep {
        opacity: 1;
    }

    .holo-top-sweep__bar {
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent 0%, rgba(46, 230, 160, 0.85) 50%, transparent 100%);
        transform: translateX(-100%);
    }

    .holo-card.is-revealing .holo-top-sweep__bar {
        animation: holo-top-bar 560ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    @keyframes holo-top-bar {
        from { transform: translateX(-100%); }
        to { transform: translateX(100%); }
    }

    /* Minimal institutional header */
    .holo-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px 14px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07);
    }

    .holo-brand {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .holo-brand__title {
        margin: 0;
        font-size: 0.94rem;
        font-weight: 700;
        letter-spacing: -0.01em;
        color: #f4fffb;
        line-height: 1.25;
    }

    .holo-brand__subtitle {
        margin: 0;
        font-size: 0.76rem;
        font-weight: 500;
        color: rgba(196, 233, 220, 0.68);
        line-height: 1.3;
    }

    .holo-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        padding: 0;
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: rgba(255, 255, 255, 0.05);
        color: rgba(236, 253, 245, 0.84);
        cursor: pointer;
        transition: background 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .holo-close:hover {
        background: rgba(255, 255, 255, 0.12);
        border-color: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    .holo-close:focus-visible {
        outline: 2px solid #2ee6a0;
        outline-offset: 2px;
    }

    /* Studio-grade emerald portrait stage */
    .holo-stage {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 28px 24px 20px;
        overflow: hidden;
        isolation: isolate;
    }

    /* Soft diffused ambient upward glow */
    .holo-ambient {
        position: absolute;
        bottom: 10px;
        left: 50%;
        transform: translateX(-50%);
        width: min(360px, 90%);
        height: 260px;
        background: radial-gradient(
            ellipse 58% 68% at 50% 82%,
            rgba(46, 230, 160, 0.2) 0%,
            rgba(16, 152, 108, 0.08) 48%,
            transparent 76%
        );
        pointer-events: none;
        z-index: 0;
    }

    /* Portrait container */
    .holo-portrait-frame {
        position: relative;
        z-index: 2;
        width: min(264px, 68vw);
        aspect-ratio: 1 / 1;
        border-radius: 20px;
        padding: 4px;
        background: linear-gradient(
            180deg,
            rgba(255, 255, 255, 0.18) 0%,
            rgba(46, 230, 160, 0.18) 55%,
            rgba(46, 230, 160, 0.34) 100%
        );
        box-shadow:
            0 20px 44px rgba(0, 0, 0, 0.45),
            0 0 36px rgba(46, 230, 160, 0.14);
    }

    .holo-portrait-inner {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 16px;
        overflow: hidden;
        background: radial-gradient(circle at 50% 30%, #12463a 0%, #07201b 72%, #041411 100%);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .holo-portrait-img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        filter: blur(10px) brightness(1.06);
        opacity: 0.72;
        transform: scale(1.03);
        transition:
            filter 520ms cubic-bezier(0.22, 1, 0.36, 1),
            opacity 420ms ease,
            transform 520ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .holo-portrait-img[hidden] {
        display: none;
    }

    .holo-card.is-revealed .holo-portrait-img {
        filter: blur(0px) brightness(1);
        opacity: 1;
        transform: scale(1);
    }

    /* Clean monogram fallback */
    .holo-initials {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        height: 100%;
        color: #d7fff0;
        filter: blur(6px);
        opacity: 0.65;
        transition: filter 460ms cubic-bezier(0.22, 1, 0.36, 1), opacity 380ms ease;
    }

    .holo-initials[hidden] {
        display: none;
    }

    .holo-card.is-revealed .holo-initials {
        filter: blur(0px);
        opacity: 1;
    }

    .holo-initials__letters {
        font-size: clamp(3.1rem, 11vw, 4.25rem);
        font-weight: 750;
        letter-spacing: 0.03em;
        line-height: 1;
        background: linear-gradient(180deg, #ffffff 0%, #8bf5cc 100%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .holo-initials__caption {
        font-size: 0.75rem;
        font-weight: 500;
        color: rgba(196, 233, 220, 0.62);
    }

    /* Brief glass light-sweep during reveal (fades out completely once settled) */
    .holo-sweep {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            transparent 0%,
            rgba(46, 230, 160, 0.06) 44%,
            rgba(184, 255, 228, 0.32) 50%,
            rgba(46, 230, 160, 0.06) 56%,
            transparent 100%
        );
        transform: translateY(-100%);
        opacity: 0;
        pointer-events: none;
        z-index: 3;
    }

    .holo-card.is-revealing .holo-sweep {
        animation: holo-portrait-sweep 540ms cubic-bezier(0.32, 0, 0.22, 1) forwards;
    }

    @keyframes holo-portrait-sweep {
        0% { transform: translateY(-100%); opacity: 0; }
        18% { opacity: 1; }
        82% { opacity: 0.85; }
        100% { transform: translateY(100%); opacity: 0; }
    }

    /* Understated frosted pedestal reflection */
    .holo-pedestal {
        position: relative;
        z-index: 1;
        width: 170px;
        height: 16px;
        margin-top: 16px;
        border-radius: 50%;
        background: radial-gradient(
            ellipse at 50% 50%,
            rgba(46, 230, 160, 0.42) 0%,
            rgba(46, 230, 160, 0.14) 55%,
            transparent 82%
        );
        filter: blur(2px);
    }

    .holo-pedestal::after {
        content: '';
        position: absolute;
        inset: 3px 22px;
        border-radius: 50%;
        border: 1px solid rgba(46, 230, 160, 0.28);
    }

    /* Editorial identity footer */
    .holo-footer {
        padding: 4px 24px 22px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 8px;
    }

    .holo-identity {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 7px;
        opacity: 0;
        transform: translateY(6px);
        transition: opacity 320ms ease 120ms, transform 360ms cubic-bezier(0.22, 1, 0.36, 1) 120ms;
    }

    .holo-card.is-revealed .holo-identity {
        opacity: 1;
        transform: translateY(0);
    }

    .holo-identity__name {
        margin: 0;
        font-size: 1.18rem;
        font-weight: 750;
        letter-spacing: -0.015em;
        color: #f6fffb;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .holo-identity__meta {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .holo-identity__role {
        display: inline-flex;
        align-items: center;
        padding: 3px 11px;
        border-radius: 999px;
        border: 1px solid rgba(46, 230, 160, 0.28);
        background: rgba(46, 230, 160, 0.11);
        color: #9af7d4;
        font-size: 0.76rem;
        font-weight: 650;
        line-height: 1.35;
    }

    .holo-identity__role[hidden] {
        display: none;
    }

    .holo-identity__email {
        font-size: 0.84rem;
        color: rgba(214, 240, 230, 0.78);
        overflow-wrap: anywhere;
    }

    .holo-identity__email[hidden] {
        display: none;
    }

    .holo-hint {
        margin: 6px 0 0;
        font-size: 0.75rem;
        color: rgba(182, 218, 205, 0.54);
    }

    @media (max-width: 480px) {
        .holo-header {
            padding: 15px 16px 12px;
        }
        .holo-stage {
            padding: 22px 16px 16px;
        }
        .holo-footer {
            padding: 4px 16px 18px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .holo-card {
            animation: none;
        }
        .holo-top-sweep,
        .holo-sweep {
            display: none !important;
        }
        .holo-portrait-img,
        .holo-initials,
        .holo-identity {
            transition: none !important;
            transform: none !important;
        }
    }
</style>

<dialog
    class="holo-photo-dialog"
    id="hologram-photo-modal"
    data-hologram-photo-modal
    aria-labelledby="hologram-modal-title"
    aria-describedby="hologram-modal-hint"
>
    <div class="holo-card" data-holo-card>
        <div class="holo-top-sweep" aria-hidden="true">
            <div class="holo-top-sweep__bar" data-holo-top-bar></div>
        </div>

        <header class="holo-header">
            <div class="holo-brand">
                <h2 class="holo-brand__title" id="hologram-modal-title">ProjectLink</h2>
                <p class="holo-brand__subtitle">Holy Name University</p>
            </div>
            <button
                type="button"
                class="holo-close"
                data-holo-close
                aria-label="Close profile photo viewer"
                title="Close (Esc)"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>
        </header>

        <div class="holo-stage">
            <div class="holo-ambient" aria-hidden="true"></div>
            <div class="holo-portrait-frame">
                <div class="holo-portrait-inner">
                    <img class="holo-portrait-img" data-holo-image src="" alt="" hidden>
                    <div class="holo-initials" data-holo-initials hidden>
                        <span class="holo-initials__letters" data-holo-initials-text>U</span>
                        <span class="holo-initials__caption">No profile photo</span>
                    </div>
                    <div class="holo-sweep" data-holo-sweep aria-hidden="true"></div>
                </div>
            </div>
            <div class="holo-pedestal" aria-hidden="true"></div>
        </div>

        <footer class="holo-footer">
            <div class="holo-identity">
                <p class="holo-identity__name" data-holo-name></p>
                <div class="holo-identity__meta">
                    <span class="holo-identity__role" data-holo-role hidden></span>
                    <span class="holo-identity__email" data-holo-email hidden></span>
                </div>
            </div>
            <p class="holo-hint" id="hologram-modal-hint">Press Esc or click outside to close.</p>
        </footer>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.querySelector('[data-hologram-photo-modal]');
        if (!dialog) return;

        const card = dialog.querySelector('[data-holo-card]');
        const closeButton = dialog.querySelector('[data-holo-close]');
        const imageEl = dialog.querySelector('[data-holo-image]');
        const initialsWrap = dialog.querySelector('[data-holo-initials]');
        const initialsText = dialog.querySelector('[data-holo-initials-text]');
        const nameEl = dialog.querySelector('[data-holo-name]');
        const roleEl = dialog.querySelector('[data-holo-role]');
        const emailEl = dialog.querySelector('[data-holo-email]');
        const sweepEl = dialog.querySelector('[data-holo-sweep]');
        const topBarEl = dialog.querySelector('[data-holo-top-bar]');

        const REVEAL_MS = 560;
        let revealTimer = null;
        let lastTrigger = null;

        const computeInitials = (name, provided) => {
            if (provided && String(provided).trim()) {
                return String(provided).trim().slice(0, 3).toUpperCase();
            }
            const parts = String(name || 'User').trim().split(/\s+/).filter(Boolean);
            const letters = parts.slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('');
            return letters || 'U';
        };

        const clearRevealTimer = () => {
            if (revealTimer !== null) {
                window.clearTimeout(revealTimer);
                revealTimer = null;
            }
        };

        const showFallbackInitials = (initials) => {
            imageEl.hidden = true;
            imageEl.removeAttribute('src');
            imageEl.alt = '';
            initialsText.textContent = initials;
            initialsWrap.hidden = false;
        };

        const resetSweep = (el) => {
            if (!el) return;
            el.style.animation = 'none';
            void el.offsetWidth;
            el.style.animation = '';
        };

        const openHologramProfileModal = (options = {}) => {
            const {
                photoUrl = '',
                name = 'User',
                role = '',
                email = '',
                initials = '',
            } = options || {};

            clearRevealTimer();

            const cleanName = String(name || 'User').trim() || 'User';
            const cleanRole = String(role || '').trim();
            const cleanEmail = String(email || '').trim();
            const cleanPhoto = String(photoUrl || '').trim();
            const resolvedInitials = computeInitials(cleanName, initials);

            if (cleanPhoto) {
                initialsWrap.hidden = true;
                imageEl.onerror = () => showFallbackInitials(resolvedInitials);
                imageEl.src = cleanPhoto;
                imageEl.alt = `Profile photo of ${cleanName}`;
                imageEl.hidden = false;
            } else {
                showFallbackInitials(resolvedInitials);
            }

            nameEl.textContent = cleanName;

            if (cleanRole) {
                roleEl.textContent = cleanRole;
                roleEl.hidden = false;
            } else {
                roleEl.textContent = '';
                roleEl.hidden = true;
            }

            if (cleanEmail) {
                emailEl.textContent = cleanEmail;
                emailEl.hidden = false;
            } else {
                emailEl.textContent = '';
                emailEl.hidden = true;
            }

            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            card.classList.remove('is-revealing', 'is-revealed');

            if (!dialog.open) {
                dialog.showModal();
            }

            if (prefersReducedMotion) {
                card.classList.add('is-revealed');
                closeButton?.focus();
                return;
            }

            resetSweep(sweepEl);
            resetSweep(topBarEl);
            card.classList.add('is-revealing');

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    card.classList.add('is-revealed');
                });
            });

            revealTimer = window.setTimeout(() => {
                card.classList.remove('is-revealing');
                revealTimer = null;
            }, REVEAL_MS);

            closeButton?.focus();
        };

        const closeModal = () => {
            clearRevealTimer();
            if (dialog.open) {
                dialog.close();
            }
        };

        window.openHologramProfileModal = openHologramProfileModal;

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-profile-photo-trigger]');
            if (!trigger) return;

            event.preventDefault();
            event.stopPropagation();

            lastTrigger = trigger;
            openHologramProfileModal({
                photoUrl: trigger.getAttribute('data-profile-photo-url') || '',
                name: trigger.getAttribute('data-profile-photo-name') || 'User',
                role: trigger.getAttribute('data-profile-photo-role') || '',
                email: trigger.getAttribute('data-profile-photo-email') || '',
                initials: trigger.getAttribute('data-profile-photo-initials') || '',
            });
        });

        closeButton?.addEventListener('click', closeModal);

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeModal();
            }
        });

        dialog.addEventListener('cancel', () => {
            clearRevealTimer();
        });

        dialog.addEventListener('close', () => {
            clearRevealTimer();
            card.classList.remove('is-revealing', 'is-revealed');
            imageEl.onerror = null;
            imageEl.removeAttribute('src');
            imageEl.alt = '';
            imageEl.hidden = true;
            initialsWrap.hidden = true;
            if (lastTrigger && document.contains(lastTrigger)) {
                lastTrigger.focus();
            }
            lastTrigger = null;
        });
    })();
</script>
