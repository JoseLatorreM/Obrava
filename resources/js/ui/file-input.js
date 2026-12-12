/**
 * Validación inmediata del adjunto del RFQ: formato, tamaño y nombre.
 * El servidor mantiene la validación definitiva.
 */
const MAX_BYTES = 5 * 1024 * 1024;
const ALLOWED_EXTENSIONS = ['xlsx', 'csv', 'pdf'];

export function initFileInput() {
    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const feedback = input
            .closest('[data-file-field]')
            ?.querySelector('[data-file-feedback]');

        if (!feedback) {
            return;
        }

        input.addEventListener('change', () => {
            const file = input.files?.[0] ?? null;
            feedback.classList.remove('text-red-700', 'text-obrava-acero');

            if (!file) {
                feedback.textContent = '';
                input.setCustomValidity('');
                return;
            }

            const extension = (file.name.split('.').pop() ?? '').toLowerCase();
            const tooLarge = file.size > MAX_BYTES;
            const wrongType = !ALLOWED_EXTENSIONS.includes(extension);

            if (tooLarge || wrongType) {
                const problem = tooLarge
                    ? 'El archivo supera los 5 MB.'
                    : 'El archivo debe ser XLSX, CSV o PDF.';

                feedback.textContent = problem;
                feedback.classList.add('text-red-700');
                input.setCustomValidity(problem);
                return;
            }

            const size = file.size < 1024 * 1024
                ? `${Math.max(1, Math.round(file.size / 1024))} KB`
                : `${(file.size / (1024 * 1024)).toFixed(2).replace('.', ',')} MB`;

            feedback.textContent = `Archivo seleccionado: ${file.name} (${size}).`;
            feedback.classList.add('text-obrava-acero');
            input.setCustomValidity('');
        });
    });
}
