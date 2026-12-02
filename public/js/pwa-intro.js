(() => {
    'use strict';

    const root = document.querySelector('[data-magirem-intro]');
    if (!root || !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const sessionKey = 'magirem:intro:played:v3';
    try {
        if (sessionStorage.getItem(sessionKey)) return;
        sessionStorage.setItem(sessionKey, '1');
    } catch (_) {
        // Avoid replaying the intro on every page if session storage is blocked.
        return;
    }

    const video = root.querySelector('[data-magirem-intro-video]');
    const videoUrl = root.dataset.videoUrl;
    if (!video || !videoUrl) return;

    let finished = false;
    let loadTimeout = 0;
    let watchdog = 0;
    const previousFocus = document.activeElement;
    const inerted = [];
    const finish = () => {
        if (finished) return;
        finished = true;
        clearTimeout(loadTimeout);
        clearTimeout(watchdog);
        video.pause();
        root.hidden = true;
        document.documentElement.classList.remove('magirem-intro-open');
        document.removeEventListener('keydown', onKeyDown);
        inerted.forEach(element => { element.inert = false; });
        if (previousFocus && previousFocus.isConnected && typeof previousFocus.focus === 'function') previousFocus.focus({ preventScroll: true });
    };
    const onKeyDown = event => {
        if (event.key === 'Escape') { event.preventDefault(); finish(); }
        else if (event.key === 'Tab') { event.preventDefault(); root.focus({ preventScroll: true }); }
    };
    const disableBackground = () => {
        if (finished) return;
        Array.from(document.body.children).forEach(element => {
            if (element !== root && !element.inert) { element.inert = true; inerted.push(element); }
        });
    };

    root.hidden = false;
    document.documentElement.classList.add('magirem-intro-open');
    document.addEventListener('keydown', onKeyDown);
    root.focus({ preventScroll: true });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', disableBackground, { once: true });
    else disableBackground();

    video.onended = finish;
    video.onerror = finish;
    video.onplaying = () => { clearTimeout(loadTimeout); };
    loadTimeout = setTimeout(finish, 6000);
    watchdog = setTimeout(finish, 16000);
    video.src = videoUrl;
    try {
        const playback = video.play();
        if (playback && typeof playback.catch === 'function') playback.catch(finish);
    } catch (_) {
        finish();
    }
})();
