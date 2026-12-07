const form = document.querySelector('[data-login-form]');

if (form) {
    const credential = form.elements.namedItem('credencial');
    const password = form.elements.namedItem('password');
    const passwordToggle = form.querySelector('[data-password-toggle]');
    const submitButton = form.querySelector('[data-login-submit]');
    const validId = /^(?:V-)?[0-9]{1,18}$/i;
    const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    const validateCredential = () => {
        const value = credential.value.trim();
        const isValid = value === ''
            || validId.test(value)
            || (value.length <= 150 && validEmail.test(value));

        credential.setCustomValidity(
            isValid ? '' : 'Ingrese una cédula válida o un correo electrónico válido.'
        );
    };

    credential.addEventListener('input', validateCredential);
    validateCredential();

    passwordToggle?.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(visible));
        passwordToggle.setAttribute(
            'aria-label',
            visible ? 'Ocultar contraseña' : 'Mostrar contraseña'
        );
        passwordToggle.textContent = visible ? 'Ocultar' : 'Mostrar';
    });

    form.addEventListener('submit', () => {
        if (!form.reportValidity() || !submitButton) return;
        submitButton.disabled = true;
        submitButton.textContent = 'Verificando...';
    });
}
