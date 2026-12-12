/**
 * OBRAVA.CL — entrada de interacciones de la web pública.
 * JavaScript vanilla, sin dependencias; cada módulo vive en `ui/`.
 */
import { initMobileMenu } from './ui/mobile-menu';
import { initHomeCatalog } from './ui/home-catalog';
import { initHeroCarousel } from './ui/hero-carousel';
import { initBravoLauncher } from './ui/bravo-launcher';
import { initFileInput } from './ui/file-input';
import { initQuantitySync } from './ui/quantity-sync';

const onReady = (callback) => {
    if (document.readyState !== 'loading') {
        callback();
        return;
    }

    document.addEventListener('DOMContentLoaded', callback, { once: true });
};

onReady(() => {
    initMobileMenu();
    initHomeCatalog();
    initHeroCarousel();
    initBravoLauncher();
    initFileInput();
    initQuantitySync();
});
