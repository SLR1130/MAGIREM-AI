import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync('public/js/pwa-intro.js', 'utf8');

function startIntro({ mobile = true, reduced = false, played = false, rejectPlayback = false } = {}) {
    const events = new Map();
    const timers = new Map();
    const storage = new Map(played ? [['magirem:intro:played:v3', '1']] : []);
    const classes = new Set();
    let nextId = 0;
    const video = { src: '', paused: false, play() { return rejectPlayback ? Promise.reject(new Error('blocked')) : Promise.resolve(); }, pause() { this.paused = true; } };
    const root = {
        hidden: true, inert: false, dataset: { videoUrl: '/assets/branding/magirem-intro-video-blended-20261118.mp4' },
        querySelector: () => video, focus() {},
    };
    const background = { inert: false };
    const document = {
        querySelector: () => root, readyState: 'complete', activeElement: null,
        body: { children: [root, background] },
        documentElement: { classList: { add: name => classes.add(name), remove: name => classes.delete(name) } },
        addEventListener: (name, handler) => events.set(name, handler),
        removeEventListener: name => events.delete(name),
    };
    const context = {
        document,
        window: { matchMedia: query => ({ matches: query.includes('reduced-motion') ? reduced : mobile }) },
        sessionStorage: { getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value) },
        setTimeout: fn => { const id = ++nextId; timers.set(id, fn); return id; },
        clearTimeout: id => timers.delete(id),
    };
    vm.runInNewContext(source, context);
    return { root, video, background, events, classes, storage, timers };
}

test('intro plays on mobile and desktop and restores the page when it finishes', () => {
    for (const mobile of [true, false]) {
        const app = startIntro({ mobile });
        assert.equal(app.root.hidden, false);
        assert.equal(app.background.inert, true);
        assert.equal(app.video.src, '/assets/branding/magirem-intro-video-blended-20261118.mp4');
        assert.equal(app.storage.get('magirem:intro:played:v3'), '1');
        app.video.onplaying();
        assert.equal(app.timers.size, 1);
        app.video.onended();
        assert.equal(app.root.hidden, true);
        assert.equal(app.video.paused, true);
        assert.equal(app.background.inert, false);
        assert.equal(app.classes.has('magirem-intro-open'), false);
    }
});

test('video failure and the loading watchdog reveal the page on all devices', () => {
    for (const mobile of [true, false]) {
        const failed = startIntro({ mobile }); failed.video.onerror();
        assert.equal(failed.root.hidden, true);
        assert.equal(failed.background.inert, false);
        const timedOut = startIntro({ mobile }); timedOut.timers.values().next().value();
        assert.equal(timedOut.root.hidden, true);
        assert.equal(timedOut.background.inert, false);
    }
});

test('autoplay failure reveals the page on all devices', async () => {
    for (const mobile of [true, false]) {
        const app = startIntro({ mobile, rejectPlayback: true });
        assert.equal(app.root.hidden, false);
        assert.equal(app.background.inert, true);
        await Promise.resolve();
        assert.equal(app.root.hidden, true);
        assert.equal(app.background.inert, false);
    }
});

test('intro is not repeated within the session and respects reduced motion', () => {
    for (const mobile of [true, false]) {
        for (const options of [{ played: true }, { reduced: true }]) {
            const app = startIntro({ mobile, ...options });
            assert.equal(app.root.hidden, true);
            assert.equal(app.background.inert, false);
            assert.equal(app.video.src, '');
        }
    }
});
