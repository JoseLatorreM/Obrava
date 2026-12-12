/**
 * El chat es modal solo en móvil (hoja fullscreen). En escritorio queda como
 * panel no modal. Esta trampa evita que el foco se escape de la hoja móvil.
 */
export function initBravoChatFocusTrap() {
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || window.innerWidth >= 768) {
            return;
        }

        const panel = document.getElementById('public-bravo-chat-panel');

        if (!panel || getComputedStyle(panel).display === 'none') {
            return;
        }

        const focusable = Array.from(panel.querySelectorAll(
            "a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex='-1'])",
        )).filter((element) => element.offsetParent !== null);

        if (focusable.length === 0) {
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (!panel.contains(document.activeElement)) {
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
