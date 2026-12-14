(() => {
    const loader = document.querySelector('[data-page-loader]');
    const show = () => { loader.hidden = false; };
    const hide = () => { loader.hidden = true; };

    if (document.readyState === 'loading') {
        const timer = window.setTimeout(show, 160);
        document.addEventListener('DOMContentLoaded', () => {
            window.clearTimeout(timer);
            hide();
        }, { once: true });
    }

    window.addEventListener('pageshow', hide);
})();
