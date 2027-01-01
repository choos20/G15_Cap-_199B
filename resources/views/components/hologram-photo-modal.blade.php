<style>
    .holo-photo-dialog {
        width: min(560px, calc(100vw - 28px));
        max-width: none;
        max-height: calc(100dvh - 28px);
        margin: auto;
        padding: 0;
        border: 0;
        background: transparent;
        color: #e6fff5;
        overflow: visible;
    }

    .holo-photo-dialog::backdrop {
        background: radial-gradient(circle at 50% 42%, rgba(7, 32, 27, 0.78) 0%, rgba(2, 10, 8, 0.92) 72%);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }

    .holo-photo-dialog:not([open]) {
        display: none;
    }

    .holo-hud {
        position: relative;
        display: flex;
        flex-direction: column;
        border-radius: 20px;
        background:
            radial-gradient(ellipse 80% 55% at 50% 100%, rgba(46, 230, 160, 0.14) 0%, transparent 72%),
            linear-gradient(180deg, rgba(7, 32, 27, 0.95) 0%, rgba(4, 20, 17, 0.97) 100%);
        border: 1px solid rgba(46, 230, 160, 0.32);
        box-shadow:
            0 28px 80px rgba(0, 0, 0, 0.65),
            0 0 36px rgba(46, 230, 160, 0.14),
            inset 0 1px 0 rgba(46, 230, 160, 0.22);
        overflow: hidden;
        animation: holo-frame-in 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    @keyframes holo-frame-in {
        from {
            opacity: 0;
            transform: translateY(10px) scale(0.96);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* Corner HUD brackets */
    .holo-corner {
        position: absolute;
        width: 18px;
        height: 18px;
        pointer-events: none;
        z-index: 4;
    }

    .holo-corner::before,
    .holo-corner::after {
        content: '';
        position: absolute;
        background: #2ee6a0;
        box-shadow: 0 0 10px rgba(46, 230, 160, 0.8);
    }

    .holo-corner--tl { top: 8px; left: 8px; }
    .holo-corner--tl::before { top: 0; left: 0; width: 16px; height: 2px; }
    .holo-corner--tl::after { top: 0; left: 0; width: 2px; height: 16px; }

    .holo-corner--tr { top: 8px; right: 8px; }
    .holo-corner--tr::before { top: 0; right: 0; width: 16px; height: 2px; }
    .holo-corner--tr::after { top: 0; right: 0; width: 2px; height: 16px; }

    .holo-corner--bl { bottom: 8px; left: 8px; }
    .holo-corner--bl::before { bottom: 0; left: 0; width: 16px; height: 2px; }
    .holo-corner--bl::after { bottom: 0; left: 0; width: 2px; height: 16px; }

    .holo-corner--br { bottom: 8px; right: 8px; }
    .holo-corner--br::before { bottom: 0; right: 0; width: 16px; height: 2px; }
    .holo-corner--br::after { bottom: 0; right: 0; width: 2px; height: 16px; }

    /* Header */
    .holo-header {
        position: relative;
        z-index: 3;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px 14px;
        border-bottom: 1px solid rgba(46, 230, 160, 0.16);
        background: rgba(7, 32, 27, 0.65);
    }

    .holo-brand {
        min-width: 0;
    }

    .holo-brand__title {
        margin: 0;
        font-size: 0.96rem;
        font-weight: 800;
        letter-spacing: 0.01em;
        color: #ecfff8;
        line-height: 1.25;
    }

    .holo-brand__subtitle {
        margin: 3px 0 0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.72rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: rgba(46, 230, 160, 0.82);
    }

    .holo-header__right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .holo-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 10px;
        border-radius: 999px;
        border: 1px solid rgba(46, 230, 160, 0.35);
        background: rgba(46, 230, 160, 0.09);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #7ef7c9;
        white-space: nowrap;
        transition: border-color 180ms ease, background 180ms ease, color 180ms ease;
    }

    .holo-status__dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #2ee6a0;
        box-shadow: 0 0 10px #2ee6a0;
        animation: holo-dot-pulse 650ms ease-in-out infinite;
    }

    .holo-hud.is-verified .holo-status {
        border-color: rgba(46, 230, 160, 0.6);
        background: rgba(46, 230, 160, 0.16);
        color: #2ee6a0;
    }

    .holo-hud.is-verified .holo-status__dot {
        animation: none;
        box-shadow: 0 0 12px #2ee6a0;
    }

    @keyframes holo-dot-pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.35; transform: scale(0.75); }
    }

    .holo-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: 1px solid rgba(46, 230, 160, 0.3);
        background: rgba(7, 32, 27, 0.7);
        color: #c8f9e6;
        font-size: 1.3rem;
        line-height: 1;
        cursor: pointer;
        transition: background 150ms ease, border-color 150ms ease, color 150ms ease, transform 150ms ease;
    }

    .holo-close:hover {
        background: rgba(46, 230, 160, 0.18);
        border-color: #2ee6a0;
        color: #ffffff;
        transform: scale(1.04);
    }

    .holo-close:focus-visible {
        outline: 3px solid #2ee6a0;
        outline-offset: 2px;
    }

    /* Projection Stage */
    .holo-stage {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 26px 24px 18px;
        min-height: 315px;
        background:
            radial-gradient(circle at 50% 44%, rgba(46, 230, 160, 0.16) 0%, rgba(7, 32, 27, 0.4) 48%, rgba(3, 14, 12, 0.92) 86%);
        overflow: hidden;
        isolation: isolate;
    }

    /* Subtle HUD grid behind projection */
    .holo-stage::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(46, 230, 160, 0.05) 1px, transparent 1px),
            linear-gradient(90deg, rgba(46, 230, 160, 0.05) 1px, transparent 1px);
        background-size: 26px 26px;
        mask-image: radial-gradient(circle at 50% 50%, #000 35%, transparent 82%);
        -webkit-mask-image: radial-gradient(circle at 50% 50%, #000 35%, transparent 82%);
        pointer-events: none;
        z-index: 0;
    }

    /* Volumetric upward light cone */
    .holo-cone {
        position: absolute;
        bottom: 34px;
        left: 50%;
        transform: translateX(-50%);
        width: min(380px, 88%);
        height: 280px;
        background: linear-gradient(
            180deg,
            rgba(46, 230, 160, 0.02) 0%,
            rgba(46, 230, 160, 0.12) 48%,
            rgba(46, 230, 160, 0.34) 100%
        );
        clip-path: polygon(6% 0%, 94% 0%, 66% 100%, 34% 100%);
        filter: blur(2px);
        pointer-events: none;
        z-index: 1;
        opacity: 0.9;
    }

    /* Portrait frame */
    .holo-portrait-wrap {
        position: relative;
        z-index: 2;
        width: min(232px, 64vw);
        aspect-ratio: 1 / 1;
        border-radius: 18px;
        padding: 5px;
        background: linear-gradient(160deg, rgba(46, 230, 160, 0.45), rgba(7, 32, 27, 0.65) 55%, rgba(46, 230, 160, 0.38));
        box-shadow:
            0 0 34px rgba(46, 230, 160, 0.28),
            0 12px 32px rgba(0, 0, 0, 0.45);
        margin-bottom: 18px;
    }

    .holo-portrait-inner {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 14px;
        overflow: hidden;
        background: radial-gradient(circle at 50% 35%, #114338 0%, #07201b 72%, #03110e 100%);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .holo-portrait-img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        filter: blur(11px) saturate(0.5) brightness(1.12) contrast(1.08);
        opacity: 0.72;
        transform: scale(1.04);
        transition:
            filter 520ms cubic-bezier(0.22, 1, 0.36, 1),
            opacity 420ms ease,
            transform 520ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .holo-portrait-img[hidden] {
        display: none;
    }

    .holo-hud.is-verified .holo-portrait-img {
        filter: blur(0px) saturate(1) brightness(1) contrast(1.02);
        opacity: 1;
        transform: scale(1);
    }

    /* Stylized glowing initials fallback */
    .holo-initials {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        width: 100%;
        height: 100%;
        color: #2ee6a0;
        text-shadow: 0 0 18px rgba(46, 230, 160, 0.65), 0 0 40px rgba(46, 230, 160, 0.3);
        filter: blur(8px);
        opacity: 0.65;
        transition: filter 480ms cubic-bezier(0.22, 1, 0.36, 1), opacity 420ms ease;
    }

    .holo-initials[hidden] {
        display: none;
    }

    .holo-hud.is-verified .holo-initials {
        filter: blur(0px);
        opacity: 1;
    }

    .holo-initials__letters {
        font-size: clamp(3rem, 11vw, 4.2rem);
        font-weight: 800;
        letter-spacing: 0.06em;
        line-height: 1;
    }

    .holo-initials__tag {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.65rem;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(182, 250, 224, 0.72);
    }

    /* CRT Scanlines overlay (softens once revealed) */
    .holo-scanlines {
        position: absolute;
        inset: 0;
        background: repeating-linear-gradient(
            180deg,
            rgba(46, 230, 160, 0.14) 0px,
            rgba(46, 230, 160, 0.14) 1px,
            rgba(3, 18, 15, 0.24) 2px,
            rgba(3, 18, 15, 0.24) 4px
        );
        opacity: 0.9;
        pointer-events: none;
        z-index: 3;
        transition: opacity 420ms ease;
    }

    .holo-hud.is-verified .holo-scanlines {
        opacity: 0.24;
    }

    /* Sweeping green laser scanline during decryption */
    .holo-laser {
        position: absolute;
        left: 0;
        right: 0;
        top: -12%;
        height: 4px;
        background: linear-gradient(90deg, transparent 0%, #2ee6a0 18%, #d9fff0 50%, #2ee6a0 82%, transparent 100%);
        box-shadow:
            0 0 14px 3px rgba(46, 230, 160, 0.85),
            0 0 28px 6px rgba(46, 230, 160, 0.45);
        pointer-events: none;
        z-index: 4;
        opacity: 0;
    }

    .holo-hud.is-decrypting .holo-laser {
        animation: holo-laser-sweep 640ms cubic-bezier(0.35, 0, 0.25, 1) forwards;
    }

    @keyframes holo-laser-sweep {
        0% { top: -4%; opacity: 0; }
        12% { opacity: 1; }
        88% { opacity: 1; }
        100% { top: 104%; opacity: 0; }
    }

    /* Hologram emitter base */
    .holo-emitter {
        position: relative;
        z-index: 2;
        width: 196px;
        height: 30px;
        border-radius: 50%;
        background: radial-gradient(ellipse at 50% 45%, #b9ffe3 0%, #2ee6a0 34%, #0d6e52 68%, #041d17 100%);
        border: 1.5px solid rgba(46, 230, 160, 0.72);
        box-shadow:
            0 0 24px rgba(46, 230, 160, 0.52),
            0 10px 24px rgba(0, 0, 0, 0.65),
            inset 0 2px 6px rgba(255, 255, 255, 0.45);
    }

    .holo-emitter::after {
        content: '';
        position: absolute;
        inset: -6px -14px;
        border-radius: 50%;
        border: 1px solid rgba(46, 230, 160, 0.26);
        pointer-events: none;
    }

    /* Footer Telemetry */
    .holo-footer {
        position: relative;
        z-index: 3;
        padding: 15px 20px 18px;
        border-top: 1px solid rgba(46, 230, 160, 0.16);
        background: rgba(5, 24, 20, 0.86);
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .holo-progress-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.7rem;
        letter-spacing: 0.08em;
        color: rgba(169, 244, 214, 0.8);
    }

    .holo-progress-track {
        position: relative;
        width: 100%;
        height: 5px;
        border-radius: 999px;
        background: rgba(46, 230, 160, 0.14);
        overflow: hidden;
    }

    .holo-progress-fill {
        width: 0%;
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #0ea472 0%, #2ee6a0 75%, #b8ffe4 100%);
        box-shadow: 0 0 12px rgba(46, 230, 160, 0.75);
    }

    .holo-identity {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 5px;
    }

    .holo-identity__name {
        margin: 0;
        font-size: 1.12rem;
        font-weight: 800;
        color: #f0fff9;
        letter-spacing: 0.01em;
        min-height: 1.45em;
        overflow-wrap: anywhere;
    }

    .holo-hud.is-decrypting .holo-identity__name {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        color: #2ee6a0;
    }

    .holo-identity__meta {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
        min-height: 24px;
    }

    .holo-identity__role {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 999px;
        border: 1px solid rgba(46, 230, 160, 0.36);
        background: rgba(46, 230, 160, 0.12);
        color: #8bf9ce;
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    .holo-identity__role[hidden] {
        display: none;
    }

    .holo-identity__email {
        font-size: 0.82rem;
        color: rgba(212, 245, 232, 0.82);
        overflow-wrap: anywhere;
    }

    .holo-identity__email[hidden] {
        display: none;
    }

    .holo-hint {
        margin: 2px 0 0;
        text-align: center;
        font-size: 0.76rem;
        color: rgba(169, 224, 203, 0.68);
    }

    @media (max-width: 520px) {
        .holo-header {
            padding: 14px 14px 12px;
            flex-wrap: wrap;
        }
        .holo-header__right {
            width: 100%;
            justify-content: space-between;
        }
        .holo-stage {
            padding: 20px 16px 14px;
            min-height: 270px;
        }
        .holo-emitter {
            width: 164px;
            height: 24px;
        }
        .holo-footer {
            padding: 12px 14px 15px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .holo-hud {
            animation: none;
        }
        .holo-status__dot {
            animation: none;
        }
        .holo-laser {
            display: none !important;
        }
        .holo-portrait-img,
        .holo-initials,
        .holo-scanlines {
            transition: none !important;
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
    <div class="holo-hud" data-holo-hud>
        <span class="holo-corner holo-corner--tl" aria-hidden="true"></span>
        <span class="holo-corner holo-corner--tr" aria-hidden="true"></span>
        <span class="holo-corner holo-corner--bl" aria-hidden="true"></span>
        <span class="holo-corner holo-corner--br" aria-hidden="true"></span>

        <header class="holo-header">
            <div class="holo-brand">
                <h2 class="holo-brand__title" id="hologram-modal-title">ProjectLink - Holy Name University</h2>
                <p class="holo-brand__subtitle">Manage Profile // Holographic Decryption</p>
            </div>
            <div class="holo-header__right">
                <span class="holo-status" role="status" aria-live="polite" data-holo-status>
                    <span class="holo-status__dot" aria-hidden="true"></span>
                    <span data-holo-status-text>DECRYPTING PROFILE...</span>
                </span>
                <button
                    type="button"
                    class="holo-close"
                    data-holo-close
                    aria-label="Close holographic profile viewer"
                    title="Close (Esc)"
                >&times;</button>
            </div>
        </header>

        <div class="holo-stage">
            <div class="holo-cone" aria-hidden="true"></div>
            <div class="holo-portrait-wrap">
                <div class="holo-portrait-inner">
                    <img class="holo-portrait-img" data-holo-image src="" alt="" hidden>
                    <div class="holo-initials" data-holo-initials hidden>
                        <span class="holo-initials__letters" data-holo-initials-text>U</span>
                        <span class="holo-initials__tag">NO PHOTO UPLOADED</span>
                    </div>
                    <div class="holo-scanlines" aria-hidden="true"></div>
                    <div class="holo-laser" data-holo-laser aria-hidden="true"></div>
                </div>
            </div>
            <div class="holo-emitter" aria-hidden="true"></div>
        </div>

        <footer class="holo-footer">
            <div>
                <div class="holo-progress-row">
                    <span data-holo-hash>HEX // 0x00000000</span>
                    <span data-holo-percent>0%</span>
                </div>
                <div class="holo-progress-track" aria-hidden="true">
                    <div class="holo-progress-fill" data-holo-progress></div>
                </div>
            </div>

            <div class="holo-identity">
                <p class="holo-identity__name" data-holo-name></p>
                <div class="holo-identity__meta">
                    <span class="holo-identity__role" data-holo-role hidden></span>
                    <span class="holo-identity__email" data-holo-email hidden></span>
                </div>
            </div>

            <p class="holo-hint" id="hologram-modal-hint">Press Esc or click outside the photo to close.</p>
        </footer>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.querySelector('[data-hologram-photo-modal]');
        if (!dialog) return;

        const hud = dialog.querySelector('[data-holo-hud]');
        const closeButton = dialog.querySelector('[data-holo-close]');
        const statusText = dialog.querySelector('[data-holo-status-text]');
        const imageEl = dialog.querySelector('[data-holo-image]');
        const initialsWrap = dialog.querySelector('[data-holo-initials]');
        const initialsText = dialog.querySelector('[data-holo-initials-text]');
        const hashEl = dialog.querySelector('[data-holo-hash]');
        const percentEl = dialog.querySelector('[data-holo-percent]');
        const progressEl = dialog.querySelector('[data-holo-progress]');
        const nameEl = dialog.querySelector('[data-holo-name]');
        const roleEl = dialog.querySelector('[data-holo-role]');
        const emailEl = dialog.querySelector('[data-holo-email]');
        const laserEl = dialog.querySelector('[data-holo-laser]');

        const CIPHER_CHARS = '0123456789ABCDEF#@%*';
        const DURATION_MS = 650;
        let rafId = null;
        let lastTrigger = null;

        const computeInitials = (name, provided) => {
            if (provided && String(provided).trim()) {
                return String(provided).trim().slice(0, 3).toUpperCase();
            }
            const parts = String(name || 'User').trim().split(/\s+/).filter(Boolean);
            const letters = parts.slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('');
            return letters || 'U';
        };

        const randomHex = (len = 8) => {
            let out = '';
            for (let i = 0; i < len; i += 1) {
                out += CIPHER_CHARS[Math.floor(Math.random() * 16)];
            }
            return out;
        };

        const scrambleText = (target, progress) => {
            const text = String(target || '');
            const revealCount = Math.floor(text.length * progress);
            let out = '';
            for (let i = 0; i < text.length; i += 1) {
                const ch = text[i];
                if (ch === ' ' || i < revealCount) {
                    out += ch;
                } else {
                    out += CIPHER_CHARS[Math.floor(Math.random() * CIPHER_CHARS.length)];
                }
            }
            return out;
        };

        const stopAnimation = () => {
            if (rafId !== null) {
                cancelAnimationFrame(rafId);
                rafId = null;
            }
        };

        const showFallbackInitials = (initials) => {
            imageEl.hidden = true;
            imageEl.removeAttribute('src');
            imageEl.alt = '';
            initialsText.textContent = initials;
            initialsWrap.hidden = false;
        };

        const finalizeReveal = (displayName) => {
            stopAnimation();
            hud.classList.remove('is-decrypting');
            hud.classList.add('is-verified');
            statusText.textContent = 'IDENTITY VERIFIED';
            percentEl.textContent = '100%';
            progressEl.style.width = '100%';
            hashEl.textContent = 'SIG // VERIFIED';
            nameEl.textContent = displayName;
        };

        const openHologramProfileModal = (options = {}) => {
            const {
                photoUrl = '',
                name = 'User',
                role = '',
                email = '',
                initials = '',
            } = options || {};

            stopAnimation();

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

            if (!dialog.open) {
                dialog.showModal();
            }

            if (prefersReducedMotion) {
                finalizeReveal(cleanName);
                closeButton?.focus();
                return;
            }

            // Reset laser animation cleanly on consecutive opens
            hud.classList.remove('is-verified', 'is-decrypting');
            if (laserEl) {
                laserEl.style.animation = 'none';
                void laserEl.offsetWidth;
                laserEl.style.animation = '';
            }
            hud.classList.add('is-decrypting');

            statusText.textContent = 'DECRYPTING PROFILE...';
            percentEl.textContent = '0%';
            progressEl.style.width = '0%';
            hashEl.textContent = `HEX // 0x${randomHex(8)}`;
            nameEl.textContent = scrambleText(cleanName, 0);

            const startTime = performance.now();
            const tick = (now) => {
                const elapsed = now - startTime;
                const rawProgress = Math.min(1, elapsed / DURATION_MS);
                // Ease-out cubic for snappy, crisp feel
                const eased = 1 - Math.pow(1 - rawProgress, 3);
                const pct = Math.round(eased * 100);

                percentEl.textContent = `${pct}%`;
                progressEl.style.width = `${pct}%`;

                if (rawProgress < 1) {
                    hashEl.textContent = `HEX // 0x${randomHex(8)}`;
                    nameEl.textContent = scrambleText(cleanName, eased);
                    rafId = requestAnimationFrame(tick);
                } else {
                    finalizeReveal(cleanName);
                }
            };

            rafId = requestAnimationFrame(tick);
            closeButton?.focus();
        };

        const closeModal = () => {
            stopAnimation();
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
            stopAnimation();
        });

        dialog.addEventListener('close', () => {
            stopAnimation();
            hud.classList.remove('is-decrypting', 'is-verified');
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
