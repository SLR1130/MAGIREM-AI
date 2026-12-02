(function () {
    'use strict';

    const selector = '[data-magi-avatar][data-animated="true"]';
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mounted = new Map();
    const active = new Set();
    const sheets = new Map();
    const rest = 1;
    const range = (first, last) => Array.from({ length: last - first + 1 }, (_, index) => first + index);
    // Indices refer to the existing 11 × 4 transparent atlas, in row-major order.
    const motion = {
        welcome: { frames: range(28, 40), ms: 100 },
        idle: { frames: [...range(18, 26), rest], ms: 145 },
        thinking: { frames: [...range(9, 18), ...range(9, 18), rest], ms: 135 },
        responding: { frames: [rest, ...range(4, 8), ...range(6, 8), rest], ms: 155 },
        completed: { frames: [rest], ms: 0 },
        error: { frames: [rest], ms: 0 },
    };
    let timer = 0;
    let motionPaused = false;

    function loadSheet(src) {
        if (!sheets.has(src)) {
            sheets.set(src, new Promise((resolve, reject) => {
                const image = new Image();
                image.decoding = 'async';
                image.onload = () => resolve(image);
                image.onerror = reject;
                image.src = src;
            }));
        }
        return sheets.get(src);
    }

    function paint(avatar) {
        if (!avatar.image || !avatar.visible || reduced.matches || document.hidden) return;
        const { root, canvas, image, ctx } = avatar;
        const width = canvas.width;
        const height = canvas.height;
        // Leave the atlas' frame padding and outer leaves inside the circular viewport.
        const side = Math.min(width, height) * .9;
        const frame = avatar.sequence.frames[avatar.index];
        ctx.clearRect(0, 0, width, height);
        ctx.drawImage(image, frame % 11 * 112, Math.floor(frame / 11) * 112, 112, 112,
            (width - side) / 2, (height - side) / 2, side, side);
        root.dataset.spriteFrame = String(frame);
        root.dataset.rendered = 'true';
    }

    function resize(avatar) {
        const { root, canvas } = avatar;
        const { width, height } = root.getBoundingClientRect();
        if (!width || !height) return;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = Math.round(width * dpr), h = Math.round(height * dpr);
        if (w === canvas.width && h === canvas.height) return;
        canvas.width = w;
        canvas.height = h;
        avatar.ctx.imageSmoothingEnabled = true;
        avatar.ctx.imageSmoothingQuality = 'high';
        paint(avatar);
    }

    function schedule() {
        window.clearTimeout(timer);
        timer = 0;
        if (!active.size || document.hidden || reduced.matches) return;
        let next = Infinity;
        for (const avatar of active) next = Math.min(next, avatar.next);
        timer = window.setTimeout(tick, Math.max(0, next - performance.now()));
    }

    function tick() {
        const now = performance.now();
        for (const avatar of active) {
            if (now < avatar.next) continue;
            if (avatar.waitingForLoop) {
                avatar.waitingForLoop = false;
                avatar.index = 0;
                paint(avatar);
                avatar.next = now + avatar.sequence.ms;
                continue;
            }
            avatar.index++;
            paint(avatar);
            if (avatar.index >= avatar.sequence.frames.length - 1 && ['welcome', 'thinking', 'idle'].includes(avatar.root.dataset.state)) {
                avatar.waitingForLoop = true;
                const state = avatar.root.dataset.state;
                avatar.next = now + (state === 'idle' ? 8000 : state === 'thinking' ? 700 : 0);
            } else if (avatar.index >= avatar.sequence.frames.length - 1) {
                active.delete(avatar);
                avatar.root.dispatchEvent(new CustomEvent('magi:sprite-cycle', { bubbles: true }));
                if (avatar.root.dataset.state === 'responding') {
                    avatar.root.dataset.state = 'completed';
                    updateState(avatar);
                }
            } else {
                avatar.next = now + avatar.sequence.ms;
            }
        }
        schedule();
    }

    function sync(avatar) {
        if (!avatar.visible || document.hidden || reduced.matches || motionPaused || avatar.failed) {
            active.delete(avatar);
            if (reduced.matches) avatar.root.dataset.rendered = 'false';
            schedule();
            return;
        }
        if (!avatar.image) {
            if (avatar.loading) return;
            avatar.loading = true;
            loadSheet(avatar.canvas.dataset.spriteSrc).then(image => {
                if (!mounted.has(avatar.root)) return;
                if (image.naturalWidth !== 1232 || image.naturalHeight !== 448) throw new Error('Unexpected MAGI atlas dimensions');
                avatar.image = image;
                sync(avatar);
            }).catch(() => {
                avatar.failed = true;
                avatar.root.dataset.error = 'true';
                avatar.root.dataset.rendered = 'false';
            });
            return;
        }
        const lastFrame = avatar.sequence.frames.length - 1;
        if (avatar.waitingForLoop) {
            avatar.index = lastFrame;
            avatar.next = Math.max(avatar.next, performance.now());
            resize(avatar);
            paint(avatar);
            active.add(avatar);
            schedule();
            return;
        }
        if (avatar.index >= lastFrame && ['welcome', 'idle', 'thinking', 'responding'].includes(avatar.root.dataset.state)) {
            avatar.index = 0;
        }
        resize(avatar);
        paint(avatar);
        if (avatar.index < lastFrame) {
            avatar.next = performance.now() + avatar.sequence.ms;
            active.add(avatar);
        }
        schedule();
    }

    function updateState(avatar) {
        const state = avatar.root.dataset.state;
        if (avatar.state === state) return;
        avatar.state = state;
        avatar.sequence = motion[state] || motion.completed;
        avatar.index = 0;
        avatar.waitingForLoop = false;
        active.delete(avatar);
        sync(avatar);
    }

    const visibility = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        for (const entry of entries) {
            const avatar = mounted.get(entry.target);
            if (!avatar || avatar.visible === entry.isIntersecting) continue;
            avatar.visible = entry.isIntersecting;
            sync(avatar);
        }
    }) : null;
    const sizes = 'ResizeObserver' in window ? new ResizeObserver(entries => {
        for (const {target} of entries) if (mounted.has(target)) resize(mounted.get(target));
    }) : null;

    function mount(root) {
        if (!root.matches(selector) || mounted.has(root)) return;
        const canvas = root.querySelector('.magi-avatar__canvas');
        const ctx = canvas?.getContext('2d');
        if (!ctx || !canvas.dataset.spriteSrc) return;
        const avatar = { root, canvas, ctx, visible: !visibility, index: 0, waitingForLoop: false, image: null };
        mounted.set(root, avatar);
        visibility?.observe(root);
        sizes?.observe(root);
        updateState(avatar);
    }

    function scan(scope = document) {
        if (scope.matches?.(selector)) mount(scope);
        scope.querySelectorAll?.(selector).forEach(mount);
    }

    function unmount(root) {
        const avatar = mounted.get(root);
        if (!avatar || root.isConnected) return;
        active.delete(avatar);
        mounted.delete(root);
        visibility?.unobserve(root);
        sizes?.unobserve(root);
        schedule();
    }

    function resume() {
        for (const avatar of mounted.values()) sync(avatar);
    }

    function start() {
        scan();
        new MutationObserver(records => {
            for (const record of records) {
                if (record.type === 'attributes') {
                    if (mounted.has(record.target)) updateState(mounted.get(record.target));
                    continue;
                }
                for (const node of record.addedNodes) scan(node);
                for (const node of record.removedNodes) {
                    unmount(node);
                    node.querySelectorAll?.(selector).forEach(unmount);
                }
            }
        }).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['data-state'] });
    }

    window.MagiSpriteAvatar = {
        mount,
        scan,
        setPaused(paused) {
            const wasPaused = motionPaused;
            motionPaused = Boolean(paused);
            if (wasPaused && !motionPaused) {
                for (const avatar of mounted.values()) {
                    if (!avatar.waitingForLoop) avatar.index = 0;
                }
            }
            for (const avatar of mounted.values()) sync(avatar);
        },
    };
    document.addEventListener('visibilitychange', resume);
    reduced.addEventListener('change', resume);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
