(() => {
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');
    const header = document.querySelector('.site-header');

    const closeMenu = () => {
        if (!toggle || !menu) {
            return;
        }

        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Відкрити меню');
        menu.classList.remove('is-open');
        document.body.classList.remove('menu-open');
    };

    const openMenu = () => {
        if (!toggle || !menu) {
            return;
        }

        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Закрити меню');
        menu.classList.add('is-open');
        document.body.classList.add('menu-open');

        if (header) {
            header.classList.remove('is-hidden');
        }
    };

    if (toggle && menu) {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = toggle.getAttribute('aria-expanded') === 'true';

            if (isOpen) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        menu.addEventListener('click', (event) => {
            event.stopPropagation();

            if (event.target.closest('a')) {
                closeMenu();
            }
        });

        document.addEventListener('click', (event) => {
            if (!document.body.classList.contains('menu-open')) {
                return;
            }

            const target = event.target;
            if (toggle.contains(target) || menu.contains(target)) {
                return;
            }

            closeMenu();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
                closeMenu();
                toggle.focus();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 900) {
                closeMenu();
            }
        });
    }

    if (!header || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let lastY = window.scrollY;
    let ticking = false;

    const updateHeader = () => {
        const y = window.scrollY;
        const pastFirstScreen = y > window.innerHeight;
        const scrollingDown = y > lastY + 2;
        const scrollingUp = y < lastY - 2;
        const menuOpen = document.body.classList.contains('menu-open');

        if (menuOpen || !pastFirstScreen || y < 8) {
            header.classList.remove('is-hidden');
        } else if (scrollingDown) {
            header.classList.add('is-hidden');
        } else if (scrollingUp) {
            header.classList.remove('is-hidden');
        }

        lastY = y;
        ticking = false;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                window.requestAnimationFrame(updateHeader);
                ticking = true;
            }
        },
        { passive: true }
    );
})();
