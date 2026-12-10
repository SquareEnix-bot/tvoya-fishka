(() => {
    const storageKey = 'fishka-theme';
    const root = document.documentElement;
    const toggle = document.querySelector('[data-theme-toggle]');

    const getStoredTheme = () => {
        try {
            return localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    };

    const storeTheme = (theme) => {
        try {
            localStorage.setItem(storageKey, theme);
        } catch (error) {
            // Ignore storage failures.
        }
    };

    const getPreferredTheme = () => (getStoredTheme() === 'dark' ? 'dark' : 'light');

    const updateToggle = (theme) => {
        if (!toggle) {
            return;
        }

        const isDark = theme === 'dark';
        toggle.setAttribute('aria-checked', String(isDark));
        toggle.setAttribute(
            'aria-label',
            isDark ? 'Увімкнути світлу тему' : 'Увімкнути темну тему'
        );
    };

    const applyTheme = (theme, persist = false) => {
        root.dataset.theme = theme;
        updateToggle(theme);

        if (persist) {
            storeTheme(theme);
        }
    };

    applyTheme(getPreferredTheme());

    toggle?.addEventListener('click', () => {
        const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme, true);
    });
})();
