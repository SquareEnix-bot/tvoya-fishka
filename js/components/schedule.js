(() => {
    const ROOT_SELECTOR = '[data-schedule-root]';
    const WEEK_LINK_SELECTOR = '.home-schedule__controls a.icon-button[data-schedule-week]';
    const prefersReducedMotion = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let loading = false;
    let requestId = 0;

    const getRoot = () => document.querySelector(ROOT_SELECTOR);

    const setLoading = (root, isLoading) => {
        if (!root) {
            return;
        }

        root.classList.toggle('is-loading', isLoading);
        root.setAttribute('aria-busy', isLoading ? 'true' : 'false');

        root.querySelectorAll(WEEK_LINK_SELECTOR).forEach((link) => {
            if (isLoading) {
                link.setAttribute('aria-disabled', 'true');
                link.setAttribute('tabindex', '-1');
            } else {
                link.removeAttribute('aria-disabled');
                link.removeAttribute('tabindex');
            }
        });
    };

    const waitForFade = (ms) =>
        new Promise((resolve) => {
            window.setTimeout(resolve, ms);
        });

    const swapSchedule = async (url, { updateHistory = true } = {}) => {
        const root = getRoot();
        if (!root || loading) {
            return;
        }

        loading = true;
        const currentRequest = ++requestId;
        setLoading(root, true);

        const fadeMs = prefersReducedMotion() ? 0 : 160;
        if (fadeMs) {
            await waitForFade(fadeMs);
        }

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(`Schedule fetch failed: ${response.status}`);
            }

            const html = await response.text();
            if (currentRequest !== requestId) {
                return;
            }

            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextRoot = doc.querySelector(ROOT_SELECTOR);

            if (!nextRoot) {
                throw new Error('Schedule markup missing in response');
            }

            const liveRoot = getRoot();
            if (!liveRoot) {
                throw new Error('Live schedule root missing');
            }

            liveRoot.replaceWith(nextRoot);
            const swapped = getRoot();
            if (swapped) {
                swapped.classList.remove('is-loading');
                swapped.setAttribute('aria-busy', 'false');
            }

            if (updateHistory) {
                const nextUrl = new URL(url, window.location.origin);
                if (!nextUrl.hash) {
                    nextUrl.hash = 'schedule';
                }
                window.history.pushState({ scheduleWeek: true }, '', nextUrl.toString());
            }
        } catch (error) {
            window.location.assign(url);
        } finally {
            if (currentRequest === requestId) {
                loading = false;
                const liveRoot = getRoot();
                if (liveRoot) {
                    setLoading(liveRoot, false);
                }
            }
        }
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest(WEEK_LINK_SELECTOR);
        if (!link || !getRoot()?.contains(link)) {
            return;
        }

        if (event.defaultPrevented || event.button !== 0) {
            return;
        }

        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();

        if (loading || link.getAttribute('aria-disabled') === 'true') {
            return;
        }

        swapSchedule(link.href, { updateHistory: true });
    });

    window.addEventListener('popstate', () => {
        if (!getRoot()) {
            return;
        }

        const url = new URL(window.location.href);
        if (!url.hash) {
            url.hash = 'schedule';
        }

        swapSchedule(url.toString(), { updateHistory: false });
    });
})();
