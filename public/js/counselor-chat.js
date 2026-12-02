let selectedStudentId = null;
let messageRequestId = 0;
let messageCache = {};
let messageSending = false;

function returnToConversationList() {
    const root = document.querySelector('.chat-container');
    if (!root || root.dataset.hasSelection !== '1') return;

    const previousId = selectedStudentId;
    selectedStudentId = null;
    messageRequestId++;
    if (previousId) delete messageCache[previousId];
    root.dataset.hasSelection = '0';

    document.querySelectorAll('.student-item').forEach(item => {
        item.classList.remove('active');
        item.setAttribute('aria-pressed', 'false');
    });

    const header = document.getElementById('chatHeader');
    const messages = document.getElementById('messagesArea');
    const composer = document.getElementById('inputArea');
    const notice = document.getElementById('readOnlyNotice');
    const emptyState = document.getElementById('emptyState');
    const studentId = document.getElementById('studentId');
    const messageInput = document.getElementById('messageInput');
    const videoCallButton = document.getElementById('mcStartVideoCall');

    if (header) header.style.display = 'none';
    if (messages) {
        messages.innerHTML = '';
        messages.scrollTop = 0;
        messages.style.display = 'none';
    }
    if (composer) composer.style.display = 'none';
    if (notice) notice.style.display = 'none';
    if (emptyState) emptyState.style.display = 'flex';
    if (studentId) studentId.value = '';
    if (messageInput) {
        messageInput.value = '';
        resizeMessageInput(messageInput);
    }
    if (videoCallButton) videoCallButton.style.display = 'none';
    document.getElementById('chatName').textContent = 'Select a conversation';
    document.getElementById('chatAvatar').textContent = 'S';
    document.getElementById('emojiPicker').style.display = 'none';
    clearFile();

    const selectedItem = previousId
        ? document.querySelector('.student-item[data-student-id="' + previousId + '"]')
        : null;
    const search = document.getElementById('studentSearch');
    const focusTarget = selectedItem && !selectedItem.hidden ? selectedItem : search;
    focusTarget?.focus();
}

function resizeMessageInput(input) {
    if (!input) return;

    const minHeight = 46;
    const maxHeight = 96;
    input.style.height = minHeight + 'px';
    const nextHeight = Math.min(input.scrollHeight, maxHeight);
    input.style.height = nextHeight + 'px';
    input.classList.toggle('is-scrollable', input.scrollHeight > maxHeight);
}

function selectStudent(id, name) {
    const chatContainer = document.querySelector('.chat-container');
    const conversationId = Number(id);
    if (!chatContainer || !Number.isSafeInteger(conversationId) || conversationId < 1) return;
    const changedConversation = Number(selectedStudentId) !== conversationId;
    if (changedConversation && selectedStudentId) delete messageCache[selectedStudentId];
    selectedStudentId = conversationId;
    chatContainer.dataset.hasSelection = '1';

    const items = document.querySelectorAll('.student-item');
    items.forEach(item => {
        const selected = Number(item.dataset.studentId) === conversationId;
        item.classList.toggle('active', selected);
        item.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });

    const emptyState = document.getElementById('emptyState');
    const chatHeader = document.getElementById('chatHeader');
    const messagesArea = document.getElementById('messagesArea');
    const inputArea = document.getElementById('inputArea');
    const readOnlyNotice = document.getElementById('readOnlyNotice');

    if (emptyState) emptyState.style.setProperty('display', 'none', 'important');
    if (chatHeader) chatHeader.style.setProperty('display', 'flex', 'important');
    if (messagesArea) {
        messagesArea.innerHTML = '';
        messagesArea.scrollTop = 0;
        messagesArea.style.setProperty('display', 'block', 'important');
    }
    if (inputArea) inputArea.style.setProperty('display', 'none', 'important');
    if (readOnlyNotice) {
        document.getElementById('readOnlyNoticeText').textContent = 'Checking conversation access…';
        readOnlyNotice.style.setProperty('display', 'flex', 'important');
    }

    if (changedConversation) {
        delete messageCache[conversationId];
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.value = '';
            resizeMessageInput(messageInput);
        }
        clearFile();
    }

    const avatarEl = document.getElementById('chatAvatar');
    if (avatarEl) avatarEl.textContent = 'S';

    const nameEl = document.getElementById('chatName');
    if (nameEl) nameEl.textContent = name;

    const idEl = document.getElementById('studentId');
    if (idEl) idEl.value = conversationId;

    const backButton = document.getElementById('backToConversations');
    if (window.innerWidth <= 820) backButton?.focus();
    loadMessages(conversationId);
}

function timelineItemSignature(item) {
    return JSON.stringify([
        item.type === 'video_call' ? 'video_call' : 'message', item.id, item.sender_id,
        item.message, item.attachment_path, item.attachment_url, item.attachment_name,
        item.attachment_type, item.created_at, item.status, item.accepted_at,
        item.ended_at, item.duration_seconds, item.is_caller
    ]);
}

function loadMessages(id, background = false) {
    const requestId = ++messageRequestId;

    if (!background && Number(id) === Number(selectedStudentId)) {
        if (Object.prototype.hasOwnProperty.call(messageCache, id)) {
            renderMessages(messageCache[id], id);
        } else {
            const area = document.getElementById('messagesArea');
            if (area) area.innerHTML = '';
        }
    }

    fetch('/counselor/api/student/' + id + '/messages')
        .then(function (response) {
            if (!response.ok) throw new Error('Unable to load this conversation.');
            return response.json();
        })
        .then(data => {
            const messages = Array.isArray(data.messages) ? data.messages : [];
            const timeline = Array.isArray(data.timeline) ? data.timeline : messages;
            if (Number(id) !== Number(selectedStudentId) || requestId !== messageRequestId) return;

            updateComposerAccess(data.can_send === true, data.read_only_message, data.can_call === true);
            const previous = messageCache[id];
            const unchanged = previous && previous.length === timeline.length
                && previous.every((item, index) => timelineItemSignature(item) === timelineItemSignature(timeline[index]));
            if (unchanged) return;

            const appended = previous && previous.length > 0 && timeline.length > previous.length
                && previous.every((item, index) => timelineItemSignature(item) === timelineItemSignature(timeline[index]));
            messageCache[id] = timeline;
            renderMessages(appended ? timeline.slice(previous.length) : timeline, id, Boolean(appended));
        })
        .catch(function (error) {
            if (Number(id) !== Number(selectedStudentId) || requestId !== messageRequestId) return;
            console.error('Error loading messages:', error);
            if (!Object.prototype.hasOwnProperty.call(messageCache, id)) {
                updateComposerAccess(false, 'Unable to load this conversation right now. Please try selecting the student again.');
            }
        });
}

function updateComposerAccess(canSend, readOnlyMessage, canCall = false) {
    const composer = document.getElementById('inputArea');
    const notice = document.getElementById('readOnlyNotice');
    const noticeText = document.getElementById('readOnlyNoticeText');
    const videoCallButton = document.getElementById('mcStartVideoCall');

    if (composer) composer.style.setProperty('display', canSend ? 'block' : 'none', 'important');
    if (notice) notice.style.setProperty('display', canSend ? 'none' : 'flex', 'important');
    if (videoCallButton) videoCallButton.style.setProperty('display', canCall ? 'flex' : 'none', 'important');
    if (noticeText && !canSend && readOnlyMessage) noticeText.textContent = readOnlyMessage;
}

function renderMessages(messages, studentId, append = false) {
    const c = document.getElementById('messagesArea');
    if (!c) return;
    
    if (!messages || messages.length === 0) {
        c.innerHTML = '<p style="text-align:center;color:#7c3aed;padding:2rem">No messages yet. Start the conversation!</p>';
        return;
    }
    
    // Keep the reader's position unless they are already near the latest message.
    const shouldScroll = c.scrollHeight - c.scrollTop <= c.clientHeight + 100;
    const previousScrollTop = c.scrollTop;
    
    if (!append) c.innerHTML = '';
    
    // Use DocumentFragment for efficient DOM building
    const fragment = document.createDocumentFragment();
    
    for (let i = 0; i < messages.length; i++) {
        const m = messages[i];
        if (m.type === 'video_call') {
            fragment.appendChild(renderVideoCallEvent(m));
            continue;
        }

        const own = m.sender_id === window.authUserId;
        
        // Create message bubble
        const bubble = document.createElement('div');
        bubble.className = 'message-bubble' + (own ? ' own' : '');

        function renderVideoCallEvent(call) {
            const item = document.createElement('div');
            item.className = 'call-history-item';
            item.setAttribute('role', 'note');

            const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            icon.setAttribute('viewBox', '0 0 24 24');
            icon.setAttribute('fill', 'none');
            icon.setAttribute('stroke', 'currentColor');
            icon.setAttribute('aria-hidden', 'true');
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');
            path.setAttribute('stroke-width', '1.8');
            path.setAttribute('d', 'M15 10l4.6-2.3A1 1 0 0121 8.6v6.8a1 1 0 01-1.4.9L15 14M5 6h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z');
            icon.appendChild(path);

            const details = document.createElement('div');
            details.className = 'call-history-details';
            const title = document.createElement('strong');
            const wasAccepted = Boolean(call.accepted_at);
            if (call.status === 'declined') {
                title.textContent = call.is_caller ? 'Call declined' : 'Missed video call';
            } else if (wasAccepted) {
                title.textContent = call.status === 'ended' ? 'Video call' : 'Video call in progress';
            } else {
                title.textContent = call.is_caller ? 'Outgoing video call' : 'Missed video call';
            }

            const meta = document.createElement('span');
            const eventTime = call.ended_at || call.created_at;
            const date = eventTime ? new Date(eventTime) : null;
            const timeLabel = date && !Number.isNaN(date.getTime())
                ? date.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })
                : '';
            const duration = Number(call.duration_seconds) || 0;
            const durationLabel = duration > 0
                ? (duration >= 60
                    ? Math.floor(duration / 60) + 'm ' + (duration % 60) + 's'
                    : duration + 's')
                : '';
            meta.textContent = [timeLabel, durationLabel].filter(Boolean).join(' · ');

            details.appendChild(title);
            if (meta.textContent) details.appendChild(meta);
            item.append(icon, details);
            return item;
        }

        const content = document.createElement('div');
        content.className = 'bubble-content';
        
        const avatar = document.createElement('div');
        avatar.className = 'bubble-avatar ' + (own ? 'own' : 'other');
        avatar.textContent = own ? window.authUserInitial : 'S';
        avatar.style.flexShrink = '0';
        
        const text = document.createElement('div');
        text.className = 'bubble-text ' + (own ? 'own' : 'other');
        
        const p = document.createElement('p');
        p.style.margin = '0';
        p.style.wordWrap = 'break-word';
        p.style.whiteSpace = 'pre-wrap';
        p.textContent = m.message || '';
        text.appendChild(p);
        
        // Handle attachments
        if (m.attachment_path || m.attachment_url) {
            const isImage = m.attachment_type && m.attachment_type.startsWith('image/');
            const attachDiv = document.createElement('div');
            attachDiv.style.marginTop = '0.5rem';
            const attachmentTarget = m.attachment_url || ('/storage/' + m.attachment_path);
            
            if (isImage) {
                const img = document.createElement('img');
                img.src = attachmentTarget;
                img.style.maxWidth = 'min(200px, 100%)';
                img.style.borderRadius = '0.5rem';
                img.style.cursor = 'pointer';
                img.onclick = function() { openImageModal(attachmentTarget); };
                attachDiv.appendChild(img);
            } else {
                attachDiv.style.padding = '0.5rem';
                attachDiv.style.background = 'rgba(255,255,255,0.1)';
                attachDiv.style.borderRadius = '0.5rem';
                attachDiv.style.display = 'flex';
                attachDiv.style.alignItems = 'center';
                attachDiv.style.gap = '0.5rem';
                
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('style', 'width:1rem;height:1rem');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('viewBox', '0 0 24 24');
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('stroke-width', '2');
                path.setAttribute('d', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z');
                svg.appendChild(path);
                
                const a = document.createElement('a');
                a.href = attachmentTarget;
                a.download = m.attachment_name;
                a.style.color = 'inherit';
                a.style.textDecoration = 'underline';
                a.textContent = m.attachment_name;
                
                attachDiv.appendChild(svg);
                attachDiv.appendChild(a);
            }
            text.appendChild(attachDiv);
        }
        
        // Add timestamp
        const meta = document.createElement('div');
        meta.className = 'bubble-meta';
        const timeSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        timeSvg.setAttribute('fill', 'none');
        timeSvg.setAttribute('stroke', 'currentColor');
        timeSvg.setAttribute('viewBox', '0 0 24 24');
        const timePath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        timePath.setAttribute('stroke-linecap', 'round');
        timePath.setAttribute('stroke-linejoin', 'round');
        timePath.setAttribute('stroke-width', '2');
        timePath.setAttribute('d', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z');
        timeSvg.appendChild(timePath);
        
        const timeSpan = document.createElement('span');
        timeSpan.textContent = new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        meta.appendChild(timeSvg);
        meta.appendChild(timeSpan);
        text.appendChild(meta);
        
        content.appendChild(avatar);
        content.appendChild(text);
        bubble.appendChild(content);
        fragment.appendChild(bubble);
    }
    
    // Append all messages at once
    c.appendChild(fragment);
    
    // Scroll to bottom if needed
    if (shouldScroll) {
        requestAnimationFrame(() => {
            c.scrollTop = c.scrollHeight;
        });
    } else if (!append) {
        c.scrollTop = previousScrollTop;
    }
}

function handleFileSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        console.log('File selected:', file.name, file.type, file.size);
        document.getElementById('fileName').textContent = file.name;
        document.getElementById('filePreview').style.display = 'flex';
    }
}

function clearFile() {
    document.getElementById('fileInput').value = '';
    document.getElementById('imageInput').value = '';
    document.getElementById('filePreview').style.display = 'none';
}

function toggleEmojiPicker() {
    const picker = document.getElementById('emojiPicker');
    const isHidden = picker.style.display === 'none' || picker.style.display === '';
    picker.style.display = isHidden ? 'block' : 'none';
}

function insertEmoji(emoji) {
    const input = document.getElementById('messageInput');
    input.value += emoji;
    resizeMessageInput(input);
    input.focus();
    document.getElementById('emojiPicker').style.display = 'none';
}

function sendMessage(e) {
    e.preventDefault();
    if (messageSending) return;
    
    const msg = document.getElementById('messageInput').value.trim();
    const fileInput = document.getElementById('fileInput');
    const imageInput = document.getElementById('imageInput');
    
    if (!msg && !fileInput.files[0] && !imageInput.files[0]) return;
    if (!selectedStudentId) return;
    const conversationId = selectedStudentId;
    
    const sendBtn = document.querySelector('.send-btn');
    const originalBtnText = sendBtn.innerHTML;
    messageSending = true;
    sendBtn.disabled = true;
    sendBtn.innerHTML = '<svg style="width:1.25rem;height:1.25rem;animation:spin 1s linear infinite" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>';
    
    const fd = new FormData();
    fd.append('_token', document.querySelector('input[name="_token"]').value);
    fd.append('student_id', conversationId);
    
    if (msg) fd.append('message', msg);
    if (fileInput.files[0]) fd.append('attachment', fileInput.files[0]);
    else if (imageInput.files[0]) fd.append('attachment', imageInput.files[0]);
    
    fetch('/counselor/send-message/' + conversationId, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const messageInput = document.getElementById('messageInput');
            if (Number(selectedStudentId) === Number(conversationId)) {
                if (messageInput.value.trim() === msg) messageInput.value = '';
                resizeMessageInput(messageInput);
                clearFile();
            }
            
            // Reconcile with polling without adding the same message twice.
            if (!messageCache[conversationId]) {
                messageCache[conversationId] = [];
            }
            const alreadyPresent = data.message && messageCache[conversationId].some(item =>
                item.type !== 'video_call' && item.id === data.message.id
            );
            if (data.message && !alreadyPresent) {
                const previousLength = messageCache[conversationId].length;
                messageCache[conversationId].push(data.message);
                if (Number(selectedStudentId) === Number(conversationId)) {
                    renderMessages(previousLength ? [data.message] : messageCache[conversationId], conversationId, previousLength > 0);
                }
            }
            if (Number(selectedStudentId) === Number(conversationId)) loadMessages(conversationId, true);
        } else {
            window.magiToast('Unable to send the message. Please try again.', 'error');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        window.magiToast('Unable to send the message. Please try again.', 'error');
    })
    .finally(() => {
        messageSending = false;
        sendBtn.disabled = false;
        sendBtn.innerHTML = originalBtnText;
    });

}

function viewStudentProfile() {
    if (selectedStudentId) window.location.href = '/counselor/student/' + selectedStudentId;
}

function openImageModal(src) {
    document.getElementById('modalImage').src = src;
    document.getElementById('imageModal').classList.add('active');
}

function closeImageModal() {
    document.getElementById('imageModal').classList.remove('active');
}

// Close emoji picker when clicking outside
document.addEventListener('click', function (e) {
    const picker = document.getElementById('emojiPicker');
    const emojiBtn = e.target.closest('.toolbar-btn[onclick*="toggleEmojiPicker"]');
    if (picker && !picker.contains(e.target) && !emojiBtn) {
        picker.style.display = 'none';
    }
});

// Close image modal when clicking outside
document.getElementById('imageModal').addEventListener('click', function (e) {
    if (e.target === this) closeImageModal();
});

// Restore only the conversation selected by the server; keep the inbox empty otherwise.
window.addEventListener('load', function () {
    const chatContainer = document.querySelector('.chat-container');
    const selectedId = chatContainer && chatContainer.getAttribute('data-preselect-student');
    if (!selectedId) return;

    const selectedItem = document.querySelector('.student-item[data-student-id="' + selectedId + '"]');
    const name = selectedItem && selectedItem.querySelector('.student-name');
    if (selectedItem && name) selectStudent(Number(selectedId), name.textContent.trim());
});

// Keep checking for updates without interrupting typing or rebuilding unchanged messages.
setInterval(function () {
    if (selectedStudentId && !document.hidden) {
        loadMessages(selectedStudentId, true);
    }
}, 10000);

document.addEventListener('visibilitychange', function () {
    if (!document.hidden && selectedStudentId) loadMessages(selectedStudentId, true);
});

const studentList = document.getElementById('studentList');
studentList?.addEventListener('click', event => {
    const item = event.target.closest('.student-item');
    if (!item) return;
    const name = item.querySelector('.student-name')?.textContent.trim();
    selectStudent(item.dataset.studentId, name || 'Student');
});

const studentSearch = document.getElementById('studentSearch');
studentSearch?.addEventListener('input', () => {
    const query = studentSearch.value.trim().toLowerCase();
    studentList?.querySelectorAll('.student-item').forEach(item => {
        const searchText = (item.dataset.searchText || item.textContent).toLowerCase();
        item.hidden = Boolean(query) && !searchText.includes(query);
    });
});

const workspacePage = document.querySelector('.mc-messages-page');
const updateWorkspaceHeight = height => {
    if (!workspacePage) return;
    const availableHeight = Number.isFinite(height) && height > 0 ? height : window.innerHeight;
    workspacePage.style.setProperty('--mc-viewport-height', availableHeight + 'px');
};
updateWorkspaceHeight(Math.min(window.visualViewport?.height || window.innerHeight, window.innerHeight));
window.addEventListener('resize', () => updateWorkspaceHeight(window.innerHeight));
window.visualViewport?.addEventListener('resize', () => {
    updateWorkspaceHeight(Math.min(window.visualViewport.height, window.innerHeight));
});

// Add CSS animation for spinner
const style = document.createElement('style');
style.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
document.head.appendChild(style);
