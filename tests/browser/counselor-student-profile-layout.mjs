import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 20000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-profile-layout-'));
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
    const blade = readFileSync('resources/views/counselor/student-profile.blade.php', 'utf8');
    const css = blade.slice(blade.indexOf('<style>') + 7, blade.indexOf('</style>'));
    for (const width of [320, 375, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width <= 768 });
        const expression = `(() => {
            document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '</style>';
            document.body.style.margin = '0';
            document.body.innerHTML = '<main style="width:' + (${width} >= 1024 ? ${width} - 272 : ${width}) + 'px"><div class="profile-content"><a class="back-link">Back to Students</a><div class="profile-header-card"><div class="profile-header-left"><div class="profile-big-avatar">S</div><div><h1 class="profile-name">Student #MBS2023-00666</h1><p class="profile-meta">Anonymous · Privacy protected</p></div></div><div class="profile-header-actions"><a class="action-btn-primary">Message Student</a><a class="action-btn-secondary">View Appointments</a></div></div><div class="profile-stats-row"><div class="profile-emotion-card"><div class="risk-card-title">All-Time Emotion Breakdown</div><div class="emotion-row"><span class="emotion-name">Sadness</span><div class="emotion-bar-track"><div class="emotion-bar-fill" style="width:50%"></div></div><span class="emotion-count">8</span></div></div><div class="profile-daily-card"><div class="risk-card-title">7-Day Activity</div><p class="profile-empty">No journal activity in the last 7 days.</p></div></div><div class="profile-entries-card"><div class="entries-header"><h2 class="entries-title">Journal Entries</h2><span class="entries-count">33 total</span></div><div class="entry-item"><div class="entry-item-header"><span class="entry-emotion-badge">Neutral</span><span class="entry-date">Nov 18, 2026 12:09 PM</span></div><p class="entry-text-content">' + 'longunbrokenjournaltext'.repeat(12) + '</p><div class="entry-ai-response">AI response</div></div></div></div></main>';
            const main = document.querySelector('main');
            const nodes = [...document.querySelectorAll('.profile-content, .profile-header-card, .profile-header-actions, .profile-stats-row, .profile-emotion-card, .profile-daily-card, .profile-entries-card, .entry-item, .entry-text-content')];
            return { overflow: nodes.filter(n => n.scrollWidth > n.clientWidth + 1).map(n => n.className), mainWidth: main.clientWidth, profileWidth: document.querySelector('.profile-content').getBoundingClientRect().width, columns: getComputedStyle(document.querySelector('.profile-stats-row')).gridTemplateColumns.split(' ').length, bg: getComputedStyle(document.querySelector('.profile-header-card')).backgroundColor };
        })()`;
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
        const result = response.result.value;
        if (result.overflow.length || result.profileWidth > result.mainWidth + 1 || result.columns !== (width <= 640 ? 1 : 2) || result.bg !== 'rgb(255, 255, 255)') throw new Error(`Bad layout at ${width}px: ${JSON.stringify(result)}`);
        console.log(`${width}px: profile layout and text wrapping OK`);
    }
    const appointmentBlade = readFileSync('resources/views/counselor/appointments.blade.php', 'utf8');
    const appointmentCss = appointmentBlade.slice(appointmentBlade.indexOf('<style>') + 7, appointmentBlade.indexOf('</style>'));
    for (const width of [320, 768, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width <= 768 });
        const expression = `(() => {
            document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(appointmentCss)} + '</style>';
            document.body.innerHTML = '<div class="ca-page"><div class="ca-stats">' + ['', 'info', 'warn', 'ok'].map(cls => '<article class="ca-stat ' + cls + '"><span class="ca-stat-icon"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></span><strong>1</strong><span>Today</span></article>').join('') + '</div></div>';
            return [...document.querySelectorAll('.ca-stat-icon')].map(icon => { const a=icon.getBoundingClientRect(), b=icon.querySelector('svg').getBoundingClientRect(); return { display:getComputedStyle(icon).display, dx:Math.abs((a.left+a.right-b.left-b.right)/2), dy:Math.abs((a.top+a.bottom-b.top-b.bottom)/2) }; });
        })()`;
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
        const icons = response.result.value;
        if (icons.length !== 4 || icons.some(icon => icon.display !== 'grid' || icon.dx > 1 || icon.dy > 1)) throw new Error(`Misaligned appointment icons at ${width}px: ${JSON.stringify(icons)}`);
        console.log(`${width}px: all four appointment icons centered`);
    }
} finally {
    socket?.close();
    browser.kill();
}
