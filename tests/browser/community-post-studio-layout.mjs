// Exercise the real compiled React post studio, including its Radix portal.
// Set COMMUNITY_BUILD_DIR to test an isolated Vite build without replacing local assets.
import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync } from 'node:fs';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import { join, extname, resolve, sep } from 'node:path';

const assetsRoot = resolve(process.env.COMMUNITY_BUILD_DIR || 'public/build');
const manifest = JSON.parse(readFileSync(join(assetsRoot, 'manifest.json'), 'utf8'));
const entry = manifest['resources/js/community-react.tsx'];
if (!entry) throw new Error('Community build missing; run npm run build first');
const overrideCss = process.env.COMMUNITY_OVERRIDE_CSS ? readFileSync(process.env.COMMUNITY_OVERRIDE_CSS, 'utf8') : '';
const feed = {
    viewer: { name: 'Head Counselor', role: 'admin', role_label: 'Head Counselor', is_student: false, is_admin: true, can_moderate: true, can_interact: true },
    filters: { category: 'all', sort: 'recent', q: '', campus: null, view: 'feed', status: 'all', moderation: 'all' },
    categories: [{ key: 'general', label: 'General Discussions', icon: 'message' }], campuses: [], posts: [], my_posts: [],
    pagination: { current_page: 1, last_page: 1, total: 0, has_more: false }, my_pagination: { current_page: 1, last_page: 1, total: 0, has_more: false },
    stats: { by_category: {} }, announcements: [], shareable_resources: [],
    urls: { post: '/post', report: '/report', delete_base: '/delete', resource_base: '/resource', image_base: '/image', reaction_base: '/reaction', comments_base: '/comments', comment_base: '/comment', feed: '/feed' },
};
const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1">${entry.css.map(css => `<link rel="stylesheet" href="/build/${css}">`).join('')}<style>body { color: #f7faf7; margin: 0; }</style><style>${overrideCss}</style></head><body><div id="community-react-root" data-feed-url="/feed"></div><script type="module" src="/build/${entry.file}"></script></body></html>`;
const server = createServer((req, res) => {
    const path = new URL(req.url, 'http://localhost').pathname;
    if (path === '/feed') { res.writeHead(200, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify(feed)); }
    if (path === '/') { res.writeHead(200, { 'Content-Type': 'text/html' }); return res.end(html); }
    if (path.startsWith('/build/')) {
        const file = resolve(assetsRoot, path.slice('/build/'.length));
        if (!file.startsWith(assetsRoot + sep)) { res.writeHead(403); return res.end(); }
        try { const type = { '.js': 'text/javascript', '.css': 'text/css', '.woff2': 'font/woff2' }[extname(file)] || 'application/octet-stream'; res.writeHead(200, { 'Content-Type': type }); return res.end(readFileSync(file)); } catch { res.writeHead(404); return res.end(); }
    }
    res.writeHead(404); res.end();
});
await new Promise(resolveServer => server.listen(0, '127.0.0.1', resolveServer));
const appPort = server.address().port;
const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 22000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-studio-layout-'));
const browser = spawn(edge, ['--headless=new', '--disable-gpu', '--no-first-run', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, 'about:blank'], { windowsHide: true, stdio: 'ignore' });
const delay = ms => new Promise(resolveDelay => setTimeout(resolveDelay, ms));
let socket;
try {
    let target;
    for (let attempt = 0; attempt < 50 && !target; attempt++) {
        try { target = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find(item => item.type === 'page'); } catch {}
        if (!target) await delay(200);
    }
    if (!target) throw new Error('Unable to start headless Edge');
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolveSocket, reject) => { socket.addEventListener('open', resolveSocket, { once: true }); socket.addEventListener('error', reject, { once: true }); });
    let sequence = 0;
    const pending = new Map();
    socket.addEventListener('message', event => {
        const message = JSON.parse(event.data);
        if (!pending.has(message.id)) return;
        const { resolve: resolveCall, reject } = pending.get(message.id); pending.delete(message.id);
        message.error ? reject(new Error(message.error.message)) : resolveCall(message.result);
    });
    const cdp = (method, params = {}) => new Promise((resolveCall, reject) => { const id = ++sequence; pending.set(id, { resolve: resolveCall, reject }); socket.send(JSON.stringify({ id, method, params })); });
    const evaluate = async expression => { const response = await cdp('Runtime.evaluate', { expression, returnByValue: true }); if (response.exceptionDetails) throw new Error(response.exceptionDetails.text); return response.result.value; };
    for (const [width, height] of [[320, 640], [375, 812], [428, 780], [768, 900], [1280, 800]]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width <= 768 });
        await cdp('Page.navigate', { url: `http://127.0.0.1:${appPort}/` });
        let ready = false;
        for (let attempt = 0; attempt < 100 && !ready; attempt++) { await delay(100); ready = await evaluate("!!document.querySelector('[aria-label=\"Create post\"]')"); }
        if (!ready) throw new Error(`Community fixture failed to load at ${width}px`);
        await evaluate("document.querySelector('[aria-label=\"Create post\"]').click()");
        await delay(400);
        const result = await evaluate(`(() => {
            const dialog = document.querySelector('.mc-creative-dialog');
            if (!dialog) return { missing: true };
            const title = dialog.querySelector('h2'), nav = dialog.querySelector('.mc-creative-mobile-nav'), canvas = dialog.querySelector('.mc-creative-canvas-wrap');
            const publish = dialog.querySelector('.mc-creative-mobile-actions .mc-publish-tool');
            const rect = element => { const r = element.getBoundingClientRect(); return { x:r.x, y:r.y, right:r.right, bottom:r.bottom, width:r.width, height:r.height }; };
            const luminance = color => { const rgb = color.match(/[\\d.]+/g).slice(0,3).map(Number).map(v => { v /= 255; return v <= .04045 ? v/12.92 : ((v+.055)/1.055)**2.4; }); return rgb[0]*.2126+rgb[1]*.7152+rgb[2]*.0722; };
            const fg = getComputedStyle(title).color, bg = getComputedStyle(dialog).backgroundColor;
            const a = luminance(fg), b = luminance(bg);
            return { title: title.textContent, foreground: fg, background: bg, contrast: (Math.max(a,b)+.05)/(Math.min(a,b)+.05), dialog:rect(dialog), canvas:rect(canvas), nav:rect(nav), navDisplay:getComputedStyle(nav).display, publish:rect(publish), publishColor:getComputedStyle(publish).color, publishBg:getComputedStyle(publish).backgroundColor, forest:getComputedStyle(dialog).getPropertyValue('--mc-forest').trim(), boxSizing:getComputedStyle(dialog).boxSizing };
        })()`);
        if (result.missing || result.contrast < 4.5 || !result.forest || result.boxSizing !== 'border-box' || result.dialog.x < -1 || result.dialog.right > width + 1 || result.dialog.y < -1 || result.dialog.bottom > height + 1 || result.canvas.width < 100 || result.canvas.height < 100 || result.canvas.x < -1 || result.canvas.right > width + 1) throw new Error(`Studio readability/layout failure at ${width}px: ${JSON.stringify(result)}`);
        if (width <= 640 && (result.navDisplay === 'none' || result.nav.height < 44 || result.nav.bottom > height + 1 || result.publish.width < 44 || result.publish.height < 32 || result.publishBg === 'rgba(0, 0, 0, 0)')) throw new Error(`Studio mobile controls failure at ${width}px: ${JSON.stringify(result)}`);
        console.log(`${width}x${height}: real counselor post studio is readable and fits`);
    }
} finally {
    socket?.close(); browser.kill(); server.close();
}
