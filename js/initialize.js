function throttle(func, delay) {
    let timeout;
    return function () {
        const context = this;
        if (!timeout) {
            func.apply(context, arguments);
            timeout = setTimeout(() => {
                timeout = null;
            }, delay);
        }
    };
}

function debounce(func, wait) {
    let timeout;
    return function () {
        const context = this;
        const args = arguments;
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(context, args), wait);
    };
}

const HEADER_MOBILE_BREAKPOINT = 1280;
const HEADER_MOBILE_MEDIA_QUERY = `(max-width: ${HEADER_MOBILE_BREAKPOINT - 1}px)`;
const HEADER_DESKTOP_MEDIA_QUERY = `(min-width: ${HEADER_MOBILE_BREAKPOINT}px)`;
const HEADER_MOBILE_OFFSET_DELAYS_MS = [100, 300, 600];

let scheduleHeaderMobileOffsetUpdate = null;

function isHeaderMobileView() {
    return window.matchMedia(HEADER_MOBILE_MEDIA_QUERY).matches;
}

function isHeaderDesktopView() {
    return window.matchMedia(HEADER_DESKTOP_MEDIA_QUERY).matches;
}

document.addEventListener('DOMContentLoaded', () => {
    // Sync mobile menu offset with visible header height.
    initHeaderMobileOffset();

    // Initialize mobile header menu.
    initHeaderMobileMenu();

    // Initialize mobile menu accordions.
    initMobileMenuAccordions();

    // Initialize desktop main menu flyouts.
    initMainMenuFlyouts();

    // Update desktop main menu flyout bounds.
    // initMainMenuFlyoutBounds();

    // Update main menu flyout width.
    // initMainMenuFlyoutWidth();

    initMainMenuFlyoutWidthFromMenu();

    // Initialize header search panel.
    initHeaderSearch();

    // Initialize search page clear button.
    initSearchPageClear();

    // Init scroll to top button.
    initScrollToTop();

    // Init scroll reveal animations.
    if (!isBlockEditorEnvironment()) {
        initRevealAnimations();
    }
});

/**
 * Detect Gutenberg block editor canvas.
 */
function isBlockEditorEnvironment() {
    const body = document.body;

    if (!body) {
        return false;
    }

    return Boolean(
        window.wp?.blockEditor
        || body.classList.contains('block-editor-page')
        || body.classList.contains('block-editor-iframe__body')
        || document.documentElement.classList.contains('block-editor-iframe__html')
        || document.querySelector('.editor-styles-wrapper')
    );
}


/**
 * Keeps the mobile menu overlay offset in sync with the visible header height.
 */
function initHeaderMobileOffset() {
    const header = document.querySelector('[data-main-header]');

    if (!header) {
        return;
    }

    const measureHeaderOffset = () => {
        if (!isHeaderMobileView()) {
            header.style.removeProperty('--header-mobile-offset');
            return;
        }

        // Use layout height, not viewport coordinates — getBoundingClientRect().bottom
        // shrinks when the page is scrolled and ignores late layout shifts.
        const offset = Math.ceil(header.offsetHeight);

        if (offset > 0) {
            header.style.setProperty('--header-mobile-offset', `${offset}px`);
        }
    };

    scheduleHeaderMobileOffsetUpdate = () => {
        requestAnimationFrame(() => {
            measureHeaderOffset();
            requestAnimationFrame(measureHeaderOffset);
        });
    };

    scheduleHeaderMobileOffsetUpdate();

    window.addEventListener('resize', debounce(scheduleHeaderMobileOffsetUpdate, 150));
    window.addEventListener('load', scheduleHeaderMobileOffsetUpdate);

    if (document.fonts?.ready) {
        document.fonts.ready.then(scheduleHeaderMobileOffsetUpdate).catch(() => {});
    }

    if (typeof ResizeObserver !== 'undefined') {
        const resizeObserver = new ResizeObserver(debounce(scheduleHeaderMobileOffsetUpdate, 50));
        resizeObserver.observe(header);
    }

    HEADER_MOBILE_OFFSET_DELAYS_MS.forEach((delay) => {
        window.setTimeout(scheduleHeaderMobileOffsetUpdate, delay);
    });
}


/**
 * Handles opening and closing of the mobile header menu.
 */
function initHeaderMobileMenu() {
    const burger = document.querySelector('[data-header-burger]');
    const menu = document.querySelector('[data-header-mobile]');

    if (!burger || !menu) {
        return;
    }

    burger.addEventListener('click', () => {
        const isOpen = menu.classList.contains('is-open');

        if (!isOpen && typeof scheduleHeaderMobileOffsetUpdate === 'function') {
            scheduleHeaderMobileOffsetUpdate();
        }

        menu.classList.toggle('is-open', !isOpen);
        burger.classList.toggle('is-open', !isOpen);
        burger.setAttribute('aria-expanded', String(!isOpen));

        document.body.classList.toggle('is-mobile-menu-open', !isOpen);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.classList.contains('is-open')) {
            return;
        }

        menu.classList.remove('is-open');
        burger.classList.remove('is-open');
        burger.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('is-mobile-menu-open');
    });
}

/**
 * Handles accordion behavior for mobile main menu items.
 */
function initMobileMenuAccordions() {
    const mobileMenu = document.querySelector('[data-header-mobile]');

    if (!mobileMenu) {
        return;
    }

    const parentItems = mobileMenu.querySelectorAll(
        '.main-menu__item--parent, .main-menu__subitem--parent'
    );

    if (!parentItems.length) {
        return;
    }

    parentItems.forEach((item) => {
        const link = item.querySelector(':scope > a');
        const panel = item.querySelector(':scope > .main-menu__dropdown, :scope > .main-menu__flyout');

        if (!link || !panel) {
            return;
        }

        link.setAttribute('aria-expanded', 'false');

        link.addEventListener('click', (event) => {
            if (!isHeaderMobileView()) {
                return;
            }

            event.preventDefault();

            const isOpen = item.classList.contains('is-open');

            closeSiblingMobileMenuItems(item);

            item.classList.toggle('is-open', !isOpen);
            link.setAttribute('aria-expanded', String(!isOpen));
        });
    });
}

/**
 * Closes sibling accordion items on the same menu level.
 */
function closeSiblingMobileMenuItems(currentItem) {
    const parentList = currentItem.parentElement;

    if (!parentList) {
        return;
    }

    const openItems = parentList.querySelectorAll(':scope > .is-open');

    openItems.forEach((item) => {
        if (item === currentItem) {
            return;
        }

        const link = item.querySelector(':scope > a');

        item.classList.remove('is-open');

        if (link) {
            link.setAttribute('aria-expanded', 'false');
        }
    });
}

/**
 * Handles second-level desktop menu flyouts.
 */
function initMainMenuFlyouts() {
    const menus = document.querySelectorAll('.main-menu');

    if (!menus.length) {
        return;
    }

    menus.forEach((menu) => {
        const parentItems = menu.querySelectorAll('.main-menu__subitem--parent');

        if (!parentItems.length) {
            return;
        }

        parentItems.forEach((item) => {
            item.addEventListener('mouseenter', () => {
                if (!isHeaderDesktopView()) {
                    return;
                }

                closeMainMenuFlyouts(menu, item);
                item.classList.add('is-open');
            });
        });

        menu.addEventListener('mouseleave', () => {
            if (!isHeaderDesktopView()) {
                return;
            }

            closeMainMenuFlyouts(menu);
        });
    });
}

/**
 * Closes all second-level menu flyouts except the optional current item.
 */
function closeMainMenuFlyouts(menu, currentItem = null) {
    const openItems = menu.querySelectorAll('.main-menu__subitem--parent.is-open');

    openItems.forEach((item) => {
        if (item === currentItem) {
            return;
        }

        item.classList.remove('is-open');
    });
}

/**
 * Calculates flyout right offset so it ends at the header right edge.
 */
function initMainMenuFlyoutBounds() {
    const header = document.querySelector('[data-main-header]');
    const dropdowns = [...document.querySelectorAll('.main-menu .main-menu__dropdown')]
        .filter((dropdown) => dropdown.querySelector('.main-menu__flyout'));

    const safeOffset = 0;
    // const safeOffset = 1;

    if (!header || !dropdowns.length) {
        return;
    }

    function updateFlyoutBounds() {
        if (!isHeaderDesktopView()) {
            return;
        }

        const headerRect = header.getBoundingClientRect();

        dropdowns.forEach((dropdown) => {
            const dropdownRect = dropdown.getBoundingClientRect();
            const rightOffset = dropdownRect.right - headerRect.right + safeOffset;

            dropdown.style.setProperty('--flyout-right', `${rightOffset}px`);
        });
    }

    updateFlyoutBounds();

    window.addEventListener('resize', debounce(updateFlyoutBounds, 150));
}

/**
 * Calculates flyout width so the second-level menu panel ends at the header right edge.
 */
function initMainMenuFlyoutWidth() {
    const header = document.querySelector('[data-main-header]');
    const dropdowns = [...document.querySelectorAll('.main-menu .main-menu__dropdown')]
        .filter((dropdown) => dropdown.querySelector('.main-menu__flyout'));

    const safeOffset = 0;

    if (!header || !dropdowns.length) {
        return;
    }

    function updateFlyoutWidth() {
        if (!isHeaderDesktopView()) {
            dropdowns.forEach((dropdown) => {
                dropdown.style.removeProperty('--flyout-width');
            });

            return;
        }

        const headerRect = header.getBoundingClientRect();

        dropdowns.forEach((dropdown) => {
            const dropdownRect = dropdown.getBoundingClientRect();
            const flyoutWidth = headerRect.right - dropdownRect.left - safeOffset;

            dropdown.style.setProperty('--flyout-width', `${Math.max(flyoutWidth, 0)}px`);
        });
    }

    updateFlyoutWidth();

    window.addEventListener('resize', debounce(updateFlyoutWidth, 150));
    window.addEventListener('load', updateFlyoutWidth);
}

/**
 * Calculates flyout width from the main menu left edge to the header right edge.
 *
 * The dropdown is positioned relative to the main menu, so this avoids Safari
 * inconsistencies with absolutely positioned dropdown coordinates.
 */
function initMainMenuFlyoutWidthFromMenu() {
    const header = document.querySelector('[data-main-header]');
    const mainMenu = document.querySelector('.main-menu');
    const dropdowns = [...document.querySelectorAll('.main-menu .main-menu__dropdown')]
        .filter((dropdown) => dropdown.querySelector('.main-menu__flyout'));

    const safeOffset = 0;

    if (!header || !mainMenu || !dropdowns.length) {
        return;
    }

    function updateFlyoutWidth() {
        if (!isHeaderDesktopView()) {
            dropdowns.forEach((dropdown) => {
                dropdown.style.removeProperty('--flyout-width');
            });

            return;
        }

        const headerRect = header.getBoundingClientRect();
        const mainMenuRect = mainMenu.getBoundingClientRect();
        const flyoutWidth = headerRect.right - mainMenuRect.left - safeOffset;

        dropdowns.forEach((dropdown) => {
            dropdown.style.setProperty('--flyout-width', `${Math.max(flyoutWidth, 0)}px`);
        });
    }

    updateFlyoutWidth();

    window.addEventListener('resize', debounce(updateFlyoutWidth, 150));

    window.addEventListener('load', () => {
        updateFlyoutWidth();
        setTimeout(updateFlyoutWidth, 300);
    });

    if (document.fonts) {
        document.fonts.ready.then(updateFlyoutWidth);
    }
}

/**
 * Handles opening and closing of the header search panel.
 */
function initHeaderSearch() {
    const triggers = document.querySelectorAll('[data-header-search-trigger]');
    const panel = document.querySelector('[data-header-search-panel]');
    const closeButtons = document.querySelectorAll('[data-header-search-close]');
    const input = document.querySelector('[data-header-search-input]');
    const clearButton = document.querySelector('[data-header-search-clear]');

    if (!triggers.length || !panel) {
        return;
    }

    function openSearch() {
        panel.hidden = false;

        requestAnimationFrame(() => {
            panel.classList.add('is-open');
            document.body.classList.add('is-search-open');

            triggers.forEach((trigger) => {
                trigger.setAttribute('aria-expanded', 'true');
            });

            if (input) {
                input.focus();
            }
        });
    }

    function closeSearch() {
        panel.classList.remove('is-open');
        document.body.classList.remove('is-search-open');

        triggers.forEach((trigger) => {
            trigger.setAttribute('aria-expanded', 'false');
        });

        setTimeout(() => {
            if (!panel.classList.contains('is-open')) {
                panel.hidden = true;
            }
        }, 250);
    }

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();

            const isOpen = panel.classList.contains('is-open');

            if (isOpen) {
                closeSearch();
                return;
            }

            openSearch();
        });
    });

    panel.addEventListener('click', (event) => {
        event.stopPropagation();
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeSearch);
    });

    if (clearButton && input) {
        clearButton.addEventListener('click', () => {
            input.value = '';
            input.focus();
        });
    }

    document.addEventListener('click', () => {
        if (!panel.classList.contains('is-open')) {
            return;
        }

        closeSearch();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !panel.classList.contains('is-open')) {
            return;
        }

        closeSearch();
    });
}

/**
 * Handles clearing the search input on the search results page.
 */
function initSearchPageClear() {
    document.querySelectorAll('.search-page__field').forEach((field) => {
        const input = field.querySelector('.search-page__input');
        const clearButton = field.querySelector('.search-page__clear');

        if (!input || !clearButton) {
            return;
        }

        clearButton.addEventListener('click', () => {
            input.value = '';
            input.focus();
        });
    });
}

/**
 * Initializes smooth scroll to the top of the page.
 */
function initScrollToTop() {
    const button = document.querySelector('[data-scroll-to-top]');

    if (!button) {
        return;
    }

    button.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth',
        });
    });
}

/**
 * Scroll reveal animations (.reveal / .anim).
 */
function initRevealAnimations() {
    const ioCallback = (entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('is-in');
            observer.unobserve(entry.target);
        });
    };

    const ioDefault = ('IntersectionObserver' in window)
        ? new IntersectionObserver(ioCallback, {
            root: null,
            rootMargin: '0px 0px -10% 0px',
            threshold: 0.1,
        })
        : null;

    const ioEarly = ('IntersectionObserver' in window)
        ? new IntersectionObserver(ioCallback, {
            root: null,
            rootMargin: '0px',
            threshold: 0,
        })
        : null;

    const getObserverForSection = (section) => {
        const isEarly = section.classList.contains('reveal--early')
            || section.hasAttribute('data-io-early');

        return isEarly ? ioEarly : ioDefault;
    };

    const prepareSection = (section) => {
        const stagger = parseInt(section.getAttribute('data-stagger') || '200', 10);
        const items = section.querySelectorAll('.anim');

        items.forEach((element, index) => {
            const base = parseInt(element.getAttribute('data-delay') || '0', 10);
            const total = (index * stagger) + base;

            element.style.setProperty('--d', `${total}ms`);
        });
    };

    const enterSection = (section) => {
        section.classList.add('is-in');
    };

    const scan = (root = document) => {
        root.querySelectorAll('.reveal:not([data-ready])').forEach((section) => {
            section.setAttribute('data-ready', '');
            prepareSection(section);

            const observer = getObserverForSection(section);

            if (observer) {
                observer.observe(section);
                return;
            }

            enterSection(section);
        });
    };

    window.revealScan = (root) => scan(root || document);

    scan();

    const mutationObserver = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }

                if (node.matches?.('.reveal')) {
                    node.removeAttribute('data-ready');
                    scan(node.parentNode || document);
                    return;
                }

                const section = node.closest?.('.reveal');

                if (section) {
                    prepareSection(section);
                }

                node.querySelectorAll?.('.reveal').forEach((revealNode) => {
                    revealNode.removeAttribute('data-ready');
                    scan(revealNode.parentNode || document);
                });
            });
        });
    });

    mutationObserver.observe(document.documentElement, {
        childList: true,
        subtree: true,
    });
}