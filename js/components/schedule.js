(() => {
    const ROOT_SELECTOR = '[data-schedule-root]';
    const WEEK_LINK_SELECTOR = '.home-schedule__controls a.icon-button[data-schedule-week]';
    const EVENT_OPEN_SELECTOR = '[data-event-open]';
    const prefersReducedMotion = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let loading = false;
    let requestId = 0;
    let bound = false;
    let detailsDialog = null;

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

    /** History URL for AJAX week changes — never touch the fragment (avoids scroll-to-#schedule). */
    const historyUrlFor = (url) => {
        const nextUrl = new URL(url, window.location.origin);
        return `${nextUrl.pathname}${nextUrl.search}`;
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

    const readEventPayload = (card) => {
        const tpl = card.querySelector('template[data-event-payload]');
        if (!tpl) {
            return null;
        }
        // <template> keeps markup in .content; .textContent is empty in Chromium.
        const raw = (
            (tpl.content && tpl.content.textContent) ||
            tpl.innerHTML ||
            tpl.textContent ||
            ''
        ).trim();
        if (!raw) {
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (err) {
            return null;
        }
    };

    const ensureDetailsDialog = () => {
        if (detailsDialog && detailsDialog.isConnected) {
            return detailsDialog;
        }

        const closeLabel = getRoot()?.getAttribute('data-event-close-label') || 'Close';
        const dialog = document.createElement('dialog');
        dialog.className = 'event-details';
        dialog.setAttribute('aria-labelledby', 'event-details-title');
        dialog.innerHTML = `
            <div class="event-details__panel">
                <header class="event-details__header">
                    <div class="event-details__meta">
                        <span class="event-details__time" data-event-details-time></span>
                        <span class="tag" data-event-details-tag hidden></span>
                    </div>
                    <button type="button" class="event-details__close" data-event-details-close aria-label="">
                        <span aria-hidden="true">×</span>
                    </button>
                </header>
                <h2 id="event-details-title" class="event-details__title" data-event-details-title></h2>
                <p class="event-details__accent tag tag--accent" data-event-details-accent hidden></p>
                <div class="event-details__body" data-event-details-body></div>
            </div>
        `;
        const closeBtn = dialog.querySelector('[data-event-details-close]');
        if (closeBtn) {
            closeBtn.setAttribute('aria-label', closeLabel);
        }

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.querySelector('[data-event-details-close]')?.addEventListener('click', () => {
            dialog.close();
        });

        document.body.appendChild(dialog);
        detailsDialog = dialog;
        return dialog;
    };

    const hasDetailsContent = (html) => {
        const plain = String(html || '')
            .replace(/<[^>]*>/g, ' ')
            .replace(/&nbsp;/gi, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        return plain !== '';
    };

    const openEventDetails = (trigger) => {
        const card = trigger.closest('.event-card') || trigger;
        const payload = readEventPayload(card);
        if (!payload || !hasDetailsContent(payload.content)) {
            return;
        }

        const dialog = ensureDetailsDialog();
        const titleEl = dialog.querySelector('[data-event-details-title]');
        const timeEl = dialog.querySelector('[data-event-details-time]');
        const tagEl = dialog.querySelector('[data-event-details-tag]');
        const accentEl = dialog.querySelector('[data-event-details-accent]');
        const bodyEl = dialog.querySelector('[data-event-details-body]');

        if (titleEl) {
            titleEl.textContent = payload.title || '';
        }
        if (timeEl) {
            timeEl.textContent = payload.time || '';
        }
        if (tagEl) {
            const tag = String(payload.tag || '').trim();
            tagEl.textContent = tag;
            tagEl.hidden = tag === '';
        }
        if (accentEl) {
            const accent = String(payload.accent || '').trim();
            accentEl.textContent = accent;
            accentEl.hidden = accent === '';
        }
        if (bodyEl) {
            bodyEl.innerHTML = payload.content || '';
        }

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    };

    /**
     * Update the live #schedule section in place.
     * Replacing the node while location.hash === #schedule makes browsers scroll to it.
     */
    const applyScheduleMarkup = (liveRoot, nextRoot) => {
        const panel = liveRoot.querySelector('[data-schedule-panel]');
        const panelHeight = panel ? panel.getBoundingClientRect().height : 0;

        Array.from(liveRoot.attributes).forEach((attr) => {
            if (!nextRoot.hasAttribute(attr.name)) {
                liveRoot.removeAttribute(attr.name);
            }
        });
        Array.from(nextRoot.attributes).forEach((attr) => {
            liveRoot.setAttribute(attr.name, attr.value);
        });

        liveRoot.replaceChildren(...Array.from(nextRoot.cloneNode(true).childNodes));

        const nextPanel = liveRoot.querySelector('[data-schedule-panel]');
        if (nextPanel && panelHeight > 0) {
            nextPanel.style.minHeight = `${panelHeight / 16}rem`;
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    if (nextPanel.isConnected) {
                        nextPanel.style.minHeight = '';
                    }
                });
            });
        }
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

            applyScheduleMarkup(liveRoot, nextRoot);
            settleRoot(liveRoot);

            if (updateHistory) {
                window.history.pushState(
                    {
                        scheduleWeek: true,
                        week: weekFromUrl(url),
                    },
                    '',
                    historyUrlFor(url)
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

    const onEventOpen = (event) => {
        const card = event.target.closest(EVENT_OPEN_SELECTOR);
        if (!card || !getRoot()?.contains(card)) {
            return;
        }

        if (event.defaultPrevented || event.button !== 0) {
            return;
        }

        event.preventDefault();
        openEventDetails(card);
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

        // Do not force #schedule — fragment changes scroll the page.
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

        const week = displayedWeek(root);
        if (!window.history.state || !window.history.state.scheduleWeek) {
            // Keep the current URL (including any existing hash) as-is.
            window.history.replaceState(
                { scheduleWeek: true, week },
                '',
                `${window.location.pathname}${window.location.search}${window.location.hash}`
            );
        }
    };

    const bind = () => {
        if (bound) {
            initRoot();
            return;
        }

        bound = true;
        document.addEventListener('click', onWeekClick);
        document.addEventListener('click', onEventOpen);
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
