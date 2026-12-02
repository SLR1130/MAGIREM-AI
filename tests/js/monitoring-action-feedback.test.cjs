const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup(fetchImpl) {
    const source = fs.readFileSync('resources/views/counselor/mental-health-monitoring.blade.php', 'utf8')
        .match(/<script>\s*([\s\S]*?)<\/script>/)[1];
    const feedback = { className: '', textContent: '' };
    const button = {
        disabled: false,
        dataset: { alertId: '5' },
        classList: { contains: () => false },
        addEventListener: (_, handler) => { button.click = handler; },
        closest: () => ({ querySelectorAll: () => [button] }),
    };
    let reload = false;
    const document = {
        addEventListener: (_, handler) => handler(),
        getElementById: () => feedback,
        querySelectorAll: () => [button],
        querySelector: () => ({ content: 'test-token' }),
    };
    const window = { setTimeout: handler => handler(), location: { reload: () => { reload = true; } } };
    vm.runInNewContext(source, { document, window, fetch: fetchImpl, encodeURIComponent, Error });
    return { feedback, button, reloaded: () => reload };
}

test('success shows confirmation and reloads after the update', async () => {
    const ui = setup(async () => ({ ok: true, json: async () => ({ success: true }) }));
    await ui.button.click();
    assert.equal(ui.feedback.textContent, 'Alert acknowledged.');
    assert.equal(ui.reloaded(), true);
    assert.equal(ui.button.disabled, true);
});

test('network and server failures show feedback and permit retry', async () => {
    for (const fetchImpl of [
        async () => { throw new Error('offline'); },
        async () => ({ ok: false, status: 500 }),
        async () => ({ ok: true, json: async () => ({ success: false }) }),
    ]) {
        const ui = setup(fetchImpl);
        await ui.button.click();
        assert.match(ui.feedback.textContent, /Could not update/);
        assert.equal(ui.reloaded(), false);
        assert.equal(ui.button.disabled, false);
    }
});

test('expired session gives a clear next step', async () => {
    const ui = setup(async () => ({ ok: false, status: 419 }));
    await ui.button.click();
    assert.match(ui.feedback.textContent, /session expired/i);
    assert.equal(ui.button.disabled, false);
});
