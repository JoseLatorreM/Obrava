/**
 * Trampa de foco del drawer público de cotización.
 * Se mantiene fuera de Alpine para que el ciclo funcione incluso después
 * de los morphs de Livewire.
 */
export function initQuoteDrawerFocusTrap() {
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') {
            return;
        }

        const drawer = document.querySelector('#public-quote-drawer');

        if (!drawer || getComputedStyle(drawer).display === 'none') {
            return;
        }

        const focusable = Array.from(drawer.querySelectorAll(
            "a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex='-1'])",
        )).filter((element) => element.offsetParent !== null);

        if (focusable.length === 0) {
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (!drawer.contains(document.activeElement)) {
            event.preventDefault();
            first.focus();
            return;
        }

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
}
