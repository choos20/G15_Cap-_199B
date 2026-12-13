(() => {
    'use strict';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const number = new Intl.NumberFormat();
    const themes = {
        emerald: { background: '#071f1a', ink: '#dffdf2', muted: '#9bc9b9', accent: '#24d6a0', grid: '#24d6a0', platform: '#087c5b' },
        blue: { background: '#071c2a', ink: '#e0f7ff', muted: '#9ec8d7', accent: '#38bdf8', grid: '#38bdf8', platform: '#1685b4' },
        violet: { background: '#170f2b', ink: '#f4edff', muted: '#c6b9dc', accent: '#b38cff', grid: '#b38cff', platform: '#7047b9' },
        light: { background: '#f7fbf9', ink: '#173c30', muted: '#60736b', accent: '#087c5b', grid: '#087c5b', platform: '#3e9b78' },
    };
    const fallbackColors = ['#c98208', '#2563eb', '#7c3aed', '#078d70', '#0f766e', '#d94e74'];

    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const readStorage = key => { try { return localStorage.getItem(key); } catch { return null; } };
    const writeStorage = (key, value) => { try { localStorage.setItem(key, value); } catch { /* Preferences are optional. */ } };
    const safeJson = value => {
        try { return JSON.parse(value || 'null'); } catch { return null; }
    };
    const hexToRgb = hex => {
        const value = String(hex || '').replace('#', '');
        const normalized = value.length === 3 ? value.split('').map(part => part + part).join('') : value;
        const parsed = Number.parseInt(normalized, 16);
        return Number.isFinite(parsed) ? { r: parsed >> 16 & 255, g: parsed >> 8 & 255, b: parsed & 255 } : { r: 8, g: 124, b: 91 };
    };
    const rgba = (color, alpha) => {
        const rgb = hexToRgb(color);
        return `rgba(${rgb.r},${rgb.g},${rgb.b},${clamp(alpha, 0, 1)})`;
    };
    const shade = (color, amount) => {
        const rgb = hexToRgb(color);
        const factor = amount < 0 ? 1 + amount : 1;
        const offset = amount > 0 ? 255 * amount : 0;
        return `rgb(${Math.round(rgb.r * factor + offset)},${Math.round(rgb.g * factor + offset)},${Math.round(rgb.b * factor + offset)})`;
    };
    const pointInPolygon = (point, polygon) => {
        let inside = false;
        for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
            const xi = polygon[i].x, yi = polygon[i].y;
            const xj = polygon[j].x, yj = polygon[j].y;
            const intersects = ((yi > point.y) !== (yj > point.y)) && point.x < ((xj - xi) * (point.y - yi)) / ((yj - yi) || 1e-9) + xi;
            if (intersects) inside = !inside;
        }
        return inside;
    };

    function init(root) {
        if (root.dataset.holocityReady === 'true') return;
        root.dataset.holocityReady = 'true';

        const stageScript = root.querySelector('[data-holo-stages]');
        const recordScript = root.querySelector('[data-holo-records]');
        const stages = safeJson(stageScript?.textContent) || [];
        const records = safeJson(recordScript?.textContent) || [];
        const stageByKey = new Map(stages.map((stage, index) => [stage.key, { ...stage, index, color: stage.color || fallbackColors[index % fallbackColors.length] }]));
        const recordsByStage = new Map(stages.map(stage => [stage.key, []]));
        records.forEach(record => {
            if (!recordsByStage.has(record.statusKey)) recordsByStage.set(record.statusKey, []);
            recordsByStage.get(record.statusKey).push(record);
        });

        const preferenceKey = `projectlink:${root.dataset.preferenceKey || 'proposal-status-breakdown'}`;
        const preferences = safeJson(readStorage(preferenceKey)) || {};
        const snapshotKey = `${preferenceKey}:snapshot`;
        const previousSnapshot = safeJson(readStorage(snapshotKey)) || {};
        const currentSnapshot = Object.fromEntries(records.map(record => [String(record.id), record.status]));
        const transfers = records
            .filter(record => previousSnapshot[String(record.id)] && previousSnapshot[String(record.id)] !== record.status)
            .map(record => ({
                record,
                from: previousSnapshot[String(record.id)],
                to: record.statusKey,
            }))
            .filter(transfer => stageByKey.has(resolveStageKey(transfer.from, stages)) && stageByKey.has(transfer.to));
        writeStorage(snapshotKey, JSON.stringify(currentSnapshot));

        const state = {
            mode: ['2d', 'rings', 'city'].includes(preferences.mode) ? preferences.mode : 'city',
            theme: themes[preferences.theme] ? preferences.theme : 'emerald',
            effects: preferences.effects !== false && !reducedMotion.matches,
            glow: Number.isFinite(Number(preferences.glow)) ? clamp(Number(preferences.glow), 0, 1) : .75,
            zoom: clamp(Number(preferences.zoom) || 1, .65, 1.7),
            yaw: -.35,
            pitch: -.18,
            exploded: false,
            autoRotate: false,
            selectedStatus: stages.findIndex(stage => stage.count > 0) >= 0 ? stages.findIndex(stage => stage.count > 0) : 0,
            selectedRecord: null,
            canvas: null,
            ctx: null,
            width: 0,
            height: 0,
            dpr: 1,
            time: 0,
            animationFrame: null,
            dragging: false,
            moved: false,
            pointer: { x: 0, y: 0 },
            hits: [],
            statusHits: [],
            transfer: transfers[0] ? { ...transfers[0], started: performance.now() } : null,
        };

        const modeButtons = [...root.querySelectorAll('[data-holo-mode]')];
        const views = new Map([...root.querySelectorAll('[data-holo-view]')].map(view => [view.dataset.holoView, view]));
        const canvases = new Map([...root.querySelectorAll('[data-holo-canvas]')].map(canvas => [canvas.closest('[data-holo-view]')?.dataset.holoView, canvas]));
        const themeSelect = root.querySelector('[data-holo-theme]');
        const glowInput = root.querySelector('[data-holo-glow]');
        const glowValue = root.querySelector('[data-holo-glow-value]');
        const effectsInput = root.querySelector('[data-holo-effects]');
        const zoomValue = root.querySelector('[data-holo-zoom-value]');
        const inspector = root.querySelector('[data-holo-inspector]');
        const inspectorBody = root.querySelector('[data-holo-inspector-body]');
        const announcement = root.querySelector('[data-holo-announcement]');

        function savePreferences() {
            writeStorage(preferenceKey, JSON.stringify({ mode: state.mode, theme: state.theme, effects: state.effects, glow: state.glow, zoom: state.zoom }));
        }

        function theme() { return themes[state.theme] || themes.emerald; }
        function stageColor(stage) { return stage?.color || fallbackColors[stage?.index % fallbackColors.length] || '#078d70'; }
        function resolveStageKey(status, stageList = stages) {
            if (stageList.some(stage => stage.key === status)) return status;
            if (status === 'submitted') return 'secretary';
            if (status === 'endorsed_by_secretary') return 'coordinator';
            if (status === 'endorsed_by_coordinator') return 'celp_head';
            if (status === 'approved') return 'csa';
            if (status === 'csa_cleared') return 'approved';
            if (String(status).startsWith('returned_by_')) return 'returned';
            return 'returned';
        }

        function updateControls() {
            root.dataset.theme = state.theme;
            themeSelect.value = state.theme;
            glowInput.value = String(Math.round(state.glow * 100));
            glowValue.textContent = `${Math.round(state.glow * 100)}%`;
            effectsInput.checked = state.effects;
            zoomValue.textContent = `${Math.round(state.zoom * 100)}%`;
            root.querySelector('[data-holo-action="explode"]')?.classList.toggle('is-active', state.exploded);
            root.querySelector('[data-holo-action="explode"]')?.setAttribute('aria-pressed', String(state.exploded));
            const effectsButton = root.querySelector('[data-holo-action="effects"]');
            if (effectsButton) {
                effectsButton.setAttribute('aria-pressed', String(state.effects));
                const effectText = effectsButton.querySelector('span');
                if (effectText) effectText.textContent = state.effects ? 'Effects on' : 'Effects off';
                effectsButton.classList.toggle('is-active', state.effects);
            }
            const spinButton = root.querySelector('[data-holo-action="autorotate"]');
            if (spinButton) {
                spinButton.setAttribute('aria-pressed', String(state.autoRotate));
                const spinText = spinButton.querySelector('span');
                if (spinText) spinText.textContent = state.autoRotate ? 'Stop rotate' : 'Auto rotate';
            }
            root.querySelectorAll('[data-holo-status]').forEach(item => item.classList.toggle('is-active', item.dataset.holoStatus === stages[state.selectedStatus]?.key));
        }

        function announce(message) {
            if (announcement) announcement.textContent = message;
        }

        function setMode(mode) {
            if (!['2d', 'rings', 'city'].includes(mode)) return;
            state.mode = mode;
            modeButtons.forEach(button => {
                const active = button.dataset.holoMode === mode;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', String(active));
            });
            views.forEach((view, viewMode) => { view.hidden = viewMode !== mode; });
            if (mode === '2d') {
                stopAnimation();
            } else {
                state.canvas = canvases.get(mode);
                state.ctx = state.canvas?.getContext('2d');
                resizeCanvas();
                startAnimation();
            }
            savePreferences();
            announce(`${mode === '2d' ? '2D View' : mode === 'rings' ? '3D Rings' : 'HoloCity'} selected.`);
        }

        function resizeCanvas() {
            if (!state.canvas || !state.ctx) return;
            const bounds = state.canvas.getBoundingClientRect();
            state.width = Math.max(280, Math.round(bounds.width));
            state.height = Math.max(320, Math.round(bounds.height));
            state.dpr = Math.min(window.devicePixelRatio || 1, 2);
            state.canvas.width = state.width * state.dpr;
            state.canvas.height = state.height * state.dpr;
            state.ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);
            draw();
        }

        function project(x, y, z) {
            const yawCos = Math.cos(state.yaw), yawSin = Math.sin(state.yaw);
            const pitchCos = Math.cos(state.pitch), pitchSin = Math.sin(state.pitch);
            const rotatedX = x * yawCos - z * yawSin;
            const rotatedZ = x * yawSin + z * yawCos;
            const tiltedY = y * pitchCos - rotatedZ * pitchSin;
            const depth = 1 + (y * pitchSin + rotatedZ * pitchCos) * .035;
            const unit = Math.min(state.width, state.height) * .16 * state.zoom;
            return { x: state.width / 2 + rotatedX * unit * depth, y: state.height * .61 - tiltedY * unit * depth, depth };
        }

        function cityPosition(index, count = stages.length) {
            const radius = count <= 3 ? 1.6 : 2.35;
            const angle = -Math.PI / 2 + index * (Math.PI * 2 / Math.max(count, 1));
            return { x: Math.cos(angle) * radius, z: Math.sin(angle) * radius };
        }

        function buildingSize(count, exploded = state.exploded) {
            const floorHeight = Math.max(.055, Math.min(.24, 2.25 / Math.max(count, 1)));
            const gap = exploded ? Math.min(.085, floorHeight * .65) : .018;
            return { floorHeight, gap, total: count * (floorHeight + gap) };
        }

        function polygon(ctx, points, fill, stroke = null, width = 1) {
            if (!points.length) return;
            ctx.beginPath();
            ctx.moveTo(points[0].x, points[0].y);
            points.slice(1).forEach(point => ctx.lineTo(point.x, point.y));
            ctx.closePath();
            if (fill) { ctx.fillStyle = fill; ctx.fill(); }
            if (stroke) { ctx.strokeStyle = stroke; ctx.lineWidth = width; ctx.stroke(); }
        }

        function drawGround(ctx, palette) {
            const { width, height } = state;
            ctx.fillStyle = palette.background;
            ctx.fillRect(0, 0, width, height);
            const glow = ctx.createRadialGradient(width * .5, height * .46, 5, width * .5, height * .5, Math.max(width, height) * .58);
            glow.addColorStop(0, rgba(palette.accent, .12 + state.glow * .11));
            glow.addColorStop(1, rgba(palette.background, 0));
            ctx.fillStyle = glow;
            ctx.fillRect(0, 0, width, height);
            if (!state.effects) return;
            ctx.save();
            ctx.lineWidth = 1;
            ctx.strokeStyle = rgba(palette.grid, .08 + state.glow * .08);
            for (let i = -6; i <= 6; i += 1) {
                const a = project(-4, 0, i * .5), b = project(4, 0, i * .5);
                const c = project(i * .5, 0, -3), d = project(i * .5, 0, 3);
                ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(c.x, c.y); ctx.lineTo(d.x, d.y); ctx.stroke();
            }
            ctx.restore();
        }

        function drawParticles(ctx, palette) {
            if (!state.effects) return;
            const count = Math.min(34, 16 + stages.length * 3);
            for (let i = 0; i < count; i += 1) {
                const phase = state.time * .00025 + i * 1.93;
                const x = Math.sin(phase * .8 + i) * 3.5;
                const z = Math.cos(phase * .62 + i * .7) * 2.7;
                const y = .25 + (Math.sin(phase * 1.3 + i * .2) + 1) * .55;
                const point = project(x, y, z);
                const radius = 1.1 + (i % 3) * .5;
                ctx.beginPath();
                ctx.fillStyle = rgba(palette.accent, .18 + state.glow * .45);
                ctx.shadowBlur = 9 + state.glow * 12;
                ctx.shadowColor = palette.accent;
                ctx.arc(point.x, point.y, radius, 0, Math.PI * 2);
                ctx.fill();
                ctx.shadowBlur = 0;
            }
        }

        function drawEnergyRings(ctx, palette) {
            if (!state.effects) return;
            const cx = state.width / 2, cy = state.height * .63;
            ctx.save();
            ctx.lineWidth = 1.2;
            ctx.strokeStyle = rgba(palette.accent, .18 + state.glow * .22);
            ctx.shadowBlur = 9 + state.glow * 13;
            ctx.shadowColor = palette.accent;
            for (let i = 0; i < 3; i += 1) {
                const radius = Math.min(state.width, state.height) * (.18 + i * .075);
                const wobble = Math.sin(state.time * .001 + i) * 2;
                ctx.beginPath();
                ctx.ellipse(cx, cy + wobble, radius, radius * .23, 0, 0, Math.PI * 2);
                ctx.stroke();
            }
            ctx.restore();
        }

        function drawFloor(ctx, palette, stage, x, z, floorIndex, record, size, hitTarget) {
            const width = .56, depth = .5;
            const y0 = floorIndex * (size.floorHeight + size.gap);
            const y1 = y0 + size.floorHeight;
            const front = [project(x - width / 2, y1, z - depth / 2), project(x + width / 2, y1, z - depth / 2), project(x + width / 2, y0, z - depth / 2), project(x - width / 2, y0, z - depth / 2)];
            const right = [front[1], project(x + width / 2, y1, z + depth / 2), project(x + width / 2, y0, z + depth / 2), front[2]];
            const top = [front[0], front[1], right[1], project(x - width / 2, y1, z + depth / 2)];
            const color = stageColor(stage);
            const selected = state.selectedRecord && Number(state.selectedRecord.id) === Number(record?.id);
            polygon(ctx, right, shade(color, -.28), rgba(color, .9), selected ? 2 : 1);
            polygon(ctx, front, selected ? shade(color, .2) : shade(color, -.08), rgba(color, .85), selected ? 2 : 1);
            polygon(ctx, top, shade(color, .22), rgba(color, .9), 1);
            if (state.effects) {
                ctx.save();
                ctx.shadowBlur = selected ? 20 + state.glow * 20 : 7 + state.glow * 9;
                ctx.shadowColor = color;
                ctx.strokeStyle = rgba(color, selected ? .9 : .45);
                ctx.lineWidth = selected ? 2 : 1;
                polygon(ctx, front, null, ctx.strokeStyle, ctx.lineWidth);
                ctx.restore();
            }
            if (selected) polygon(ctx, [...front].reverse(), rgba('#ffffff', .1), null);
            if (record) hitTarget.push({ polygon: [...front, ...right.slice(1)], record, stage });
        }

        function drawBuilding(ctx, palette, stage, x, z, options = {}) {
            const stageRecords = recordsByStage.get(stage.key) || [];
            const count = stageRecords.length;
            const size = buildingSize(count || 1, state.exploded);
            const floorHits = [];
            if (count) {
                stageRecords.forEach((record, index) => drawFloor(ctx, palette, stage, x, z, index, record, size, floorHits));
            } else {
                const base = [project(x - .4, 0, z - .35), project(x + .4, 0, z - .35), project(x + .4, 0, z + .35), project(x - .4, 0, z + .35)];
                polygon(ctx, base, rgba(stageColor(stage), .25), rgba(stageColor(stage), .8), 1);
            }
            state.hits.push(...floorHits);
            const top = project(x, Math.max(size.total, .18) + .15, z);
            ctx.save();
            ctx.font = '700 11px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.ink;
            ctx.shadowBlur = state.effects ? 7 + state.glow * 8 : 0;
            ctx.shadowColor = stageColor(stage);
            ctx.fillText(`${stage.label} · ${number.format(stage.count)}`, top.x, top.y - 4);
            ctx.restore();
            const hitBase = [project(x - .52, 0, z - .48), project(x + .52, 0, z - .48), project(x + .52, Math.max(size.total, .18), z + .48), project(x - .52, Math.max(size.total, .18), z + .48)];
            state.statusHits.push({ polygon: hitBase, stage });
            if (options.selected) {
                ctx.save();
                ctx.strokeStyle = rgba(stageColor(stage), .95);
                ctx.lineWidth = 2;
                ctx.shadowBlur = 15 + state.glow * 15;
                ctx.shadowColor = stageColor(stage);
                const platform = [project(x - .75, -.02, z - .62), project(x + .75, -.02, z - .62), project(x + .75, -.02, z + .62), project(x - .75, -.02, z + .62)];
                polygon(ctx, platform, rgba(stageColor(stage), .08), ctx.strokeStyle, 2);
                ctx.restore();
            }
        }

        function drawTransfer(ctx, palette) {
            if (!state.transfer || !state.effects) return;
            const elapsed = performance.now() - state.transfer.started;
            const progress = clamp(elapsed / 1900, 0, 1);
            if (progress >= 1) { state.transfer = null; return; }
            const fromKey = resolveStageKey(state.transfer.from);
            const toKey = state.transfer.to;
            const fromStage = stageByKey.get(fromKey), toStage = stageByKey.get(toKey);
            if (!fromStage || !toStage) return;
            const fromIndex = fromStage.index, toIndex = toStage.index;
            const from = state.mode === 'city' ? project(cityPosition(fromIndex).x, 1.05, cityPosition(fromIndex).z) : ringAnchor(fromIndex);
            const to = state.mode === 'city' ? project(cityPosition(toIndex).x, 1.05, cityPosition(toIndex).z) : ringAnchor(toIndex);
            const bend = { x: (from.x + to.x) / 2, y: Math.min(from.y, to.y) - 55 };
            const point = quadratic(from, bend, to, progress);
            ctx.save();
            ctx.lineWidth = 2;
            ctx.strokeStyle = rgba(palette.accent, .72);
            ctx.shadowBlur = 12 + state.glow * 18;
            ctx.shadowColor = palette.accent;
            ctx.beginPath();
            ctx.moveTo(from.x, from.y);
            for (let i = 1; i <= 18; i += 1) { const p = quadratic(from, bend, to, progress * i / 18); ctx.lineTo(p.x, p.y); }
            ctx.stroke();
            ctx.fillStyle = '#fff';
            ctx.beginPath(); ctx.arc(point.x, point.y, 4 + state.glow * 2, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
        }

        function quadratic(a, b, c, t) {
            const one = 1 - t;
            return { x: one * one * a.x + 2 * one * t * b.x + t * t * c.x, y: one * one * a.y + 2 * one * t * b.y + t * t * c.y };
        }

        function ringAnchor(index) {
            const cx = state.width / 2, cy = state.height * .62;
            const radius = Math.min(state.width, state.height) * (.16 + index * .045);
            const angle = -Math.PI / 2 + index * (Math.PI * 2 / Math.max(stages.length, 1));
            return { x: cx + Math.cos(angle) * radius, y: cy + Math.sin(angle) * radius * .34 };
        }

        function drawRings(ctx, palette) {
            drawGround(ctx, palette);
            drawEnergyRings(ctx, palette);
            const cx = state.width / 2, cy = state.height * .62;
            state.statusHits = [];
            state.hits = [];
            stages.forEach((stage, index) => {
                const radius = Math.min(state.width, state.height) * (.16 + index * .045);
                const active = index === state.selectedStatus;
                ctx.save();
                ctx.beginPath();
                ctx.ellipse(cx, cy, radius, radius * .34, 0, 0, Math.PI * 2);
                ctx.strokeStyle = rgba(stageColor(stage), active ? .95 : .48);
                ctx.lineWidth = active ? 3 : 1.4;
                ctx.shadowBlur = active && state.effects ? 13 + state.glow * 16 : 0;
                ctx.shadowColor = stageColor(stage);
                ctx.stroke();
                ctx.restore();
                const anchor = ringAnchor(index);
                state.statusHits.push({ circle: { x: cx, y: cy, radius, ratio: .34 }, stage });
                ctx.save();
                ctx.font = `${active ? 700 : 600} 10px system-ui, sans-serif`;
                ctx.fillStyle = palette.ink;
                ctx.textAlign = 'center';
                ctx.fillText(stage.label, anchor.x, anchor.y - 9);
                ctx.fillStyle = palette.muted;
                ctx.fillText(number.format(stage.count), anchor.x, anchor.y + 5);
                ctx.restore();
            });
            const selectedStage = stages[state.selectedStatus];
            if (selectedStage) drawBuilding(ctx, palette, selectedStage, 0, 0, { selected: true });
            drawParticles(ctx, palette);
            drawTransfer(ctx, palette);
            ctx.save();
            ctx.font = '700 12px system-ui, sans-serif';
            ctx.fillStyle = palette.ink;
            ctx.textAlign = 'center';
            ctx.fillText('Selected status', cx, 23);
            ctx.font = '800 26px system-ui, sans-serif';
            ctx.fillText(number.format(selectedStage?.count || 0), cx, 51);
            ctx.restore();
        }

        function drawCity(ctx, palette) {
            drawGround(ctx, palette);
            drawEnergyRings(ctx, palette);
            state.statusHits = [];
            state.hits = [];
            stages.forEach((stage, index) => {
                const position = cityPosition(index);
                drawBuilding(ctx, palette, stage, position.x, position.z, { selected: index === state.selectedStatus });
            });
            if (state.effects) {
                const wave = (state.time * .00015) % 1;
                ctx.save();
                ctx.strokeStyle = rgba(palette.accent, (.34 - wave * .3) * state.glow);
                ctx.lineWidth = 1.5;
                ctx.beginPath();
                ctx.arc(state.width / 2, state.height * .61, Math.min(state.width, state.height) * (.1 + wave * .55), 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            }
            drawParticles(ctx, palette);
            drawTransfer(ctx, palette);
            ctx.save();
            ctx.font = '700 12px system-ui, sans-serif';
            ctx.fillStyle = palette.muted;
            ctx.textAlign = 'center';
            ctx.fillText('ProjectLink HoloCity · real proposals by current status', state.width / 2, 24);
            ctx.restore();
        }

        function draw() {
            if (!state.ctx || !state.canvas || state.mode === '2d') return;
            const ctx = state.ctx;
            ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);
            ctx.clearRect(0, 0, state.width, state.height);
            const palette = theme();
            if (state.mode === 'rings') drawRings(ctx, palette); else drawCity(ctx, palette);
        }

        function startAnimation() {
            stopAnimation();
            if (!state.effects || state.mode === '2d') { draw(); return; }
            const tick = time => {
                state.time = time;
                if (state.autoRotate) state.yaw += .0022;
                draw();
                state.animationFrame = requestAnimationFrame(tick);
            };
            state.animationFrame = requestAnimationFrame(tick);
        }

        function stopAnimation() {
            if (state.animationFrame) cancelAnimationFrame(state.animationFrame);
            state.animationFrame = null;
        }

        function inspectRecord(record, stage) {
            if (!record || !inspector || !inspectorBody) return;
            state.selectedRecord = record;
            root.querySelector('[data-holo-selection-title]')?.replaceChildren(document.createTextNode(record.title));
            root.querySelector('[data-holo-selection-text]')?.replaceChildren(document.createTextNode(record.reference + ' · ' + record.statusLabel));
            root.querySelector('[data-holo-selection-note]')?.replaceChildren(document.createTextNode('Proposal selected. Open tracking for the full review history.'));
            root.querySelector('[data-holo-inspector-kicker]').textContent = `${stage.label} · proposal inspection`;
            inspectorBody.replaceChildren();
            const title = document.createElement('strong'); title.textContent = record.title;
            const meta = document.createElement('span'); meta.textContent = `${record.reference} · ${record.statusLabel}`;
            const date = document.createElement('span'); date.textContent = record.updatedAt ? `Updated ${new Date(record.updatedAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })}` : 'No update date';
            const link = document.createElement('a'); link.href = record.url; link.textContent = 'Track proposal';
            inspectorBody.append(title, meta, date, link);
            inspector.hidden = false;
            announce(`${record.title} selected. ${record.statusLabel}.`);
            draw();
        }

        function selectStage(stage) {
            if (!stage) return;
            state.selectedStatus = stage.index;
            state.selectedRecord = null;
            if (inspector) inspector.hidden = true;
            root.querySelectorAll('[data-holo-status]').forEach(item => item.classList.toggle('is-active', item.dataset.holoStatus === stage.key));
            root.querySelector('[data-holo-selection-title]')?.replaceChildren(document.createTextNode('Explore ' + stage.label));
            root.querySelector('[data-holo-selection-text]')?.replaceChildren(document.createTextNode(number.format(stage.count) + ' ' + (stage.count === 1 ? 'proposal' : 'proposals') + ' in this review stage. Each floor represents one proposal.'));
            root.querySelector('[data-holo-selection-note]')?.replaceChildren(document.createTextNode('Select a stage to highlight its building.'));
            announce(`${stage.label}: ${number.format(stage.count)} proposals.`);
            draw();
        }

        function pointerPoint(event) {
            const bounds = state.canvas.getBoundingClientRect();
            return { x: event.clientX - bounds.left, y: event.clientY - bounds.top };
        }

        function hitTest(point) {
            for (let i = state.hits.length - 1; i >= 0; i -= 1) if (pointInPolygon(point, state.hits[i].polygon)) return state.hits[i];
            if (state.mode === 'rings') {
                const center = { x: state.width / 2, y: state.height * .62 };
                const dx = point.x - center.x, dy = (point.y - center.y) / .34;
                const distance = Math.hypot(dx, dy);
                let best = null, difference = Infinity;
                stages.forEach((stage, index) => {
                    const radius = Math.min(state.width, state.height) * (.16 + index * .045);
                    const delta = Math.abs(distance - radius);
                    if (delta < difference && delta < 20) { difference = delta; best = { stage }; }
                });
                return best;
            }
            for (let i = state.statusHits.length - 1; i >= 0; i -= 1) if (pointInPolygon(point, state.statusHits[i].polygon)) return state.statusHits[i];
            return null;
        }

        function onPointerDown(event) {
            if (!state.canvas) return;
            state.dragging = true; state.moved = false; state.pointer = pointerPoint(event);
            state.canvas.classList.add('is-dragging');
            state.canvas.setPointerCapture?.(event.pointerId);
        }
        function onPointerMove(event) {
            if (!state.dragging) return;
            const next = pointerPoint(event);
            const dx = next.x - state.pointer.x, dy = next.y - state.pointer.y;
            if (Math.abs(dx) + Math.abs(dy) > 2) state.moved = true;
            state.yaw += dx * .009; state.pitch = clamp(state.pitch + dy * .006, -.95, .85);
            state.pointer = next; draw();
        }
        function onPointerUp(event) {
            if (!state.canvas) return;
            if (state.dragging && !state.moved) {
                const hit = hitTest(pointerPoint(event));
                if (hit?.record) inspectRecord(hit.record, hit.stage);
                else if (hit?.stage) selectStage(hit.stage);
            }
            state.dragging = false; state.canvas.classList.remove('is-dragging');
            state.canvas.releasePointerCapture?.(event.pointerId);
        }

        function rotate(direction) {
            const amount = .18;
            if (direction === 'left') state.yaw -= amount;
            if (direction === 'right') state.yaw += amount;
            if (direction === 'up') state.pitch = clamp(state.pitch - amount, -.95, .85);
            if (direction === 'down') state.pitch = clamp(state.pitch + amount, -.95, .85);
            draw();
        }

        function changeZoom(direction) {
            state.zoom = clamp(state.zoom + (direction === 'in' ? .1 : -.1), .65, 1.7);
            updateControls(); savePreferences(); resizeCanvas();
        }

        function exportPng() {
            if (!state.canvas || state.mode === '2d') {
                setMode('city');
                window.setTimeout(exportPng, 80);
                return;
            }
            draw();
            const link = document.createElement('a');
            link.download = `projectlink-proposal-${state.mode}.png`;
            link.href = state.canvas.toDataURL('image/png');
            link.click();
            announce('Visualization exported as a PNG image.');
        }

        function toggleFullscreen() {
            if (document.fullscreenElement === root) document.exitFullscreen?.();
            else root.requestFullscreen?.();
        }

        function bind() {
            modeButtons.forEach(button => button.addEventListener('click', () => setMode(button.dataset.holoMode)));
            themeSelect.addEventListener('change', () => { state.theme = themeSelect.value; updateControls(); savePreferences(); draw(); });
            glowInput.addEventListener('input', () => { state.glow = Number(glowInput.value) / 100; updateControls(); draw(); });
            glowInput.addEventListener('change', savePreferences);
            effectsInput.addEventListener('change', () => { state.effects = effectsInput.checked && !reducedMotion.matches; updateControls(); savePreferences(); startAnimation(); });
            root.querySelectorAll('[data-holo-rotate]').forEach(button => button.addEventListener('click', () => rotate(button.dataset.holoRotate)));
            root.querySelectorAll('[data-holo-zoom]').forEach(button => button.addEventListener('click', () => changeZoom(button.dataset.holoZoom)));
            root.querySelector('[data-holo-action="explode"]')?.addEventListener('click', () => { state.exploded = !state.exploded; updateControls(); draw(); announce(state.exploded ? 'Proposal floors separated for inspection.' : 'Proposal floors returned to the tower.'); });
            root.querySelector('[data-holo-action="fullscreen"]')?.addEventListener('click', toggleFullscreen);
            root.querySelector('[data-holo-action="export"]')?.addEventListener('click', exportPng);
            root.querySelector('[data-holo-clear]')?.addEventListener('click', () => { state.selectedRecord = null; inspector.hidden = true; draw(); });
            root.querySelector('[data-holo-action="reset"]')?.addEventListener('click', () => {
                state.yaw = -.35; state.pitch = -.18; state.zoom = 1; state.exploded = false; state.autoRotate = false; state.selectedRecord = null;
                inspector.hidden = true; updateControls(); savePreferences(); resizeCanvas(); announce('Visualization view reset.');
            });
            root.querySelector('[data-holo-action="autorotate"]')?.addEventListener('click', () => { state.autoRotate = !state.autoRotate; updateControls(); startAnimation(); announce(state.autoRotate ? 'Automatic rotation started.' : 'Automatic rotation stopped.'); });
            root.querySelector('[data-holo-action="effects"]')?.addEventListener('click', () => { state.effects = !state.effects && !reducedMotion.matches; updateControls(); savePreferences(); startAnimation(); });
            root.querySelectorAll('[data-holo-status]').forEach(button => button.addEventListener('click', () => selectStage(stageByKey.get(button.dataset.holoStatus))));
            canvases.forEach(canvas => {
                canvas.addEventListener('pointerdown', onPointerDown);
                canvas.addEventListener('pointermove', onPointerMove);
                canvas.addEventListener('pointerup', onPointerUp);
                canvas.addEventListener('pointercancel', onPointerUp);
                canvas.addEventListener('wheel', event => { event.preventDefault(); state.zoom = clamp(state.zoom + (event.deltaY < 0 ? .08 : -.08), .65, 1.7); updateControls(); savePreferences(); resizeCanvas(); }, { passive: false });
                canvas.addEventListener('keydown', event => {
                    if (event.key === 'ArrowLeft') { event.preventDefault(); rotate('left'); }
                    if (event.key === 'ArrowRight') { event.preventDefault(); rotate('right'); }
                    if (event.key === 'ArrowUp') { event.preventDefault(); rotate('up'); }
                    if (event.key === 'ArrowDown') { event.preventDefault(); rotate('down'); }
                    if (event.key === '+' || event.key === '=') { event.preventDefault(); changeZoom('in'); }
                    if (event.key === '-' || event.key === '_') { event.preventDefault(); changeZoom('out'); }
                });
            });
            const resizeObserver = new ResizeObserver(() => resizeCanvas());
            canvases.forEach(canvas => resizeObserver.observe(canvas));
            reducedMotion.addEventListener?.('change', event => { if (event.matches) { state.effects = false; updateControls(); stopAnimation(); draw(); } });
        }

        updateControls();
        bind();
        setMode(state.mode);
    }

    document.querySelectorAll('[data-proposal-holocity]').forEach(root => {
        try { init(root); } catch (error) { console.error('Proposal HoloCity failed:', error); }
    });
})();
