const content = document.querySelector('#admin-content');
const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('.js-sidebar-toggle');
let activeNavigationController;

function authenticationUrl(route) {
    const url = new URL(window.location.href);
    url.search = '';
    url.searchParams.set('route', route);
    return url.href;
}

function closeSidebar() {
    if (window.matchMedia('(max-width: 991.98px)').matches) {
        sidebar?.classList.remove('collapsed');
        menuButton?.setAttribute('aria-expanded', 'false');
    }
}

function showMessage(message, success) {
    const alert = document.createElement('div');
    alert.className = `system-notice system-notice--${success ? 'success' : 'error'}`;
    alert.setAttribute('role', success ? 'status' : 'alert');
    alert.setAttribute('aria-live', success ? 'polite' : 'assertive');
    alert.dataset.autoDismiss = '5';
    alert.textContent = message;

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'system-notice__close';
    closeButton.dataset.dismissNotice = '';
    closeButton.setAttribute('aria-label', 'Cerrar mensaje');
    closeButton.textContent = '×';
    closeButton.addEventListener('click', () => alert.remove());
    alert.append(closeButton);

    content.querySelectorAll('[data-employee-action-message]').forEach((previous) => {
        previous.remove();
    });
    alert.dataset.employeeActionMessage = '';
    content.prepend(alert);
}

function updateNavigation(view) {
    document.body.dataset.adminView = view;
    document.querySelectorAll('[data-employee-view]').forEach((link) => {
        const active = link.dataset.employeeView === view;
        link.closest('.sidebar-item')?.classList.toggle('active', active);
        if (active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    });

    const current = sidebar?.querySelector(
        `a.sidebar-link[data-employee-view="${view}"]`
    );
    if (current) document.title = `${current.textContent.trim()} | Sistema de Inventario`;
}

async function navigate(target, { push = true, message = '' } = {}) {
    const url = new URL(target, window.location.href);
    url.searchParams.set('route', 'usuario');
    const view = url.searchParams.get('view') || 'mi-equipo';
    url.searchParams.delete('partial');

    const requestUrl = new URL(url);
    requestUrl.searchParams.set('partial', '1');
    activeNavigationController?.abort();
    const controller = new AbortController();
    activeNavigationController = controller;
    content.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(requestUrl, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        });
        if (response.redirected) {
            const redirectedUrl = new URL(response.url, window.location.href);
            if (redirectedUrl.searchParams.get('route') !== 'usuario') {
                window.location.assign(response.url);
                return;
            }
        }
        if (response.status === 401) {
            window.location.assign(authenticationUrl('login'));
            return;
        }
        if (response.status === 403) {
            window.location.assign(authenticationUrl('unauthorized'));
            return;
        }
        if (!response.ok) throw new Error('No fue posible cargar esta sección.');

        content.innerHTML = await response.text();
        if (push) window.history.pushState({}, '', url);
        updateNavigation(view);
        closeSidebar();
        window.feather?.replace();
        content.focus({ preventScroll: true });
        if (message) showMessage(message, true);
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') return;
        content.replaceChildren();
        const alert = document.createElement('p');
        alert.className = 'system-notice system-notice--error';
        alert.setAttribute('role', 'alert');
        alert.dataset.autoDismiss = '5';
        alert.textContent = error instanceof Error
            ? error.message
            : 'Ocurrió un error al cargar la sección.';
        content.append(alert);
    } finally {
        if (activeNavigationController === controller) {
            activeNavigationController = null;
            content.setAttribute('aria-busy', 'false');
        }
    }
}

async function readActionResponse(response) {
    const body = await response.text();
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.toLowerCase().includes('application/json')) {
        throw new Error(
            `El servidor devolvió una respuesta inesperada (HTTP ${response.status}).`
        );
    }

    let result;
    try {
        result = JSON.parse(body);
    } catch {
        throw new Error('El servidor devolvió una respuesta JSON inválida.');
    }
    if (!response.ok || !result.ok) {
        throw new Error(result.message || `No se pudo guardar (HTTP ${response.status}).`);
    }
    return result;
}

function showFormError(form, message) {
    const feedback = form.querySelector('[data-employee-feedback]');
    if (feedback instanceof HTMLElement) {
        feedback.textContent = message;
        feedback.hidden = false;
        return;
    }
    showMessage(message, false);
}

function openRecordDetails(trigger) {
    const dialog = document.querySelector('#admin-record-dialog');
    const title = dialog?.querySelector('#admin-record-dialog-title');
    const fieldsContainer = dialog?.querySelector('[data-admin-details-fields]');
    if (!(dialog instanceof HTMLDialogElement)
        || !(title instanceof HTMLElement)
        || !(fieldsContainer instanceof HTMLElement)) {
        throw new Error('No se encontró el cuadro de detalles del registro.');
    }

    let fields;
    try {
        fields = JSON.parse(trigger.dataset.recordDetails || '');
    } catch {
        throw new Error('No se pudieron interpretar los detalles de este registro.');
    }
    if (!fields || typeof fields !== 'object' || Array.isArray(fields)) {
        throw new Error('El registro no contiene detalles válidos.');
    }

    title.textContent = trigger.dataset.recordTitle || 'Detalles del registro';
    fieldsContainer.replaceChildren();
    Object.entries(fields).forEach(([label, value]) => {
        const term = document.createElement('dt');
        term.className = 'admin-record-dialog__label';
        term.textContent = label;
        const description = document.createElement('dd');
        description.className = 'admin-record-dialog__value';
        description.textContent = value === null || value === '' ? '—' : String(value);
        const field = document.createElement('div');
        field.className = 'admin-record-dialog__field';
        field.append(term, description);
        fieldsContainer.append(field);
    });
    dialog.showModal();
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const detailsTrigger = event.target.closest('[data-record-details]');
    if (detailsTrigger && content.contains(detailsTrigger)) {
        try {
            openRecordDetails(detailsTrigger);
        } catch (error) {
            showMessage(
                error instanceof Error
                    ? error.message
                    : 'No se pudieron mostrar los detalles del registro.',
                false
            );
        }
        return;
    }

    if (event.target.closest('[data-admin-details-close]')) {
        document.querySelector('#admin-record-dialog')?.close();
        return;
    }

    const link = event.target.closest('a[data-employee-view]');
    if (!link || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    navigate(link.href);
});

document.addEventListener('submit', async (event) => {
    if (!(event.target instanceof HTMLFormElement)) return;
    const form = event.target.closest('form[data-employee-action]');
    if (!form || event.defaultPrevented) return;
    event.preventDefault();
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const confirmation = form.elements.namedItem('confirmar_clave');
    const newPassword = form.elements.namedItem('clave_nueva');
    if (confirmation instanceof HTMLInputElement
        && newPassword instanceof HTMLInputElement
        && confirmation.value !== newPassword.value) {
        showFormError(form, 'La nueva contraseña y su confirmación no coinciden.');
        confirmation.focus();
        return;
    }

    const description = form.elements.namedItem('descripcion_falla');
    if (description instanceof HTMLTextAreaElement && description.value.trim() === '') {
        showFormError(form, 'Describe la falla antes de enviar el reporte.');
        description.focus();
        return;
    }

    const submitButton = form.querySelector('[type="submit"]');
    if (submitButton instanceof HTMLButtonElement) submitButton.disabled = true;
    const feedback = form.querySelector('[data-employee-feedback]');
    if (feedback instanceof HTMLElement) {
        feedback.hidden = true;
        feedback.textContent = '';
    }

    try {
        const formData = new FormData(form);
        const affectedAsset = formData.get('bien_afectado');
        if (typeof affectedAsset === 'string') {
            const [assetType, assetId, ...extra] = affectedAsset.split(':');
            if (!['equipo', 'componente'].includes(assetType)
                || !/^[1-9]\d*$/.test(assetId || '')
                || extra.length !== 0) {
                throw new Error('Seleccione un equipo o componente válido.');
            }
            formData.delete('bien_afectado');
            formData.set('tipo_activo', assetType);
            formData.set('activo_id', assetId);
        }

        const actionUrl = form.getAttribute('action');
        if (!actionUrl) throw new Error('El formulario no tiene una URL de envío válida.');
        const response = await fetch(actionUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        const result = await readActionResponse(response);
        const actionField = form.elements.namedItem('action');
        const action = actionField instanceof HTMLInputElement ? actionField.value : '';
        const view = action === 'create-report' ? 'mis-reportes' : 'mi-perfil';
        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('route', 'usuario');
        url.searchParams.set('view', view);
        await navigate(url, { message: result.message });
    } catch (error) {
        showFormError(
            form,
            error instanceof Error ? error.message : 'No se pudo completar la operación.'
        );
        if (submitButton instanceof HTMLButtonElement) submitButton.disabled = false;
    }
});

window.addEventListener('popstate', () => navigate(window.location.href, { push: false }));

if (content instanceof HTMLElement) {
    const initialView = new URL(window.location.href).searchParams.get('view') || 'mi-equipo';
    updateNavigation(initialView);
}
