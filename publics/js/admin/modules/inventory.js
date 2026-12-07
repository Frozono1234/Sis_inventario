export function initialize(root) {
    initializeComponentCreateForm(root);

    root.querySelectorAll('[data-inventory-screen-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.dataset.inventoryScreenTarget;
            const targetScreens = root.querySelectorAll(
                `[data-inventory-screen="${target}"]`
            );
            if (targetScreens.length === 0) return;

            root.querySelectorAll('[data-inventory-screen]').forEach((screen) => {
                screen.hidden = screen.dataset.inventoryScreen !== target;
            });

            if (target === 'create') {
                targetScreens[0].querySelector(
                    'input:not([type="hidden"]), select, textarea'
                )?.focus();
            } else {
                root.querySelector('[data-inventory-screen-target="create"]')?.focus();
            }
        });
    });
}

function initializeComponentCreateForm(root) {
    const form = root.querySelector('[data-component-create-form]');
    const type = form?.querySelector('[name="tipo"]');
    const brand = form?.querySelector('[name="marca"]');
    const customBrand = form?.querySelector('[data-component-custom-brand]');
    const customBrandContainer = customBrand?.closest('[data-component-custom-brand-field]');
    const brandHelp = form?.querySelector('[data-component-brand-help]');
    const technicalFields = form?.querySelector('[data-component-specifications]');

    if (!(form instanceof HTMLFormElement)
        || !(type instanceof HTMLSelectElement)
        || !(brand instanceof HTMLSelectElement)
        || !(customBrand instanceof HTMLInputElement)
        || !(technicalFields instanceof HTMLFieldSetElement)) return;

    const updateTechnicalFields = () => {
        const activeGroup = type.value === 'Memoria RAM'
            ? 'ram'
            : type.value === 'Almacenamiento (SSD/HDD)' ? 'storage' : '';
        technicalFields.hidden = activeGroup === '';
        technicalFields.disabled = activeGroup === '';
        technicalFields.querySelectorAll('[data-component-spec-group]').forEach((group) => {
            const isActive = group.dataset.componentSpecGroup === activeGroup;
            group.hidden = !isActive;
            group.querySelectorAll('[data-component-required]').forEach((field) => {
                field.required = isActive;
                field.disabled = !isActive;
            });
        });
    };

    const updateCustomBrand = () => {
        const isCustom = brand.value === 'Otra';
        if (customBrandContainer instanceof HTMLElement) {
            customBrandContainer.hidden = !isCustom;
        }
        customBrand.disabled = !isCustom;
        customBrand.required = isCustom;
        if (brandHelp instanceof HTMLElement) brandHelp.hidden = !isCustom;
    };

    type.addEventListener('change', updateTechnicalFields);
    brand.addEventListener('change', updateCustomBrand);
    updateTechnicalFields();
    updateCustomBrand();
}
