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
        const stages = (safeJson(stageScript?.textContent) || []).map((stage, index) => ({ ...stage, index, color: stage.color || fallbackColors[index % fallbackColors.length] }));
        const records = safeJson(recordScript?.textContent) || [];
        const stageByKey = new Map(stages.map(stage => [stage.key, stage]));
        const recordsByStage = new Map(stages.map(stage => [stage.key, []]));
        records.forEach(record => {
            if (!recordsByStage.has(record.statusKey)) recordsByStage.set(record.statusKey, []);
            recordsByStage.get(record.statusKey).push(record);
        });

        // Keep the overview readable as the dataset grows. The visual floor
        // count is capped while the underlying proposal count remains exact.
        const floorScaleOptions = [1, 2, 3, 5, 10, 20, 25, 50, 100];
        const chooseFloorScale = maxCount => {
            const count = Math.max(0, Number(maxCount) || 0);
            let scale = floorScaleOptions.find(candidate => Math.ceil(count / candidate) <= 12) || floorScaleOptions[floorScaleOptions.length - 1];
            while (Math.ceil(count / scale) > 12) scale *= 2;
            return Math.max(1, scale);
        };
        const maxStageCount = Math.max(0, ...stages.map(stage => Number(stage.count || 0)));
        const floorScale = chooseFloorScale(maxStageCount);
        const floorGroupsByStage = new Map(stages.map(stage => {
            const stageRecords = recordsByStage.get(stage.key) || [];
            const count = Math.max(0, Number(stage.count || stageRecords.length));
            const groups = [];
            for (let start = 0; start < count; start += floorScale) {
                groups.push({
                    index: groups.length,
                    proposalCount: Math.min(floorScale, count - start),
                    capacity: floorScale,
                    records: stageRecords.slice(start, start + floorScale),
                });
            }
            return [stage.key, groups];
        }));
        const floorGroupsFor = stage => floorGroupsByStage.get(stage?.key) || [];
        const overviewStage = () => stages.reduce((best, stage) => {
            if (!best || Number(stage.count || 0) > Number(best.count || 0)) return stage;
            return best;
        }, null);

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

        const availableModes = (root.dataset.holoModes || '2d,rings,city').split(',').map(mode => mode.trim()).filter(Boolean);

        const state = {
            mode: availableModes.includes(preferences.mode) ? preferences.mode : (availableModes.includes('city') ? 'city' : availableModes[0]),
            theme: themes[preferences.theme] ? preferences.theme : 'emerald',
            effects: preferences.effects !== false && !reducedMotion.matches,
            glow: Number.isFinite(Number(preferences.glow)) ? clamp(Number(preferences.glow), 0, 1) : .75,
            zoom: clamp(Number(preferences.zoom) || 1, .65, 1.7),
            yaw: -.44,
            pitch: 1.0,
            exploded: false,
            autoRotate: false,
            selectedStatus: Number.isInteger(preferences.selectedStatus) ? clamp(preferences.selectedStatus, -1, stages.length - 1) : -1,
            selectedRecord: null,
            selectedGroup: null,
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
            ringHits: [],
            labelBoxes: [],
            transfer: transfers[0] ? { ...transfers[0], started: performance.now() } : null,
            geometry: 1,
            originY: 0,
            cityHeights: stages.map(() => 0),
            towerHeight: 0,
            towerTarget: 0,
            floorScale,
            visible: true,
        };

        const modeButtons = [...root.querySelectorAll('[data-holo-mode]')];
        const views = new Map([...root.querySelectorAll('[data-holo-view]')].map(view => [view.dataset.holoView, view]));
        const canvases = new Map([...root.querySelectorAll('[data-holo-canvas]')].map(canvas => [canvas.closest('[data-holo-view]')?.dataset.holoView, canvas]));
        const barView = views.get('2d');
        const barColumns = [...root.querySelectorAll('[data-holo-view="2d"] .pl-holo-bar-column')];
        let barsAnimated = false;
        let barAnimations = [];
        const themeSelect = root.querySelector('[data-holo-theme]');
        const glowInput = root.querySelector('[data-holo-glow]');
        const glowValue = root.querySelector('[data-holo-glow-value]');
        const effectsInput = root.querySelector('[data-holo-effects]');
        const zoomValue = root.querySelector('[data-holo-zoom-value]');
        const inspector = root.querySelector('[data-holo-inspector]');
        const inspectorBody = root.querySelector('[data-holo-inspector-body]');
        const announcement = root.querySelector('[data-holo-announcement]');
        const recordsUrl = root.dataset.holoRecordsUrl || '';

        function floorUnit() { return state.exploded ? 33 : 25; }
        function floorGap() { return state.exploded ? 8 : 0; }
        function ringsDisplayStage() { return stages[state.selectedStatus] || overviewStage(); }
        function stageHeight(stage) {
            const floors = floorGroupsFor(stage).length;
            return floors ? floors * floorUnit() + Math.max(0, floors - 1) * floorGap() : 0;
        }
        function updateFloorScaleReadout() {
            root.querySelectorAll('[data-holo-floor-scale]').forEach(element => {
                element.textContent = `${number.format(state.floorScale)} proposal${state.floorScale === 1 ? '' : 's'}/floor`;
            });
        }

        function savePreferences() {
            writeStorage(preferenceKey, JSON.stringify({ mode: state.mode, theme: state.theme, effects: state.effects, glow: state.glow, zoom: state.zoom, selectedStatus: state.selectedStatus }));
        }

        function theme() { return themes[state.theme] || themes.emerald; }
        function stageColor(stage) { return stage?.color || fallbackColors[stage?.index % fallbackColors.length] || '#078d70'; }
        function displayCount(value) { return Number(value) > 0 ? number.format(value) : '×'; }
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
            root.querySelectorAll('.pl-holo-angle').forEach(angle => {
                angle.textContent = state.mode === '2d' ? 'Top view' : (Math.round((state.pitch * 180 / Math.PI + 360) % 360) + '° tilt · ' + Math.round(state.zoom * 100) + '%');
            });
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
            updateFloorScaleReadout();
            const isTwoD = state.mode === '2d';
            root.querySelectorAll('[data-holo-rotate],[data-holo-zoom],[data-holo-action="autorotate"],[data-holo-action="explode"]').forEach(control => { control.disabled = isTwoD; });
        }

        function announce(message) {
            if (announcement) announcement.textContent = message;
        }

        function cancelBarAnimations() {
            barAnimations.forEach(animation => animation.cancel?.());
            barAnimations = [];
        }

        function animateBars(force = false) {
            if (!barColumns.length || state.mode !== '2d' || !state.visible) return;
            if (barsAnimated && !force) return;
            barsAnimated = true;
            cancelBarAnimations();

            const shouldAnimate = state.effects && !reducedMotion.matches && typeof Element.prototype.animate === 'function';
            barColumns.forEach((column, index) => {
                const bar = column.querySelector('[data-holo-bar-height]');
                if (!bar) return;
                const target = clamp(Number(bar.dataset.holoBarHeight) || 0, 0, 100);
                const labels = [...column.querySelectorAll(':scope > strong, :scope > b, :scope > small')];
                if (!shouldAnimate) {
                    bar.style.height = `${target}%`;
                    labels.forEach(label => { label.style.opacity = '1'; label.style.transform = 'translateY(0)'; });
                    return;
                }

                const delay = index * 85;
                bar.style.height = '0%';
                labels.forEach(label => { label.style.opacity = '0'; label.style.transform = 'translateY(8px)'; });
                const barAnimation = bar.animate(
                    [{ height: '0%' }, { height: `${target}%` }],
                    { duration: 700, delay, easing: 'cubic-bezier(.2,.75,.2,1)', fill: 'forwards' },
                );
                barAnimation.onfinish = () => { bar.style.height = `${target}%`; };
                barAnimations.push(barAnimation);
                labels.forEach((label, labelIndex) => {
                    const labelAnimation = label.animate(
                        [{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'translateY(0)' }],
                        { duration: 360, delay: delay + 280 + labelIndex * 35, easing: 'ease-out', fill: 'forwards' },
                    );
                    labelAnimation.onfinish = () => { label.style.opacity = '1'; label.style.transform = 'translateY(0)'; };
                    barAnimations.push(labelAnimation);
                });
            });
        }

        function animateBarsWhenVisible() {
            if (state.mode !== '2d' || !barView || !state.visible) return;
            const bounds = barView.getBoundingClientRect();
            if (bounds.bottom > 0 && bounds.top < window.innerHeight) {
                window.requestAnimationFrame(() => animateBars());
            }
        }

        function setMode(mode) {
            if (!availableModes.includes(mode)) return;
            state.mode = mode;
            modeButtons.forEach(button => {
                const active = button.dataset.holoMode === mode;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', String(active));
            });
            views.forEach((view, viewMode) => { view.hidden = viewMode !== mode; });
            updateControls();
            state.cityHeights = stages.map(() => 0);
            state.towerHeight = 0;
            state.towerTarget = mode === 'rings'
                ? stageHeight(ringsDisplayStage())
                : state.selectedStatus >= 0 ? stageHeight(stages[state.selectedStatus]) : 0;
            if (!state.effects || reducedMotion.matches) {
                state.cityHeights = stages.map(stage => stageHeight(stage));
                state.towerHeight = state.towerTarget;
            }
            if (mode === '2d') {
                stopAnimation();
                animateBarsWhenVisible();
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

        function baseProject(x, y, z = 0) {
            const c = Math.cos(state.yaw), s = Math.sin(state.yaw);
            const a = x * c - y * s, b = x * s + y * c;
            const yy = b * Math.cos(state.pitch) - z * Math.sin(state.pitch);
            const depth = b * Math.sin(state.pitch) + z * Math.cos(state.pitch);
            const perspective = 680 / (680 - depth);
            return {
                x: state.width / 2 + a * perspective * state.geometry,
                y: state.originY + yy * perspective * state.geometry,
                depth,
            };
        }

        function project(x, y, z = 0) {
            const point = baseProject(x, y, z);
            return {
                x: state.width / 2 + (point.x - state.width / 2) * state.zoom,
                y: state.originY + (point.y - state.originY) * state.zoom,
                depth: point.depth,
            };
        }

        function point(radius, angle, z = 0) {
            return project(radius * Math.cos(angle), radius * Math.sin(angle), z);
        }

        function arcPoints(radius, start, end, z = 0) {
            const steps = Math.max(2, Math.ceil(Math.abs(end - start) * 30));
            return Array.from({ length: steps + 1 }, (_, index) => point(radius, start + (end - start) * index / steps, z));
        }

        function stroke(points, color, width = 1, glow = 0) {
            if (points.length < 2) return;
            const context = state.ctx;
            if (!context) return;
            const drawPath = () => {
                context.beginPath();
                context.moveTo(points[0].x, points[0].y);
                points.slice(1).forEach(point => context.lineTo(point.x, point.y));
                context.strokeStyle = color;
                context.lineWidth = width;
                context.stroke();
            };
            context.save();
            context.lineCap = 'round';
            context.lineJoin = 'round';
            if (glow && state.effects) {
                context.shadowColor = color;
                context.shadowBlur = glow * state.glow;
                drawPath();
            }
            context.shadowBlur = 0;
            drawPath();
            context.restore();
        }

        function glowArc(radius, start, end, z, color, width, alpha = 1) {
            const points = arcPoints(radius, start, end, z);
            stroke(points, rgba(color, .24 * alpha), width + 5 * state.geometry, 18);
            stroke(points, rgba(color, .96 * alpha), width, 13);
            stroke(points, rgba('#e8ffff', .56 * alpha), Math.max(.7, width * .22), 0);
            return points;
        }

        function cityPosition(index) {
            const order = [3, 1, 2, 0, 4, 5];
            const angle = -Math.PI / 2 + order[index] * Math.PI * 2 / 6;
            return { x: 103 * Math.cos(angle), y: 103 * Math.sin(angle) };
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
            ctx.save();
            for (let i = -160; i <= 160; i += 20) {
                stroke([project(-174, i, -14), project(174, i, -14)], rgba(palette.grid, .1), .7);
                stroke([project(i, -174, -14), project(i, 174, -14)], rgba(palette.grid, .1), .7);
            }
            const boundary = [project(-174, -174, -14), project(174, -174, -14), project(174, 174, -14), project(-174, 174, -14)];
            stroke([...boundary, boundary[0]], rgba(palette.grid, .65), .8);
            ctx.restore();
        }

        function drawOrbit(palette) {
            const context = state.ctx;
            const angle = state.effects ? state.time * .00053 : .8;
            if (state.mode === 'rings') {
                stroke(arcPoints(156, 0, Math.PI * 2, -4), '#31545e', .8);
                if (state.effects) {
                    glowArc(156, angle, angle + 1.05, -3, palette.accent, 2.2);
                    const particle = point(156, angle, -3);
                    context.save();
                    context.shadowColor = palette.accent;
                    context.shadowBlur = 14 * state.glow;
                    context.fillStyle = '#eaffff';
                    context.beginPath();
                    context.arc(particle.x, particle.y, 2.1, 0, Math.PI * 2);
                    context.fill();
                    context.restore();
                }
                return;
            }
            stroke(arcPoints(176, 0, Math.PI * 2, -4), '#31545e', .8);
            stroke(arcPoints(166, 0, Math.PI * 2, -1), '#37616c', .8);
            if (!state.effects) return;
            glowArc(176, angle, angle + .98, -4, palette.accent, 2.1);
            glowArc(169, -angle + 2, -angle + 3, 0, state.theme === 'violet' ? '#72baff' : '#bca5ff', 1.6);
            for (let index = 0; index < 3; index += 1) {
                const particle = point(176, angle - index * .28, -4);
                context.save();
                context.shadowColor = palette.accent;
                context.shadowBlur = 14 * state.glow;
                context.fillStyle = '#adfff3';
                context.beginPath();
                context.arc(particle.x, particle.y, 2 - index * .3, 0, Math.PI * 2);
                context.fill();
                context.restore();
            }
        }

        function drawParticles(ctx, palette) {
            if (!state.effects) return;
            const detail = state.geometry * state.zoom;
            const count = Math.min(34, detail < .55 ? 8 : 16 + stages.length * 3);
            for (let i = 0; i < count; i += 1) {
                const phase = state.time * .00025 + i * 1.93;
                const radius = 120 + (i % 5) * 15;
                const particle = point(radius, phase * (.55 + i * .01), 3 + (Math.sin(phase * 1.3 + i * .2) + 1) * 18);
                ctx.beginPath();
                ctx.fillStyle = rgba(palette.accent, .18 + state.glow * .45);
                ctx.shadowBlur = 9 + state.glow * 12;
                ctx.shadowColor = palette.accent;
                ctx.arc(particle.x, particle.y, 1.1 + (i % 3) * .5, 0, Math.PI * 2);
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
            const width = 54, depth = 54;
            const y0 = floorIndex * size.step;
            const y1 = y0 + Math.min(size.floorHeight, size.height - floorIndex * size.step);
            if (y1 <= y0) return;
            const front = [project(x - width / 2, z - depth / 2, y0), project(x + width / 2, z - depth / 2, y0), project(x + width / 2, z - depth / 2, y1), project(x - width / 2, z - depth / 2, y1)];
            const right = [front[1], project(x + width / 2, z + depth / 2, y0), project(x + width / 2, z + depth / 2, y1), front[2]];
            const back = [project(x + width / 2, z + depth / 2, y0), project(x - width / 2, z + depth / 2, y0), project(x - width / 2, z + depth / 2, y1), project(x + width / 2, z + depth / 2, y1)];
            const left = [project(x - width / 2, z - depth / 2, y0), project(x - width / 2, z + depth / 2, y0), project(x - width / 2, z + depth / 2, y1), project(x - width / 2, z - depth / 2, y1)];
            const top = [front[3], front[2], right[2], project(x - width / 2, z + depth / 2, y1)];
            const color = stageColor(stage);
            const selected = state.selectedRecord && Number(state.selectedRecord.id) === Number(record?.id);
            const lightTheme = state.theme === 'light';
            polygon(ctx, back, rgba(lightTheme ? '#e7f4ef' : '#0b202b', .26), rgba(color, .55), selected ? 1.4 : .65);
            polygon(ctx, left, rgba(lightTheme ? '#e7f4ef' : '#0d2530', .34), rgba(color, .64), selected ? 1.5 : .7);
            polygon(ctx, right, rgba(lightTheme ? '#e7f4ef' : '#102935', .52), rgba(color, .82), selected ? 1.7 : .85);
            polygon(ctx, front, rgba(color, selected ? .9 : .42), rgba(color, selected ? 1 : .82), selected ? 1.7 : .85);
            polygon(ctx, top, rgba(color, .68), rgba('#d9fff8', .92), 1);
            if (state.effects) polygon(ctx, top, rgba('#eaffff', selected ? .28 : .14), rgba('#eaffff', .7), selected ? 1.4 : .7);
            if (state.effects) {
                ctx.save();
                ctx.shadowBlur = (selected ? 17 : 8 + 3 * Math.sin(state.time * .002 + floorIndex * .7)) * state.glow;
                ctx.shadowColor = color;
                polygon(ctx, front, null, rgba(color, .85), selected ? 1.7 : .9);
                ctx.restore();
            }
            const lerpPoint = (a, b, fraction) => ({ x: a.x + (b.x - a.x) * fraction, y: a.y + (b.y - a.y) * fraction });
            const insetQuad = (face, margin) => {
                const center = face.reduce((point, item) => ({ x: point.x + item.x / face.length, y: point.y + item.y / face.length }), { x: 0, y: 0 });
                return face.map(point => ({ x: point.x + (center.x - point.x) * margin, y: point.y + (center.y - point.y) * margin }));
            };
            const drawGlassFace = (face, glassOpacity, windowOpacity) => {
                const panel = insetQuad(face, .08);
                polygon(ctx, panel, rgba(color, glassOpacity), rgba('#cffff5', selected ? .95 : .7), selected ? 1.4 : .75);
                for (let column = 0; column < 3; column += 1) {
                    const fraction = .17 + column * .26;
                    const lowLeft = lerpPoint(panel[0], panel[1], fraction);
                    const lowRight = lerpPoint(panel[0], panel[1], fraction + .14);
                    const highRight = lerpPoint(panel[3], panel[2], fraction + .14);
                    const highLeft = lerpPoint(panel[3], panel[2], fraction);
                    polygon(ctx, [lowLeft, lowRight, highRight, highLeft], rgba(lightTheme ? '#ffffff' : '#c9fff3', windowOpacity), rgba('#eaffff', .22));
                }
            };
            const pulse = state.effects ? .92 + .08 * Math.sin(state.time * .002 + floorIndex * .8) : 1;
            drawGlassFace(front, (selected ? .48 : .34) * pulse, selected ? .96 : .82);
            drawGlassFace(right, (selected ? .44 : .30) * pulse, selected ? .92 : .78);
            drawGlassFace(back, (selected ? .34 : .24) * pulse, selected ? .84 : .64);
            drawGlassFace(left, (selected ? .40 : .27) * pulse, selected ? .88 : .72);
            const topPanel = insetQuad(top, .09);
            polygon(ctx, topPanel, rgba(color, selected ? .42 : .28), rgba('#cffff5', .85), 1);
            for (const face of [front, right, back, left, top]) {
                stroke([...face, face[0]], rgba(color, selected ? .98 : .72), selected ? 1.15 : .72, selected ? 8 : 3);
            }
            stroke([project(x - width / 2, z - depth / 2, y0), project(x + width / 2, z - depth / 2, y0)], rgba(color, .78), .8, selected ? 10 : 4);
            stroke([project(x + width / 2, z - depth / 2, y0), project(x + width / 2, z + depth / 2, y0)], rgba(color, .66), .8, selected ? 9 : 3);
            if (record) hitTarget.push({ polygon: [...front, ...right.slice(1)], record, stage });
        }

        function drawBuilding(ctx, palette, stage, x, z, options = {}) {
            const stageRecords = recordsByStage.get(stage.key) || [];
            const count = stageRecords.length;
            const size = { step: state.exploded ? 33 : 25, floorHeight: 21, height: options.height ?? count * (state.exploded ? 33 : 25) };
            const floorHits = [];
            if (count) {
                stageRecords.forEach((record, index) => drawFloor(ctx, palette, stage, x, z, index, record, size, floorHits));
            } else {
                const base = [project(x - 27, z - 27, 0), project(x + 27, z - 27, 0), project(x + 27, z + 27, 0), project(x - 27, z + 27, 0)];
                polygon(ctx, base, rgba(stageColor(stage), .25), rgba(stageColor(stage), .8), 1);
            }
            state.hits.push(...floorHits);
            const platform = Array.from({ length: 61 }, (_, index) => {
                const angle = index * Math.PI * 2 / 60;
                return project(x + 32 * Math.cos(angle), z + 32 * Math.sin(angle), -2);
            });
            polygon(ctx, platform, rgba(stageColor(stage), options.selected ? .12 : .06), null);
            stroke(platform, rgba(stageColor(stage), options.selected ? .95 : .54), options.selected ? 2.2 : 1.25, options.selected ? 15 : 7);
            if (state.effects) {
                const pulse = .85 + .15 * Math.sin(state.time * .002 + stage.index);
                stroke(platform, rgba('#eaffff', .18 * pulse), .7, 6);
                for (const [dx, dy] of [[-21, -21], [21, -21], [21, 21], [-21, 21]]) {
                    stroke([project(x + dx, z + dy, 0), project(x + dx, z + dy, Math.max(8, size.height))], rgba(stageColor(stage), .32), 1, 8);
                }
            }
            const top = project(x, z, Math.max(size.height, 12) + 12);
            ctx.save();
            ctx.font = '700 11px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillStyle = palette.ink;
            ctx.shadowBlur = state.effects ? 7 + state.glow * 8 : 0;
            ctx.shadowColor = stageColor(stage);
            const labelText = stage.label + ' · ' + displayCount(stage.count);
            const labelWidth = ctx.measureText(labelText).width + 16;
            const labelX = clamp(top.x, labelWidth / 2 + 5, state.width - labelWidth / 2 - 5);
            const labelY = clamp(top.y - 4, 50, state.height - 30);
            ctx.fillStyle = state.theme === 'light' ? '#f8fffc' : '#0a202c';
            ctx.strokeStyle = stageColor(stage);
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.roundRect(labelX - labelWidth / 2, labelY - 10, labelWidth, 20, 6);
            ctx.fill();
            ctx.stroke();
            ctx.fillStyle = palette.ink;
            ctx.textAlign = 'center';
            stroke([project(x, z, Math.max(size.height, 12) + 4), { x: labelX, y: labelY + 10 }], rgba(stageColor(stage), .48), .7, 4);
            ctx.fillText(labelText, labelX, labelY);
            ctx.restore();
            const hitBase = [project(x - 31, z - 31, 0), project(x + 31, z - 31, 0), project(x + 31, z + 31, Math.max(size.height, 8)), project(x - 31, z + 31, Math.max(size.height, 8))];
            state.statusHits.push({ polygon: hitBase, stage });
            if (options.selected) {
                ctx.save();
                ctx.strokeStyle = rgba(stageColor(stage), .95);
                ctx.lineWidth = 2;
                ctx.shadowBlur = 15 + state.glow * 15;
                ctx.shadowColor = stageColor(stage);
                const platform = [project(x - 34, z - 34, -2), project(x + 34, z - 34, -2), project(x + 34, z + 34, -2), project(x - 34, z + 34, -2)];
                polygon(ctx, platform, rgba(stageColor(stage), .08), ctx.strokeStyle, 2);
                ctx.restore();
            }
        }

        // Prototype-matched flush curtain-wall geometry. Windows are coplanar
        // with each facade, so there is no detached inner box or visible gap.
        function buildCurtainTower(faces, stage, x, y, heightWorld, halfWidth, halfDepth, floorUnit, gap = 0) {
            const corners = [[-halfWidth, -halfDepth], [halfWidth, -halfDepth], [halfWidth, halfDepth], [-halfWidth, halfDepth]];
            const step = floorUnit + gap;
            const groups = floorGroupsFor(stage);
            const floors = Math.min(groups.length, Math.max(0, Math.ceil((heightWorld + gap) / step)));
            const add = (points, floor, kind, side = -1, windows = []) => {
                const a = points[0], b = points[1], c = points[2];
                const winding = (b.x - a.x) * (c.y - a.y) - (b.y - a.y) * (c.x - a.x);
                if (winding <= .001) return;
                const group = groups[floor] || null;
                faces.push({ points, stage, floor, kind, side, windows, group, depth: points.reduce((sum, point) => sum + point.depth, 0) / points.length });
            };
            for (let floor = 0; floor < floors; floor += 1) {
                const z0 = floor * step;
                const z1 = z0 + Math.min(floorUnit, Math.max(0, heightWorld - z0));
                if (z1 <= z0 + .01) continue;
                const low = corners.map(([dx, dy]) => project(x + dx, y + dy, z0));
                const high = corners.map(([dx, dy]) => project(x + dx, y + dy, z1));
                if (floor === 0 || gap) add(low.slice().reverse(), floor, 'bottom');
                if (floor === floors - 1 || gap) add(high, floor, 'roof');
                for (let side = 0; side < 4; side += 1) {
                    const next = (side + 1) % 4;
                    const a = corners[side], b = corners[next];
                    const get = (fraction, z) => project(x + a[0] + (b[0] - a[0]) * fraction, y + a[1] + (b[1] - a[1]) * fraction, z);
                    const windows = [];
                    const floorHeight = z1 - z0;
                    if (floorHeight > 3) {
                        const columns = state.geometry * state.zoom < .55 ? 1 : state.geometry * state.zoom < .85 ? 2 : 3;
                        const spacing = .78 / columns;
                        const windowWidth = Math.min(.21, spacing * .62);
                        for (let column = 0; column < columns; column += 1) {
                            const fraction = .11 + column * spacing;
                            const end = Math.min(.89, fraction + windowWidth);
                            windows.push([get(fraction, z0 + floorHeight * .17), get(end, z0 + floorHeight * .17), get(end, z1 - floorHeight * .13), get(fraction, z1 - floorHeight * .13)]);
                        }
                    }
                    add([low[side], low[next], high[next], high[side]], floor, 'side', side, windows);
                }
            }
        }

        function paintCurtainTowers(faces, palette) {
            const ctx = state.ctx;
            if (!ctx) return;
            const lightTheme = state.theme === 'light';
            faces.sort((a, b) => a.depth - b.depth);
            for (const face of faces) {
                const color = stageColor(face.stage);
                const active = state.selectedStatus < 0 || state.selectedStatus === face.stage.index;
                const chosen = (state.selectedGroup && state.selectedGroup === face.group)
                    || (state.selectedRecord && face.group?.records?.some(record => Number(record.id) === Number(state.selectedRecord.id)));
                const fillRatio = face.group ? clamp(face.group.proposalCount / Math.max(face.group.capacity, 1), .08, 1) : 1;
                ctx.save();
                ctx.globalAlpha = active ? 1 : .64;
                polygon(ctx, face.points, lightTheme ? '#c7e4db' : '#102c37', null);
                if (face.kind === 'side') {
                    const gradient = ctx.createLinearGradient(face.points[0].x, face.points[0].y, face.points[2].x, face.points[2].y);
                    const tint = chosen ? .86 : (([.47, .64, .51, .32][face.side] || .42) * (.76 + fillRatio * .24));
                    gradient.addColorStop(0, rgba(color, tint * .8));
                    gradient.addColorStop(.5, rgba(color, tint));
                    gradient.addColorStop(1, rgba(color, Math.min(.94, tint + .12)));
                    ctx.fillStyle = gradient;
                    polygon(ctx, face.points, gradient, null);
                } else {
                    polygon(ctx, face.points, rgba(color, chosen ? .84 : face.kind === 'roof' ? .82 : .35 * fillRatio), null);
                }
                for (const window of face.windows) {
                    const windowAlpha = chosen ? .98 : state.effects ? .70 + .09 * Math.sin(state.time * .0017 + face.floor * .5 + face.stage.index) : .76;
                    polygon(ctx, window, rgba(lightTheme ? '#ffffff' : '#c6fff1', windowAlpha * (.72 + fillRatio * .28)), rgba('#eaffff', .18));
                }
                if (face.kind === 'side') {
                    stroke([face.points[0], face.points[1]], rgba(color, .87), chosen ? 1.5 : .8, chosen ? 9 : 0);
                    stroke([face.points[0], face.points[3]], rgba(color, .9), 1.05, 5);
                    stroke([face.points[1], face.points[2]], rgba(color, .9), 1.05, 5);
                    stroke([face.points[3], face.points[2]], rgba('#c9fff5', .32), .65);
                } else {
                    stroke([...face.points, face.points[0]], rgba(color, .95), 1.2, state.effects ? 8 * state.glow : 0);
                }
                if (chosen) stroke([...face.points, face.points[0]], '#e5fff5', 1.6, 0);
                ctx.restore();
                if (face.group && face.kind === 'side') state.hits.push({ polygon: face.points, group: face.group, stage: face.stage });
            }
        }

        function drawStagePlatform(ctx, stage, x, y, selected) {
            const color = stageColor(stage);
            const platform = Array.from({ length: 61 }, (_, index) => {
                const angle = index * Math.PI * 2 / 60;
                return project(x + 32 * Math.cos(angle), y + 32 * Math.sin(angle), -2);
            });
            polygon(ctx, platform, rgba(color, selected ? .12 : .06), null);
            stroke(platform, rgba(color, selected ? .95 : .54), selected ? 2.2 : 1.25, selected ? 15 : 7);
            if (Number(stage.count || 0) <= 0) {
                const markerSize = selected ? 16 : 13;
                const markerColor = state.theme === 'light' ? color : '#bdeff0';
                stroke([project(x - markerSize, y - markerSize, 0), project(x + markerSize, y + markerSize, 0)], rgba(markerColor, selected ? .95 : .78), selected ? 1.8 : 1.35, selected ? 11 : 6);
                stroke([project(x + markerSize, y - markerSize, 0), project(x - markerSize, y + markerSize, 0)], rgba(markerColor, selected ? .95 : .78), selected ? 1.8 : 1.35, selected ? 11 : 6);
            }
        }

        function drawStageLabel(ctx, palette, stage, x, y, heightWorld, selected) {
            const top = project(x, y, Math.max(heightWorld, 12) + 12);
            ctx.save();
            ctx.font = '700 11px system-ui, sans-serif';
            const text = stage.label + ' · ' + displayCount(stage.count);
            const scaleText = `${number.format(state.floorScale)}/floor`;
            const width = Math.max(ctx.measureText(text).width, ctx.measureText(scaleText).width) + 18;
            const labelX = clamp(top.x, width / 2 + 5, state.width - width / 2 - 5);
            const candidates = [top.y - 4, top.y - 30, top.y + 24, top.y - 56, top.y + 50, top.y - 82, top.y + 76];
            const labelY = candidates.map(candidate => clamp(candidate, 50, state.height - 42)).find(candidate => {
                const box = { left: labelX - width / 2, right: labelX + width / 2, top: candidate - 15, bottom: candidate + 16 };
                return !state.labelBoxes.some(existing => box.left < existing.right && box.right > existing.left && box.top < existing.bottom && box.bottom > existing.top);
            }) ?? clamp(top.y - 4, 50, state.height - 42);
            state.labelBoxes.push({ left: labelX - width / 2, right: labelX + width / 2, top: labelY - 15, bottom: labelY + 16, selected: Boolean(selected) });
            ctx.fillStyle = state.theme === 'light' ? '#f8fffc' : '#0a202c';
            ctx.strokeStyle = stageColor(stage);
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.roundRect(labelX - width / 2, labelY - 15, width, 31, 6);
            ctx.fill();
            ctx.stroke();
            ctx.fillStyle = palette.ink;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            stroke([project(x, y, Math.max(heightWorld, 12) + 4), { x: labelX, y: labelY + 16 }], rgba(stageColor(stage), .48), .7, 4);
            ctx.fillText(text, labelX, labelY - 4);
            ctx.fillStyle = palette.muted;
            ctx.font = '600 9px system-ui, sans-serif';
            ctx.fillText(scaleText, labelX, labelY + 9);
            ctx.restore();
        }

        function drawCurtainBuilding(ctx, palette, stage, x, y, heightWorld, selected) {
            const unit = floorUnit();
            const faces = [];
            buildCurtainTower(faces, stage, x, y, heightWorld, 29, 27, unit, floorGap());
            paintCurtainTowers(faces, palette);
            drawStagePlatform(ctx, stage, x, y, selected);
            drawStageLabel(ctx, palette, stage, x, y, heightWorld, selected);
            state.statusHits.push({ polygon: [project(x - 34, y - 34, 0), project(x + 34, y - 34, 0), project(x + 34, y + 34, Math.max(heightWorld, 8)), project(x - 34, y + 34, Math.max(heightWorld, 8))], stage });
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
            const fromPosition = cityPosition(fromIndex);
            const toPosition = cityPosition(toIndex);
            const from = state.mode === 'city' ? project(fromPosition.x, fromPosition.y, Math.max(stageHeight(fromStage), 12)) : ringAnchor(fromIndex);
            const to = state.mode === 'city' ? project(toPosition.x, toPosition.y, Math.max(stageHeight(toStage), 12)) : ringAnchor(toIndex);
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
            const radius = 151 - index * 17;
            const angle = -Math.PI / 2 + index * Math.PI * 2 / Math.max(stages.length, 1);
            return point(radius, angle, 0);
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
                ctx.fillText(displayCount(stage.count), anchor.x, anchor.y + 5);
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
            ctx.fillText(displayCount(selectedStage ? selectedStage.count : total), cx, 51);
            ctx.restore();
        }

        function drawCity(ctx, palette) {
            drawGround(ctx, palette);
            drawEnergyRings(ctx, palette);
            state.statusHits = [];
            state.hits = [];
            [...stages].sort((left, right) => Number(left.index === state.selectedStatus) - Number(right.index === state.selectedStatus)).forEach(stage => {
                const index = stage.index;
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

        function fitScene(mode) {
            state.geometry = 1;
            state.originY = 0;
            const savedZoom = state.zoom;
            state.zoom = 1;
            const bounds = [];
            if (mode === 'city') {
                for (let index = 0; index < 60; index += 1) {
                    const angle = index * Math.PI * 2 / 60;
                    bounds.push(point(185, angle, -14), point(172, angle, 23));
                }
                stages.forEach((stage, index) => {
                    const position = cityPosition(index);
                    const height = stageHeight(stage) + 12;
                    for (const dx of [-31, 31]) for (const dy of [-31, 31]) {
                        bounds.push(project(position.x + dx, position.y + dy, 0), project(position.x + dx, position.y + dy, height));
                    }
                });
            } else {
                for (let index = 0; index < 72; index += 1) {
                    const angle = index * Math.PI * 2 / 72;
                    bounds.push(point(179, angle, -14), point(165, angle, 30));
                }
                const selectedStage = ringsDisplayStage();
                const selectedHeight = selectedStage ? stageHeight(selectedStage) : 0;
                for (const dx of [-31, 31]) for (const dy of [-31, 31]) {
                    bounds.push(project(dx, dy, 0), project(dx, dy, Math.max(selectedHeight, 12)));
                }
            }
            const minY = Math.min(...bounds.map(item => item.y));
            const maxY = Math.max(...bounds.map(item => item.y));
            const side = Math.max(...bounds.map(item => Math.abs(item.x - state.width / 2)));
            state.geometry = clamp(Math.min((state.height - 74) / (maxY - minY || 1), (state.width - 52) / (2 * side || 1), 1.36), .28, 1.36);
            state.originY = (state.height + 46) / 2 - (minY + maxY) * state.geometry / 2;
            state.zoom = savedZoom;
        }

        function drawRingReactorCore(ctx, palette, total, selectedStage) {
            const center = project(0, 0, 6);
            const pulse = state.effects ? .92 + .08 * Math.sin(state.time * .0016) : 1;
            const radius = Math.max(26, Math.min(state.width, state.height) * .052 * state.geometry);
            const halo = ctx.createRadialGradient(center.x, center.y, 0, center.x, center.y, radius * 4.5);
            halo.addColorStop(0, rgba(palette.accent, .42 * state.glow * pulse));
            halo.addColorStop(.28, rgba(palette.accent, .18 * state.glow));
            halo.addColorStop(1, rgba(palette.accent, 0));
            ctx.save();
            ctx.fillStyle = halo;
            ctx.beginPath();
            ctx.arc(center.x, center.y, radius * 4.5, 0, Math.PI * 2);
            ctx.fill();
            ctx.globalCompositeOperation = 'lighter';
            ctx.shadowColor = palette.accent;
            ctx.shadowBlur = 18 * state.glow;
            ctx.fillStyle = rgba('#eaffff', .25 + .12 * pulse);
            ctx.beginPath();
            ctx.arc(center.x, center.y, radius * (.72 + .08 * pulse), 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();

            if (state.effects) {
                for (let layer = 0; layer < 3; layer += 1) {
                    const rotation = state.time * (.0007 + layer * .00018) * (layer % 2 ? -1 : 1);
                    const inner = radius * (1.25 + layer * .38);
                    ctx.save();
                    ctx.strokeStyle = rgba(layer === 1 ? '#eaffff' : palette.accent, .45 - layer * .08);
                    ctx.lineWidth = 1.2 + layer * .6;
                    ctx.shadowColor = palette.accent;
                    ctx.shadowBlur = (9 + layer * 5) * state.glow;
                    ctx.beginPath();
                    ctx.arc(center.x, center.y, inner, rotation, rotation + 1.2 + layer * .32);
                    ctx.stroke();
                    ctx.restore();
                }
            }

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = palette.ink;
            ctx.shadowColor = palette.accent;
            ctx.shadowBlur = 12 * state.glow;
            ctx.font = '800 29px Segoe UI,Arial';
            ctx.fillText(displayCount(selectedStage ? selectedStage.count : total), center.x, center.y - 3);
            ctx.shadowBlur = 0;
            ctx.fillStyle = palette.muted;
            ctx.font = '600 10px Segoe UI,Arial';
            ctx.fillText(selectedStage ? selectedStage.label : 'Total proposals', center.x, center.y + 18);
            ctx.restore();
        }

        function drawRingEnergyField(ctx, palette) {
            if (!state.effects) return;
            const time = state.time;
            const samples = state.geometry * state.zoom < .55 ? 36 : 72;
            const baseRadius = 145;
            const primary = [];
            const echo = [];
            for (let index = 0; index < samples; index += 1) {
                const angle = index * Math.PI * 2 / samples;
                const signal = Math.sin(angle * 7 - time * .0011) * Math.sin(angle * 13 + time * .00072);
                const detail = Math.sin(angle * 21 - time * .0017) * .2;
                const height = Math.max(4, 8 + Math.max(0, signal) ** 2.4 * 24 + detail * 5);
                const bottom = point(baseRadius, angle, 2);
                const peak = point(baseRadius, angle, height);
                const depth = clamp(.34 + (peak.depth + 150) / 280, .24, 1);
                const color = index % 9 < 3 ? '#eaffff' : palette.accent;
                stroke([bottom, peak], rgba(color, .22 + depth * .52), 1.1 + depth * .7, 8 * depth);
                if (index % 3 === 0) {
                    ctx.save();
                    ctx.fillStyle = rgba('#eaffff', .38 + depth * .4);
                    ctx.shadowColor = palette.accent;
                    ctx.shadowBlur = 8 * state.glow;
                    ctx.beginPath();
                    ctx.arc(peak.x, peak.y, 1.2 + depth * .8, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }
                primary.push(peak);
                echo.push(point(baseRadius + 4, angle, Math.max(3, height * .48)));
            }
            // A close circular spectrum plus a faint depth echo, integrated with the rings.
            stroke([...primary, primary[0]], rgba(palette.accent, .5), 1.15, 10);
            stroke([...primary, primary[0]], rgba('#eaffff', .45), .45, 0);
            stroke([...echo, echo[0]], rgba(palette.accent, .16), .7, 5);
            const sweep = (time * .00032) % 1;
            glowArc(baseRadius + 2, sweep * Math.PI * 2, sweep * Math.PI * 2 + .24, 8, '#eaffff', 1.8, .85);
        }

        function drawRingsPrototype(ctx, palette) {
            fitScene('rings');
            drawGround(ctx, palette);
            drawOrbit(palette);
            state.hits = [];
            state.statusHits = [];
            state.ringHits = [];
            state.labelBoxes = [];
            const total = stages.reduce((sum, stage) => sum + Number(stage.count || 0), 0);
            const active = state.selectedStatus >= 0 ? state.selectedStatus : -1;
            const selectedStage = stages[state.selectedStatus];
            drawRingReactorCore(ctx, palette, total, selectedStage);
            stages.forEach((stage, index) => {
                const radius = 151 - index * 17;
                const start = -Math.PI / 2;
                const end = start + (total ? Math.PI * 2 * stage.count / total : 0);
                const alpha = active < 0 || active === index ? 1 : .39;
                const track = arcPoints(radius, 0, Math.PI * 2, 0);
                stroke(arcPoints(radius, 0, Math.PI * 2, -4), 'rgba(0,7,15,.78)', 9 * state.geometry + 2);
                stroke(track, state.theme === 'light' ? 'rgba(47,91,80,.22)' : 'rgba(122,179,190,.2)', 7 * state.geometry);
                state.ringHits.push({ points: track, width: Math.max(10, 7 * state.geometry + 8), stage });
                if (stage.count) {
                    const pulse = state.effects ? .88 + .12 * Math.sin(state.time * .002 + index * .8) : 1;
                    glowArc(radius, start, end, 0, state.theme === 'light' ? stage.color : paletteForStage(stage), 7 * state.geometry, alpha * pulse);
                    if (state.effects) {
                        const moving = (state.time * .0002 + index * .18) % 1;
                        const position = start + (end - start) * moving;
                        glowArc(radius, Math.max(start, position - .16), Math.min(end, position + .1), .4, '#e9ffff', Math.max(1, 3 * state.geometry), alpha);
                    }
                }
            });
            drawRingEnergyField(ctx, palette);
            const selected = ringsDisplayStage();
            const displayHeight = state.towerHeight;
            if (selected && displayHeight > 0) drawCurtainBuilding(ctx, palette, selected, 0, 0, displayHeight, true);
            drawParticles(ctx, palette);
            drawTransfer(ctx, palette);
        }

        function paletteForStage(stage) {
            return stage.neon || stage.color || paletteForTheme().accent;
        }

        function paletteForTheme() {
            return themes[state.theme] || themes.emerald;
        }

        function drawCityPrototype(ctx, palette) {
            fitScene('city');
            drawGround(ctx, palette);
            drawOrbit(palette);
            state.statusHits = [];
            state.hits = [];
            state.ringHits = [];
            state.labelBoxes = [];
            [...stages].sort((left, right) => Number(left.index === state.selectedStatus) - Number(right.index === state.selectedStatus)).forEach(stage => {
                const index = stage.index;
                const position = cityPosition(index);
                const active = state.selectedStatus < 0 || state.selectedStatus === index;
                const color = paletteForStage(stage);
                stroke([project(position.x, position.y, -4), project(0, 0, -4)], rgba(palette.accent, .22), 1);
                stroke(arcPoints(32, 0, Math.PI * 2, -2).map(item => ({ x: item.x + project(position.x, position.y, -2).x - state.width / 2, y: item.y + project(position.x, position.y, -2).y - state.originY })), rgba(color, active ? .6 : .25), 1.8, 10);
                drawCurtainBuilding(ctx, palette, stage, position.x, position.y, state.cityHeights[index], state.selectedStatus === index);
            });
            if (state.effects) {
                const wave = (state.time * .00015) % 1;
                ctx.save();
                ctx.strokeStyle = rgba(palette.accent, (.34 - wave * .3) * state.glow);
                ctx.lineWidth = 1.5;
                const center = project(0, 0, -2);
                ctx.beginPath();
                ctx.arc(center.x, center.y, Math.min(state.width, state.height) * (.1 + wave * .55), 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            }
            drawParticles(ctx, palette);
            drawTransfer(ctx, palette);
        }

        function draw() {
            if (!state.ctx || !state.canvas || state.mode === '2d') return;
            const ctx = state.ctx;
            ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);
            ctx.clearRect(0, 0, state.width, state.height);
            const palette = theme();
            if (state.mode === 'rings') drawRingsPrototype(ctx, palette); else drawCityPrototype(ctx, palette);
        }

        function startAnimation() {
            stopAnimation();
            if (!state.visible || !state.effects || state.mode === '2d') { draw(); return; }
            const tick = time => {
                state.time = time;
                if (state.autoRotate) state.yaw += .0022;
                if (state.mode === 'city') {
                    stages.forEach((stage, index) => {
                        const target = stageHeight(stage);
                        const current = state.cityHeights[index] || 0;
                        state.cityHeights[index] = (!state.effects || reducedMotion.matches || Math.abs(current - target) < .3)
                            ? target
                            : current + (target - current) * .12;
                    });
                } else if (state.mode === 'rings') {
                    const current = state.towerHeight || 0;
                    state.towerHeight = (!state.effects || reducedMotion.matches || Math.abs(current - state.towerTarget) < .3)
                        ? state.towerTarget
                        : current + (state.towerTarget - current) * .14;
                }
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
            state.selectedGroup = null;
            root.querySelector('[data-holo-selection-title]')?.replaceChildren(document.createTextNode(record.title));
            root.querySelector('[data-holo-selection-text]')?.replaceChildren(document.createTextNode(record.reference + ' · ' + record.statusLabel));
            root.querySelector('[data-holo-selection-note]')?.replaceChildren(document.createTextNode('Proposal selected. Open tracking for the full review history.'));
            root.querySelector('[data-holo-inspector-kicker]').textContent = `${stage.label} · proposal inspection`;
            inspectorBody.replaceChildren();
            const title = document.createElement('strong'); title.textContent = record.title;
            const submitted = document.createElement('span'); submitted.textContent = record.createdAt ? 'Submitted ' + new Date(record.createdAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : 'Submission date unavailable';
            const meta = document.createElement('span'); meta.textContent = `${record.reference} · ${record.statusLabel}`;
            const date = document.createElement('span'); date.textContent = record.updatedAt ? `Updated ${new Date(record.updatedAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })}` : 'No update date';
            const link = document.createElement('a'); link.href = record.url; link.textContent = 'Track proposal';
            inspectorBody.append(title, meta, submitted, date, link);
            inspector.hidden = false;
            window.requestAnimationFrame(() => inspector.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'nearest' }));
            announce(`${record.title} selected. ${record.statusLabel}.`);
            draw();
        }

        function inspectGroup(group, stage) {
            if (!group || !stage || !inspector || !inspectorBody) return;
            state.selectedGroup = group;
            state.selectedRecord = null;
            let groupRecords = Array.isArray(group.records) ? group.records : [];
            let page = 1;
            let query = '';
            root.querySelector('[data-holo-selection-title]')?.replaceChildren(document.createTextNode(`${stage.label} · floor ${group.index + 1}`));
            root.querySelector('[data-holo-selection-text]')?.replaceChildren(document.createTextNode(`${number.format(group.proposalCount)} ${group.proposalCount === 1 ? 'proposal' : 'proposals'} on this floor · ${number.format(state.floorScale)} proposal${state.floorScale === 1 ? '' : 's'}/floor.`));
            root.querySelector('[data-holo-selection-note]')?.replaceChildren(document.createTextNode('Select a proposal below to open its tracking page.'));
            root.querySelector('[data-holo-inspector-kicker]').textContent = `${stage.label} · floor inspection`;
            inspectorBody.replaceChildren();

            const summary = document.createElement('p');
            summary.className = 'pl-holo-group-summary';
            const search = document.createElement('input');
            search.type = 'search';
            search.className = 'pl-holo-group-search';
            search.placeholder = 'Search proposals in this floor';
            search.setAttribute('aria-label', 'Search proposals in this floor');
            const tableWrap = document.createElement('div');
            tableWrap.className = 'pl-holo-group-table-wrap';
            const pager = document.createElement('div');
            pager.className = 'pl-holo-group-pager';
            const renderPage = () => {
                const needle = query.toLowerCase();
                const filtered = groupRecords.filter(record => [record.title, record.reference, record.statusLabel].some(value => String(value || '').toLowerCase().includes(needle)));
                const pages = Math.max(1, Math.ceil(filtered.length / 10));
                page = clamp(page, 1, pages);
                const visible = filtered.slice((page - 1) * 10, page * 10);
                summary.textContent = `${number.format(group.proposalCount)} ${group.proposalCount === 1 ? 'proposal' : 'proposals'} · ${number.format(filtered.length)} matching · page ${page} of ${pages}`;
                const table = document.createElement('table');
                table.className = 'pl-holo-group-table';
                table.innerHTML = '<thead><tr><th>Proposal</th><th>Reference</th><th>Submitted</th><th>Status</th><th>Track</th></tr></thead>';
                const body = document.createElement('tbody');
                if (!visible.length) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 5;
                    cell.textContent = groupRecords.length ? 'No proposals match this search.' : 'No proposal records are available for this floor.';
                    row.append(cell);
                    body.append(row);
                } else {
                    visible.forEach(record => {
                        const row = document.createElement('tr');
                        const title = document.createElement('td'); title.textContent = record.title || 'Untitled proposal';
                        const reference = document.createElement('td'); reference.textContent = record.reference || '—';
                        const submitted = document.createElement('td'); submitted.textContent = record.createdAt ? new Date(record.createdAt).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : '—';
                        const status = document.createElement('td'); status.textContent = record.statusLabel || record.status || '—';
                        const trackCell = document.createElement('td');
                        const link = document.createElement('a'); link.href = record.url; link.textContent = 'Track';
                        trackCell.append(link);
                        row.append(title, reference, submitted, status, trackCell);
                        body.append(row);
                    });
                }
                table.append(body);
                tableWrap.replaceChildren(table);
                pager.replaceChildren();
                const previous = document.createElement('button'); previous.type = 'button'; previous.textContent = 'Previous'; previous.disabled = page <= 1;
                const next = document.createElement('button'); next.type = 'button'; next.textContent = 'Next'; next.disabled = page >= pages;
                previous.addEventListener('click', () => { page -= 1; renderPage(); });
                next.addEventListener('click', () => { page += 1; renderPage(); });
                pager.append(previous, next);
            };
            search.addEventListener('input', () => { query = search.value.trim(); page = 1; renderPage(); });
            inspectorBody.append(summary, search, tableWrap, pager);
            renderPage();
            inspector.hidden = false;
            window.requestAnimationFrame(() => inspector.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'nearest' }));
            announce(`${stage.label}, floor ${group.index + 1}: ${number.format(group.proposalCount)} proposals.`);
            if (recordsUrl) {
                const endpoint = new URL(recordsUrl, window.location.href);
                endpoint.searchParams.set('stage', stage.key);
                endpoint.searchParams.set('offset', String(group.index * state.floorScale));
                endpoint.searchParams.set('limit', String(state.floorScale));
                fetch(endpoint.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(response => response.ok ? response.json() : null)
                    .then(payload => {
                        if (Array.isArray(payload?.data)) {
                            groupRecords = payload.data;
                            page = 1;
                            renderPage();
                        }
                    })
                    .catch(() => { /* The preloaded owner-scoped records remain available as a fallback. */ });
            }
            draw();
        }

        function selectStage(stage) {
            if (!stage) return;
            state.selectedStatus = stage.index;
            state.towerTarget = stageHeight(stage);
            if (!state.effects || reducedMotion.matches) state.towerHeight = state.towerTarget;
            state.selectedRecord = null;
            state.selectedGroup = null;
            if (inspector) inspector.hidden = true;
            root.querySelectorAll('[data-holo-status]').forEach(item => item.classList.toggle('is-active', item.dataset.holoStatus === stage.key));
            root.querySelector('[data-holo-selection-title]')?.replaceChildren(document.createTextNode('Explore ' + stage.label));
            root.querySelector('[data-holo-selection-text]')?.replaceChildren(document.createTextNode(displayCount(stage.count) + ' ' + (stage.count === 1 ? 'proposal' : 'proposals') + ` in this review stage. Each floor represents up to ${number.format(state.floorScale)} proposals.`));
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
                let best = null;
                let closest = Infinity;
                state.ringHits.forEach(ring => {
                    for (let index = 1; index < ring.points.length; index += 1) {
                        const a = ring.points[index - 1], b = ring.points[index];
                        const dx = b.x - a.x, dy = b.y - a.y;
                        const factor = clamp(((point.x - a.x) * dx + (point.y - a.y) * dy) / (dx * dx + dy * dy || 1), 0, 1);
                        const distance = Math.hypot(point.x - (a.x + factor * dx), point.y - (a.y + factor * dy));
                        if (distance < ring.width / 2 && distance < closest) { closest = distance; best = { stage: ring.stage }; }
                    }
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
            state.yaw += dx * .009; state.pitch = clamp(state.pitch + dy * .006, -.75, 1.35);
            state.pointer = next; updateControls(); draw();
        }
        function onPointerUp(event) {
            if (!state.canvas) return;
            if (state.dragging && !state.moved) {
                const hit = hitTest(pointerPoint(event));
                if (hit?.group) inspectGroup(hit.group, hit.stage);
                else if (hit?.record) inspectRecord(hit.record, hit.stage);
                else if (hit?.stage) selectStage(hit.stage);
            }
            state.dragging = false; state.canvas.classList.remove('is-dragging');
            state.canvas.releasePointerCapture?.(event.pointerId);
        }

        function rotate(direction) {
            const amount = .18;
            if (direction === 'left') state.yaw -= amount;
            if (direction === 'right') state.yaw += amount;
            if (direction === 'up') state.pitch = clamp(state.pitch - amount, -.75, 1.35);
            if (direction === 'down') state.pitch = clamp(state.pitch + amount, -.75, 1.35);
            updateControls(); draw();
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
            root.querySelector('[data-holo-action="explode"]')?.addEventListener('click', () => {
                state.exploded = !state.exploded;
                state.towerTarget = state.mode === 'rings'
                    ? stageHeight(ringsDisplayStage())
                    : state.selectedStatus >= 0 ? stageHeight(stages[state.selectedStatus]) : 0;
                if (!state.effects || reducedMotion.matches) {
                    state.towerHeight = state.towerTarget;
                    state.cityHeights = stages.map(stage => stageHeight(stage));
                }
                updateControls(); savePreferences(); draw();
                announce(state.exploded ? 'Proposal floors separated for inspection.' : 'Proposal floors returned to the tower.');
            });
            root.querySelector('[data-holo-action="fullscreen"]')?.addEventListener('click', toggleFullscreen);
            root.querySelector('[data-holo-action="export"]')?.addEventListener('click', exportPng);
            root.querySelector('[data-holo-clear]')?.addEventListener('click', () => { state.selectedRecord = null; state.selectedGroup = null; inspector.hidden = true; draw(); });
            root.querySelector('[data-holo-action="reset"]')?.addEventListener('click', () => {
                state.yaw = -.44; state.pitch = 1.0; state.zoom = 1; state.exploded = false; state.autoRotate = false; state.selectedStatus = -1; state.selectedRecord = null; state.selectedGroup = null; state.towerTarget = state.mode === 'rings' ? stageHeight(ringsDisplayStage()) : 0; state.towerHeight = (!state.effects || reducedMotion.matches) ? state.towerTarget : 0; state.cityHeights = stages.map(() => 0);
                root.querySelector('[data-holo-selection-title]')?.replaceChildren(document.createTextNode('Explore your proposal city'));
                root.querySelector('[data-holo-selection-text]')?.replaceChildren(document.createTextNode('Each building represents a review stage. Click a building or its status to explore.'));
                root.querySelector('[data-holo-selection-note]')?.replaceChildren(document.createTextNode('Select a status to explore.'));
                inspector.hidden = true; updateControls(); savePreferences(); resizeCanvas(); startAnimation(); announce('Visualization view reset.');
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
            const visibilityObserver = new IntersectionObserver(entries => {
                state.visible = entries[0]?.isIntersecting !== false;
                if (state.visible) {
                    startAnimation();
                    animateBarsWhenVisible();
                } else stopAnimation();
            }, { threshold: .05 });
            visibilityObserver.observe(root);
            document.addEventListener('visibilitychange', () => {
                state.visible = !document.hidden;
                if (state.visible) startAnimation(); else stopAnimation();
            });
            reducedMotion.addEventListener?.('change', event => {
                if (event.matches) {
                    state.effects = false;
                    cancelBarAnimations();
                    barsAnimated = false;
                    updateControls();
            updateFloorScaleReadout();
                    stopAnimation();
                    draw();
                    animateBarsWhenVisible();
                }
            });
        }

        updateControls();
        bind();
        setMode(state.mode);
    }

    document.querySelectorAll('[data-proposal-holocity]').forEach(root => {
        try { init(root); } catch (error) { console.error('Proposal HoloCity failed:', error); }
    });
})();
