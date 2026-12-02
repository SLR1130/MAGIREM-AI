const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('resources/views/student/chat.blade.php', 'utf8');

test('identical replies to separate completed turns both render and clear loading', () => {
    const start = source.indexOf('    function addAIMessage(');
    const end = source.indexOf('    // Referral URLs', start);
    assert.ok(start >= 0 && end > start);
    const inserted = [];
    let clears = 0;
    const sandbox = {
        console: { log() {} }, typingIndicator: null,
        messagesContainer: { insertAdjacentHTML: (_, html) => inserted.push(html), querySelectorAll: () => [] },
        getEmotionIcon: () => '', emotionEvidenceLabel: () => 'AI-estimated',
        magiAvatarMarkup: () => '', renderAssistantMessage: text => text,
        returnMagiAvatarToIdle() {}, hideTyping: () => clears++, scrollToBottom() {},
    };
    vm.createContext(sandbox);
    vm.runInContext(source.slice(start, end), sandbox);
    sandbox.addAIMessage('Synthetic repeated fallback.', 'neutral', .2);
    sandbox.addAIMessage('Synthetic repeated fallback.', 'neutral', .2);
    assert.equal(inserted.length, 2);
    assert.equal(clears, 2);
});

test('message controls have accessible names and response payloads are not debug logged', () => {
    assert.match(source, /id="sendButton" aria-label="Send message"/);
    assert.match(source, /aria-label="Message MAGI"/);
    assert.doesNotMatch(source, /'full_data':\s*data/);
    assert.doesNotMatch(source, /'response_start':/);
});
