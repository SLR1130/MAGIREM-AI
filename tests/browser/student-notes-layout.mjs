import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 22000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-notes-layout-'));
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
    const css = readFileSync('resources/views/student/partials/notes-styles.blade.php', 'utf8').match(/<style>([\s\S]*?)<\/style>/)[1];
    for (const width of [320, 375, 700, 768, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width <= 700 });
        const expression = `(() => {
            document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '</style>';
            document.body.style.margin='0';document.body.style.padding='12px';
            document.body.innerHTML='<main class="notes-page"><header class="notes-header"><div><h1>My notes</h1><span class="notes-subtitle">A simple place to write and keep your notes.</span></div><a class="notes-link">Choose from previous records →</a></header><div class="notes-layout"><section class="notes-panel"><h2>New note</h2><label>Title</label><input class="notes-input"><label>Note</label><textarea class="notes-textarea"></textarea><div class="notes-actions"><button class="notes-button">Save note</button></div></section><section><h2>Saved notes</h2><input class="notes-input"><div class="notes-list"><article class="notes-card"><h3>Title</h3><p>' + 'longunbrokenword'.repeat(25) + '</p></article></div></section></div></main>';
            const main=document.querySelector('.notes-page'), layout=document.querySelector('.notes-layout');
            return {overflow:document.documentElement.scrollWidth>document.documentElement.clientWidth, width:main.getBoundingClientRect().width, columns:getComputedStyle(layout).gridTemplateColumns.split(' ').length, button:document.querySelector('button').getBoundingClientRect().height, cardOverflow:document.querySelector('.notes-card').scrollWidth>document.querySelector('.notes-card').clientWidth};
        })()`;
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
        const result = response.result.value;
        if (result.overflow || result.cardOverflow || result.button < 42 || result.columns !== (width <= 700 ? 1 : 2)) throw new Error(`Incorrect notes layout at ${width}px: ${JSON.stringify(result)}`);
        console.log(`${width}px: responsive notes layout OK`);
    }
} finally {
    socket?.close();
    browser.kill();
}
