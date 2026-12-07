function resetSelect(select, placeholder) {
    select.replaceChildren(new Option(placeholder, ''));
    select.value = '';
    select.disabled = true;
}

function showCatalogError(form, message = '') {
    const notice = form.parentElement?.querySelector('[data-goods-catalog-error]');
    if (!(notice instanceof HTMLElement)) return;
    notice.textContent = message;
    notice.hidden = message === '';
}

function selectedClassification(form) {
    const classification = form.querySelector('[data-goods-classification]');
    return classification instanceof HTMLSelectElement
        ? classification.value
        : form.dataset.classificationId || '';
}

function selectedSpecificCode(form) {
    const specific = form.querySelector('[data-goods-specific]');
    return specific instanceof HTMLSelectElement
        ? specific.selectedOptions[0]?.dataset.code || ''
        : form.dataset.specificCode || '';
}

function updatePropertySections(form) {
    const classificationId = selectedClassification(form);
    const specificCode = selectedSpecificCode(form);
    const action = form.elements.namedItem('action');
    const isCreate = action instanceof HTMLInputElement && action.value === 'create-bien';
    form.querySelectorAll('[data-goods-property-section]').forEach((section) => {
        const property = section.dataset.goodsPropertySection;
        const visible = property === 'inmueble'
            ? classificationId === '1'
            : property === 'vehiculo'
                ? classificationId === '2' && specificCode === '4'
                : property === 'computacion'
                    ? classificationId === '2' && specificCode === '13'
                    : true;
        section.hidden = !visible;
        if (isCreate) {
            section.querySelectorAll('input, textarea, select').forEach((field) => {
                field.disabled = !visible;
            });
        }
    });

    const title = form.querySelector('[data-goods-form-title]');
    const description = form.querySelector('[data-goods-form-description]');
    if (title instanceof HTMLElement && description instanceof HTMLElement) {
        const ficha = classificationId === '1'
            ? ['Ficha técnica, legal, geográfica y estructural (Inmueble)',
                'Completa los datos de identificación y la ficha registral del inmueble.']
            : classificationId === '2' && specificCode === '4'
                ? ['Ficha técnica y datos de adquisición (Vehículo)',
                    'Completa los datos del vehículo, incluidos sus seriales y placa.']
                : classificationId === '2' && specificCode === '13'
                    ? ['Ficha técnica y especificaciones (Equipo de Computación)',
                        'Registra el serial de fábrica y las características del equipo.']
                    : ['Identificación del bien',
                        'Completa las características generales y de identificación.'];
        title.textContent = ficha[0];
        description.textContent = ficha[1];
    }
}

function updateSubmitState(form) {
    const action = form.elements.namedItem('action');
    const button = form.querySelector('[type="submit"]');
    if (!(action instanceof HTMLInputElement)
        || action.value !== 'create-bien'
        || !(button instanceof HTMLButtonElement)) return;

    const classification = form.querySelector('[data-goods-classification]');
    const specific = form.querySelector('[data-goods-specific]');
    const detail = form.querySelector('[data-goods-detail]');
    const correlative = form.querySelector('[data-goods-correlative]');
    const preview = form.querySelector('[data-goods-code-preview]');
    button.disabled = !(classification instanceof HTMLSelectElement
        && specific instanceof HTMLSelectElement
        && detail instanceof HTMLSelectElement
        && correlative instanceof HTMLInputElement
        && classification.value
        && specific.value
        && detail.value
        && correlative.value
        && preview instanceof HTMLInputElement
        && preview.value);
}

async function updateCode(form) {
    const classification = form.querySelector('[data-goods-classification]');
    const specific = form.querySelector('[data-goods-specific]');
    const detail = form.querySelector('[data-goods-detail]');
    const correlative = form.querySelector('[data-goods-correlative]');
    const preview = form.querySelector('[data-goods-code-preview]');
    const pending = form._goodsCatalogRequests || new Map();
    form._goodsCatalogRequests = pending;
    pending.get('correlative')?.abort();
    if (!(classification instanceof HTMLSelectElement)
        || !(specific instanceof HTMLSelectElement)
        || !(detail instanceof HTMLSelectElement)
        || !(correlative instanceof HTMLInputElement)
        || !(preview instanceof HTMLInputElement)) return;

    correlative.value = '';
    preview.value = '';
    if (!classification.value || !specific.value || !detail.value) {
        updateSubmitState(form);
        return;
    }
    if (!form.dataset.catalogUrl) {
        showCatalogError(form, 'No se configuró la ruta para generar el código patrimonial.');
        updateSubmitState(form);
        return;
    }

    const controller = new AbortController();
    pending.set('correlative', controller);
    try {
        const url = new URL(form.dataset.catalogUrl, window.location.href);
        url.searchParams.set('catalog', 'correlativo');
        url.searchParams.set('id_clas', classification.value);
        url.searchParams.set('id_esp', specific.value);
        url.searchParams.set('id_detalle', detail.value);
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        });
        const contentType = response.headers.get('content-type') || '';
        if (!response.ok || response.redirected
            || !contentType.toLowerCase().includes('application/json')) {
            throw new Error('No se pudo confirmar la respuesta del correlativo.');
        }

        const result = await response.json();
        if (result.ok !== true
            || !Number.isInteger(result.correlativo)
            || typeof result.codigo_bien !== 'string') {
            throw new Error(
                typeof result.message === 'string'
                    ? result.message
                    : 'El servidor no devolvió un código patrimonial válido.'
            );
        }
        correlative.value = String(result.correlativo);
        preview.value = result.codigo_bien;
        showCatalogError(form);
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') return;
        showCatalogError(
            form,
            error instanceof Error ? error.message : 'No se pudo generar el código patrimonial.'
        );
    } finally {
        if (pending.get('correlative') === controller) pending.delete('correlative');
    }
    updateSubmitState(form);
}

function showFilterError(form, message = '') {
    const notice = form.querySelector('[data-goods-filter-error]');
    if (!(notice instanceof HTMLElement)) return;
    notice.textContent = message;
    notice.hidden = message === '';
}

async function loadFilterTypes(form, classificationId) {
    const specific = form.querySelector('[data-goods-filter-specific]');
    if (!(specific instanceof HTMLSelectElement)) return;
    resetSelect(specific, 'Todos los tipos específicos');
    showFilterError(form);
    if (!classificationId) return;

    const catalogUrl = form.getAttribute('data-catalog-url');
    if (!catalogUrl) {
        showFilterError(form, 'No se configuró la ruta para consultar el catálogo.');
        return;
    }

    form._goodsFilterRequest?.abort();
    const controller = new AbortController();
    form._goodsFilterRequest = controller;
    try {
        const url = new URL(catalogUrl, window.location.href);
        url.searchParams.set('catalog', 'tipos-especificos');
        url.searchParams.set('id_clas', classificationId);
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        });
        const contentType = response.headers.get('content-type') || '';
        if (!response.ok || response.redirected
            || !contentType.toLowerCase().includes('application/json')) {
            throw new Error('No se pudo confirmar la respuesta del catálogo.');
        }

        const result = await response.json();
        if (result.ok !== true || !Array.isArray(result.items)) {
            throw new Error(
                typeof result.message === 'string'
                    ? result.message
                    : 'El catálogo no devolvió opciones válidas.'
            );
        }
        result.items.forEach((item) => {
            specific.add(new Option(item.nombre, String(item.id_esp)));
        });
        specific.disabled = result.items.length === 0;
        if (result.items.length === 0) {
            showFilterError(form, 'No hay tipos específicos para esta clasificación.');
        }
    } catch (error) {
        if (error instanceof DOMException && error.name === 'AbortError') return;
        showFilterError(
            form,
            error instanceof Error ? error.message : 'No se pudo cargar el catálogo.'
        );
        resetSelect(specific, 'No se pudieron cargar los tipos');
    } finally {
        if (form._goodsFilterRequest === controller) {
            form._goodsFilterRequest = null;
        }
    }
}

function initializeFilters(root) {
    const form = root.querySelector('[data-goods-filters]');
    if (!(form instanceof HTMLFormElement)
        || form.dataset.goodsFiltersInitialized === 'true') return;
    form.dataset.goodsFiltersInitialized = 'true';
    const classification = form.querySelector('[data-goods-filter-classification]');
    const specific = form.querySelector('[data-goods-filter-specific]');
    if (!(classification instanceof HTMLSelectElement)
        || !(specific instanceof HTMLSelectElement)) return;

    classification.addEventListener('change', () => {
        loadFilterTypes(form, classification.value);
    });
}

function initializeRetirementDialog(root) {
    if (root.dataset.goodsRetirementInitialized === 'true') return;
    root.dataset.goodsRetirementInitialized = 'true';

    root.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const trigger = event.target.closest('[data-goods-retire]');
        if (trigger instanceof HTMLButtonElement && root.contains(trigger)) {
            const dialog = root.querySelector('[data-goods-retirement-dialog]');
            const form = dialog?.querySelector('[data-goods-retirement-form]');
            const id = form?.elements.namedItem('bien_id');
            const code = dialog?.querySelector('[data-goods-retirement-code]');
            const reason = form?.elements.namedItem('motivo_desincorporacion');

            if (!(dialog instanceof HTMLDialogElement)
                || !(form instanceof HTMLFormElement)
                || !(id instanceof HTMLInputElement)
                || !(code instanceof HTMLElement)
                || !(reason instanceof HTMLTextAreaElement)
                || !trigger.dataset.bienId
                || !trigger.dataset.bienCode) {
                showRetirementError(
                    root,
                    'No se pudo abrir la ventana de desincorporación. Recarga la página e inténtalo.'
                );
                return;
            }

            dialog.querySelectorAll('[data-admin-action-message]').forEach((message) => {
                message.remove();
            });
            form.reset();
            id.value = trigger.dataset.bienId;
            code.textContent = trigger.dataset.bienCode;
            if (!dialog.open) dialog.showModal();
            reason.focus();
            return;
        }

        const closeButton = event.target.closest('[data-goods-retirement-close]');
        if (closeButton) {
            const dialog = closeButton.closest('[data-goods-retirement-dialog]');
            if (dialog instanceof HTMLDialogElement) dialog.close();
        }
    });
}

function showRetirementError(root, message) {
    let notice = root.querySelector('[data-goods-retirement-error]');
    if (!(notice instanceof HTMLElement)) {
        notice = document.createElement('div');
        notice.className = 'system-notice system-notice--error';
        notice.dataset.goodsRetirementError = '';
        notice.setAttribute('role', 'alert');
        root.prepend(notice);
    }
    notice.textContent = message;
}

export function initialize(root) {
    initializeFilters(root);
    initializeRetirementDialog(root);
    const form = root.querySelector('[data-goods-form]');
    if (!(form instanceof HTMLFormElement) || form.dataset.goodsInitialized === 'true') return;
    form.dataset.goodsInitialized = 'true';

    const classification = form.querySelector('[data-goods-classification]');
    const specific = form.querySelector('[data-goods-specific]');
    const detail = form.querySelector('[data-goods-detail]');
    const correlative = form.querySelector('[data-goods-correlative]');

    updatePropertySections(form);
    if (!(classification instanceof HTMLSelectElement)
        || !(specific instanceof HTMLSelectElement)
        || !(detail instanceof HTMLSelectElement)
        || !(correlative instanceof HTMLInputElement)) return;

    const loadCatalogOptions = async (select, catalog, parentId, placeholder, requestKey) => {
        resetSelect(select, placeholder);
        showCatalogError(form);
        if (!parentId) return;
        if (!form.dataset.catalogUrl) {
            showCatalogError(form, 'No se configuró la ruta para consultar el catálogo.');
            return;
        }
        const pending = form._goodsCatalogRequests || new Map();
        form._goodsCatalogRequests = pending;
        pending.get(requestKey)?.abort();
        const controller = new AbortController();
        pending.set(requestKey, controller);

        try {
            const url = new URL(form.dataset.catalogUrl, window.location.href);
            url.searchParams.set('catalog', catalog);
            url.searchParams.set(catalog === 'tipos-especificos' ? 'id_clas' : 'id_esp', parentId);
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            const contentType = response.headers.get('content-type') || '';
            if (!response.ok || response.redirected
                || !contentType.toLowerCase().includes('application/json')) {
                throw new Error('No se pudo confirmar la respuesta del catálogo.');
            }

            const result = await response.json();
            if (result.ok !== true || !Array.isArray(result.items)) {
                throw new Error(
                    typeof result.message === 'string'
                        ? result.message
                        : 'El catálogo no devolvió opciones válidas.'
                );
            }

            result.items.forEach((item) => {
                const option = new Option(item.nombre, String(
                    catalog === 'tipos-especificos' ? item.id_esp : item.id_detalle
                ));
                option.dataset.code = String(
                    catalog === 'tipos-especificos'
                        ? item.no_tipo_espe
                        : item.no_tipo_detalle
                );
                select.add(option);
            });
            select.disabled = result.items.length === 0;
            if (result.items.length === 0) {
                showCatalogError(form, 'No hay opciones registradas para la selección actual.');
            }
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') return;
            showCatalogError(
                form,
                error instanceof Error ? error.message : 'No se pudo cargar el catálogo.'
            );
            resetSelect(select, placeholder);
        } finally {
            if (pending.get(requestKey) === controller) pending.delete(requestKey);
        }
    };

    const resetSpecific = () => {
        showCatalogError(form);
        resetSelect(specific, 'Selecciona primero la clasificación');
        resetSelect(detail, 'Selecciona primero el tipo específico');
        updateCode(form);
        updatePropertySections(form);
    };
    const resetDetail = () => {
        resetSelect(detail, 'Selecciona primero el tipo específico');
        updateCode(form);
        updatePropertySections(form);
    };

    classification.addEventListener('change', async () => {
        form._goodsCatalogRequests?.forEach((controller) => controller.abort());
        form._goodsCatalogRequests?.clear();
        resetSpecific();
        await loadCatalogOptions(
            specific,
            'tipos-especificos',
            classification.value,
            'Selecciona un tipo específico',
            'specific'
        );
        updateCode(form);
        updatePropertySections(form);
    });
    specific.addEventListener('change', async () => {
        resetDetail();
        await loadCatalogOptions(
            detail,
            'tipos-detalle',
            specific.value,
            'Selecciona un detalle',
            'detail'
        );
        updatePropertySections(form);
        updateCode(form);
    });
    detail.addEventListener('change', () => updateCode(form));
    updateCode(form);
}
