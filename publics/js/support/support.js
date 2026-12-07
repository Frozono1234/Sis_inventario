import { initialize as initializeInventory } from '../admin/modules/inventory.js';
import { confirmWithDialog } from '../confirm-dialog.js';

const content = document.querySelector('#admin-content');
const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('.js-sidebar-toggle');
const notificationRoot = document.querySelector('[data-support-notifications]');
let activeNavigationController;
let notificationRequest;
let activeTicketDetails = null;

const destinationByAction = {
    'create-equipment': 'equipos',
    'update-equipment': 'equipos',
    'delete-equipment': 'equipos',
    'create-component': 'componentes',
    'update-component': 'componentes',
    'delete-component': 'componentes',
    'create-network': 'red',
    'update-network': 'red',
    'delete-network': 'red',
    'claim-ticket': 'tickets',
    'update-ticket': 'tickets',
};

const navigationViewByScreen = {
    'crear-equipo': 'equipos',
    'editar-equipo': 'equipos',
    'crear-componente': 'componentes',
    'editar-componente': 'componentes',
    'crear-red': 'red',
    'editar-red': 'red',
};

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

function updateNavigation(view) {
    document.body.dataset.adminView = view;
    const navigationView = navigationViewByScreen[view] || view;
    document.querySelectorAll('[data-support-view]').forEach((link) => {
        const active = link.dataset.supportView === navigationView;
        link.closest('.sidebar-item')?.classList.toggle('active', active);
        if (active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    });

    const current = sidebar?.querySelector(
        `a.sidebar-link[data-support-view="${navigationView}"]`
    );
    if (current) document.title = `${current.textContent.trim()} | Sistema de Inventario`;
}

function showMessage(message, success) {
    const alert = document.createElement('div');
    alert.className = `system-notice system-notice--${success ? 'success' : 'error'}`;
    alert.setAttribute('role', success ? 'status' : 'alert');
    alert.setAttribute('aria-live', success ? 'polite' : 'assertive');
    alert.dataset.autoDismiss = '5';
    alert.textContent = message;
    content.querySelectorAll('[data-support-action-message]').forEach((previous) => {
        previous.remove();
    });
    alert.dataset.supportActionMessage = '';
    content.prepend(alert);
}

async function activateView(view) {
    if (view === 'componentes' || view === 'crear-componente') {
        await initializeInventory(content);
    }
}

function updateNotificationCount(total) {
    const badge = notificationRoot?.querySelector('[data-support-notifications-count]');
    const toggle = notificationRoot?.querySelector('[data-support-notifications-toggle]');
    const summary = notificationRoot?.querySelector('[data-support-notifications-summary]');
    if (!(badge instanceof HTMLElement)
        || !(toggle instanceof HTMLButtonElement)
        || !(summary instanceof HTMLElement)) return;

    badge.textContent = total > 99 ? '99+' : String(total);
    badge.hidden = total === 0;
    toggle.setAttribute(
        'aria-label',
        total > 0
            ? `${total} reportes pendientes sin asignar`
            : 'No hay reportes pendientes sin asignar'
    );
    summary.textContent = `${total} sin asignar`;
}

function renderNotificationList(reports) {
    const list = notificationRoot?.querySelector('[data-support-notifications-list]');
    if (!(list instanceof HTMLElement)) return;

    list.replaceChildren();
    if (reports.length === 0) {
        const empty = document.createElement('li');
        empty.className = 'support-notifications__empty';
        empty.textContent = 'No hay reportes pendientes sin asignar.';
        list.append(empty);
        return;
    }

    reports.forEach((report) => {
        const item = document.createElement('li');
        const link = document.createElement('a');
        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('route', 'soporte');
        url.searchParams.set('view', 'tickets');
        link.className = 'support-notifications__item';
        link.href = url.href;
        link.dataset.supportView = 'tickets';

        const title = document.createElement('span');
        title.className = 'support-notifications__item-title';
        title.textContent = report.reportado_por || 'Empleado';

        const cause = document.createElement('span');
        cause.className = 'support-notifications__item-detail';
        cause.textContent = report.tipo_falla || 'Causa no especificada';

        const date = document.createElement('span');
        date.className = 'support-notifications__item-detail';
        date.textContent = report.fecha_reporte || '';

        link.append(title, cause, date);
        item.append(link);
        list.append(item);
    });
}

async function refreshNotifications() {
    if (!(notificationRoot instanceof HTMLElement) || notificationRequest) return;

    const controller = new AbortController();
    notificationRequest = controller;
    const url = new URL(window.location.href);
    url.search = '';
    url.searchParams.set('route', 'soporte');
    url.searchParams.set('notifications', '1');
    const status = notificationRoot.querySelector('[data-support-notifications-status]');

    try {
        const response = await fetch(url, {
            cache: 'no-store',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controller.signal,
        });
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }

        const contentType = response.headers.get('content-type') || '';
        if (!contentType.toLowerCase().includes('application/json')) {
            throw new Error(
                `El servidor devolvió una respuesta inesperada (HTTP ${response.status}).`
            );
        }
        const result = await response.json();
        if (!response.ok || !result.ok
            || !Number.isInteger(result.total) || result.total < 0
            || !Array.isArray(result.reportes)
            || !result.reportes.every((report) => report && typeof report === 'object'
                && !Array.isArray(report))) {
            throw new Error(result.message || 'Respuesta de notificaciones no válida.');
        }

        updateNotificationCount(result.total);
        renderNotificationList(result.reportes);
        if (status instanceof HTMLElement) status.textContent = '';
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') return;
        const message = error instanceof Error
            ? error.message
            : 'No se pudieron actualizar las notificaciones.';
        if (status instanceof HTMLElement) status.textContent = message;
        console.error('Error al actualizar notificaciones de soporte:', error);
    } finally {
        if (notificationRequest === controller) notificationRequest = null;
    }
}

async function navigate(target, { push = true, message = '' } = {}) {
    const url = new URL(target, window.location.href);
    url.searchParams.set('route', 'soporte');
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
        if (response.redirected) {
            const redirectedUrl = new URL(response.url, window.location.href);
            const route = redirectedUrl.searchParams.get('route');
            if (route !== 'soporte') {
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
        if (!response.ok) {
            throw new Error('No fue posible cargar esta sección.');
        }

        content.innerHTML = await response.text();
        if (push) window.history.pushState({}, '', url);
        updateNavigation(view);
        closeSidebar();
        window.feather?.replace();
        content.focus({ preventScroll: true });
        await activateView(view);
        await refreshNotifications();
        if (message) showMessage(message, true);
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') return;
        const messageText = error instanceof Error
            ? error.message
            : 'Ocurrió un error al cargar la sección.';
        content.replaceChildren();
        const alert = document.createElement('p');
        alert.className = 'system-notice system-notice--error';
        alert.setAttribute('role', 'alert');
        alert.dataset.autoDismiss = '5';
        alert.textContent = messageText;
        content.append(alert);
    } finally {
        if (activeNavigationController === controller) {
            activeNavigationController = null;
            content.setAttribute('aria-busy', 'false');
        }
    }
}

async function readActionResponse(response) {
    const contentType = response.headers.get('content-type') || '';
    const body = await response.text();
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
    const feedback = form.querySelector('[data-support-feedback]');
    if (feedback instanceof HTMLElement) {
        feedback.textContent = message;
        feedback.hidden = false;
        return;
    }
    showMessage(message, false);
}

function readRecordDetails(trigger) {
    let fields;
    try {
        fields = JSON.parse(
            trigger.dataset.recordDetails || trigger.dataset.ticketDetails || ''
        );
    } catch {
        throw new Error('No se pudieron interpretar los detalles de este registro.');
    }
    if (!fields || typeof fields !== 'object' || Array.isArray(fields)) {
        throw new Error('El registro no contiene detalles válidos.');
    }

    return fields;
}

function openTicketManagement(trigger) {
    const row = trigger.closest('tr');
    const dialog = document.querySelector('#support-ticket-dialog');
    const form = dialog?.querySelector('[data-support-ticket-form]');
    if (!(row instanceof HTMLTableRowElement)
        || !(dialog instanceof HTMLDialogElement)
        || !(form instanceof HTMLFormElement)) {
        throw new Error('No se pudo abrir el formulario de gestión del ticket.');
    }

    activeTicketDetails = readRecordDetails(row);
    const ticketId = form.elements.namedItem('reporte_id');
    const solution = form.elements.namedItem('solucion_tecnica');
    const status = form.elements.namedItem('estado');
    const title = dialog.querySelector('#support-ticket-dialog-title');
    if (!(ticketId instanceof HTMLInputElement)
        || !(solution instanceof HTMLTextAreaElement)
        || !(status instanceof HTMLSelectElement)
        || !(title instanceof HTMLElement)) {
        throw new Error('El formulario de gestión del ticket está incompleto.');
    }

    ticketId.value = String(activeTicketDetails.Ticket);
    solution.value = String(activeTicketDetails['Solución técnica'] === 'Sin solución registrada'
        ? ''
        : activeTicketDetails['Solución técnica'] || '');
    status.value = activeTicketDetails.Estado === 'Resuelto'
        ? 'Resuelto'
        : 'En Proceso';
    title.textContent = `Gestionar ticket #${activeTicketDetails.Ticket}`;
    const feedback = form.querySelector('[data-support-feedback]');
    if (feedback instanceof HTMLElement) {
        feedback.textContent = '';
        feedback.hidden = true;
    }
    dialog.showModal();
    solution.focus();
}

function openDetailsDialog(titleText, fields) {
    const dialog = document.querySelector('#admin-record-dialog');
    const title = dialog?.querySelector('#admin-record-dialog-title');
    const fieldsContainer = dialog?.querySelector('[data-admin-details-fields]');
    if (!(dialog instanceof HTMLDialogElement)
        || !(title instanceof HTMLElement)
        || !(fieldsContainer instanceof HTMLElement)) {
        throw new Error('No se encontró el cuadro de detalles del registro.');
    }

    title.textContent = titleText;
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

function openRecordDetails(trigger) {
    openDetailsDialog(
        trigger.dataset.recordTitle || 'Detalles del registro',
        readRecordDetails(trigger)
    );
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const managementTrigger = event.target.closest('[data-support-ticket-manage]');
    if (managementTrigger && content.contains(managementTrigger)) {
        try {
            openTicketManagement(managementTrigger);
        } catch (error) {
            showMessage(
                error instanceof Error
                    ? error.message
                    : 'No se pudo abrir el formulario del ticket.',
                false
            );
        }
        return;
    }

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

    if (event.target.closest('[data-support-ticket-close]')) {
        document.querySelector('#support-ticket-dialog')?.close();
        return;
    }

    const notificationToggle = event.target.closest(
        '[data-support-notifications-toggle]'
    );
    if (notificationToggle && notificationRoot?.contains(notificationToggle)) {
        const menu = notificationRoot.querySelector(
            '[data-support-notifications-menu]'
        );
        if (menu instanceof HTMLElement) {
            menu.hidden = !menu.hidden;
            notificationToggle.setAttribute('aria-expanded', String(!menu.hidden));
            if (!menu.hidden) refreshNotifications();
        }
        return;
    }
    if (!(event.target instanceof Element)) return;
    const link = event.target.closest('a[data-support-view]');
    if (!link || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const notificationsMenu = notificationRoot?.querySelector(
        '[data-support-notifications-menu]'
    );
    const notificationsToggle = notificationRoot?.querySelector(
        '[data-support-notifications-toggle]'
    );
    if (notificationsMenu instanceof HTMLElement && !notificationsMenu.hidden) {
        notificationsMenu.hidden = true;
        notificationsToggle?.setAttribute('aria-expanded', 'false');
    }
    navigate(link.href);
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Node) || notificationRoot?.contains(event.target)) return;
    const menu = notificationRoot?.querySelector('[data-support-notifications-menu]');
    const toggle = notificationRoot?.querySelector('[data-support-notifications-toggle]');
    if (menu instanceof HTMLElement && !menu.hidden) {
        menu.hidden = true;
        toggle?.setAttribute('aria-expanded', 'false');
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const menu = notificationRoot?.querySelector('[data-support-notifications-menu]');
    const toggle = notificationRoot?.querySelector('[data-support-notifications-toggle]');
    if (menu instanceof HTMLElement && !menu.hidden) {
        menu.hidden = true;
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.focus();
    }
});

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') refreshNotifications();
});

document.addEventListener('submit', async (event) => {
    if (!(event.target instanceof HTMLFormElement)) return;
    const form = event.target.closest('form[data-support-action]');
    if (!form || event.defaultPrevented) return;
    event.preventDefault();
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const button = form.querySelector('[type="submit"]');
    if (button instanceof HTMLButtonElement) button.disabled = true;
    const feedback = form.querySelector('[data-support-feedback]');
    if (feedback instanceof HTMLElement) {
        feedback.hidden = true;
        feedback.textContent = '';
    }
    const action = form.elements.namedItem('action');
    const actionName = action instanceof HTMLInputElement ? action.value : '';
    const statusField = form.elements.namedItem('estado');
    let ticketDetails = null;
    if (actionName === 'claim-ticket') {
        const ticketRow = form.closest('tr');
        if (!(ticketRow instanceof HTMLTableRowElement)) {
            showFormError(form, 'No se encontraron los datos del ticket para confirmar la acción.');
            if (button instanceof HTMLButtonElement) button.disabled = false;
            return;
        }
        try {
            ticketDetails = readRecordDetails(ticketRow);
        } catch (error) {
            showFormError(
                form,
                error instanceof Error
                    ? error.message
                    : 'No se pudieron leer los datos del ticket.'
            );
            if (button instanceof HTMLButtonElement) button.disabled = false;
            return;
        }
    } else if (actionName === 'update-ticket') {
        if (!activeTicketDetails) {
            showFormError(form, 'Abre nuevamente el ticket para cargar sus datos.');
            if (button instanceof HTMLButtonElement) button.disabled = false;
            return;
        }
        ticketDetails = { ...activeTicketDetails };
    }
    try {
        if (form.dataset.supportConfirm
            && !await confirmWithDialog(form.dataset.supportConfirm)) {
            if (button instanceof HTMLButtonElement) button.disabled = false;
            return;
        }
        const actionUrl = form.getAttribute('action');
        if (!actionUrl) throw new Error('El formulario no tiene una URL de envío válida.');

        const response = await fetch(actionUrl, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        const result = await readActionResponse(response);
        const view = destinationByAction[actionName];
        if (!view) throw new Error('No se encontró la sección para actualizar.');

        if (ticketDetails) {
            const ticketId = ticketDetails.Ticket;
            ticketDetails.Estado = actionName === 'claim-ticket'
                ? 'En Proceso'
                : statusField instanceof HTMLSelectElement
                    ? statusField.value
                    : ticketDetails.Estado;
            ticketDetails['Técnico asignado'] = 'Asignado a ti';
            if (actionName === 'update-ticket') {
                const solutionField = form.elements.namedItem('solucion_tecnica');
                if (solutionField instanceof HTMLTextAreaElement) {
                    ticketDetails['Solución técnica'] = solutionField.value.trim();
                }
            }
            ticketDetails['Resultado de la acción'] = result.message;
            const ticketUrl = new URL(authenticationUrl('soporte'));
            ticketUrl.searchParams.set('view', view);
            await navigate(ticketUrl, { message: result.message });
            if (actionName === 'update-ticket') {
                document.querySelector('#support-ticket-dialog')?.close();
                activeTicketDetails = null;
            }
            openDetailsDialog(
                actionName === 'claim-ticket'
                    ? `Ticket #${ticketId} tomado`
                    : `Datos del ticket #${ticketId}`,
                ticketDetails
            );
            return;
        }

        const url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('route', 'soporte');
        url.searchParams.set('view', view);
        await navigate(url, { message: result.message });
    } catch (error) {
        showFormError(
            form,
            error instanceof Error ? error.message : 'No se pudo completar la operación.'
        );
        if (button instanceof HTMLButtonElement) button.disabled = false;
    }
});

window.addEventListener('popstate', () => navigate(window.location.href, { push: false }));

if (content instanceof HTMLElement) {
    const initialView = new URL(window.location.href).searchParams.get('view') || 'resumen';
    updateNavigation(initialView);
    activateView(initialView);
    refreshNotifications();
    window.setInterval(() => {
        if (document.visibilityState === 'visible') refreshNotifications();
    }, 30000);
}
