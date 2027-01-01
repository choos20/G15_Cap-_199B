{{-- Usage:
    <x-hologram :photo="asset('images/team/ritchie/front.png')" name="Ritchie Bob B. Napiñas" role="Developer · HNU BSIT-4" :angles="['front' => ..., 'threeQuarter' => ..., 'side' => ...]" />
--}}
@props([
    'photo',
    'name' => 'Member',
    'role' => '',
    'angles' => null,
    'accent' => '#2ee6a0',
    'softMask' => null,
])

@php
    $isJpg = is_string($photo) && (bool) preg_match('/\.jpe?g(\?.*)?$/i', $photo);
    $useSoftMask = $softMask !== null ? (bool) $softMask : ($isJpg && empty($angles));
    $anglesJson = !empty($angles) ? json_encode($angles, JSON_UNESCAPED_SLASHES) : '';
@endphp

<div
    class="holo {{ $useSoftMask ? 'holo--soft-mask' : '' }}"
    role="button"
    tabindex="0"
    aria-pressed="false"
    aria-label="Show hologram of {{ $name }}"
    data-holo
    data-holo-name="{{ $name }}"
    data-holo-role="{{ $role }}"
    data-holo-accent="{{ $accent }}"
    @if($anglesJson) data-holo-angles="{{ $anglesJson }}" @endif
>
    <span class="sr-only">{{ $name }}@if($role) — {{ $role }}@endif</span>

    <div class="holo-beam" aria-hidden="true">
        <span class="holo-mote holo-mote--1"></span>
        <span class="holo-mote holo-mote--2"></span>
        <span class="holo-mote holo-mote--3"></span>
        <span class="holo-mote holo-mote--4"></span>
    </div>

    <div class="holo-pop">
        <div class="holo-tilt" data-holo-tilt>
            <div class="holo-float">
                <div class="holo-mirror" data-holo-mirror>
                    <img
                        src="{{ $photo }}"
                        alt="{{ $name }}"
                        draggable="false"
                        loading="eager"
                        data-holo-img
                    >
                    <div
                        class="holo-scan"
                        data-holo-scan
                        @if(!$useSoftMask) style="-webkit-mask-image:url('{{ $photo }}');mask-image:url('{{ $photo }}')" @endif
                        aria-hidden="true"
                    ></div>
                </div>
            </div>
        </div>
    </div>

    <div class="holo-device" aria-hidden="true">
        <span class="holo-device__ring"></span>
        <span class="holo-device__core"></span>
    </div>

    <div class="holo-caption" aria-hidden="true">
        <span class="holo-caption__idle">Tap projector</span>
        <span class="holo-caption__active">
            <strong class="holo-caption__name">{{ $name }}</strong>
            @if($role)
                <span class="holo-caption__role">{{ $role }}</span>
            @endif
            <span class="holo-caption__hint">Drag to rotate · Tap to close</span>
        </span>
    </div>
</div>

@once
<style>
.holo {
    position: relative;
    width: min(300px, 86vw);
    height: 440px;
    margin: 0 auto;
    perspective: 900px;
    cursor: pointer;
    touch-action: pan-y;
    user-select: none;
    -webkit-user-select: none;
    -webkit-tap-highlight-color: transparent;
    outline: none;
}

.holo:focus-visible .holo-device {
    box-shadow: 0 10px 0 #072219, 0 0 0 4px rgba(110, 231, 183, 0.5), 0 0 36px #2ee6a0;
}

/* Glowing circular projector device */
.holo-device {
    position: absolute;
    left: 50%;
    bottom: 68px;
    width: 174px;
    height: 44px;
    margin-left: -87px;
    border-radius: 50%;
    border: 2px solid #2ee6a0;
    background: radial-gradient(ellipse at 50% 45%, #e6fff5 0%, #2ee6a0 30%, #0b2a1f 72%, #051610 100%);
    box-shadow:
        0 9px 0 #072219,
        0 14px 26px rgba(0, 0, 0, 0.55),
        0 0 28px rgba(46, 230, 160, 0.65);
    animation: holo-pulse 2.2s ease-in-out infinite;
    transition: transform 220ms ease, box-shadow 260ms ease;
    z-index: 3;
}

.holo:hover .holo-device {
    transform: scale(1.04);
    box-shadow:
        0 9px 0 #072219,
        0 16px 30px rgba(0, 0, 0, 0.6),
        0 0 38px rgba(46, 230, 160, 0.85);
}

.holo-device__ring {
    position: absolute;
    inset: -8px -14px;
    border-radius: 50%;
    border: 1px dashed rgba(46, 230, 160, 0.45);
    pointer-events: none;
    transition: opacity 300ms ease, transform 300ms ease;
}

.holo-device__core {
    position: absolute;
    inset: 9px 36px;
    border-radius: 50%;
    background: radial-gradient(ellipse at center, #ffffff 0%, rgba(46, 230, 160, 0.7) 55%, transparent 100%);
    opacity: 0.75;
    pointer-events: none;
}

.holo.is-on .holo-device {
    box-shadow:
        0 9px 0 #072219,
        0 14px 28px rgba(0, 0, 0, 0.6),
        0 0 42px rgba(46, 230, 160, 0.95);
}

.holo.is-on .holo-device__ring {
    border-style: solid;
    border-color: rgba(110, 231, 183, 0.5);
    box-shadow: 0 0 18px rgba(46, 230, 160, 0.35);
}

/* Upward volumetric light beam */
.holo-beam {
    position: absolute;
    left: 6px;
    right: 6px;
    bottom: 90px;
    height: 325px;
    background: linear-gradient(
        180deg,
        transparent 0%,
        rgba(46, 230, 160, 0.14) 38%,
        rgba(46, 230, 160, 0.42) 100%
    );
    clip-path: polygon(2% 0%, 98% 0%, 66% 100%, 34% 100%);
    transform: scaleY(0);
    transform-origin: bottom;
    opacity: 0;
    transition: transform 0.38s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease;
    pointer-events: none;
    z-index: 1;
    overflow: hidden;
}

.holo.is-on .holo-beam {
    transform: scaleY(1);
    opacity: 1;
}

/* Subtle rising holographic light motes inside beam */
.holo-mote {
    position: absolute;
    bottom: 6px;
    width: 3px;
    height: 3px;
    border-radius: 50%;
    background: #b8ffe3;
    box-shadow: 0 0 8px #2ee6a0;
    opacity: 0;
}

.holo.is-on .holo-mote {
    animation: holo-mote-rise 2.6s linear infinite;
}

.holo-mote--1 { left: 42%; animation-delay: 0s; }
.holo-mote--2 { left: 56%; animation-delay: 0.7s; }
.holo-mote--3 { left: 48%; animation-delay: 1.4s; }
.holo-mote--4 { left: 52%; animation-delay: 2.0s; }

/* Pop-up hologram container */
.holo-pop {
    position: absolute;
    left: 14px;
    right: 14px;
    bottom: 108px;
    height: 300px;
    transform-origin: 50% 100%;
    transform: scale(0.05) translateY(24px);
    opacity: 0;
    transition: transform 0.32s ease-in, opacity 0.25s ease;
    pointer-events: none;
    z-index: 2;
}

.holo.is-on .holo-pop {
    transform: scale(1) translateY(0);
    opacity: 0.96;
    transition:
        transform 0.76s cubic-bezier(0.2, 1.48, 0.38, 1) 0.18s,
        opacity 0.28s ease 0.18s;
}

.holo-tilt,
.holo-float,
.holo-mirror {
    width: 100%;
    height: 100%;
}

.holo-tilt {
    transform-style: preserve-3d;
    transition: transform 140ms ease-out;
    will-change: transform;
}

.holo.is-dragging .holo-tilt {
    transition: none;
}

.holo-float {
    position: relative;
    animation: holo-float 3.2s ease-in-out infinite;
}

.holo-mirror {
    position: relative;
    display: flex;
    align-items: flex-end;
    justify-content: center;
}

/* Cutout photo — no card, no frame */
.holo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: bottom center;
    pointer-events: none;
    filter:
        drop-shadow(0 0 8px rgba(46, 230, 160, 0.9))
        drop-shadow(0 0 24px rgba(46, 230, 160, 0.55));
    animation: holo-flicker 4.4s linear infinite;
}

/* Soft bust mask fallback for non-transparent JPGs until PNG cutouts are added */
.holo--soft-mask .holo-mirror {
    width: 224px;
    height: 248px;
    margin: auto auto 8px;
    -webkit-mask-image: radial-gradient(ellipse 48% 50% at 50% 47%, #000 56%, rgba(0, 0, 0, 0.65) 75%, transparent 98%);
    mask-image: radial-gradient(ellipse 48% 50% at 50% 47%, #000 56%, rgba(0, 0, 0, 0.65) 75%, transparent 98%);
}

.holo--soft-mask img {
    object-fit: cover;
    object-position: center 20%;
}

/* Masked holographic scanlines */
.holo-scan {
    position: absolute;
    inset: 0;
    pointer-events: none;
    background: repeating-linear-gradient(
        180deg,
        transparent 0 3px,
        rgba(46, 230, 160, 0.28) 3px 4px
    );
    -webkit-mask-size: contain;
    mask-size: contain;
    -webkit-mask-position: bottom center;
    mask-position: bottom center;
    -webkit-mask-repeat: no-repeat;
    mask-repeat: no-repeat;
}

/* Floating caption beneath emitter */
.holo-caption {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    min-height: 58px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    text-align: center;
    pointer-events: none;
    z-index: 4;
}

.holo-caption__idle {
    margin-top: 10px;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgba(167, 243, 208, 0.72);
    transition: opacity 220ms ease, transform 220ms ease;
}

.holo-caption__active {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    opacity: 0;
    transform: translateY(6px);
    transition: opacity 320ms ease 240ms, transform 320ms ease 240ms;
}

.holo-caption__name {
    font-size: 0.88rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    color: #ecfdf5;
    text-shadow: 0 0 14px rgba(46, 230, 160, 0.45);
    line-height: 1.25;
}

.holo-caption__role {
    font-size: 0.74rem;
    color: #86efac;
    line-height: 1.25;
}

.holo-caption__hint {
    margin-top: 2px;
    font-size: 0.67rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: rgba(167, 243, 208, 0.62);
}

.holo.is-on .holo-caption__idle {
    opacity: 0;
    transform: translateY(-4px);
}

.holo.is-on .holo-caption__active {
    opacity: 1;
    transform: translateY(0);
}

@keyframes holo-float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

@keyframes holo-flicker {
    0%, 91%, 95%, 100% { opacity: 1; }
    92.5% { opacity: 0.52; }
    94% { opacity: 0.88; }
}

@keyframes holo-pulse {
    0%, 100% { filter: brightness(1); }
    50% { filter: brightness(1.3); }
}

@keyframes holo-mote-rise {
    0% { transform: translateY(0) scale(0.6); opacity: 0; }
    20% { opacity: 0.75; }
    85% { opacity: 0.3; }
    100% { transform: translateY(-260px) scale(1.1); opacity: 0; }
}

@media (prefers-reduced-motion: reduce) {
    .holo,
    .holo * {
        animation: none !important;
        transition-duration: 0.01ms !important;
    }
}
</style>

<script>
(() => {
    const stateMap = new WeakMap();
    let drag = null;

    const parseAngles = (el) => {
        const raw = el.getAttribute('data-holo-angles');
        if (!raw) return null;
        try {
            const parsed = JSON.parse(raw);
            if (parsed && parsed.front && parsed.threeQuarter && parsed.side) {
                // Preload turnaround frames so rotation has zero flash
                [parsed.front, parsed.threeQuarter, parsed.side].forEach((src) => {
                    const pre = new Image();
                    pre.src = src;
                });
                return parsed;
            }
        } catch { /* fallback to single-image tilt */ }
        return null;
    };

    const getState = (el) => {
        let st = stateMap.get(el);
        if (!st) {
            st = {
                angleY: 0,
                angleX: 0,
                angles: parseAngles(el),
                currentSrc: el.querySelector('[data-holo-img]')?.getAttribute('src') || '',
                unlockedOnce: false,
            };
            stateMap.set(el, st);
        }
        return st;
    };

    const applyRotation = (el, degY, degX = 0) => {
        const st = getState(el);
        const tiltEl = el.querySelector('[data-holo-tilt]');
        const mirrorEl = el.querySelector('[data-holo-mirror]');
        const imgEl = el.querySelector('[data-holo-img]');
        const scanEl = el.querySelector('[data-holo-scan]');
        if (!tiltEl || !imgEl) return;

        if (st.angles) {
            const clampedY = Math.max(-95, Math.min(95, degY));
            const clampedX = Math.max(-12, Math.min(12, degX));
            st.angleY = clampedY;
            st.angleX = clampedX;

            const absY = Math.abs(clampedY);
            let nextSrc = st.angles.front;
            let flip = false;
            let residualY = clampedY;

            if (absY >= 60) {
                nextSrc = st.angles.side;
                flip = clampedY < 0;
                residualY = (clampedY > 0 ? 1 : -1) * ((absY - 75) * 0.45);
            } else if (absY >= 20) {
                nextSrc = st.angles.threeQuarter;
                flip = clampedY < 0;
                residualY = (clampedY > 0 ? 1 : -1) * ((absY - 40) * 0.55);
            } else {
                residualY = clampedY * 0.7;
            }

            if (st.currentSrc !== nextSrc) {
                st.currentSrc = nextSrc;
                imgEl.src = nextSrc;
                if (scanEl && !el.classList.contains('holo--soft-mask')) {
                    scanEl.style.webkitMaskImage = `url('${nextSrc}')`;
                    scanEl.style.maskImage = `url('${nextSrc}')`;
                }
            }

            if (mirrorEl) {
                mirrorEl.style.transform = flip ? 'scaleX(-1)' : '';
            }
            tiltEl.style.transform = `rotateY(${residualY.toFixed(1)}deg) rotateX(${clampedX.toFixed(1)}deg)`;
        } else {
            const clampedY = Math.max(-45, Math.min(45, degY));
            const clampedX = Math.max(-12, Math.min(12, degX));
            st.angleY = clampedY;
            st.angleX = clampedX;
            tiltEl.style.transform = `rotateY(${clampedY.toFixed(1)}deg) rotateX(${clampedX.toFixed(1)}deg)`;
        }
    };

    const setActive = (el, nextOn, { silent = false } = {}) => {
        const st = getState(el);
        const wasOn = el.classList.contains('is-on');
        if (wasOn === nextOn) return;

        el.classList.toggle('is-on', nextOn);
        el.setAttribute('aria-pressed', String(nextOn));

        if (nextOn) {
            st.unlockedOnce = true;
            if (navigator.vibrate && !silent) {
                try { navigator.vibrate(12); } catch { /* optional */ }
            }
        } else {
            applyRotation(el, 0, 0);
        }

        if (!silent) {
            el.dispatchEvent(new CustomEvent('hologram:toggle', {
                bubbles: true,
                detail: {
                    on: nextOn,
                    unlockedOnce: st.unlockedOnce,
                    name: el.dataset.holoName || '',
                    role: el.dataset.holoRole || '',
                    accent: el.dataset.holoAccent || '#2ee6a0',
                },
            }));
        }
    };

    const initHolo = (el) => {
        if (el.dataset.holoInit === '1') return;
        el.dataset.holoInit = '1';
        getState(el);
        el.holoSet = (on, opts) => setActive(el, Boolean(on), opts);
        el.holoReset = () => {
            const st = getState(el);
            st.unlockedOnce = false;
            setActive(el, false, { silent: true });
            applyRotation(el, 0, 0);
        };
    };

    const initAllHolos = () => {
        document.querySelectorAll('[data-holo]').forEach(initHolo);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllHolos, { once: true });
    } else {
        initAllHolos();
    }
    window.ProjectLinkHolo = {
        set: (el, on, opts) => { initHolo(el); setActive(el, Boolean(on), opts); },
        reset: (el) => { initHolo(el); el.holoReset(); },
    };

    document.addEventListener('pointerdown', (e) => {
        const el = e.target.closest('[data-holo]');
        if (!el || !e.isPrimary || e.button !== 0) return;

        const st = getState(el);
        drag = {
            el,
            pointerId: e.pointerId,
            startX: e.clientX,
            startY: e.clientY,
            baseAngleY: st.angleY,
            moved: false,
        };
        el.classList.add('is-dragging');
        el.setPointerCapture?.(e.pointerId);
    });

    document.addEventListener('pointermove', (e) => {
        if (!drag || e.pointerId !== drag.pointerId) return;
        const dx = e.clientX - drag.startX;
        const dy = e.clientY - drag.startY;
        if (Math.hypot(dx, dy) > 8) {
            drag.moved = true;
        }
        if (drag.moved && drag.el.classList.contains('is-on')) {
            const st = getState(drag.el);
            const sensitivity = st.angles ? 0.55 : 0.42;
            const nextY = drag.baseAngleY + dx * sensitivity;
            const nextX = Math.max(-10, Math.min(10, -dy * 0.12));
            applyRotation(drag.el, nextY, nextX);
        }
    });

    const endDrag = (e) => {
        if (!drag || (e.pointerId !== undefined && e.pointerId !== drag.pointerId)) return;
        const { el, moved } = drag;
        el.classList.remove('is-dragging');

        if (!moved) {
            setActive(el, !el.classList.contains('is-on'));
        } else if (el.classList.contains('is-on')) {
            // Settle vertical tilt gently back to 0 while keeping horizontal rotation angle
            const st = getState(el);
            applyRotation(el, st.angleY, 0);
        }

        drag = null;
    };

    document.addEventListener('pointerup', endDrag);
    document.addEventListener('pointercancel', endDrag);

    document.addEventListener('keydown', (e) => {
        const el = e.target.closest('[data-holo]');
        if (!el) return;

        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            setActive(el, !el.classList.contains('is-on'));
        } else if (el.classList.contains('is-on') && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
            e.preventDefault();
            const st = getState(el);
            const step = st.angles ? 30 : 15;
            const delta = e.key === 'ArrowRight' ? step : -step;
            applyRotation(el, st.angleY + delta, 0);
        }
    });
})();
</script>
@endonce
