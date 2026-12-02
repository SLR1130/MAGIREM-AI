import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 21000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-insights-layout-'));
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
    const partial = readFileSync('resources/views/partials/student-insights-mobile-dock.blade.php', 'utf8');
    const css = partial.match(/<style>([\s\S]*?)<\/style>/)[1];
    const html = partial.slice(partial.indexOf('<nav class="student-mobile-dock'), partial.indexOf('<script>')).replace(/\{\{[\s\S]*?\}\}/g, '#');
    const script = partial.match(/<script>([\s\S]*?)<\/script>/)[1];
    const evaluate = async expression => {
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
        return response.result.value;
    };
    for (const width of [320, 768, 990, 991, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width <= 990 });
        const result = await evaluate(`(() => {
            document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '</style>';
            document.body.innerHTML = ${JSON.stringify(html)};
            ${script}
            document.dispatchEvent(new Event('DOMContentLoaded'));
            const sheet = document.querySelector('.student-insights-explore-sheet');
            const trigger = document.getElementById('studentInsightsExploreTrigger');
            const initial = getComputedStyle(sheet).display;
            if (${width} <= 990) trigger.click();
            const opened = getComputedStyle(sheet).display;
            const icon = sheet.querySelector('svg').getBoundingClientRect();
            return { initial, opened, iconWidth: icon.width, expanded: trigger.getAttribute('aria-expanded') };
        })()`);
        if (result.initial !== 'none' || (width <= 990 && (result.opened !== 'flex' || result.iconWidth !== 21 || result.expanded !== 'true')) || (width > 990 && result.opened !== 'none')) throw new Error(`Incorrect Explore layout at ${width}px: ${JSON.stringify(result)}`);
        console.log(`${width}px: Explore sheet visibility and icon size OK`);
    }
    await cdp('Emulation.setDeviceMetricsOverride', { width: 375, height: 850, deviceScaleFactor: 1, mobile: true });
    await evaluate("document.getElementById('studentInsightsExploreTrigger').click()");
    await cdp('Emulation.setDeviceMetricsOverride', { width: 1440, height: 850, deviceScaleFactor: 1, mobile: false });
    await delay(150);
    const resized = await evaluate(`(() => ({
        display: getComputedStyle(document.getElementById('studentInsightsExploreSheet')).display,
        expanded: document.getElementById('studentInsightsExploreTrigger').getAttribute('aria-expanded'),
        overflow: document.body.style.overflow
    }))()`);
    if (resized.display !== 'none' || resized.expanded !== 'false' || resized.overflow === 'hidden') throw new Error(`Explore did not close after resizing: ${JSON.stringify(resized)}`);
    console.log('Mobile to desktop: Explore closes and scrolling is restored');
} finally {
    socket?.close();
    browser.kill();
}
