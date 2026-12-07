export function confirmWithDialog(message) {
    const dialog = document.querySelector('[data-system-confirm]');
    const messageElement = dialog?.querySelector('[data-system-confirm-message]');
    const cancelButton = dialog?.querySelector('[value="cancel"]');

    if (!(dialog instanceof HTMLDialogElement)
        || !(messageElement instanceof HTMLElement)
        || !(cancelButton instanceof HTMLButtonElement)) {
        throw new Error('No se encontró el diálogo de confirmación del sistema.');
    }
    if (dialog.open) {
        throw new Error('Ya hay una confirmación abierta.');
    }

    messageElement.textContent = String(message);
    dialog.returnValue = '';

    return new Promise((resolve) => {
        dialog.addEventListener(
            'close',
            () => resolve(dialog.returnValue === 'confirm'),
            { once: true }
        );
        dialog.showModal();
        cancelButton.focus();
    });
}
