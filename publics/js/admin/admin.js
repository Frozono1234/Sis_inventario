import { confirmWithDialog } from '../confirm-dialog.js';
import { initialize as initializeUsers } from './modules/users.js';
import { initialize as initializeManagement } from './modules/management.js';
import { initialize as initializeInventory } from './modules/inventory.js';
import { initialize as initializeGoods } from './modules/goods.js';

const moduleByView = {
    'crear-usuario': initializeUsers,
    'editar-usuario': initializeUsers,
    usuarios: initializeUsers,
    departamentos: initializeInventory,
    equipos: initializeInventory,
    red: initializeInventory,
    componentes: initializeInventory,
    'registrar-bien': initializeGoods,
    'editar-bien': initializeGoods,
    'lista-bienes': initializeGoods,
    reportes: initializeManagement,
    identificadores: initializeManagement,
    historial: initializeManagement,
};

const content = document.querySelector('#admin-content');
const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('.js-sidebar-toggle');
let activeNavigationController;

function adminRoute() {
    return document.body.dataset.panelRoute === 'bienes' ? 'bienes' : 'admin';
}

function wasRedirectedOutsideAdmin(response) {
    return response.redirected
        && new URL(response.url, window.location.href).searchParams.get('route') !== adminRoute();
}

function authenticationUrl(route) {
    const url = new URL(window.location.href);
    url.search = '';
    url.searchParams.set('route', route);
    return url.href;
}

async function readActionResponse(response) {
    const body = await response.text();
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.toLowerCase().includes('application/json')) {
        const responseUrl = new URL(response.url, window.location.href);
        const responsePath = `${responseUrl.pathname}${responseUrl.search}`;
        const responseType = body.trimStart().startsWith('<!DOCTYPE html')
            || body.trimStart().startsWith('<html')
            ? 'documento HTML completo'
            : 'contenido no JSON';

        throw new Error(
            `El servidor devolvió una respuesta inesperada (HTTP ${response.status}). `
            + `Content-Type: ${contentType || 'no indicado'}. `
            + `${responseType} en ${responsePath}.`
        );
    }

    let result;
    try {
        result = JSON.parse(body);
    } catch {
        throw new Error(
            `El servidor devolvió JSON inválido (HTTP ${response.status}). `
            + 'La operación no se pudo confirmar; revise el registro de errores PHP.'
        );
    }

    if (!response.ok || !result.ok) {
        throw new Error(result.message || `No se pudo guardar (HTTP ${response.status}).`);
    }

    return result;
}

function closeSidebar() {
    if (window.matchMedia('(max-width: 991.98px)').matches) {
        sidebar?.classList.remove('collapsed');
        menuButton?.setAttribute('aria-expanded', 'false');
    }
}

function showActionMessage(message, success, container = content) {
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
    closeButton.textContent = '×';
    closeButton.setAttribute('aria-label', 'Cerrar mensaje');
    closeButton.addEventListener('click', () => alert.remove());
    alert.append(closeButton);

    content.querySelectorAll('[data-admin-action-message]').forEach((previousAlert) => {
        previousAlert.remove();
    });
    alert.dataset.adminActionMessage = '';
    container.prepend(alert);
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
        description.textContent = value === null || value === ''
            ? '—'
            : String(value);

        const field = document.createElement('div');
        field.className = 'admin-record-dialog__field';
        field.append(term, description);
        fieldsContainer.append(field);
    });

    dialog.showModal();
}

function openRecordEditor(trigger) {
    const details = trigger.closest('details');
    const form = details?.querySelector('form[data-admin-action]');
    const action = form?.elements.namedItem('action');
    const actionName = action instanceof HTMLInputElement ? action.value : '';
    const labels = {
        'update-department': { singular: 'departamento', column: 0 },
        'update-equipment': { singular: 'equipo', column: 0 },
        'update-component': { singular: 'componente', column: 1 },
        'update-network': { singular: 'dispositivo de red', column: 0 },
    };
    const configuration = labels[actionName];
    const row = details?.closest('tr');
    const listingCard = details?.closest('.card');

    if (!form || !configuration || !row || !listingCard) return false;

    const idField = form.elements.namedItem(
        actionName === 'update-department' ? 'departamento_id'
            : actionName === 'update-equipment' ? 'equipo_id'
                : actionName === 'update-component' ? 'componente_id'
                    : 'dispositivo_id'
    );
    const recordId = idField instanceof HTMLInputElement ? idField.value : '';
    const recordLabel = row.cells[configuration.column]?.textContent.trim()
        || `#${recordId}`;
    const heading = `Editar ${configuration.singular}: ${recordLabel}`;
    const placeholder = document.createComment('Formulario de edición del registro');
    form.before(placeholder);

    const editView = document.createElement('section');
    editView.className = 'container-fluid p-0 admin-record-edit';
    editView.setAttribute('aria-labelledby', 'admin-record-edit-title');

    const header = document.createElement('div');
    header.className = 'd-flex justify-content-between align-items-start flex-wrap gap-2 mb-3';

    const title = document.createElement('h1');
    title.className = 'h3 mb-1';
    title.id = 'admin-record-edit-title';
    title.textContent = heading;

    const backButton = document.createElement('button');
    backButton.type = 'button';
    backButton.className = 'btn btn-outline-secondary';
    backButton.textContent = 'Volver al listado';
    backButton.addEventListener('click', () => {
        placeholder.replaceWith(form);
        listingCard.hidden = false;
        editView.remove();
        trigger.focus();
    });

    const titleContainer = document.createElement('div');
    titleContainer.append(title);
    header.append(titleContainer, backButton);

    const card = document.createElement('div');
    card.className = 'card';
    const cardBody = document.createElement('div');
    cardBody.className = 'card-body';
    cardBody.append(form);
    card.append(cardBody);
    editView.append(header, card);

    listingCard.hidden = true;
    listingCard.before(editView);
    form.querySelector(
        'input:not([type="hidden"]):not([readonly]), select, textarea'
    )?.focus();

    return true;
}

function updateNavigation(view) {
    document.body.dataset.adminView = view;

    document.querySelectorAll('[data-admin-view]').forEach((link) => {
        const active = link.dataset.adminView === view;
        link.closest('.sidebar-item')?.classList.toggle('active', active);
        if (active) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });

    const current = sidebar?.querySelector(`a.sidebar-link[data-admin-view="${view}"]`);
    if (current) document.title = `${current.textContent.trim()} | Sistema de Inventario`;

    const activeGroup = current?.closest('[data-admin-group]');
    sidebar?.querySelectorAll('[data-admin-group]').forEach((group) => {
        const expanded = group === activeGroup;
        const toggle = sidebar.querySelector(`[data-admin-group-toggle="${group.id}"]`);
        const collapse = window.bootstrap?.Collapse;

        toggle?.setAttribute('aria-expanded', String(expanded));
        toggle?.classList.toggle('collapsed', !expanded);
        if (collapse) {
            const instance = collapse.getOrCreateInstance(group, { toggle: false });
            if (expanded) instance.show();
            else instance.hide();
        } else {
            group.classList.toggle('show', expanded);
        }
    });
}

async function activateModule(view) {
    const initialize = moduleByView[view];
    if (initialize) await initialize(content);
}

async function navigate(target, { push = true } = {}) {
    const url = new URL(target, window.location.href);
    url.searchParams.set('route', adminRoute());
    const view = url.searchParams.get('view') || 'resumen';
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

        if (wasRedirectedOutsideAdmin(response)) {
            window.location.assign(response.url);
            return;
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
        await activateModule(view);
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') return;
        const message = error instanceof Error
            ? error.message
            : 'Ocurrió un error al cargar la sección.';
        content.innerHTML = '';
        const alert = document.createElement('p');
        alert.className = 'system-notice system-notice--error';
        alert.classList.add('container-fluid');
        alert.setAttribute('role', 'alert');
        alert.dataset.autoDismiss = '5';
        alert.textContent = message;
        content.append(alert);
    } finally {
        if (activeNavigationController === controller) {
            activeNavigationController = null;
            content.setAttribute('aria-busy', 'false');
        }
    }
}

document.addEventListener('click', (event) => {
    const detailsTrigger = event.target.closest('[data-record-details]');
    if (detailsTrigger && content.contains(detailsTrigger)) {
        try {
            openRecordDetails(detailsTrigger);
        } catch (error) {
            showActionMessage(
                error instanceof Error
                    ? error.message
                    : 'No se pudieron mostrar los detalles del registro.',
                false
            );
        }
        return;
    }

    const closeDetails = event.target.closest('[data-admin-details-close]');
    if (closeDetails) {
        document.querySelector('#admin-record-dialog')?.close();
        return;
    }

    const editTrigger = event.target.closest('details > summary');
    if (editTrigger && content.contains(editTrigger)) {
        const details = editTrigger.closest('details');
        const form = details?.querySelector('form[data-admin-action]');
        const action = form?.elements.namedItem('action');
        if (action instanceof HTMLInputElement && action.value.startsWith('update-')) {
            event.preventDefault();
            openRecordEditor(editTrigger);
            return;
        }
    }

    const link = event.target.closest('a[data-admin-view]');
    if (!link || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    navigate(link.href);
});

document.addEventListener('submit', async (event) => {
    const filterForm = event.target.closest('form[data-admin-filter]');
    if (filterForm) {
        event.preventDefault();
        const url = new URL(filterForm.action, window.location.href);
        new FormData(filterForm).forEach((value, key) => url.searchParams.set(key, String(value)));
        url.searchParams.delete('page');
        navigate(url);
        return;
    }

    const actionForm = event.target.closest('form[data-admin-action]');
    if (!actionForm || event.defaultPrevented) return;
    if (!actionForm.checkValidity()) {
        event.preventDefault();
        actionForm.reportValidity();
        return;
    }
    event.preventDefault();
    if (actionForm.dataset.adminConfirm) {
        try {
            if (!await confirmWithDialog(actionForm.dataset.adminConfirm)) return;
        } catch (error) {
            showActionMessage(
                error instanceof Error
                    ? error.message
                    : 'No se pudo mostrar la confirmación.',
                false
            );
            return;
        }
    }

    const button = actionForm.querySelector('[type="submit"]');
    if (button) button.disabled = true;
    try {
        const actionUrl = actionForm.getAttribute('action');
        if (!actionUrl) {
            throw new Error('El formulario no tiene una URL de envío válida.');
        }
        const response = await fetch(actionUrl, {
            method: 'POST',
            body: new FormData(actionForm),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (wasRedirectedOutsideAdmin(response)) {
            window.location.assign(response.url);
            return;
        }
        if (response.status === 401) {
            window.location.assign(authenticationUrl('login'));
            return;
        }
        if (response.status === 403) {
            window.location.assign(authenticationUrl('unauthorized'));
            return;
        }
        if (response.redirected) {
            const redirectUrl = new URL(response.url, window.location.href);
            throw new Error(
                `El servidor redirigió la solicitud POST a `
                + `${redirectUrl.pathname}${redirectUrl.search}. `
                + 'La respuesta no se pudo confirmar.'
            );
        }
        const result = await readActionResponse(response);

        const actionName = actionForm.elements.namedItem('action');
        const actionValue = actionName instanceof HTMLInputElement ? actionName.value : '';
        if ([
            'create-user',
            'update-user',
            'create-bien',
            'update-bien',
        ].includes(actionValue)) {
            await navigate(
                actionForm.getAttribute('data-admin-success-url')
                    || (actionValue.endsWith('-bien')
                        ? `?route=${adminRoute()}&view=lista-bienes`
                        : '?route=admin&view=usuarios')
            );
        } else {
            await navigate(window.location.href, { push: false });
        }
        showActionMessage(result.message, true);
    } catch (error) {
        showActionMessage(
            error instanceof Error ? error.message : 'No se pudo completar la operación.',
            false,
            actionForm.closest('dialog') || content
        );
    } finally {
        if (button?.isConnected) button.disabled = false;
    }
});

window.addEventListener('popstate', () => navigate(window.location.href, { push: false }));

activateModule(document.body.dataset.adminView || 'resumen');
