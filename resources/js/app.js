/**
 * OBRAVA.CL — entrada de interacciones de la web pública.
 * JavaScript vanilla, sin dependencias; cada módulo vive en `ui/`.
 */
import { initMobileMenu } from './ui/mobile-menu';
import { initHomeCatalog } from './ui/home-catalog';
import { initHomeHero } from './ui/home-hero';
import { initSiteHeader } from './ui/site-header';
import { initBravoLauncher } from './ui/bravo-launcher';
import { initFileInput } from './ui/file-input';
import { initQuantitySync } from './ui/quantity-sync';
import { initQuoteDrawerFocusTrap } from './ui/quote-drawer';
import { initBravoChatFocusTrap } from './ui/bravo-chat';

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
    initSiteHeader();
    initHomeHero();
    initBravoLauncher();
    initFileInput();
    initQuantitySync();
    initQuoteDrawerFocusTrap();
    initBravoChatFocusTrap();
});
