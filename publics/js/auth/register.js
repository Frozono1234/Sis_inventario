const form = document.querySelector('[data-registration-form]');

if (form) {
    const password = form.elements.namedItem('password');
    const confirmation = form.elements.namedItem('password_confirmation');
    const submitButton = form.querySelector('[data-registration-submit]');

    const showFeedback = (message, success) => {
        document.querySelectorAll('.registration-feedback').forEach(
            (notice) => notice.remove()
        );
        const notice = document.createElement('div');
        notice.className = [
            'registration-feedback',
            'system-notice',
            `system-notice--${success ? 'success' : 'error'}`,
        ].join(' ');
        notice.setAttribute('role', success ? 'status' : 'alert');
        notice.setAttribute('aria-live', success ? 'polite' : 'assertive');
        notice.dataset.autoDismiss = '5';
        notice.textContent = message;
        form.before(notice);
    };

    const validatePasswordConfirmation = () => {
        confirmation.setCustomValidity(
            confirmation.value === '' || confirmation.value === password.value
                ? ''
                : 'Las contraseñas no coinciden.'
        );
    };

    password.addEventListener('input', validatePasswordConfirmation);
    confirmation.addEventListener('input', validatePasswordConfirmation);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        validatePasswordConfirmation();
        if (!form.reportValidity()) {
            return;
        }

        const actionUrl = form.getAttribute('action');
        if (!actionUrl) {
            showFeedback('El formulario no tiene una dirección de envío válida.', false);
            return;
        }

        const successUrlValue = form.dataset.registrationSuccessUrl;
        if (!successUrlValue) {
            showFeedback('No se pudo preparar la redirección al ingreso.', false);
            return;
        }

        const successUrl = new URL(successUrlValue, window.location.href);
        if (successUrl.origin !== window.location.origin) {
            showFeedback('La dirección de redirección no es válida.', false);
            return;
        }

        let redirecting = false;
        if (submitButton) submitButton.disabled = true;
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
                throw new Error(result.message || 'No se pudo completar el registro.');
            }

            showFeedback(result.message, true);
            form.reset();
            confirmation.setCustomValidity('');
            redirecting = true;
            if (submitButton) submitButton.textContent = 'Redirigiendo al ingreso...';
            window.setTimeout(() => window.location.assign(successUrl.href), 5000);
        } catch (error) {
            showFeedback(
                error instanceof Error ? error.message : 'No se pudo completar el registro.',
                false
            );
        } finally {
            if (submitButton?.isConnected && !redirecting) submitButton.disabled = false;
        }
    });
}
