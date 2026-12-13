/**
 * Carrusel cinematográfico del Hero.
 *
 * - Avanza cada 7,5 s y pausa al interactuar, al salir de pantalla o al ocultar
 *   la pestaña.
 * - Carga el GIF de la escena activa y prepara el siguiente; si no carga, queda
 *   el poster. En móvil y con prefers-reduced-motion no se carga ningún GIF.
 * - No usa librerías ni secuestra el scroll.
 */
import { createHeroMedia } from './hero-media';
import { initHeroReveal } from './hero-reveal';

const FALLBACK_DURATION = 7500;

export function initHomeHero() {
    const hero = document.querySelector('[data-home-hero]');

    if (!hero) {
        return;
    }

    const slides = Array.from(hero.querySelectorAll('[data-hero-slide]'));
    const scenes = Array.from(hero.querySelectorAll('[data-hero-media]'));
    const fills = Array.from(hero.querySelectorAll('[data-hero-progress]'));
    const current = hero.querySelector('[data-hero-current]');
    const number = hero.querySelector('[data-hero-scene-number]');
    const label = hero.querySelector('[data-hero-scene-label]');
    const prev = hero.querySelector('[data-hero-prev]');
    const next = hero.querySelector('[data-hero-next]');
    const toggle = hero.querySelector('[data-hero-toggle]');
    const iconPause = hero.querySelector('[data-hero-icon-pause]');
    const iconPlay = hero.querySelector('[data-hero-icon-play]');
    const controls = hero.querySelector('.ob-hero__controls');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const wide = window.matchMedia('(min-width: 768px)');
    const duration = Number(hero.dataset.heroDuration) || FALLBACK_DURATION;

    let index = 0;
    let elapsed = 0;
    let startedAt = 0;
    let frame = 0;
    let userPaused = false;
    let hovering = false;
    let focused = false;
    let inView = hero.getBoundingClientRect().bottom > 0 && hero.getBoundingClientRect().top < window.innerHeight;
    let pageVisible = !document.hidden;

    const mediaLayer = createHeroMedia({ hero, scenes, motion, wide });

    const pad = (value) => String(value + 1).padStart(2, '0');
    const canAnimate = () => !motion.matches;

    const paintProgress = (value) => {
        fills.forEach((fill, i) => {
            fill.style.transform = i === index ? `scaleX(${Math.min(1, Math.max(0, value))})` : 'scaleX(0)';
        });
    };

    const shouldRun = () => canAnimate()
        && !userPaused
        && !hovering
        && !focused
        && inView
        && pageVisible;

    const stop = () => {
        if (frame) {
            window.cancelAnimationFrame(frame);
            frame = 0;
        }
    };

    const tick = (now) => {
        frame = 0;

        if (!shouldRun()) {
            return;
        }

        elapsed = now - startedAt;

        const progress = Math.min(1, elapsed / duration);
        paintProgress(progress);

        if (progress >= 0.55) {
            mediaLayer.ensure(scenes[(index + 1) % scenes.length]);
        }

        if (progress >= 1) {
            activate(index + 1);
            return;
        }

        frame = window.requestAnimationFrame(tick);
    };

    const start = () => {
        if (!shouldRun() || frame) {
            return;
        }

        startedAt = window.performance.now() - elapsed;
        mediaLayer.ensure(scenes[index]);
        frame = window.requestAnimationFrame(tick);
    };

    const setUserPaused = (value) => {
        userPaused = value;

        if (toggle) {
            toggle.setAttribute('aria-pressed', String(value));
            toggle.setAttribute('aria-label', value ? 'Reproducir carrusel' : 'Pausar carrusel');
        }

        iconPause?.classList.toggle('hidden', value);
        iconPlay?.classList.toggle('hidden', !value);
        hero.classList.toggle('is-paused', value);

        if (value) {
            stop();
            paintProgress(elapsed / duration);
            mediaLayer.freeze(scenes[index], { release: false });
            return;
        }

        focused = false;
        hovering = false;
        mediaLayer.ensure(scenes[index]);
        start();
    };

    const activate = (target, { manual = false } = {}) => {
        index = (target + slides.length) % slides.length;

        slides.forEach((slide, i) => {
            const active = i === index;
            slide.classList.toggle('is-active', active);
            slide.toggleAttribute('inert', !active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        scenes.forEach((scene, i) => {
            const active = i === index;
            scene.classList.toggle('is-active', active);

            if (!active) {
                mediaLayer.freeze(scene, { release: false });
            } else if (!manual && !userPaused) {
                mediaLayer.ensure(scene);
            }
        });

        if (current) {
            current.textContent = pad(index);
        }

        if (number) {
            number.textContent = pad(index);
        }

        if (label) {
            label.textContent = slides[index]?.dataset.heroLabel ?? '';
        }

        elapsed = 0;
        paintProgress(0);

        if (manual) {
            setUserPaused(true);
        } else {
            start();
        }
    };

    if (prev) {
        prev.addEventListener('click', () => activate(index - 1, { manual: true }));
    }

    if (next) {
        next.addEventListener('click', () => activate(index + 1, { manual: true }));
    }

    if (toggle) {
        toggle.addEventListener('click', () => setUserPaused(!userPaused));
    }

    controls?.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            activate(index - 1, { manual: true });
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            activate(index + 1, { manual: true });
        }
    });

    hero.addEventListener('mouseenter', () => {
        hovering = true;
        stop();
    });

    hero.addEventListener('mouseleave', () => {
        hovering = false;
        start();
    });

    hero.addEventListener('focusin', () => {
        focused = true;
        stop();
    });

    hero.addEventListener('focusout', (event) => {
        if (!hero.contains(event.relatedTarget)) {
            focused = false;
            start();
        }
    });

    let touchStartX = 0;
    let touchStartY = 0;

    hero.addEventListener('touchstart', (event) => {
        if (!(event.target instanceof Element) || event.target.closest('a, button') || event.touches.length !== 1) {
            touchStartX = 0;
            return;
        }

        touchStartX = event.touches[0].clientX;
        touchStartY = event.touches[0].clientY;
    }, { passive: true });

    hero.addEventListener('touchend', (event) => {
        if (!touchStartX || !event.changedTouches.length) {
            return;
        }

        const deltaX = event.changedTouches[0].clientX - touchStartX;
        const deltaY = event.changedTouches[0].clientY - touchStartY;
        touchStartX = 0;

        if (Math.abs(deltaX) > 48 && Math.abs(deltaX) > Math.abs(deltaY) * 1.4) {
            activate(index + (deltaX < 0 ? 1 : -1), { manual: true });
        }
    }, { passive: true });

    document.addEventListener('visibilitychange', () => {
        pageVisible = !document.hidden;

        if (pageVisible) {
            start();
        } else {
            stop();
            mediaLayer.freeze(scenes[index]);
        }
    });

    motion.addEventListener('change', () => {
        if (motion.matches) {
            stop();
            mediaLayer.freezeAll();
            toggle?.classList.add('hidden');
            return;
        }

        toggle?.classList.remove('hidden');
        start();
    });

    wide.addEventListener('change', () => {
        if (wide.matches) {
            mediaLayer.ensure(scenes[index]);
            return;
        }

        mediaLayer.freezeAll();
    });

    if (typeof IntersectionObserver !== 'undefined') {
        new IntersectionObserver((entries) => {
            inView = entries[0]?.isIntersecting ?? true;
            hero.classList.toggle('is-offscreen', !inView);

            if (inView) {
                start();
            } else {
                stop();
                mediaLayer.freeze(scenes[index]);
            }
        }, { threshold: 0.08 }).observe(hero);
    }

    hero.classList.add('is-ready');

    if (motion.matches) {
        toggle?.classList.add('hidden');
        paintProgress(0);
    } else {
        paintProgress(0);
        start();

        // El GIF de la primera escena espera a que el poster (LCP) pinte.
        window.setTimeout(() => {
            if (inView) {
                mediaLayer.ensure(scenes[index]);
            }
        }, 700);
    }

    initHeroReveal();
}
