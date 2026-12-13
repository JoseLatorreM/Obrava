/**
 * Revela la franja de beneficios al entrar en pantalla, una sola vez.
 * Sin JS o con movimiento reducido, el contenido queda visible desde el inicio.
 */
export function initHeroReveal() {
    const section = document.querySelector('#beneficios');

    if (!section || typeof IntersectionObserver === 'undefined') {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    document.body.classList.add('ob-reveal-ready');

    new IntersectionObserver((entries, observer) => {
        if (!entries[0]?.isIntersecting) {
            return;
        }

        section.classList.add('is-revealed');
        observer.disconnect();
    }, { threshold: 0.12 }).observe(section);
}
