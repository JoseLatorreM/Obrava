/**
 * Carrusel del hero: pausa visible, puntos de navegación y respeto por
 * prefers-reduced-motion (WCAG 2.2.2).
 */
export function initHeroCarousel() {
    const root = document.querySelector('[data-hero-carousel]');

    if (!root) {
        return;
    }

    const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));

    if (slides.length < 2) {
        return;
    }

    const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
    const toggle = root.querySelector('[data-hero-toggle]');
    const iconPause = root.querySelector('[data-hero-icon-pause]');
    const iconPlay = root.querySelector('[data-hero-icon-play]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const intervalMs = 7000;
    let reduced = motion.matches;
    let active = 0;
    let timer = null;
    let userPaused = false;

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
            dot.classList.toggle('is-active', index === active);
            dot.setAttribute('aria-current', String(index === active));
        });
    };

    const syncToggle = () => {
        if (!toggle) {
            return;
        }

        const paused = userPaused || reduced;
        toggle.setAttribute('aria-pressed', String(paused));
        toggle.setAttribute('aria-label', paused ? 'Reanudar carrusel' : 'Pausar carrusel');
        toggle.classList.toggle('hidden', reduced);
        iconPause?.classList.toggle('hidden', paused);
        iconPlay?.classList.toggle('hidden', !paused);
    };

    const start = () => {
        if (reduced || userPaused || timer) {
            return;
        }

        timer = window.setInterval(() => {
            active = (active + 1) % slides.length;
            sync();
        }, intervalMs);
    };

    const stop = () => {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    };

    const goTo = (index, { fromUser = false } = {}) => {
        if (fromUser) {
            userPaused = true;
            syncToggle();
        }

        stop();
        active = (index + slides.length) % slides.length;
        sync();

        if (!userPaused && !reduced) {
            start();
        }
    };

    toggle?.addEventListener('click', () => {
        userPaused = !userPaused;
        syncToggle();

        if (userPaused) {
            stop();
        } else {
            start();
        }
    });

    dots.forEach((dot) => {
        dot.addEventListener('click', () => goTo(Number(dot.dataset.heroDot ?? 0), { fromUser: true }));
    });

    root.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') {
            stop();
        }
    });
    root.addEventListener('pointerleave', (event) => {
        if (event.pointerType === 'mouse' && !userPaused) {
            start();
        }
    });

    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', (event) => {
        if (!root.contains(event.relatedTarget) && !userPaused) {
            start();
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else if (!userPaused) {
            start();
        }
    });

    motion.addEventListener('change', (event) => {
        reduced = event.matches;

        if (reduced) {
            stop();
        } else if (!userPaused) {
            start();
        }

        syncToggle();
    });

    sync();
    syncToggle();
    start();
}
