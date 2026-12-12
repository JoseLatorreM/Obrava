/**
 * En la home el chat flotante aparece al bajar para no tapar el CTA del hero.
 */
export function initBravoLauncher() {
    const launcher = document.querySelector('[data-bravo-launcher]');

    if (!launcher) {
        return;
    }

    if (!document.body.classList.contains('is-home')) {
        launcher.classList.add('is-visible');
        return;
    }

    let ticking = false;
    const threshold = 220;

    const sync = () => {
        launcher.classList.toggle('is-visible', window.scrollY > threshold);
        ticking = false;
    };

    window.addEventListener('scroll', () => {
        if (ticking) {
            return;
        }

        ticking = true;
        window.requestAnimationFrame(sync);
    }, { passive: true });

    sync();
}
