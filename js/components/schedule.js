(() => {
    const ROOT_SELECTOR = '[data-schedule-root]';
    const WEEK_LINK_SELECTOR = '.home-schedule__controls a.icon-button[data-schedule-week]';
    const prefersReducedMotion = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let loading = false;
    let requestId = 0;
    let bound = false;

    const getRoot = () => document.querySelector(ROOT_SELECTOR);

    const isoMonday = (date = new Date()) => {
        const local = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        const dow = local.getDay(); // 0 Sun … 6 Sat
        const offset = dow === 0 ? -6 : 1 - dow;
        local.setDate(local.getDate() + offset);

        const y = local.getFullYear();
        const m = String(local.getMonth() + 1).padStart(2, '0');
        const d = String(local.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const weekFromUrl = (url) => {
        const parsed = new URL(url, window.location.origin);
        const raw = parsed.searchParams.get('schedule_week');
        if (raw && /^\d{4}-\d{2}-\d{2}$/.test(raw)) {
            return raw;
        }
        return isoMonday();
    };

    const displayedWeek = (root) => root?.getAttribute('data-week-start') || '';

    const needsSwap = (url) => {
        const root = getRoot();
        if (!root) {
            return false;
        }
        return weekFromUrl(url) !== displayedWeek(root);
    };

    const syncNavDisabled = (root, { forceAllDisabled = false } = {}) => {
        if (!root) {
            return;
        }

        const canPrev = root.getAttribute('data-can-prev') !== '0';
        const canNext = root.getAttribute('data-can-next') !== '0';

        root.querySelectorAll(WEEK_LINK_SELECTOR).forEach((link) => {
            const dir = link.getAttribute('data-schedule-dir');
            const enabled = forceAllDisabled
                ? false
                : dir === 'next'
                    ? canNext
                    : canPrev;

            if (enabled) {
                link.removeAttribute('aria-disabled');
                link.removeAttribute('tabindex');
            } else {
                link.setAttribute('aria-disabled', 'true');
                link.setAttribute('tabindex', '-1');
            }
        });
    };

    const setLoaderVisible = (root, isVisible) => {
        const loader = root?.querySelector('[data-schedule-loader]');
        if (!loader) {
            return;
        }

        if (isVisible) {
            loader.hidden = false;
            loader.setAttribute('aria-hidden', 'false');
        } else {
            loader.hidden = true;
            loader.setAttribute('aria-hidden', 'true');
        }
    };

    const setLoading = (root, isLoading) => {
        if (!root) {
            return;
        }

        root.classList.toggle('is-loading', isLoading);
        root.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        setLoaderVisible(root, isLoading);
        syncNavDisabled(root, { forceAllDisabled: isLoading });
    };

    const waitForFade = (ms) =>
        new Promise((resolve) => {
            window.setTimeout(resolve, ms);
        });

    const settleRoot = (root) => {
        if (!root) {
            return;
        }

        root.classList.remove('is-loading');
        root.setAttribute('aria-busy', 'false');
        setLoaderVisible(root, false);
        syncNavDisabled(root);
    };

    const swapSchedule = async (url, { updateHistory = true } = {}) => {
        const root = getRoot();
        if (!root || loading) {
            return;
        }

        if (!needsSwap(url)) {
            settleRoot(root);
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
            settleRoot(getRoot());

            if (updateHistory) {
                const nextUrl = new URL(url, window.location.origin);
                if (!nextUrl.hash) {
                    nextUrl.hash = 'schedule';
                }
                window.history.pushState(
                    {
                        scheduleWeek: true,
                        week: nextUrl.searchParams.get('schedule_week') || displayedWeek(getRoot()),
                    },
                    '',
                    nextUrl.toString()
                );
            }
        } catch (error) {
            window.location.assign(url);
        } finally {
            if (currentRequest === requestId) {
                loading = false;
                settleRoot(getRoot());
            }
        }
    };

    const onWeekClick = (event) => {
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
    };

    const onPopState = () => {
        if (!getRoot()) {
            return;
        }

        const url = new URL(window.location.href);
        if (!needsSwap(url)) {
            settleRoot(getRoot());
            return;
        }

        if (!url.hash) {
            url.hash = 'schedule';
        }

        swapSchedule(url.toString(), { updateHistory: false });
    };

    const onPageShow = (event) => {
        const root = getRoot();
        if (!root) {
            return;
        }

        // Invalidate in-flight work; BFCache restore already has the right markup.
        requestId += 1;
        loading = false;
        settleRoot(root);

        if (event.persisted) {
            return;
        }
    };

    const initRoot = () => {
        const root = getRoot();
        if (!root) {
            return;
        }

        settleRoot(root);

        const url = new URL(window.location.href);
        const week = displayedWeek(root);
        if (!window.history.state || !window.history.state.scheduleWeek) {
            window.history.replaceState({ scheduleWeek: true, week }, '', url.toString());
        }
    };

    const bind = () => {
        if (bound) {
            initRoot();
            return;
        }

        bound = true;
        document.addEventListener('click', onWeekClick);
        window.addEventListener('popstate', onPopState);
        window.addEventListener('pageshow', onPageShow);
        initRoot();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind, { once: true });
    } else {
        bind();
    }
})();
