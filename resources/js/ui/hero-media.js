/**
 * Capa de media del Hero: GIF con carga diferida, poster de respaldo y
 * parallax moderado. El GIF se pinta como fondo (no como <img>) para no
 * competir con el poster por el LCP.
 */
export function createHeroMedia({ hero, scenes, motion, wide }) {
    const freezeTimers = new WeakMap();
    const loaders = new WeakMap();

    const ensure = (scene) => {
        if (!scene || motion.matches || !wide.matches) {
            return;
        }

        const gif = scene.querySelector('.ob-hero__gif');

        if (!gif) {
            return;
        }

        const timer = freezeTimers.get(scene);

        if (timer) {
            window.clearTimeout(timer);
            freezeTimers.delete(scene);
        }

        gif.dataset.paused = '0';

        if (gif.dataset.loaded === '1') {
            scene.classList.add('has-gif');
            return;
        }

        if (gif.dataset.loading === '1' || !gif.dataset.src) {
            return;
        }

        const source = gif.dataset.src;
        const request = `${Date.now()}-${Math.random()}`;

        gif.dataset.loading = '1';
        gif.dataset.request = request;

        const image = new Image();
        image.decoding = 'async';

        loaders.set(gif, image);

        image.addEventListener('load', () => {
            loaders.delete(gif);

            if (gif.dataset.request !== request) {
                return;
            }

            gif.dataset.loading = '0';
            gif.dataset.loaded = '1';
            gif.style.backgroundImage = `url("${source}")`;

            if (gif.dataset.paused !== '1' && scene.classList.contains('is-active')) {
                scene.classList.add('has-gif');
            }
        });

        image.addEventListener('error', () => {
            loaders.delete(gif);

            if (gif.dataset.request === request) {
                gif.dataset.loading = '0';
            }
        });

        image.src = source;
    };

    const freeze = (scene, { release = true } = {}) => {
        const gif = scene?.querySelector('.ob-hero__gif');

        if (!gif) {
            return;
        }

        gif.dataset.paused = '1';
        scene.classList.remove('has-gif');

        if (!release) {
            return;
        }

        const timer = window.setTimeout(() => {
            if (gif.dataset.paused === '1') {
                gif.dataset.request = '';
                gif.dataset.loading = '0';
                gif.style.backgroundImage = '';
                gif.dataset.loaded = '0';
            }

            freezeTimers.delete(scene);
        }, 600);

        freezeTimers.set(scene, timer);
    };

    const freezeAll = (options) => scenes.forEach((scene) => freeze(scene, options));

    let ticking = false;

    const update = () => {
        ticking = false;

        if (motion.matches) {
            return;
        }

        const progress = Math.min(1, Math.max(0, window.scrollY / Math.max(1, hero.offsetHeight)));
        hero.style.setProperty('--hero-scroll', progress.toFixed(3));
    };

    const onScroll = () => {
        if (ticking) {
            return;
        }

        ticking = true;
        window.requestAnimationFrame(update);
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    update();

    return { ensure, freeze, freezeAll };
}
