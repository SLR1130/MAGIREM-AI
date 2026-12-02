const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

function createCallUi({ mediaError, response, mediaRequest, role = 'counselor', fetchResponse } = {}) {
    const elements = new Map();
    for (const id of ['mcVideoModal', 'mcVideoStatus', 'mcVideoWaiting', 'mcVideoWaitingTitle', 'mcVideoWaitingCopy', 'mcAcceptCall']) {
        elements.set(id, {
            textContent: '', style: {}, classList: { add() {}, remove() {} }, setAttribute() {},
            addEventListener(type, handler) { this[type] = handler; },
        });
    }
    let requests = 0;
    const urls = [];
    const window = {
        MinSuansVideoCallConfig: { role, csrf: 'test', baseUrl: '/video' },
        RTCPeerConnection: function () {}, addEventListener() {}, dispatchEvent() {},
    };
    const context = {
        window,
        document: { getElementById: id => elements.get(id) || null, visibilityState: 'visible', addEventListener() {} },
        navigator: { mediaDevices: { getUserMedia: async () => {
            if (mediaRequest) return mediaRequest();
            if (mediaError) throw mediaError;
            return { getTracks: () => [{ stop() {} }] };
        } } },
        fetch: async (url, options) => { requests++; urls.push(url); return fetchResponse ? fetchResponse(url, options) : response; },
        setInterval() { return 1; }, clearInterval() {},
        CustomEvent: function () {},
        console: { error() {}, warn() {} },
    };
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/minsuanscore-video-call.js'), 'utf8'), context);
    return { start: () => window.MinSuansVideoCall.startCall(1), end: () => window.MinSuansVideoCall.endCall(), accept: () => elements.get('mcAcceptCall').click(), elements, requests: () => requests, urls };
}

test('device permission errors explain how to unblock access before any call request', async () => {
    const ui = createCallUi({ mediaError: { name: 'NotAllowedError', message: 'Permission denied by system' } });
    await ui.start();
    assert.match(ui.elements.get('mcVideoWaitingCopy').textContent, /Allow both.*browser and device settings/);
    assert.equal(ui.requests(), 0);
});

test('missing and busy device errors receive actionable guidance', async () => {
    for (const [name, expected] of [['NotFoundError', /not found/], ['NotReadableError', /Close other apps/]]) {
        const ui = createCallUi({ mediaError: { name } });
        await ui.start();
        assert.match(ui.elements.get('mcVideoWaitingCopy').textContent, expected);
        assert.equal(ui.requests(), 0);
    }
});

test('appointment access errors remain distinct from device permission errors', async () => {
    const ui = createCallUi({ response: { ok: false, status: 403, json: async () => ({ message: 'A confirmed appointment is required.' }) } });
    await ui.start();
    assert.equal(ui.elements.get('mcVideoWaitingCopy').textContent, 'A confirmed appointment is required.');
    assert.equal(ui.requests(), 1);
});

test('ending while permission is pending does not ring and releases the late media stream', async () => {
    let grantPermission;
    let stops = 0;
    let mediaRequests = 0;
    const ui = createCallUi({ mediaRequest: () => {
        mediaRequests++;
        return new Promise(resolve => { grantPermission = resolve; });
    } });

    const firstStart = ui.start();
    await ui.start(); // repeated clicks while the prompt is open are ignored
    assert.equal(mediaRequests, 1);
    await ui.end();
    grantPermission({ getTracks: () => [{ stop() { stops++; } }] });
    await firstStart;

    assert.equal(stops, 1);
    assert.equal(ui.requests(), 0);
});

test('student ending during a permission prompt does not accept the call or leak the stream', async () => {
    let grantPermission;
    let stops = 0;
    const ui = createCallUi({
        role: 'student',
        mediaRequest: () => new Promise(resolve => { grantPermission = resolve; }),
        fetchResponse: async url => ({
            ok: true,
            json: async () => url.endsWith('/incoming') ? { call: { id: 9 } } : { success: true },
        }),
    });
    await new Promise(resolve => setImmediate(resolve));
    const joining = ui.accept();
    await ui.end();
    grantPermission({ getTracks: () => [{ stop() { stops++; } }] });
    await joining;

    assert.equal(stops, 1);
    assert.ok(ui.urls.includes('/video/9/end'));
    assert.ok(!ui.urls.includes('/video/9/accept'));
});
