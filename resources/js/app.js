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
        rootCategory: card.dataset.categoryRoot ?? '',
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

        cards.forEach(({ wrapper, category, rootCategory, haystack }) => {
            const matchesText = term === '' || haystack.includes(term);
            const matchesCategory = activeCategory === 'all'
                || category === activeCategory
                || rootCategory === activeCategory;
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

    // Subcategorías de cada área: se abren con hover en escritorio y con
    // clic/teclado en cualquier dispositivo. El hover se filtra por tipo de
    // puntero para no abrir el panel al tocar o hacer scroll en táctil.
    const categoryMenus = Array.from(root.querySelectorAll('[data-category-menu]'));
    const isMousePointer = (event) => event.pointerType === 'mouse';

    // Mantiene el panel dentro del viewport: lo abre hacia arriba si no cabe
    // abajo y limita su alto para que siempre sea visible y navegable.
    const positionMenu = (menu) => {
        const trigger = menu.querySelector('[data-category-menu-trigger]');
        const panel = menu.querySelector('[data-category-menu-panel]');

        if (! trigger || ! panel) {
            return;
        }

        const margin = 16;
        const width = Math.min(256, window.innerWidth - margin * 2);
        const triggerRect = trigger.getBoundingClientRect();
        const left = Math.max(margin, Math.min(triggerRect.left, window.innerWidth - margin - width));

        panel.style.width = `${width}px`;
        panel.style.left = `${left - triggerRect.left}px`;
        panel.style.maxHeight = 'none';

        const panelHeight = panel.offsetHeight;
        const spaceBelow = window.innerHeight - triggerRect.bottom - margin;
        const spaceAbove = triggerRect.top - margin;
        const openUp = panelHeight > spaceBelow && spaceAbove > spaceBelow;

        panel.classList.toggle('top-full', ! openUp);
        panel.classList.toggle('bottom-full', openUp);
        panel.classList.toggle('pt-2', ! openUp);
        panel.classList.toggle('pb-2', openUp);

        panel.style.maxHeight = `${Math.max(160, openUp ? spaceAbove : spaceBelow)}px`;
        panel.style.overflowY = 'auto';
    };

    const setMenuOpen = (menu, open) => {
        const trigger = menu.querySelector('[data-category-menu-trigger]');
        const panel = menu.querySelector('[data-category-menu-panel]');

        if (! trigger || ! panel) {
            return;
        }

        if (open) {
            panel.hidden = false;
            positionMenu(menu);
        } else {
            panel.hidden = true;
        }

        trigger.setAttribute('aria-expanded', String(open));
    };

    const closeCategoryMenus = (keep = null) => {
        categoryMenus.forEach((menu) => {
            if (menu !== keep) {
                setMenuOpen(menu, false);
            }
        });
    };

    categoryMenus.forEach((menu) => {
        const trigger = menu.querySelector('[data-category-menu-trigger]');
        const panel = menu.querySelector('[data-category-menu-panel]');

        if (! trigger || ! panel) {
            return;
        }

        trigger.addEventListener('click', () => {
            closeCategoryMenus(menu);
            setMenuOpen(menu, true);
        });

        menu.addEventListener('pointerenter', (event) => {
            if (! isMousePointer(event)) {
                return;
            }

            closeCategoryMenus(menu);
            setMenuOpen(menu, true);
        });

        menu.addEventListener('pointerleave', (event) => {
            if (isMousePointer(event)) {
                setMenuOpen(menu, false);
            }
        });

        menu.addEventListener('focusout', (event) => {
            if (! menu.contains(event.relatedTarget)) {
                setMenuOpen(menu, false);
            }
        });

        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && ! panel.hidden) {
                setMenuOpen(menu, false);
                trigger.focus();
            }
        });
    });

    document.addEventListener('click', (event) => {
        categoryMenus.forEach((menu) => {
            if (! menu.contains(event.target)) {
                setMenuOpen(menu, false);
            }
        });
    });

    window.addEventListener('resize', () => {
        categoryMenus.forEach((menu) => {
            const panel = menu.querySelector('[data-category-menu-panel]');

            if (panel && ! panel.hidden) {
                positionMenu(menu);
            }
        });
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

    if (slides.length < 2) {
        return;
    }

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const intervalMs = 3000;

    let active = 0;
    let timer = null;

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
    };

    const start = () => {
        if (reduced || timer) {
            return;
        }

        timer = setInterval(() => {
            active = (active + 1) % slides.length;
            sync();
        }, intervalMs);
    };

    const stop = () => {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    };

    sync();

    if (reduced) {
        return;
    }

    start();

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });
}

onReady(() => {
    initMobileMenu();
    initHomeCatalog();
    initHeroCarousel();
});
