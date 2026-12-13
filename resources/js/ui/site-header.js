/**
 * Header público: mantiene la altura real disponible para el Hero y, solo en
 * la portada, cambia de transparente a sólido cuando el usuario se desplaza.
 */
export function initSiteHeader() {
    const header = document.querySelector('[data-site-header]');

    if (!header) {
        return;
    }

    const root = document.documentElement;

    const setHeight = () => {
        root.style.setProperty('--header-h', `${Math.round(header.getBoundingClientRect().height)}px`);
    };

    setHeight();

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(setHeight).observe(header);
    } else {
        window.addEventListener('resize', setHeight, { passive: true });
    }

    if (!document.body.classList.contains('is-home')) {
        return;
    }

    let ticking = false;

    const update = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 24);
        ticking = false;
    };

    const onScroll = () => {
        if (ticking) {
            return;
        }

        ticking = true;
        window.requestAnimationFrame(update);
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    update();
}
