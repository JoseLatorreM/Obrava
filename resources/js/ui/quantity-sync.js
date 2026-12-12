/**
 * Mantiene sincronizada la cantidad elegida en la ficha con el formulario
 * de "Agregar a requerimiento B2B" cuando el usuario tiene precios privados.
 */
export function initQuantitySync() {
    const source = document.querySelector('[data-quantity-source]');

    if (!source) {
        return;
    }

    const targets = Array.from(document.querySelectorAll('[data-quantity-target]'));

    if (targets.length === 0) {
        return;
    }

    const sync = () => {
        const parsed = Number.parseInt(source.value, 10);
        const value = Math.max(1, Math.min(9999, Number.isNaN(parsed) ? 1 : parsed));

        targets.forEach((target) => {
            target.value = String(value);
        });
    };

    source.addEventListener('input', sync);
    source.addEventListener('change', sync);
    sync();
}
