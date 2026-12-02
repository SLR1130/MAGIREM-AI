import { spawn } from 'node:child_process';
import { readFileSync, mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const edge = process.env.EDGE_PATH || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 23000 + Math.floor(Math.random() * 1000);
const profile = mkdtempSync(join(tmpdir(), 'magirem-notes-book-'));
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
        const response = await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (response.exceptionDetails) throw new Error(response.exceptionDetails.exception?.description || response.exceptionDetails.text);
        return response.result.value;
    };
    const cssFile = readFileSync('resources/views/student/partials/notes-book-styles.blade.php', 'utf8');
    const css = cssFile.match(/<style[^>]*>([\s\S]*?)<\/style>/)?.[1];
    if (!css) throw new Error('Notes book stylesheet not found');
    const script = readFileSync('public/js/notes-book.js', 'utf8');
    const viewport = async width => {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: 850, deviceScaleFactor: 1, mobile: width <= 700 });
        await evaluate('window.dispatchEvent(new Event("resize"))');
        await delay(60);
    };
    const fixture = async (width, start = 0) => {
        await viewport(width);
        await cdp('Page.navigate', { url: 'about:blank' });
        await delay(100);
        const html = `<main class="journal-page notes-book">
            <header class="journal-heading"><div><span class="journal-kicker">Your space to write</span><h1>My notes</h1></div><div class="journal-heading-side"><a class="journal-heading-link" href="#">Choose from previous records →</a></div></header>
            <section class="journal-writing-grid"><div class="journal-panel journal-form-panel">
            <form class="notes-search-form"><label class="sr-only" for="notes-search">Search notes</label><input id="notes-search" placeholder="Search notes..."><button type="button">Search</button></form>
            <div class="journal-book-form"><div class="journal-book-spread" data-notes-book data-notes-start="${start}" style="--note-page-count: 5">
                <section class="journal-book-page journal-book-page--intro" data-notes-page><div class="journal-panel-title"><div><span class="journal-kicker">Your notebook</span><h2>A page for your thoughts.</h2><p>Write whatever you want to remember.</p></div></div><p class="journal-book-intro-note">Turn the page to write a note or read what you have saved.</p></section>
                <section class="journal-book-page journal-book-page--write" data-notes-page><div class="journal-book-page-heading"><span>New note</span><span class="journal-book-page-number">02</span></div><form class="journal-form notes-editor-form"><label for="note-title">Title (optional)</label><input class="journal-title-input" id="note-title" placeholder="Give your note a title"><label for="draft">Your note</label><textarea id="draft" maxlength="10000" placeholder="Start writing here...">Original draft</textarea><div class="journal-writing-feedback"><span>Just your words, at your pace.</span><span data-notes-count>0 / 10000</span></div><div class="journal-form-footer"><div class="journal-form-actions"><button class="journal-submit" type="button">Save note →</button></div></div></form></section>
                <section class="journal-book-page journal-book-page--saved" data-notes-page><p>Note 1</p></section><section class="journal-book-page journal-book-page--saved" data-notes-page><p>Note 2</p></section><section class="journal-book-page journal-book-page--saved" data-notes-page><p>Note 3</p></section>
            </div></div><nav class="journal-book-controls"><button type="button" class="journal-book-control" data-notes-prev aria-label="Previous page">←</button><span class="journal-book-status" data-notes-status aria-live="polite"></span><button type="button" class="journal-book-control" data-notes-next aria-label="Next page">→</button></nav></div></section></main>`;
        await evaluate(`(() => { document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '*,*::before,*::after{transition:none!important;animation:none!important}</style>'; document.body.innerHTML = ${JSON.stringify(html)}; const script = document.createElement('script'); script.textContent = ${JSON.stringify(script)}; document.body.appendChild(script); document.dispatchEvent(new Event('DOMContentLoaded')); })()`);
        await delay(60);
    };
    const state = () => evaluate(`(() => ({
        pages: [...document.querySelectorAll('[data-notes-page]')].map(page => { const rect = page.getBoundingClientRect(); return { hidden: page.getAttribute('aria-hidden') === 'true', inert: page.inert, left: rect.left, right: rect.right, width: rect.width }; }),
        viewport: (() => { const rect = document.querySelector('.journal-book-form').getBoundingClientRect(); return { left: rect.left, right: rect.right, width: rect.width }; })(),
        previousDisabled: document.querySelector('[data-notes-prev]').disabled,
        nextDisabled: document.querySelector('[data-notes-next]').disabled,
        status: document.querySelector('[data-notes-status]').textContent.trim(),
        draft: document.querySelector('#draft')?.value,
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth
    }))()`);
    const assertState = async (visible, label) => {
        const actual = await state();
        const expected = actual.pages.map((_, index) => visible.includes(index));
        if (actual.pages.length !== 5 || actual.pages.some((page, index) => page.hidden === expected[index] || page.inert === expected[index])) {
            throw new Error(`${label}: incorrect page accessibility state: ${JSON.stringify(actual)}`);
        }
        const tolerance = 2;
        const visibleRects = actual.pages.filter((_, index) => expected[index]);
        if (visibleRects.some(page => page.width < 1 || page.left < actual.viewport.left - tolerance || page.right > actual.viewport.right + tolerance)) {
            throw new Error(`${label}: visible page lies outside book viewport: ${JSON.stringify(actual)}`);
        }
        const coveredWidth = visibleRects.reduce((width, page) => width + page.width, 0);
        if (Math.abs(coveredWidth - actual.viewport.width) > tolerance * 2) throw new Error(`${label}: visible pages do not fill the book viewport: ${JSON.stringify(actual)}`);
        if (!actual.status || actual.overflow) throw new Error(`${label}: missing status or horizontal overflow: ${JSON.stringify(actual)}`);
        return actual;
    };
    const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const swipe = (selector, fromX, toX) => evaluate(`(() => {
        const target = document.querySelector(${JSON.stringify(selector)});
        const touch = x => new Touch({ identifier: 1, target, clientX: x, clientY: 200, pageX: x, pageY: 200 });
        const start = touch(${fromX}), end = touch(${toX});
        target.dispatchEvent(new TouchEvent('touchstart', { bubbles: true, touches: [start], targetTouches: [start], changedTouches: [start] }));
        target.dispatchEvent(new TouchEvent('touchend', { bubbles: true, touches: [], targetTouches: [], changedTouches: [end] }));
    })()`);

    await fixture(375);
    let actual = await assertState([0], 'mobile initial');
    if (!actual.previousDisabled || actual.nextDisabled) throw new Error(`Mobile initial controls incorrect: ${JSON.stringify(actual)}`);
    for (let index = 1; index < 5; index++) {
        await click('[data-notes-next]');
        actual = await assertState([index], `mobile page ${index + 1}`);
    }
    if (actual.nextDisabled !== true || actual.previousDisabled) throw new Error(`Mobile final controls incorrect: ${JSON.stringify(actual)}`);
    for (let index = 3; index >= 0; index--) {
        await click('[data-notes-prev]');
        await assertState([index], `mobile back to ${index + 1}`);
    }
    await click('[data-notes-next]');
    await evaluate(`document.querySelector('#draft').value = 'Draft kept while turning pages'`);
    if (process.env.NOTES_BOOK_SCREENSHOT) {
        const screenshot = await cdp('Page.captureScreenshot', { format: 'png' });
        writeFileSync(process.env.NOTES_BOOK_SCREENSHOT, Buffer.from(screenshot.data, 'base64'));
        console.log(`Mobile fixture screenshot: ${process.env.NOTES_BOOK_SCREENSHOT}`);
    }
    await swipe('#draft', 300, 100);
    await assertState([1], 'swipe on editor does not turn page');
    await click('[data-notes-next]');
    await click('[data-notes-prev]');
    actual = await assertState([1], 'mobile draft after page turns');
    if (actual.draft !== 'Draft kept while turning pages') throw new Error('Turning pages lost the draft');
    await swipe('[data-notes-page]:nth-child(2)', 300, 100);
    await assertState([2], 'swipe outside editor turns page');

    await fixture(1100);
    actual = await assertState([0, 1], 'desktop initial spread');
    if (!actual.previousDisabled || actual.nextDisabled) throw new Error(`Desktop initial controls incorrect: ${JSON.stringify(actual)}`);
    await click('[data-notes-next]');
    await assertState([1, 2], 'desktop next spread');
    await viewport(375);
    await assertState([1], 'desktop to mobile resize');
    await viewport(1100);
    await assertState([1, 2], 'mobile to desktop resize');

    await fixture(375, 1);
    await assertState([1], 'editing opens writing page');

    // A middle batch has adjacent batches on both sides. Its edit page follows
    // its saved notes, as in the server-rendered view when editing or restoring
    // a draft. The page numbers remain global across batches.
    await cdp('Page.navigate', { url: 'about:blank' });
    await delay(100);
    const middleHtml = `<main class="journal-page notes-book"><div class="journal-panel journal-form-panel">
        <form data-notes-search><input name="q"><button>Search</button></form><a href="#elsewhere" data-other-link>Open another page</a><form data-other-form><button type="submit">Other action</button></form>
        <div data-notes-draft-warning role="status" hidden>Save your unfinished page before opening other pages.<button type="button" data-notes-stay>Keep writing</button><button type="button" data-notes-discard>Discard and continue</button></div>
        <div class="journal-book-form"><div class="journal-book-spread" data-notes-book data-notes-start="0" data-prev-url="about:blank?page=1" data-next-url="about:blank?page=3" data-notes-total="26" style="--note-page-count:5">
        <section class="journal-book-page journal-book-page--saved" data-notes-page data-notes-number="13">Saved 13</section>
        <section class="journal-book-page journal-book-page--saved" data-notes-page data-notes-number="14">Saved 14</section>
        <section class="journal-book-page journal-book-page--saved" data-notes-page data-notes-number="15">Saved 15</section>
        <section class="journal-book-page journal-book-page--saved" data-notes-page data-notes-number="16">Saved 16</section>
        <section class="journal-book-page journal-book-page--write" data-notes-page data-notes-number="27"><form data-notes-editor><input name="title" value=""><textarea id="note-content" name="content"></textarea></form></section>
        </div></div><nav class="journal-book-controls"><button type="button" data-notes-prev>Previous</button><span data-notes-status></span><button type="button" data-notes-next>Next</button></nav></div></main>`;
    await evaluate(`(() => { document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1"><style>' + ${JSON.stringify(css)} + '*,*::before,*::after{transition:none!important;animation:none!important}</style>'; document.body.innerHTML = ${JSON.stringify(middleHtml)}; const script = document.createElement('script'); script.textContent = ${JSON.stringify(script)}; document.body.appendChild(script); document.dispatchEvent(new Event('DOMContentLoaded')); })()`);
    actual = await assertState([0], 'middle batch first page');
    if (actual.previousDisabled || actual.nextDisabled || actual.status !== 'Page 13 of 27') throw new Error(`Middle batch first page controls/status incorrect: ${JSON.stringify(actual)}`);
    await viewport(1100);
    actual = await assertState([0, 1], 'middle batch desktop first spread');
    if (actual.previousDisabled || actual.status !== 'Pages 13–14 of 27') throw new Error(`Middle batch desktop status incorrect: ${JSON.stringify(actual)}`);
    await viewport(375);
    await assertState([0], 'middle batch return to mobile');
    for (let index = 1; index < 5; index++) await click('[data-notes-next]');
    actual = await assertState([4], 'middle batch editor after saved page');
    if (actual.nextDisabled || actual.status !== 'Page 27 of 27') throw new Error(`Middle batch final page controls/status incorrect: ${JSON.stringify(actual)}`);
    await evaluate(`document.querySelector('#note-content').value = 'Unsaved private draft'`);
    const search = await evaluate(`(() => { const event = new Event('submit', { bubbles: true, cancelable: true }); const allowed = document.querySelector('[data-notes-search]').dispatchEvent(event); return { allowed, warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value }; })()`);
    if (search.allowed || search.warningHidden || search.draft !== 'Unsaved private draft') throw new Error(`Dirty search was not safely blocked: ${JSON.stringify(search)}`);
    await click('[data-notes-stay]');
    let kept = await evaluate(`({ warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value })`);
    if (!kept.warningHidden || kept.draft !== 'Unsaved private draft') throw new Error(`Keep writing did not preserve the draft: ${JSON.stringify(kept)}`);
    await evaluate(`document.querySelector('[data-notes-draft-warning]').hidden = true`);
    await click('[data-notes-next]');
    let blocked = await evaluate(`({ warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value })`);
    await assertState([4], 'dirty next batch blocked');
    if (blocked.warningHidden || blocked.draft !== 'Unsaved private draft') throw new Error(`Dirty next-batch navigation was not safely blocked: ${JSON.stringify(blocked)}`);
    for (let index = 3; index >= 0; index--) await click('[data-notes-prev]');
    await evaluate(`document.querySelector('[data-notes-draft-warning]').hidden = true`);
    await click('[data-notes-prev]');
    blocked = await evaluate(`({ warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value })`);
    await assertState([0], 'dirty previous batch blocked');
    if (blocked.warningHidden || blocked.draft !== 'Unsaved private draft') throw new Error(`Dirty previous-batch navigation was not safely blocked: ${JSON.stringify(blocked)}`);
    await click('[data-notes-stay]');
    const link = await evaluate(`(() => { const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0 }); const allowed = document.querySelector('[data-other-link]').dispatchEvent(event); return { allowed, warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value }; })()`);
    if (link.allowed || link.warningHidden || link.draft !== 'Unsaved private draft') throw new Error(`Dirty in-app link was not safely blocked: ${JSON.stringify(link)}`);
    await click('[data-notes-stay]');
    kept = await evaluate(`({ warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value })`);
    if (!kept.warningHidden || kept.draft !== 'Unsaved private draft') throw new Error(`Keep writing after link did not preserve the draft: ${JSON.stringify(kept)}`);
    const otherForm = await evaluate(`(() => { const form = document.querySelector('[data-other-form]'); window.testOtherFormSubmissions = 0; form.requestSubmit = () => { window.testOtherFormSubmissions++; }; const event = new Event('submit', { bubbles: true, cancelable: true }); const allowed = form.dispatchEvent(event); return { allowed, warningHidden: document.querySelector('[data-notes-draft-warning]').hidden, draft: document.querySelector('#note-content').value }; })()`);
    if (otherForm.allowed || otherForm.warningHidden || otherForm.draft !== 'Unsaved private draft') throw new Error(`Dirty non-editor form was not safely blocked: ${JSON.stringify(otherForm)}`);
    await click('[data-notes-discard]');
    const resumed = await evaluate('window.testOtherFormSubmissions');
    if (resumed !== 1) throw new Error(`Discard did not resume the pending form exactly once: ${resumed}`);
    console.log('Notes book: mobile, desktop, resize, editing, global pagination and unsaved-draft safeguards OK');
} finally {
    socket?.close();
    browser.kill();
}
