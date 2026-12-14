(() => {
    const sidebar = document.querySelector('.tc-sidebar');
    const toggle = document.querySelector('[data-navigation-toggle]');
    const backdrop = document.querySelector('.tc-sidebar-backdrop');
    const mobile = window.matchMedia('(max-width: 991px)');

    function setNavigation(open) {
        sidebar.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        backdrop.hidden = !open;
    }

    toggle.addEventListener('click', () => {
        setNavigation(true);
        sidebar.querySelector('[data-navigation-close]').focus();
    });
    document.querySelectorAll('[data-navigation-close]').forEach((control) => {
        control.addEventListener('click', () => {
            setNavigation(false);
            toggle.focus();
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setNavigation(false);
            toggle.focus();
        }
    });
    mobile.addEventListener('change', () => setNavigation(false));

    const currentPath = window.location.pathname.replace(/\/$/, '');
    const routeLinks = Array.from(sidebar.querySelectorAll('nav a[href^="http"]'));
    const activeLink = routeLinks
        .filter((link) => currentPath === link.pathname || currentPath.startsWith(link.pathname + '/'))
        .sort((first, second) => second.pathname.length - first.pathname.length)[0];

    if (activeLink) {
        activeLink.setAttribute('aria-current', 'page');
        const group = activeLink.closest('details');
        if (group) group.open = true;
    }
})();
