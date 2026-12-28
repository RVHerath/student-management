document.addEventListener('DOMContentLoaded', function () {
    let toggle = document.querySelector('.mobile-nav-toggle');
    const scrim = document.querySelector('[data-sidebar-close]');
    const sidebar = document.querySelector('.sidebar');

    if (!sidebar) return;

    if (!toggle) {
        const header = document.querySelector('.main-content .topbar');

        if (header) {
            toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'mobile-nav-toggle';
            toggle.setAttribute('aria-label', 'Open navigation');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.innerHTML = '<span></span><span></span><span></span>';
            header.insertBefore(toggle, header.firstChild);
        }
    }

    if (!toggle) return;

    function closeNavigation() {
        document.body.classList.remove('sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation');
    }

    toggle.addEventListener('click', function () {
        const isOpen = document.body.classList.toggle('sidebar-open');
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
    });

    if (scrim) scrim.addEventListener('click', closeNavigation);
    sidebar.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeNavigation);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeNavigation();
    });
});
