(function (global) {
    'use strict';

    const Swal = global.Swal;
    if (!Swal) {
        console.error('MAGIREM alerts could not initialize because SweetAlert2 did not load.');
        return;
    }

    const pendingForms = new WeakSet();
    const pendingTriggers = new WeakSet();
    const replayedForms = new WeakSet();
    const replayedTriggers = new WeakSet();
    let lastToastKey = '';
    let lastToastAt = 0;

    const alertClasses = {
        popup: 'magi-swal-popup',
        title: 'magi-swal-title',
        htmlContainer: 'magi-swal-html',
        actions: 'magi-swal-actions',
        confirmButton: 'magi-swal-btn-confirm',
        cancelButton: 'magi-swal-btn-cancel',
        input: 'magi-swal-input'
    };

    function normalizeOptions(options) {
        if (typeof options === 'string') return { text: options };
        return options && typeof options === 'object' ? options : {};
    }

    function alertTarget() {
        const dialogs = Array.from(document.querySelectorAll('[role="dialog"], dialog[open]'));
        const activeDialog = dialogs.reverse().find(dialog =>
            !dialog.closest('.swal2-container') &&
            dialog.getAttribute('aria-hidden') !== 'true' &&
            dialog.getClientRects().length > 0
        );
        return activeDialog || document.body;
    }

    function confirmOptions(source) {
        const options = normalizeOptions(source);
        const isDanger = Boolean(options.isDanger);
        return {
            target: alertTarget(),
            title: options.title || (isDanger ? 'Confirm this action' : 'Please confirm'),
            text: options.text || '',
            html: options.html,
            icon: options.icon || (isDanger ? 'error' : 'question'),
            showCancelButton: true,
            showCloseButton: options.showCloseButton !== false,
            closeButtonAriaLabel: options.closeButtonAriaLabel || 'Close dialog',
            allowEscapeKey: true,
            allowOutsideClick: true,
            returnFocus: true,
            confirmButtonText: options.confirmButtonText || (isDanger ? 'Continue' : 'Confirm'),
            cancelButtonText: options.cancelButtonText || 'Cancel',
            buttonsStyling: false,
            customClass: {
                ...alertClasses,
                ...options.customClass,
                confirmButton: options.customClass?.confirmButton || (isDanger ? 'magi-swal-btn-danger' : 'magi-swal-btn-confirm'),
                cancelButton: options.customClass?.cancelButton || 'magi-swal-btn-cancel'
            },
            reverseButtons: options.reverseButtons !== false,
            focusCancel: options.focusCancel !== false,
            didOpen(popup) {
                if (typeof options.didOpen === 'function') options.didOpen(popup);
                if (options.focusCancel !== false) popup.querySelector('.swal2-cancel')?.focus();
            }
        };
    }

    global.magiConfirm = function (source) {
        const options = confirmOptions(source);
        return Swal.fire(options).then(result => Boolean(result.isConfirmed));
    };

    const choiceIcons = {
        profile: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.25"></circle><path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path></svg>',
        shield: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 19 6v5c0 4.5-2.8 7.7-7 10-4.2-2.3-7-5.5-7-10V6l7-3Z"></path><path d="m9 12 2 2 4-4"></path></svg>'
    };

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[character]);
    }

    global.magiChoose = function (source) {
        const options = normalizeOptions(source);
        const choices = Array.isArray(options.choices) ? options.choices : [];
        if (!choices.length || choices.some(choice => !choice || choice.value == null || String(choice.value) === '')) {
            throw new TypeError('MAGIREM choice dialogs require at least one choice with a value.');
        }

        const values = choices.map(choice => String(choice.value));
        if (new Set(values).size !== values.length) {
            throw new TypeError('MAGIREM choice dialog values must be unique.');
        }

        const requestedInitial = options.initialValue == null ? '' : String(options.initialValue);
        const initialValue = values.includes(requestedInitial) ? requestedInitial : values[0];
        const confirmLabelFor = value => String(options.confirmButtonTextByValue?.[value] || options.confirmButtonText || 'Continue');
        const choiceMarkup = choices.map((choice, index) => {
            const value = String(choice.value);
            const selected = value === initialValue;
            const icon = Object.prototype.hasOwnProperty.call(choiceIcons, choice.icon) ? choiceIcons[choice.icon] : choiceIcons.profile;
            return `<label class="magi-swal-choice" data-magi-choice="${escapeHtml(value)}" data-selected="${selected}">
                <input class="magi-swal-choice-input" type="radio" name="magi-swal-choice" value="${escapeHtml(value)}" ${selected ? 'checked' : ''}>
                <span class="magi-swal-choice-icon">${icon}</span>
                <span class="magi-swal-choice-copy"><span class="magi-swal-choice-label">${escapeHtml(choice.label)}</span><span class="magi-swal-choice-detail">${escapeHtml(choice.description)}</span></span>
                <span class="magi-swal-choice-indicator"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg></span>
            </label>`;
        }).join('');
        const description = String(options.text || '');

        return Swal.fire({
            target: alertTarget(),
            title: options.title || 'Choose an option',
            html: `<div class="magi-swal-choice-content">${description ? `<p class="magi-swal-choice-description">${escapeHtml(description)}</p>` : ''}<fieldset class="magi-swal-choice-group"><legend class="magi-swal-sr-only">${escapeHtml(options.choiceGroupLabel || 'Choose an option')}</legend>${choiceMarkup}</fieldset></div>`,
            showCancelButton: true,
            showCloseButton: true,
            closeButtonAriaLabel: options.closeButtonAriaLabel || 'Close dialog',
            allowEscapeKey: true,
            allowOutsideClick: true,
            returnFocus: true,
            confirmButtonText: confirmLabelFor(initialValue),
            cancelButtonText: options.cancelButtonText || 'Cancel',
            buttonsStyling: false,
            customClass: alertClasses,
            reverseButtons: true,
            focusCancel: true,
            didOpen(popup) {
                const updateSelection = input => {
                    popup.querySelectorAll('.magi-swal-choice').forEach(card => {
                        card.dataset.selected = String(card.querySelector('input') === input);
                    });
                    const confirmButton = Swal.getConfirmButton();
                    if (confirmButton) confirmButton.textContent = confirmLabelFor(input.value);
                };
                popup.querySelectorAll('input[name="magi-swal-choice"]').forEach(input => {
                    input.addEventListener('change', () => {
                        updateSelection(input);
                        if (typeof options.onChange === 'function') options.onChange(input.value);
                    });
                });
                const cancelButton = popup.querySelector('.swal2-cancel');
                if (cancelButton) cancelButton.focus();
            },
            preConfirm() {
                const selected = Swal.getPopup()?.querySelector('input[name="magi-swal-choice"]:checked');
                if (!selected) {
                    Swal.showValidationMessage(options.validationMessage || 'Choose how you want to appear.');
                    return false;
                }
                return selected.value;
            }
        }).then(result => result.isConfirmed ? String(result.value) : null);
    };

    global.magiPrompt = function (source) {
        const options = normalizeOptions(source);
        const inputLabel = options.inputLabel || 'Reason';
        const maxLength = Number.isInteger(options.maxLength) && options.maxLength > 0 ? options.maxLength : 500;
        return Swal.fire({
            target: alertTarget(),
            title: options.title || 'Enter a reason',
            text: options.text || '',
            icon: options.icon || 'warning',
            input: options.input || 'textarea',
            inputLabel,
            inputPlaceholder: options.inputPlaceholder || '',
            inputAttributes: {
                'aria-label': inputLabel,
                maxlength: String(maxLength)
            },
            inputValidator(value) {
                return String(value || '').trim() ? undefined : (options.validationMessage || 'Enter a reason to continue.');
            },
            showCancelButton: true,
            showCloseButton: true,
            closeButtonAriaLabel: 'Close dialog',
            allowEscapeKey: true,
            allowOutsideClick: true,
            returnFocus: true,
            confirmButtonText: options.confirmButtonText || 'Continue',
            cancelButtonText: options.cancelButtonText || 'Cancel',
            buttonsStyling: false,
            customClass: {
                ...alertClasses,
                ...options.customClass,
                confirmButton: options.customClass?.confirmButton || (options.isDanger ? 'magi-swal-btn-danger' : 'magi-swal-btn-confirm'),
                cancelButton: options.customClass?.cancelButton || 'magi-swal-btn-cancel'
            },
            reverseButtons: true,
            focusCancel: true
        }).then(result => result.isConfirmed ? String(result.value || '').trim() : null);
    };

    global.magiAlert = function (source, type, title) {
        let options;
        if (source && typeof source === 'object') {
            options = normalizeOptions(source);
        } else {
            options = { text: source, type, title };
        }

        const icon = options.type || options.icon || 'info';
        const defaultTitles = {
            success: 'Saved',
            error: 'Unable to complete that action',
            warning: 'Review this information',
            info: 'Information',
            question: 'Confirmation'
        };

        return Swal.fire({
            target: alertTarget(),
            title: options.title || defaultTitles[icon] || 'Information',
            text: String(options.text || options.message || ''),
            icon,
            showCloseButton: true,
            closeButtonAriaLabel: 'Close dialog',
            allowEscapeKey: true,
            allowOutsideClick: true,
            returnFocus: true,
            confirmButtonText: options.confirmButtonText || 'Close',
            buttonsStyling: false,
            customClass: {
                ...alertClasses,
                ...options.customClass
            }
        });
    };

    global.magiToast = function (message, icon, settings) {
        const options = message && typeof message === 'object' ? message : { title: message, icon, ...(settings || {}) };
        const title = String(options.title || options.text || options.message || '');
        const type = options.icon || options.type || 'success';
        const persistent = options.persistent === true || type === 'error' || type === 'warning';
        const signature = `${type}:${title}`;
        const now = Date.now();

        if (signature === lastToastKey && now - lastToastAt < 1500) return;
        lastToastKey = signature;
        lastToastAt = now;

        return Swal.mixin({
            toast: true,
            position: global.matchMedia('(max-width: 850px)').matches ? 'bottom-end' : 'top-end',
            backdrop: false,
            showConfirmButton: false,
            showCloseButton: true,
            closeButtonAriaLabel: 'Dismiss notification',
            timer: persistent ? undefined : (Number(options.duration) || 4500),
            timerProgressBar: !persistent,
            customClass: {
                popup: 'magi-toast-popup'
            },
            didOpen(toast) {
                toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
                toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
                toast.setAttribute('aria-atomic', 'true');
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        }).fire({
            icon: type,
            title
        });
    };

    global.alert = function (message) {
        global.magiAlert({ text: String(message ?? ''), type: 'info' });
    };

    function confirmationFor(element) {
        const dataset = element.dataset;
        const isDanger = dataset.confirmDanger === 'true';
        return {
            title: dataset.confirmTitle || (isDanger ? 'Confirm this action' : 'Please confirm'),
            text: dataset.confirm || '',
            confirmButtonText: dataset.confirmBtn || (isDanger ? 'Continue' : 'Confirm'),
            cancelButtonText: dataset.confirmCancelBtn || 'Cancel',
            isDanger
        };
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (replayedForms.has(form)) {
            replayedForms.delete(form);
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        if (pendingForms.has(form)) return;
        pendingForms.add(form);

        const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        global.magiConfirm(confirmationFor(form)).then(confirmed => {
            if (!confirmed) return;
            replayedForms.add(form);
            if (submitter && submitter.form === form) form.requestSubmit(submitter);
            else form.requestSubmit();
            replayedForms.delete(form);
        }).finally(() => pendingForms.delete(form));
    }, true);

    document.addEventListener('click', event => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        const submitter = target.closest('button[data-confirm][type="submit"], input[data-confirm][type="submit"]');
        if (submitter) {
            const form = submitter.form;
            if (!form || form.dataset.confirm) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            if (pendingTriggers.has(submitter)) return;
            pendingTriggers.add(submitter);
            global.magiConfirm(confirmationFor(submitter)).then(confirmed => {
                if (confirmed) form.requestSubmit(submitter);
            }).finally(() => pendingTriggers.delete(submitter));
            return;
        }

        const trigger = target.closest('a[data-confirm], button[data-confirm]:not([type="submit"])');
        if (!trigger) return;
        if (replayedTriggers.has(trigger)) {
            replayedTriggers.delete(trigger);
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        if (pendingTriggers.has(trigger)) return;
        pendingTriggers.add(trigger);
        global.magiConfirm(confirmationFor(trigger)).then(confirmed => {
            if (!confirmed) return;
            if (trigger instanceof HTMLAnchorElement) {
                global.location.assign(trigger.href);
                return;
            }
            replayedTriggers.add(trigger);
            trigger.click();
        }).finally(() => pendingTriggers.delete(trigger));
    }, true);
})(window);
