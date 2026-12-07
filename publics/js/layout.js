const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('.js-sidebar-toggle');
const themeButton = document.querySelector('[data-admin-theme-toggle]');

menuButton?.addEventListener('click', () => {
    requestAnimationFrame(() => {
        menuButton.setAttribute(
            'aria-expanded',
            String(!sidebar?.classList.contains('collapsed'))
        );
    });
});

function applyTheme(theme, persist = false) {
    const dark = theme === 'dark';
    document.body.dataset.theme = dark ? 'dark' : 'light';
    themeButton?.setAttribute('aria-pressed', String(dark));
    themeButton?.setAttribute(
        'aria-label',
        dark ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'
    );

    if (themeButton) {
        themeButton.querySelector('svg, i')?.remove();
        const icon = document.createElement('i');
        icon.className = 'align-middle';
        icon.dataset.feather = dark ? 'sun' : 'moon';
        icon.setAttribute('aria-hidden', 'true');
        themeButton.prepend(icon);
        window.feather?.replace();
    }

    if (persist) {
        try {
            window.localStorage.setItem('admin-theme', dark ? 'dark' : 'light');
        } catch (error) {
            console.warn('No se pudo guardar la preferencia del tema.', error);
        }
    }
}

let savedTheme = 'light';
try {
    savedTheme = window.localStorage.getItem('admin-theme') === 'dark' ? 'dark' : 'light';
} catch (error) {
    console.warn('No se pudo leer la preferencia del tema.', error);
}
applyTheme(savedTheme);

themeButton?.addEventListener('click', () => {
    applyTheme(document.body.dataset.theme === 'dark' ? 'light' : 'dark', true);
});
