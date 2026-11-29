(() => {
    'use strict';
    function init(root) {
        if (root.dataset.ready || typeof window.TagCloud !== 'function') return;
        const list = root.querySelector('[data-cloud-list]');
        const links = [...list.querySelectorAll('a')];
        if (links.length < 2) return;
        const stage = root.querySelector('.auriga-lexicon-cloud-stage');
        const controls = root.querySelector('.auriga-lexicon-cloud-controls');
        const toggle = root.querySelector('[data-cloud-toggle]');
        const pause = root.querySelector('[data-cloud-pause]');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        let instance, width = 0, cloud = !reduced.matches && root.clientWidth >= 480, paused = reduced.matches;
        const stop = () => {
            if (!instance) return;
            // TagCloud 2.5.0 does not cancel its requestAnimationFrame in destroy().
            window.cancelAnimationFrame(instance.interval?.value);
            instance.destroy();
            instance = null;
        };
        function motion() {
            if (!instance) return;
            const focused = stage.contains(document.activeElement);
            if (paused || focused || document.hidden || !cloud) instance.pause();
            else instance.resume();
            pause.textContent = paused ? root.dataset.resume : root.dataset.pause;
            pause.setAttribute('aria-pressed', String(paused));
        }
        function build() {
            const next = Math.min(720, Math.floor(root.clientWidth));
            if (next < 1 || (instance && next === width)) return;
            stop();
            width = next;
            try {
                instance = window.TagCloud(stage, links.map(link => link.textContent), {
                    radius: Math.max(80, next / 2 - 20), maxSpeed: 'slow', initSpeed: 'slow',
                    keep: false, useHTML: false, containerClass: 'auriga-tagcloud', itemClass: 'auriga-tagcloud-item'
                });
                stage.querySelectorAll('.auriga-tagcloud-item').forEach((item, index) => {
                    const link = links[index].cloneNode(true);
                    item.replaceChildren(link);
                });
                motion();
            } catch (error) {
                stop();
                stage.replaceChildren();
                cloud = false;
                controls.hidden = true;
                stage.hidden = true;
                list.hidden = false;
            }
        }
        function view() {
            stage.hidden = !cloud;
            list.hidden = cloud;
            pause.hidden = !cloud;
            toggle.textContent = cloud ? root.dataset.list : root.dataset.show;
            toggle.setAttribute('aria-pressed', String(cloud));
            if (cloud) build();
            else stop();
        }
        root.dataset.ready = 'true';
        controls.hidden = false;
        toggle.addEventListener('click', () => { cloud = !cloud; view(); });
        pause.addEventListener('click', () => { paused = !paused; motion(); });
        stage.addEventListener('focusin', motion);
        stage.addEventListener('focusout', () => window.setTimeout(motion, 0));
        document.addEventListener('visibilitychange', motion);
        reduced.addEventListener('change', () => {
            if (reduced.matches) { paused = true; cloud = false; view(); }
        });
        if (typeof ResizeObserver === 'function') new ResizeObserver(() => { if (cloud) build(); }).observe(root);
        else window.addEventListener('resize', () => { if (cloud) build(); });
        window.addEventListener('pagehide', stop);
        window.addEventListener('pageshow', () => { if (cloud) build(); });
        view();
    }
    const start = () => document.querySelectorAll('[data-auriga-lexicon-cloud]').forEach(init);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
