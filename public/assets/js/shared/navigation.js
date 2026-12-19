document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.mobile-nav-toggle');
    const scrim = document.querySelector('[data-sidebar-close]');
    const sidebar = document.querySelector('.sidebar');

    if (!toggle || !sidebar) return;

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
