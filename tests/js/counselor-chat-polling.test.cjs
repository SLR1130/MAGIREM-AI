const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/js/counselor-chat.js', 'utf8');
const polling = source.slice(source.indexOf('function timelineItemSignature('), source.indexOf('function updateComposerAccess('));
const sending = source.slice(source.indexOf('function sendMessage('), source.indexOf('function viewStudentProfile('));
const workspaceHeight = source.slice(source.indexOf('const workspacePage = document.querySelector'), source.indexOf('// Add CSS animation for spinner'));
const tick = () => new Promise(resolve => setImmediate(resolve));

test('workspace height follows keyboard viewport changes and restores after close', () => {
    const values = {};
    const windowListeners = {};
    const visualViewportListeners = {};
    const visualViewport = {
        height: 844,
        addEventListener: (name, listener) => { visualViewportListeners[name] = listener; },
    };
    const page = { style: { setProperty: (name, value) => { values[name] = value; } } };
    const context = vm.createContext({
        document: { querySelector: () => page },
        window: {
            innerHeight: 844,
            visualViewport,
            addEventListener: (name, listener) => { windowListeners[name] = listener; },
        },
    });

    vm.runInContext(workspaceHeight, context);
    assert.equal(values['--mc-viewport-height'], '844px');

    context.window.innerHeight = 500;
    windowListeners.resize();
    assert.equal(values['--mc-viewport-height'], '500px');

    context.window.innerHeight = 844;
    windowListeners.resize();
    assert.equal(values['--mc-viewport-height'], '844px');

    visualViewport.height = 500;
    visualViewportListeners.resize();
    assert.equal(values['--mc-viewport-height'], '500px');

    visualViewport.height = 844;
    visualViewportListeners.resize();
    assert.equal(values['--mc-viewport-height'], '844px');
});

test('polling changes only the relevant timeline and never rebuilds an unchanged conversation', async () => {
    const calls = [];
    let response = [];
    const context = vm.createContext({
        console,
        document: { getElementById: () => null },
        fetch: async () => ({ ok: true, json: async () => ({ timeline: response, can_send: true }) }),
        renderMessages: (...args) => calls.push(args),
        updateComposerAccess: () => {},
    });
    vm.runInContext(`let selectedStudentId = 1, messageRequestId = 0, messageCache = {}; ${polling}`, context);
    const first = { type: 'message', id: 1, sender_id: 2, message: 'Hello', created_at: '2026-11-18T04:00:00Z', is_read: false };
    response = [first];
    vm.runInContext('loadMessages(1, true)', context);
    await tick();
    assert.equal(calls.length, 1);

    response = [{ ...first, is_read: true }];
    vm.runInContext('loadMessages(1, true)', context);
    await tick();
    assert.equal(calls.length, 1, 'unchanged visible content must keep existing DOM');

    const second = { type: 'message', id: 2, sender_id: 1, message: 'Hi', created_at: '2026-11-18T04:01:00Z' };
    response = [{ ...first, is_read: true }, second];
    vm.runInContext('loadMessages(1, true)', context);
    await tick();
    assert.equal(calls.length, 2);
    assert.equal(calls[1][0].length, 1);
    assert.equal(calls[1][0][0].id, 2);
    assert.equal(calls[1][2], true, 'new messages append without replacing earlier bubbles');

    response = [{ ...first, message: null }, second];
    vm.runInContext('loadMessages(1, true)', context);
    await tick();
    assert.equal(calls.length, 3);
    assert.equal(calls[2][2], false, 'same-count edits still update the timeline');

    vm.runInContext('selectedStudentId = 2; loadMessages(1, true)', context);
    await tick();
    assert.equal(calls.length, 3, 'responses for another conversation are ignored');
});

test('a pending message submission cannot be sent twice', async () => {
    let resolveFetch;
    let requests = 0;
    const sendButton = { disabled: false, innerHTML: 'Send' };
    const elements = {
        messageInput: { value: 'Synthetic test message' },
        fileInput: { files: [] },
        imageInput: { files: [] },
    };
    const context = vm.createContext({
        console,
        document: {
            getElementById: id => elements[id],
            querySelector: selector => selector === '.send-btn'
                ? sendButton
                : { value: 'synthetic-token' },
        },
        window: { magiToast: () => {} },
        FormData: class { append() {} },
        fetch: () => {
            requests++;
            return new Promise(resolve => { resolveFetch = resolve; });
        },
        resizeMessageInput: () => {},
        clearFile: () => {},
        loadMessages: () => {},
        renderMessages: () => {},
    });
    vm.runInContext(`let selectedStudentId = 12, messageCache = {}, messageSending = false; ${sending}`, context);
    vm.runInContext('sendMessage({ preventDefault() {} }); sendMessage({ preventDefault() {} });', context);
    assert.equal(requests, 1);
    assert.equal(sendButton.disabled, true);

    resolveFetch({ json: async () => ({ success: false }) });
    await tick();
    assert.equal(sendButton.disabled, false);
});
