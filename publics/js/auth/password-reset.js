const form = document.querySelector('[data-password-reset-form]');

if (form) {
    const feedback = form.parentElement.querySelector('[data-form-feedback]');
    const submitButton = form.querySelector('[data-submit-button]');
    const password = form.elements.namedItem('password');
    const confirmation = form.elements.namedItem('password_confirmation');

    const showFeedback = (message, success) => {
        if (!feedback) return;

        feedback.classList.toggle('system-notice--success', success);
        feedback.classList.toggle('system-notice--error', !success);
        feedback.setAttribute('role', success ? 'status' : 'alert');
        feedback.setAttribute('aria-live', success ? 'polite' : 'assertive');
        feedback.textContent = message;
        feedback.hidden = false;
    };

    const validateConfirmation = () => {
        if (!confirmation) return;
        confirmation.setCustomValidity(
            confirmation.value === '' || confirmation.value === password.value
                ? ''
                : 'Las contraseñas no coinciden.'
        );
    };

    if (confirmation) {
        password.addEventListener('input', validateConfirmation);
        confirmation.addEventListener('input', validateConfirmation);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        validateConfirmation();
        if (!form.reportValidity()) return;

        const actionUrl = form.getAttribute('action');
        if (!actionUrl) {
            showFeedback('El formulario no tiene una dirección válida.', false);
            return;
        }

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Procesando...';
        }

        try {
            const response = await fetch(actionUrl, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.toLowerCase().includes('application/json')) {
                throw new Error('El servidor devolvió una respuesta inesperada.');
            }

            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('El servidor devolvió una respuesta inválida.');
            }
            if (!response.ok || !result.ok) {
                throw new Error(result.message || 'No se pudo completar la solicitud.');
            }

            const successMessage = form.hasAttribute('data-password-update-form')
                ? result.message
                : 'Solicitud recibida. Si el correo corresponde a una cuenta activa y '
                    + 'el servicio de correo está configurado, recibirás un enlace para '
                    + 'cambiar la contraseña. Revisa también la carpeta de correo no deseado.';
            showFeedback(successMessage, true);
            form.reset();
            if (form.hasAttribute('data-password-update-form')) {
                window.setTimeout(() => {
                    const loginUrl = form.dataset.loginUrl;
                    if (loginUrl) window.location.assign(loginUrl);
                }, 5000);
            }
        } catch (error) {
            showFeedback(
                error instanceof Error ? error.message : 'No se pudo completar la solicitud.',
                false
            );
        } finally {
            if (submitButton?.isConnected) {
                submitButton.disabled = false;
                submitButton.textContent = form.hasAttribute('data-password-update-form')
                    ? 'Guardar contraseña'
                    : 'Enviar enlace';
            }
        }
    });
}
