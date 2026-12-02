(function () {
    'use strict';

    const cfg = window.MinSuansVideoCallConfig;
    if (!cfg || !window.RTCPeerConnection) return;

    const state = {
        call: null,
        pc: null,
        localStream: null,
        remoteStream: null,
        signalCursor: 0,
        signalTimer: null,
        statusTimer: null,
        incomingTimer: null,
        pendingIncoming: null,
        pendingIceCandidates: [],
        handledIce: new Set(),
        pollingSignals: false,
        ending: false,
        connectionTimer: null,
        starting: false,
        startSequence: 0
    };

    const modal = document.getElementById('mcVideoModal');
    const incoming = document.getElementById('mcIncomingCall');
    const localVideo = document.getElementById('mcLocalVideo');
    const remoteVideo = document.getElementById('mcRemoteVideo');
    const statusText = document.getElementById('mcVideoStatus');
    const waiting = document.getElementById('mcVideoWaiting');
    const waitingTitle = document.getElementById('mcVideoWaitingTitle');
    const waitingCopy = document.getElementById('mcVideoWaitingCopy');
    const micButton = document.getElementById('mcToggleMic');
    const cameraButton = document.getElementById('mcToggleCamera');
    const endButton = document.getElementById('mcEndCall');
    const acceptButton = document.getElementById('mcAcceptCall');
    const declineButton = document.getElementById('mcDeclineCall');

    function headers(json = true) {
        const h = {
            'X-CSRF-TOKEN': cfg.csrf,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        };
        if (json) h['Content-Type'] = 'application/json';
        return h;
    }

    async function api(path, options = {}) {
        const response = await fetch(cfg.baseUrl + path, {
            credentials: 'same-origin',
            ...options,
            headers: {
                ...headers(options.body !== undefined),
                ...(options.headers || {})
            }
        });

        let data = {};
        try { data = await response.json(); } catch (_) {}

        if (!response.ok) {
            throw new Error(data.message || data.error || ('Video call request failed (' + response.status + ')'));
        }

        return data;
    }

    function openModal() {
        modal?.classList.add('open');
        modal?.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        modal?.classList.remove('open');
        modal?.setAttribute('aria-hidden', 'true');
    }

    function setStatus(text) {
        if (statusText) statusText.textContent = text;
    }

    function showWaiting(title, copy) {
        if (waitingTitle) waitingTitle.textContent = title;
        if (waitingCopy) waitingCopy.textContent = copy;
        if (waiting) waiting.style.display = 'flex';
    }

    function hideWaiting() {
        if (waiting) waiting.style.display = 'none';
    }

    function clearConnectionTimer() {
        if (state.connectionTimer) clearTimeout(state.connectionTimer);
        state.connectionTimer = null;
    }

    function watchConnection() {
        clearConnectionTimer();
        state.connectionTimer = setTimeout(function () {
            if (!state.call || state.pc?.connectionState === 'connected') return;
            setStatus('Connection taking too long');
            showWaiting('Unable to connect yet', 'Check both devices’ internet connections. If this keeps happening on mobile data, the call needs a relay server.');
        }, 20000);
    }

    async function ensureMedia() {
        if (state.localStream) return state.localStream;

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error('Camera and microphone are not available in this browser.');
        }

        try {
            state.localStream = await navigator.mediaDevices.getUserMedia({
                video: { width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: { echoCancellation: true, noiseSuppression: true }
            });
        } catch (error) {
            // The browser can reject access before a call request reaches the server.
            // Explain that separately from appointment or network errors.
            if (['NotAllowedError', 'PermissionDeniedError', 'SecurityError'].includes(error?.name)
                || /permission denied/i.test(error?.message || '')) {
                throw new Error('Camera or microphone access was blocked. Allow both for this site in your browser and device settings, then try again.');
            }
            if (['NotFoundError', 'DevicesNotFoundError'].includes(error?.name)) {
                throw new Error('A camera or microphone was not found. Connect both devices and try again.');
            }
            if (['NotReadableError', 'TrackStartError'].includes(error?.name)) {
                throw new Error('Your camera or microphone is unavailable. Close other apps using it and try again.');
            }
            throw new Error('Could not start your camera and microphone. Check your device settings and try again.');
        }

        if (localVideo) localVideo.srcObject = state.localStream;
        return state.localStream;
    }

    async function createPeer() {
        if (state.pc) return state.pc;

        let iceServers = cfg.iceServers?.length
            ? cfg.iceServers
            : [{ urls: 'stun:stun.l.google.com:19302' }];
        try {
            const ice = await api('/ice', { method: 'GET' });
            if (Array.isArray(ice.ice_servers) && ice.ice_servers.length) iceServers = ice.ice_servers;
        } catch (error) {
            console.warn('[VIDEO_CALL] ICE configuration unavailable', error);
        }

        const pc = new RTCPeerConnection({
            iceServers
        });

        state.remoteStream = new MediaStream();
        if (remoteVideo) remoteVideo.srcObject = state.remoteStream;

        const local = await ensureMedia();
        local.getTracks().forEach(track => pc.addTrack(track, local));

        pc.ontrack = function (event) {
            const tracks = event.streams[0]?.getTracks() || (event.track ? [event.track] : []);
            tracks.forEach(track => {
                if (!state.remoteStream.getTracks().some(existing => existing.id === track.id)) {
                    state.remoteStream.addTrack(track);
                }
            });
            hideWaiting();
            setStatus('Connected');
            clearConnectionTimer();
            remoteVideo?.play().catch(function () {
                setStatus('Tap the video to hear the call');
            });
        };

        pc.onicecandidate = async function (event) {
            if (!event.candidate || !state.call) return;
            try {
                await sendSignal('ice', event.candidate.toJSON ? event.candidate.toJSON() : event.candidate);
            } catch (error) {
                console.warn('[VIDEO_CALL] ICE send failed', error);
            }
        };

        pc.onicecandidateerror = function (event) {
            console.warn('[VIDEO_CALL] ICE server error', {
                url: event.url,
                errorCode: event.errorCode,
                errorText: event.errorText
            });
        };

        pc.onconnectionstatechange = function () {
            if (!state.pc) return;

            if (pc.connectionState === 'connected') {
                clearConnectionTimer();
                hideWaiting();
                setStatus('Connected');
            } else if (pc.connectionState === 'failed') {
                setStatus('Connection failed');
                showWaiting('Connection failed', 'Try ending the call and starting again.');
            } else if (pc.connectionState === 'disconnected') {
                setStatus('Connection interrupted');
            }
        };

        pc.oniceconnectionstatechange = function () {
            if (!state.pc) return;

            if (pc.iceConnectionState === 'checking') {
                setStatus('Connecting…');
            } else if (pc.iceConnectionState === 'connected' || pc.iceConnectionState === 'completed') {
                clearConnectionTimer();
                hideWaiting();
                setStatus('Connected');
            } else if (pc.iceConnectionState === 'failed') {
                setStatus('Network connection failed');
                showWaiting('Unable to connect', 'The video connection could not be established. Check both devices’ internet connections and try again.');
            } else if (pc.iceConnectionState === 'disconnected') {
                setStatus('Connection interrupted');
            }
        };

        state.pc = pc;
        return pc;
    }

    async function sendSignal(type, payload) {
        if (!state.call) return;
        await api('/' + state.call.id + '/signals', {
            method: 'POST',
            body: JSON.stringify({ type, payload })
        });
    }

    function serializeSessionDescription(description, expectedType) {
        const value = typeof description?.toJSON === 'function'
            ? description.toJSON()
            : description;

        if (!value || value.type !== expectedType || typeof value.sdp !== 'string' || !value.sdp.trim()) {
            throw new Error('The browser did not create a valid ' + expectedType + ' description.');
        }

        const bytes = new TextEncoder().encode(value.sdp);
        let binary = '';
        for (let offset = 0; offset < bytes.length; offset += 0x8000) {
            binary += String.fromCharCode(...bytes.subarray(offset, offset + 0x8000));
        }

        return { type: value.type, sdp_base64: btoa(binary) };
    }

    function remoteSessionDescription(payload, expectedType) {
        if (!payload || payload.type !== expectedType || typeof payload.sdp !== 'string' || !payload.sdp.trim()) {
            throw new Error('The received ' + expectedType + ' description is incomplete.');
        }

        return { type: payload.type, sdp: payload.sdp };
    }

    async function pollSignals() {
        if (!state.call || !state.pc || state.pollingSignals) return;

        const callId = state.call.id;
        const peer = state.pc;
        state.pollingSignals = true;

        try {
            const data = await api('/' + callId + '/signals?after=' + state.signalCursor, {
                method: 'GET'
            });

            for (const signal of (data.signals || [])) {
                if (state.call?.id !== callId || state.pc !== peer) return;
                state.signalCursor = Math.max(state.signalCursor, Number(signal.id) || 0);

                if (signal.type === 'offer' && !peer.remoteDescription) {
                    await peer.setRemoteDescription(remoteSessionDescription(signal.payload, 'offer'));
                    await applyPendingIceCandidates(peer);
                    const answer = await peer.createAnswer();
                    await peer.setLocalDescription(answer);
                    await sendSignal('answer', serializeSessionDescription(peer.localDescription, 'answer'));
                    setStatus('Connecting…');
                } else if (signal.type === 'answer' && !peer.remoteDescription) {
                    await peer.setRemoteDescription(remoteSessionDescription(signal.payload, 'answer'));
                    await applyPendingIceCandidates(peer);
                    setStatus('Connecting…');
                } else if (signal.type === 'ice') {
                    await receiveIceCandidate(peer, signal.payload);
                }
            }
        } catch (error) {
            console.warn('[VIDEO_CALL] Signal poll failed', error);
            if (state.call?.id === callId) {
                setStatus('Call setup failed');
                showWaiting('Unable to connect call', error.message || 'Check your connection and try again.');
            }
        } finally {
            state.pollingSignals = false;
        }
    }

    async function receiveIceCandidate(peer, payload) {
        const iceKey = JSON.stringify(payload);
        if (state.handledIce.has(iceKey)) return;

        state.handledIce.add(iceKey);
        if (!peer.remoteDescription) {
            state.pendingIceCandidates.push(payload);
            return;
        }

        await peer.addIceCandidate(new RTCIceCandidate(payload));
    }

    async function applyPendingIceCandidates(peer) {
        if (!peer.remoteDescription || !state.pendingIceCandidates.length) return;

        const candidates = state.pendingIceCandidates.splice(0);
        for (const candidate of candidates) {
            try {
                await peer.addIceCandidate(new RTCIceCandidate(candidate));
            } catch (error) {
                console.warn('[VIDEO_CALL] Queued ICE candidate rejected', error);
            }
        }
    }

    async function pollStatus() {
        if (!state.call) return;

        try {
            const data = await api('/' + state.call.id, { method: 'GET' });
            const status = data.call?.status;

            if (status === 'accepted') {
                if (!state.connectionTimer && state.pc?.connectionState !== 'connected') watchConnection();
                const connectionFailed = state.pc?.connectionState === 'failed'
                    || state.pc?.iceConnectionState === 'failed';

                if (connectionFailed) {
                    setStatus('Network connection failed');
                    showWaiting('Unable to connect', 'The video connection could not be established. Check both devices’ internet connections and try again.');
                } else if (state.pc?.connectionState !== 'connected') {
                    setStatus('Connecting…');
                }
            }

            if (['declined', 'ended', 'cancelled'].includes(status)) {
                setStatus(status === 'declined' ? 'Call declined' : 'Call ended');
                await cleanup(false);
            }
        } catch (error) {
            console.warn('[VIDEO_CALL] Status poll failed', error);
        }
    }

    function startPolling() {
        stopPolling();
        state.signalTimer = setInterval(pollSignals, 850);
        state.statusTimer = setInterval(pollStatus, 1400);
        pollSignals();
        pollStatus();
    }

    function stopPolling() {
        if (state.signalTimer) clearInterval(state.signalTimer);
        if (state.statusTimer) clearInterval(state.statusTimer);
        state.signalTimer = null;
        state.statusTimer = null;
    }

    async function startCall(peerId) {
        peerId = Number(peerId);
        if (!peerId) {
            window.magiAlert('Select a student before starting the call.', 'warning');
            return;
        }

        // Do not start another request while a permission prompt or an
        // existing call is already in progress.
        if (state.starting || state.call) return;
        state.starting = true;
        const startSequence = ++state.startSequence;

        try {
            resetSessionState();
            openModal();
            showWaiting('Calling student…', 'Waiting for the student to accept the private video session.');
            setStatus('Starting camera and microphone…');

            await ensureMedia();

            // End may have been pressed while the browser permission prompt
            // was open. Release the newly granted stream and do not ring.
            if (state.startSequence !== startSequence) {
                if (state.localStream) state.localStream.getTracks().forEach(track => track.stop());
                state.localStream = null;
                if (localVideo) localVideo.srcObject = null;
                return;
            }

            const created = await api('', {
                method: 'POST',
                body: JSON.stringify({ callee_id: peerId })
            });

            // If End was pressed while the request was in flight, immediately
            // end the newly created server-side call rather than leaving it ringing.
            if (state.startSequence !== startSequence) {
                if (created.call?.id) {
                    await api('/' + created.call.id + '/end', { method: 'POST', body: JSON.stringify({}) }).catch(function () {});
                }
                return;
            }

            state.call = created.call;

            const pc = await createPeer();
            const offer = await pc.createOffer();
            await pc.setLocalDescription(offer);
            await sendSignal('offer', serializeSessionDescription(pc.localDescription, 'offer'));

            setStatus('Ringing…');
            startPolling();
        } catch (error) {
            if (state.startSequence !== startSequence) return;
            console.error('[VIDEO_CALL] Start failed', error);
            if (state.call) {
                await api('/' + state.call.id + '/end', { method: 'POST', body: JSON.stringify({}) }).catch(function () {});
                state.call = null;
            }
            if (state.localStream) state.localStream.getTracks().forEach(track => track.stop());
            state.localStream = null;
            if (localVideo) localVideo.srcObject = null;
            setStatus(error.message || 'Unable to start call');
            showWaiting('Unable to start video call', error.message || 'Please try again.');
        } finally {
            state.starting = false;
        }
    }

    async function checkIncoming() {
        if (state.call || state.pendingIncoming || cfg.role !== 'student' || document.visibilityState === 'hidden') return;

        try {
            const data = await api('/incoming', { method: 'GET' });
            if (data.call) {
                state.pendingIncoming = data.call;
                incoming?.classList.add('open');
            }
        } catch (error) {
            console.warn('[VIDEO_CALL] Incoming check failed', error);
        }
    }

    async function acceptIncoming() {
        if (!state.pendingIncoming || state.starting) return;
        state.starting = true;
        const startSequence = ++state.startSequence;

        try {
            incoming?.classList.remove('open');
            resetSessionState(false);
            state.call = state.pendingIncoming;
            state.pendingIncoming = null;

            openModal();
            showWaiting('Connecting…', 'Preparing your camera and microphone.');
            setStatus('Starting camera and microphone…');

            await ensureMedia();
            if (state.startSequence !== startSequence) {
                if (state.localStream) state.localStream.getTracks().forEach(track => track.stop());
                state.localStream = null;
                if (localVideo) localVideo.srcObject = null;
                return;
            }
            await api('/' + state.call.id + '/accept', {
                method: 'POST',
                body: JSON.stringify({})
            });

            if (state.startSequence !== startSequence) return;

            await createPeer();
            setStatus('Connecting…');
            startPolling();
        } catch (error) {
            if (state.startSequence !== startSequence) return;
            console.error('[VIDEO_CALL] Accept failed', error);
            if (state.call) {
                await api('/' + state.call.id + '/decline', { method: 'POST', body: JSON.stringify({}) }).catch(function () {});
                state.call = null;
            }
            if (state.localStream) state.localStream.getTracks().forEach(track => track.stop());
            state.localStream = null;
            if (localVideo) localVideo.srcObject = null;
            setStatus(error.message || 'Unable to accept call');
            showWaiting('Unable to join call', error.message || 'Please try again.');
        } finally {
            state.starting = false;
        }
    }

    async function declineIncoming() {
        if (!state.pendingIncoming) return;

        try {
            await api('/' + state.pendingIncoming.id + '/decline', {
                method: 'POST',
                body: JSON.stringify({})
            });
        } catch (error) {
            console.warn('[VIDEO_CALL] Decline failed', error);
        }

        state.pendingIncoming = null;
        incoming?.classList.remove('open');
    }

    async function endCall() {
        if (state.ending) return;
        ++state.startSequence;
        state.ending = true;

        try {
            if (state.call) {
                await api('/' + state.call.id + '/end', {
                    method: 'POST',
                    body: JSON.stringify({})
                });
            }
        } catch (error) {
            console.warn('[VIDEO_CALL] End request failed', error);
        }

        await cleanup(true);
        state.ending = false;
    }

    async function cleanup(closeNow = true) {
        stopPolling();
        clearConnectionTimer();

        if (state.pc) {
            try { state.pc.close(); } catch (_) {}
        }

        if (state.localStream) {
            state.localStream.getTracks().forEach(track => track.stop());
        }

        if (localVideo) localVideo.srcObject = null;
        if (remoteVideo) remoteVideo.srcObject = null;

        state.pc = null;
        state.call = null;
        state.localStream = null;
        state.remoteStream = null;
        state.signalCursor = 0;
        state.pendingIceCandidates = [];
        state.handledIce.clear();
        state.pollingSignals = false;

        if (closeNow) closeModal();
        else setTimeout(closeModal, 900);
        
        // Notify chat timeline to refresh
        window.dispatchEvent(new CustomEvent('minsuans:video-call-updated'));
    }

    function resetSessionState(clearPending = true) {
        stopPolling();
        clearConnectionTimer();
        if (state.pc) {
            try { state.pc.close(); } catch (_) {}
        }
        if (state.localStream) state.localStream.getTracks().forEach(track => track.stop());

        state.pc = null;
        state.call = null;
        state.localStream = null;
        state.remoteStream = null;
        state.signalCursor = 0;
        state.pendingIceCandidates = [];
        state.handledIce.clear();
        state.pollingSignals = false;
        if (clearPending) state.pendingIncoming = null;
    }

    function toggleMic() {
        const track = state.localStream?.getAudioTracks?.()[0];
        if (!track) return;
        track.enabled = !track.enabled;
        micButton?.classList.toggle('off', !track.enabled);
        if (micButton) micButton.title = track.enabled ? 'Mute microphone' : 'Unmute microphone';
    }

    function toggleCamera() {
        const track = state.localStream?.getVideoTracks?.()[0];
        if (!track) return;
        track.enabled = !track.enabled;
        cameraButton?.classList.toggle('off', !track.enabled);
        if (cameraButton) cameraButton.title = track.enabled ? 'Turn camera off' : 'Turn camera on';
    }

    window.MinSuansVideoCall = {
        startCall,
        endCall
    };

    micButton?.addEventListener('click', toggleMic);
    cameraButton?.addEventListener('click', toggleCamera);
    endButton?.addEventListener('click', endCall);
    acceptButton?.addEventListener('click', acceptIncoming);
    declineButton?.addEventListener('click', declineIncoming);
    remoteVideo?.addEventListener('click', function () { remoteVideo.play().catch(function () {}); });

    window.addEventListener('beforeunload', function () {
        if (state.localStream) state.localStream.getTracks().forEach(track => track.stop());
    });

    if (cfg.role === 'student') {
        state.incomingTimer = setInterval(checkIncoming, 4000);
        document.addEventListener('visibilitychange', checkIncoming);
        window.addEventListener('pageshow', checkIncoming);
        checkIncoming();
    }
})();
