const DESKTOP_QUERY = '(min-width: 768px)';

export const initMobileNav = () => {
    const toggle = document.querySelector('[data-mobile-nav-toggle]');
    const panel = document.querySelector('[data-mobile-nav]');

    if (!toggle || !panel) {
        return;
    }

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));

    panel.querySelectorAll('[data-mobile-nav-link]').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });

    window.matchMedia(DESKTOP_QUERY).addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
};
