import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

// Synthetic fixture: the application's real CSS and JS, without user data.
// Mock media playback so geometry and completion can be checked deterministically.
const css = readFileSync('public/css/pwa-intro.css', 'utf8');
const script = readFileSync('public/js/pwa-intro.js', 'utf8');
const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>${css}</style></head><body>
<main id="content"><button>Content</button></main>
<div class="magirem-intro" data-magirem-intro data-video-url="/fixture.mp4" role="status" tabindex="-1" hidden>
<div class="magirem-intro__content"><video class="magirem-intro__video" data-magirem-intro-video muted playsinline preload="none"></video><p class="magirem-intro__caption">A little space for you.</p></div></div>
<script>sessionStorage.clear(); HTMLMediaElement.prototype.play = function () { return Promise.resolve(); }; HTMLMediaElement.prototype.pause = function () {};</script>
<script>${script}</script></body></html>`;
const server = createServer((request, response) => { response.writeHead(200, { 'Content-Type': 'text/html' }); response.end(html); });
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
const fixtureUrl = `http://127.0.0.1:${server.address().port}/`;
const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 24000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-intro-test-'));
const browser = spawn(edge, ['--headless=new', '--disable-gpu', '--no-first-run', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, 'about:blank'], { windowsHide: true, stdio: 'ignore' });
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
let socket;
try {
    let target;
    for (let attempt = 0; attempt < 50 && !target; attempt++) {
        try { target = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find(item => item.type === 'page'); } catch {}
        if (!target) await delay(200);
    }
    if (!target) throw new Error('Unable to start headless Edge');
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.addEventListener('open', resolve, { once: true }); socket.addEventListener('error', reject, { once: true }); });
    let sequence = 0;
    const pending = new Map();
    socket.addEventListener('message', event => {
        const message = JSON.parse(event.data);
        if (!pending.has(message.id)) return;
        const { resolve, reject } = pending.get(message.id);
        pending.delete(message.id);
        message.error ? reject(new Error(message.error.message)) : resolve(message.result);
    });
    const cdp = (method, params = {}) => new Promise((resolve, reject) => { const id = ++sequence; pending.set(id, { resolve, reject }); socket.send(JSON.stringify({ id, method, params })); });
    const evaluate = async expression => {
        const result = await cdp('Runtime.evaluate', { expression, returnByValue: true });
        if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description || result.exceptionDetails.text);
        return result.result.value;
    };
    await cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'no-preference' }] });
    for (const [width, height, mobile] of [[320, 568, true], [390, 844, true], [1024, 500, false], [1366, 768, false], [1920, 1080, false]]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
        await cdp('Page.navigate', { url: fixtureUrl });
        await delay(250);
        const state = await evaluate(`(() => { const root = document.querySelector('[data-magirem-intro]'); const video = root.querySelector('video'); const r = root.getBoundingClientRect(); const v = video.getBoundingClientRect(); const caption = root.querySelector('p').getBoundingClientRect(); return { hidden: root.hidden, inert: document.querySelector('main').inert, viewport: [innerWidth, innerHeight], root: [r.left,r.top,r.right,r.bottom], video: [v.left,v.top,v.right,v.bottom], caption: [caption.left,caption.top,caption.right,caption.bottom] }; })()`);
        const [vw, vh] = state.viewport;
        const fits = ([left, top, right, bottom]) => left >= -1 && top >= -1 && right <= vw + 1 && bottom <= vh + 1 && right > left && bottom > top;
        if (state.hidden || !state.inert || !fits(state.root) || !fits(state.video) || !fits(state.caption)) throw new Error(`${width}x${height}: intro did not fit/show: ${JSON.stringify(state)}`);
        const closed = await evaluate(`(() => { document.querySelector('video').dispatchEvent(new Event('ended')); return document.querySelector('[data-magirem-intro]').hidden && !document.querySelector('main').inert; })()`);
        if (!closed) throw new Error(`${width}x${height}: completion did not restore the page`);
        console.log(`PASS ${width}x${height}: intro fits and completion restores content`);
    }
} finally {
    socket?.close();
    browser.kill();
    server.close();
}
