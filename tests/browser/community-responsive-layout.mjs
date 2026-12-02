import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 21000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-community-layout-'));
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
    const cssRoot = process.env.COMMUNITY_CSS_ROOT || 'resources/css';
    const css = readFileSync(join(cssRoot, 'community-react.css'), 'utf8') + '\n' + readFileSync(join(cssRoot, 'community-responsive.css'), 'utf8');
    for (const width of [320, 375, 428, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width <= 768 });
        const expression = `(() => {
            document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '</style>';
            document.body.style.margin = '0';
            document.body.innerHTML = '<div class="mc-react"><div class="mc-shell"><aside class="mc-card mc-rail"><nav class="mc-nav"><button>Community feed</button><button>My posts</button></nav><button class="mc-create" aria-label="Create post">+</button></aside><main class="mc-main"><header class="mc-card mc-header"><h1>Community Circle</h1></header><form class="mc-card mc-toolbar"><div class="mc-search"><input aria-label="Search discussions"><button type="submit" class="mc-search-submit">Search</button></div><select class="mc-select"><option>Most recent</option></select><select class="mc-select"><option>All campuses</option></select></form><div class="mc-topic-row"><button class="mc-chip">All topics</button><button class="mc-chip">Academic Stress</button><button class="mc-chip">Mental Wellness</button></div><div class="mc-feed-status"></div><section class="mc-feed"><article class="mc-card mc-post"><div class="mc-post-body"><p>' + 'longunbrokencommunitytext'.repeat(12) + '</p></div></article></section></main></div></div>';
            const page = document.querySelector('.mc-react');
            const nodes = [...document.querySelectorAll('.mc-shell, .mc-rail, .mc-main, .mc-toolbar, .mc-search, .mc-post, .mc-post-body')];
            const nav = [...document.querySelectorAll('.mc-rail button')].map(el => { const r = el.getBoundingClientRect(); return {width:r.width,height:r.height,left:r.left,right:r.right}; });
            return { overflow: nodes.filter(n => n.scrollWidth > n.clientWidth + 1).map(n => n.className), pageWidth: page.getBoundingClientRect().width, documentWidth: document.documentElement.scrollWidth, nav, searchButton: getComputedStyle(document.querySelector('.mc-search-submit')).display };
        })()`;
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
        const result = response.result.value;
        if (result.overflow.length || result.pageWidth > width + 1 || result.documentWidth > width + 1 || result.searchButton === 'none' || (width <= 850 && result.nav.some(item => item.height < 44 || item.left < 0 || item.right > width))) throw new Error(`Bad layout at ${width}px: ${JSON.stringify(result)}`);
        console.log(`${width}px: navigation, feed and search fit`);
    }
    await cdp('Emulation.setDeviceMetricsOverride', { width: 375, height: 640, deviceScaleFactor: 1, mobile: true });
    await cdp('Emulation.setTouchEmulationEnabled', { enabled: true, maxTouchPoints: 1 });
    const setup = `(() => {
        document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '</style>';
        document.body.style.margin = '0';
        document.body.innerHTML = '<div class="mc-react"><button id="tap-target" style="width:90px;height:50px">Tap me</button><div class="mc-post-artwork"><div class="mc-canvas-frame" style="height:450px"><canvas width="320" height="450"></canvas></div></div><div style="height:1400px"></div></div>';
        document.querySelector('canvas').addEventListener('touchmove', event => event.preventDefault(), {passive:false});
        document.querySelector('#tap-target').addEventListener('click', () => { window.tapped = true; });
        window.scrollTo(0, 0);
        return { canvas: getComputedStyle(document.querySelector('.mc-canvas-frame')).pointerEvents, hit: document.elementFromPoint(180, 300)?.tagName };
    })()`;
    const ready = await cdp('Runtime.evaluate', { expression: setup, returnByValue: true });
    if (ready.exceptionDetails || ready.result.value.canvas !== 'none' || ready.result.value.hit === 'CANVAS') throw new Error(`Display canvas blocks touch: ${JSON.stringify(ready)}`);
    await cdp('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: 40, y: 30 }] });
    await cdp('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
    const tapped = await cdp('Runtime.evaluate', { expression: 'window.tapped === true', returnByValue: true });
    if (!tapped.result.value) throw new Error('Mobile tap did not reach the button');
    await cdp('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: 180, y: 450 }] });
    for (let y = 420; y >= 150; y -= 30) {
        await cdp('Input.dispatchTouchEvent', { type: 'touchMove', touchPoints: [{ x: 180, y }] });
        await delay(16);
    }
    await cdp('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
    await delay(300);
    const position = await cdp('Runtime.evaluate', { expression: 'window.scrollY', returnByValue: true });
    if (position.result.value < 50) throw new Error(`Swiping on the visual post did not scroll: ${position.result.value}`);
    const editable = await cdp('Runtime.evaluate', { expression: `(() => { const frame = document.querySelector('.mc-canvas-frame'); frame.classList.add('is-editable'); frame.closest('.mc-post-artwork').className = 'mc-editor'; return { pointer: getComputedStyle(frame).pointerEvents, touch: getComputedStyle(frame).touchAction }; })()`, returnByValue: true });
    if (editable.result.value.pointer === 'none' || editable.result.value.touch !== 'none') throw new Error(`Editable canvas lost touch controls: ${JSON.stringify(editable.result.value)}`);
    console.log('Mobile touch: buttons respond, swiping over a visual post scrolls, and the editor retains canvas gestures');
} finally {
    socket?.close();
    browser.kill();
}
