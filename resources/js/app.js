/**
 * OBRAVA.CL — interacciones de la home pública.
 * JavaScript vanilla, sin dependencias: menú móvil accesible y filtros del catálogo.
 */

const onReady = (callback) => {
    if (document.readyState !== 'loading') {
        callback();
        return;
    }

    document.addEventListener('DOMContentLoaded', callback, { once: true });
};

const normalizeText = (value) =>
    String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();

function initMobileMenu() {
    const toggle = document.querySelector('[data-mobile-menu-toggle]');
    const panel = document.getElementById('mobile-nav');

    if (!toggle || !panel) {
        return;
    }

    const iconOpen = toggle.querySelector('[data-menu-icon-open]');
    const iconClose = toggle.querySelector('[data-menu-icon-close]');

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        iconOpen?.classList.toggle('hidden', open);
        iconClose?.classList.toggle('hidden', !open);
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));

    panel.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (panel.hidden || !(event.target instanceof Element)) {
            return;
        }

        if (!event.target.closest('[data-site-header]')) {
            setOpen(false);
        }
    });

    const desktop = window.matchMedia('(min-width: 768px)');
    desktop.addEventListener('change', (event) => {
        if (event.matches && !panel.hidden) {
            setOpen(false);
        }
    });
}

function initHomeCatalog() {
    const root = document.querySelector('[data-catalog]');

    if (!root) {
        return;
    }

    const form = root.querySelector('[data-catalog-form]');
    const searchInput = root.querySelector('[data-catalog-search]');
    const grid = root.querySelector('[data-catalog-grid]');
    const count = root.querySelector('[data-catalog-count]');
    const empty = root.querySelector('[data-catalog-empty]');
    const chips = Array.from(root.querySelectorAll('[data-category-filter]'));
    const resetButtons = Array.from(root.querySelectorAll('[data-catalog-reset]'));
    const cards = Array.from(root.querySelectorAll('[data-product-card]')).map((card) => ({
        card,
        wrapper: card.closest('[data-card-reveal]') ?? card,
        category: card.dataset.category ?? '',
        haystack: normalizeText(card.dataset.search),
    }));

    if (!searchInput || !count || !empty) {
        return;
    }

    let activeCategory = 'all';

    const selectedCategoryIsValid = (slug) =>
        chips.some((chip) => chip.dataset.categoryFilter === slug);

    const syncChips = () => {
        chips.forEach((chip) => {
            chip.setAttribute(
                'aria-pressed',
                String((chip.dataset.categoryFilter ?? 'all') === activeCategory),
            );
        });
    };

    const syncUrl = () => {
        if (!window.history?.replaceState) {
            return;
        }

        const url = new URL(window.location.href);
        const term = searchInput.value.trim();

        if (term !== '') {
            url.searchParams.set('q', term);
        } else {
            url.searchParams.delete('q');
        }

        if (activeCategory !== 'all') {
            url.searchParams.set('categoria', activeCategory);
        } else {
            url.searchParams.delete('categoria');
        }

        window.history.replaceState({}, '', url);
    };

    const applyFilters = ({ updateUrl = true } = {}) => {
        const term = normalizeText(searchInput.value);
        let visible = 0;

        cards.forEach(({ wrapper, category, haystack }) => {
            const matchesText = term === '' || haystack.includes(term);
            const matchesCategory = activeCategory === 'all' || category === activeCategory;
            const show = matchesText && matchesCategory;

            wrapper.hidden = !show;

            if (show) {
                visible += 1;
            }
        });

        count.textContent = visible === 1 ? '1 producto' : `${visible} productos`;
        empty.hidden = visible !== 0;

        if (grid) {
            grid.hidden = visible === 0;
        }

        if (updateUrl) {
            syncUrl();
        }
    };

    const setCategory = (slug) => {
        activeCategory = selectedCategoryIsValid(slug) ? slug : 'all';
        syncChips();
        applyFilters();
    };

    chips.forEach((chip) => {
        chip.addEventListener('click', () => setCategory(chip.dataset.categoryFilter ?? 'all'));
    });

    searchInput.addEventListener('input', () => applyFilters());

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        applyFilters();
    });

    resetButtons.forEach((button) => {
        button.addEventListener('click', () => {
            searchInput.value = '';
            activeCategory = 'all';
            syncChips();
            applyFilters();
            searchInput.focus();
        });
    });

    const params = new URLSearchParams(window.location.search);
    const initialQuery = params.get('q');

    if (initialQuery) {
        searchInput.value = initialQuery;
    }

    const initialCategory = params.get('categoria');

    if (initialCategory && selectedCategoryIsValid(initialCategory)) {
        activeCategory = initialCategory;
    }

    syncChips();
    applyFilters({ updateUrl: false });
}

function initHeroCarousel() {
    const root = document.querySelector('[data-hero-carousel]');

    if (!root) {
        return;
    }

    const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
    const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
    const current = root.querySelector('[data-hero-current]');
    const prev = root.querySelector('[data-hero-prev]');
    const next = root.querySelector('[data-hero-next]');
    const pauseButton = root.querySelector('[data-hero-pause]');
    const live = root.querySelector('[data-hero-live]');

    if (slides.length < 2) {
        return;
    }

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const intervalMs = 9000;

    let active = 0;
    let timer = null;
    let userPaused = false;
    let hovered = false;

    const setLiveMode = (mode) => {
        live?.setAttribute('aria-live', mode);
    };

    const sync = () => {
        slides.forEach((slide, index) => {
            const isActive = index === active;

            slide.classList.toggle('is-active', isActive);
            slide.setAttribute('aria-hidden', String(!isActive));
            slide.inert = !isActive;

            slide.querySelectorAll('a, button').forEach((element) => {
                element.tabIndex = isActive ? 0 : -1;
            });
        });

        dots.forEach((dot, index) => {
            const isActive = index === active;

            dot.classList.toggle('is-active', isActive);
            dot.setAttribute('aria-current', String(isActive));
        });

        if (current) {
            current.textContent = String(active + 1).padStart(2, '0');
        }

        if (live) {
            live.textContent = `Diapositiva ${active + 1} de ${slides.length}`;
        }
    };

    const halt = () => {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    };

    const startTimer = () => {
        if (reduced || userPaused || hovered) {
            return;
        }

        halt();
        setLiveMode('off');
        timer = setInterval(() => {
            active = (active + 1) % slides.length;
            sync();
        }, intervalMs);
    };

    const setPaused = (value) => {
        userPaused = value;

        if (!pauseButton) {
            return;
        }

        pauseButton.dataset.paused = String(value);
        pauseButton.setAttribute('aria-pressed', String(value));
        pauseButton.setAttribute('aria-label', value ? 'Reanudar carrusel' : 'Pausar carrusel');
    };

    const go = (index) => {
        halt();
        active = (index + slides.length) % slides.length;
        sync();
        setLiveMode('polite');
        // Una interacción manual detiene el autoplay: WCAG 2.2.2.
        setPaused(true);
    };

    prev?.addEventListener('click', () => go(active - 1));
    next?.addEventListener('click', () => go(active + 1));

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => go(index));
    });

    pauseButton?.addEventListener('click', () => {
        if (userPaused) {
            setPaused(false);
            hovered = false;
            startTimer();
        } else {
            setPaused(true);
            halt();
            setLiveMode('polite');
        }
    });

    root.addEventListener('mouseenter', () => {
        hovered = true;
        halt();
    });

    root.addEventListener('mouseleave', () => {
        hovered = false;
        startTimer();
    });

    root.addEventListener('focusin', () => {
        hovered = true;
        halt();
    });

    root.addEventListener('focusout', () => {
        hovered = false;
        startTimer();
    });

    root.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
            return;
        }

        event.preventDefault();
        go(active + (event.key === 'ArrowRight' ? 1 : -1));
    });

    let touchStartX = null;

    root.addEventListener('touchstart', (event) => {
        touchStartX = event.changedTouches[0]?.clientX ?? null;
    }, { passive: true });

    root.addEventListener('touchend', (event) => {
        if (touchStartX === null) {
            return;
        }

        const delta = (event.changedTouches[0]?.clientX ?? touchStartX) - touchStartX;
        touchStartX = null;

        if (Math.abs(delta) < 40) {
            return;
        }

        go(active + (delta < 0 ? 1 : -1));
    }, { passive: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            halt();
        } else {
            startTimer();
        }
    });

    sync();

    if (reduced) {
        setPaused(true);
        setLiveMode('polite');
    } else {
        startTimer();
    }
}

onReady(() => {
    initMobileMenu();
    initHomeCatalog();
    initHeroCarousel();
});
