const dismissalTimers = new WeakMap();
const transitionDuration = 200;

function closeNotice(notice) {
    if (!notice.isConnected || notice.classList.contains('system-notice--closing')) return;

    notice.classList.add('system-notice--closing');
    window.setTimeout(() => {
        if (notice.hasAttribute('data-admin-feedback')
            || notice.hasAttribute('data-form-feedback')) {
            notice.hidden = true;
            notice.classList.remove('system-notice--closing');
        } else {
            notice.remove();
        }
        dismissalTimers.delete(notice);
    }, transitionDuration);
}

function prepareNotice(notice) {
    if (!(notice instanceof HTMLElement)) return;
    if (notice.hidden) return;

    if (notice.hasAttribute('data-admin-feedback')) {
        if (notice.textContent.trim() === '') return;
        notice.classList.add('system-notice', 'system-notice--error');
        notice.setAttribute('role', 'alert');
        notice.dataset.autoDismiss = '5';
    } else if (notice.classList.contains('alert-danger')) {
        notice.classList.add('system-notice', 'system-notice--error');
        notice.dataset.autoDismiss ||= '5';
    }

    const seconds = Number(notice.dataset.autoDismiss);
    if (!Number.isFinite(seconds) || seconds <= 0) return;

    if (!notice.querySelector('[data-dismiss-notice]')) {
        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'system-notice__close';
        closeButton.dataset.dismissNotice = '';
        closeButton.setAttribute('aria-label', 'Cerrar mensaje');
        closeButton.textContent = '×';
        notice.append(closeButton);
    }

    if (dismissalTimers.has(notice)) return;
    const timer = window.setTimeout(() => closeNotice(notice), seconds * 1000);
    dismissalTimers.set(notice, timer);
}

function processNotices(root) {
    if (root instanceof HTMLElement
        && root.matches('[data-auto-dismiss], [data-admin-feedback], .alert-danger')) {
        prepareNotice(root);
    }
    root.querySelectorAll?.(
        '[data-auto-dismiss], [data-admin-feedback], .alert-danger'
    ).forEach(prepareNotice);
}

document.addEventListener('click', (event) => {
    const closeButton = event.target.closest('[data-dismiss-notice]');
    if (closeButton) closeNotice(closeButton.closest('.system-notice'));
});

processNotices(document);

const observer = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
        if (mutation.type === 'attributes' || mutation.type === 'characterData') {
            processNotices(mutation.target.parentElement || mutation.target);
        }
        mutation.addedNodes.forEach((node) => {
            if (node instanceof HTMLElement) processNotices(node);
        });
    });
});

observer.observe(document.body, {
    attributes: true,
    attributeFilter: ['hidden'],
    characterData: true,
    childList: true,
    subtree: true,
});
