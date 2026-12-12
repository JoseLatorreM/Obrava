/**
 * Filtro por área de la selección de la home.
 * La búsqueda por texto es nativa y consulta el catálogo completo.
 */
export function initHomeCatalog() {
    const root = document.querySelector('[data-catalog]');

    if (!root) {
        return;
    }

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
    }));

    if (!count || !empty) {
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

        if (activeCategory !== 'all') {
            url.searchParams.set('categoria', activeCategory);
        } else {
            url.searchParams.delete('categoria');
        }

        window.history.replaceState({}, '', url);
    };

    const applyFilters = ({ updateUrl = true } = {}) => {
        let visible = 0;

        cards.forEach(({ wrapper, category, rootCategory }) => {
            const show = activeCategory === 'all'
                || category === activeCategory
                || rootCategory === activeCategory;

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

    resetButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeCategory = 'all';
            syncChips();
            applyFilters();
        });
    });

    const initialCategory = new URLSearchParams(window.location.search).get('categoria');

    if (initialCategory && selectedCategoryIsValid(initialCategory)) {
        activeCategory = initialCategory;
    }

    syncChips();
    applyFilters({ updateUrl: false });
}
