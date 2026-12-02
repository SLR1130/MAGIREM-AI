const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/js/counselor-chat.js', 'utf8');
const polling = source.slice(source.indexOf('function timelineItemSignature('), source.indexOf('function updateComposerAccess('));
const tick = () => new Promise(resolve => setImmediate(resolve));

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
