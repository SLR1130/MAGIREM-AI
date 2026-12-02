import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 19000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-message-layout-'));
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
    const blade = readFileSync('resources/views/counselor/chat.blade.php', 'utf8');
    const css = blade.slice(blade.indexOf('<style>') + 7, blade.indexOf('</style>'));
    const js = readFileSync('public/js/counselor-chat.js', 'utf8');
    const renderer = js.slice(js.indexOf('function renderMessages('), js.indexOf('function handleFileSelect('));
    for (const width of [320, 390, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 800, deviceScaleFactor: 1, mobile: width <= 768 });
        const expression = `(() => {
            document.head.innerHTML = '<style>' + ${JSON.stringify(css)} + '</style>';
            document.body.innerHTML = '<div class="chat-container" data-has-selection="1" style="display:block!important;width:100%;height:700px"><div id="messagesArea" class="messages-area" style="display:block!important;height:650px"></div></div>';
            window.authUserId = 1; window.authUserInitial = 'D';
            ${renderer}
            renderMessages([
                {sender_id:2,message:'Hello po',created_at:'2026-11-18T04:23:00Z'},
                {sender_id:1,message:'ok',created_at:'2026-11-18T04:23:00Z'},
                {sender_id:2,message:'A long message with normal words and an exceptionallylongunbrokenstringthatmustwrapwithoutoverflowingtheconversationarea',created_at:'2026-11-18T04:23:00Z'}
            ], 2);
            const area = document.querySelector('#messagesArea');
            const rows = [...area.querySelectorAll('.message-bubble')];
            return rows.map(row => { const bubble = row.querySelector('.bubble-text'), meta = row.querySelector('.bubble-meta'), avatar = row.querySelector('.bubble-avatar'); const b = bubble.getBoundingClientRect(), a = avatar.getBoundingClientRect(), r = area.getBoundingClientRect(); return {width:b.width, height:b.height, metaWidth:meta.clientWidth, metaScroll:meta.scrollWidth, left:b.left, right:b.right, areaLeft:r.left, areaRight:r.right, avatarLeft:a.left, avatarRight:a.right}; });
        })()`;
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.text);
        const rows = response.result.value;
        if (rows.length !== 3 || rows.some(row => row.metaScroll > row.metaWidth + 1 || row.left < row.areaLeft - 1 || row.right > row.areaRight + 1) || rows[0].width < 70 || rows[0].height > 100 || rows[0].avatarRight > rows[0].left || rows[1].right > rows[1].avatarLeft || rows[1].avatarLeft < width / 2) throw new Error(`Bad layout at ${width}px: ${JSON.stringify(rows)}`);
        console.log(`${width}px: incoming/outgoing alignment and timestamps OK`);
    }
} finally {
    socket?.close();
    browser.kill();
}
