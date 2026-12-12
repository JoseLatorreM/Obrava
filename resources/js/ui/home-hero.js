/**
 * Parallax moderado del hero de la home. Solo transforma capas y respeta
 * prefers-reduced-motion. No bloquea el scroll.
 */
export function initHomeHero() {
    const hero = document.querySelector('[data-home-hero]');

    if (!hero) {
        return;
    }

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (motion.matches) {
        return;
    }

    let ticking = false;

    const update = () => {
        const rect = hero.getBoundingClientRect();
        const progress = Math.min(1, Math.max(0, -rect.top / Math.max(1, rect.height)));

        hero.style.setProperty('--hero-progress', progress.toFixed(3));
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
    window.addEventListener('resize', onScroll, { passive: true });
    update();
}
