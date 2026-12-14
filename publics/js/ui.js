const loader = document.querySelector('[data-page-loader]');

if (loader) {
    const hideLoader = () => {
        loader.classList.add('app-page-loader--hidden');
        window.setTimeout(() => {
            loader.hidden = true;
        }, 200);
    };

    if (document.readyState === 'complete') {
        hideLoader();
    } else {
        window.addEventListener('load', hideLoader, { once: true });
        window.setTimeout(hideLoader, 1200);
    }
}
