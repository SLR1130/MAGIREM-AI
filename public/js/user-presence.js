(function () {
    const root = document.querySelector('[data-presence-endpoint]');
    if (!root) return;

    const endpoint = root.dataset.presenceEndpoint;
    let requestPending = false;

    function renderPresence(userId, online) {
        document.querySelectorAll('[data-presence-user-id="' + userId + '"]').forEach(function (indicator) {
            indicator.classList.toggle('online', online);
            indicator.classList.toggle('offline', !online);
            indicator.classList.remove('unknown');
            indicator.setAttribute('aria-label', online ? 'Online' : 'Offline');
            indicator.title = online ? 'Online' : 'Offline';

            document.querySelectorAll('[data-presence-label-user-id="' + userId + '"]').forEach(function (statusLabel) {
                statusLabel.textContent = online ? 'Online' : 'Offline';
            });
        });

        const rosterCard = document.querySelector('.cc-counselor-card[data-counselor-id="' + userId + '"]');
        if (rosterCard) rosterCard.dataset.status = online ? 'online' : 'offline';
        const infoStatus = document.getElementById('infoStatus');
        if (infoStatus && document.getElementById('chatStatus')?.dataset.presenceLabelUserId === String(userId)) {
            infoStatus.textContent = online ? 'Online' : 'Offline';
        }
    }

    function markUnknown(userIds) {
        userIds.forEach(function (userId) {
            document.querySelectorAll('[data-presence-user-id="' + userId + '"]').forEach(function (indicator) {
                indicator.classList.remove('online', 'offline');
                indicator.classList.add('unknown');
                indicator.setAttribute('aria-label', 'Status unavailable');
                indicator.title = 'Status unavailable';
            });
            document.querySelectorAll('[data-presence-label-user-id="' + userId + '"]').forEach(function (label) {
                label.textContent = 'Status unavailable';
            });
        });
    }

    function refreshPresence() {
        if (requestPending || document.visibilityState !== 'visible') return;

        const userIds = Array.from(new Set(Array.from(
            document.querySelectorAll('[data-presence-user-id]')
        ).map(function (indicator) {
            return Number(indicator.dataset.presenceUserId);
        }).filter(function (userId) {
            return Number.isSafeInteger(userId) && userId > 0;
        })));

        if (!userIds.length) return;

        const url = new URL(endpoint, window.location.origin);
        userIds.forEach(function (userId) {
            url.searchParams.append('user_ids[]', String(userId));
        });

        requestPending = true;
        fetch(url, {
            credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (response) {
            if (!response.ok) throw new Error('Presence lookup failed with HTTP ' + response.status);
            return response.json();
        }).then(function (data) {
            if (!data || !data.presence) throw new Error('Presence lookup returned an invalid response.');
            userIds.forEach(function (userId) {
                const status = data.presence[userId];
                if (!status || typeof status.online !== 'boolean') {
                    renderPresence(userId, false);
                    return;
                }
                renderPresence(userId, status.online);
            });
        }).catch(function (error) {
            markUnknown(userIds);
            console.error(error);
        }).finally(function () {
            requestPending = false;
        });
    }

    refreshPresence();
    window.setInterval(refreshPresence, 20000);
    document.addEventListener('visibilitychange', refreshPresence);
})();
