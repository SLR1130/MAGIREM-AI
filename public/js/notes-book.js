(() => {
    const book = document.querySelector('[data-notes-book]');
    const pages = book ? [...book.querySelectorAll('[data-notes-page]')] : [];
    const previous = document.querySelector('[data-notes-prev]');
    const next = document.querySelector('[data-notes-next]');
    const status = document.querySelector('[data-notes-status]');
    if (!book || pages.length === 0) return;

    const mobile = window.matchMedia('(max-width: 640px)');
    const editorForm = document.querySelector('[data-notes-editor]');
    const titleInput = editorForm?.querySelector('[name="title"]');
    const editor = document.getElementById('note-content');
    const warning = document.querySelector('[data-notes-draft-warning]');
    const hasRestoredDraft = editorForm?.dataset.notesUnsaved === '1';
    let submitting = false;
    let pendingAction = null;
    const isDirty = () => Boolean(hasRestoredDraft || (editor && editor.value !== editor.defaultValue) || (titleInput && titleInput.value !== titleInput.defaultValue));
    const askBeforeDiscarding = (action) => {
        pendingAction = action;
        if (warning) {
            warning.hidden = false;
            warning.scrollIntoView({ block: 'nearest' });
            warning.querySelector('[data-notes-stay]')?.focus();
        }
    };
    document.querySelector('[data-notes-stay]')?.addEventListener('click', () => {
        pendingAction = null;
        if (warning) warning.hidden = true;
        editor?.focus();
    });
    document.querySelector('[data-notes-discard]')?.addEventListener('click', () => {
        const action = pendingAction;
        pendingAction = null;
        submitting = true;
        action?.();
    });
    let active = Number.parseInt(book.dataset.notesStart || '0', 10) || 0;
    const previousUrl = book.dataset.prevUrl || '';
    const nextUrl = book.dataset.nextUrl || '';
    const totalNotes = Number.parseInt(book.dataset.notesTotal || '', 10);

    const openBatch = (url, where) => {
        if (!url) return;
        const destination = new URL(url, window.location.href);
        if (destination.origin !== window.location.origin) return;
        destination.searchParams.set('book_start', where);
        if (isDirty()) return askBeforeDiscarding(() => window.location.assign(destination.href));
        window.location.assign(destination.href);
    };

    const showPage = (requested) => {
        const visibleCount = mobile.matches ? 1 : Math.min(2, pages.length);
        active = Math.max(0, Math.min(pages.length - visibleCount, requested));
        book.style.transform = `translateX(-${active * (100 / pages.length)}%)`;
        pages.forEach((page, index) => {
            const hidden = index < active || index >= active + visibleCount;
            page.setAttribute('aria-hidden', String(hidden));
            page.inert = hidden;
        });
        if (previous) previous.disabled = active === 0 && !previousUrl;
        if (next) next.disabled = active >= pages.length - visibleCount && !nextUrl;
        if (status) {
            const visible = pages.slice(active, active + visibleCount).map((page) => page.dataset.notesNumber);
            if (Number.isFinite(totalNotes) && visible.every(Boolean)) {
                const numbers = visible.filter((number) => number !== 'cover');
                const prefix = visible.includes('cover') ? 'Cover' : '';
                const pageText = numbers.length ? `Page${numbers.length > 1 ? 's' : ''} ${numbers.join('–')} of ${totalNotes + 1}` : '';
                status.textContent = [prefix, pageText].filter(Boolean).join(' · ');
            } else {
                status.textContent = visibleCount === 1
                    ? `Page ${active + 1} of ${pages.length}`
                    : `Pages ${active + 1}–${active + visibleCount} of ${pages.length}`;
            }
        }
    };

    const turn = (direction) => {
        const visibleCount = mobile.matches ? 1 : Math.min(2, pages.length);
        if (direction < 0 && active === 0) return openBatch(previousUrl, 'last');
        if (direction > 0 && active >= pages.length - visibleCount) return openBatch(nextUrl, 'first');
        showPage(active + direction);
    };
    previous?.addEventListener('click', () => turn(-1));
    next?.addEventListener('click', () => turn(1));
    mobile.addEventListener('change', () => showPage(active));
    const batchLinks = document.querySelector('[data-notes-batch-links]');
    if (batchLinks) batchLinks.style.display = 'none';

    document.addEventListener('click', (event) => {
        if (submitting || !isDirty() || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
        event.preventDefault();
        askBeforeDiscarding(() => window.location.assign(link.href));
    }, true);
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form === editorForm) { submitting = true; return; }
        if (submitting || !isDirty()) return;
        event.preventDefault();
        const submitter = event.submitter;
        askBeforeDiscarding(() => form.requestSubmit(submitter || undefined));
    }, true);
    window.addEventListener('beforeunload', (event) => {
        if (!submitting && isDirty()) { event.preventDefault(); event.returnValue = ''; }
    });

    let start = null;
    book.addEventListener('touchstart', (event) => {
        const touch = event.changedTouches[0];
        if (!touch) return;
        start = { x: touch.clientX, y: touch.clientY, target: event.target };
    }, { passive: true });
    book.addEventListener('touchend', (event) => {
        const touch = event.changedTouches[0];
        if (!start || !touch) return;
        const dx = touch.clientX - start.x;
        const dy = touch.clientY - start.y;
        const isControl = start.target instanceof Element && start.target.closest('input,textarea,button,select,a,summary');
        if (mobile.matches && !isControl && Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.25) {
            turn(dx < 0 ? 1 : -1);
        }
        start = null;
    }, { passive: true });
    book.addEventListener('touchcancel', () => { start = null; }, { passive: true });

    const count = document.querySelector('[data-notes-count]');
    const updateCount = () => { if (count && editor) count.textContent = `${editor.value.length} / 10000`; };
    editor?.addEventListener('input', updateCount);
    updateCount();
    showPage(active);
})();
