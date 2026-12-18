// "Island Story" page: loader driven by real image loading, smooth scroll and scroll-linked scenes.
// Without JS, with reduced motion or with data saver on, the page is simply a stack of finished sections.
import '../css/story.css';
import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

const root = document.getElementById('story');

if (root) {
    gsap.registerPlugin(ScrollTrigger);

    const quiet = window.matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData === true;
    const loader = document.getElementById('story-loader');
    const counter = document.getElementById('story-count');
    const urls = JSON.parse(root.dataset.preload || '[]');
    let lenis = null;

    const finish = () => {
        loader.classList.add('is-done');
        document.body.classList.remove('story-loading');
        counter.textContent = '100';
        quiet ? ScrollTrigger.refresh() : start();
    };

    const loadAll = () => new Promise((resolve) => {
        if (!urls.length) { resolve(); return; }
        let done = 0;
        const state = { shown: 0 };
        const tick = () => {
            done += 1;
            gsap.to(state, { shown: (done / urls.length) * 100, duration: quiet ? 0 : 0.5, onUpdate: () => { counter.textContent = Math.round(state.shown); }, onComplete: () => done === urls.length && resolve() });
        };
        urls.forEach((url) => { const img = new Image(); img.src = url; img.decode().catch(() => {}).finally(tick); });
        setTimeout(resolve, 8000); // never keep a visitor waiting on a slow image
    });

    document.body.classList.add('story-loading');
    loadAll().then(() => setTimeout(finish, quiet ? 0 : 250));

    function start() {
        lenis = new Lenis({ lerp: 0.1 });
        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add((time) => lenis.raf(time * 1000));
        gsap.ticker.lagSmoothing(0);

        // Background pictures drift slowly while their scene crosses the screen.
        root.querySelectorAll('[data-scene]').forEach((scene) => {
            const bg = scene.querySelector('.story-bg');
            if (bg) gsap.fromTo(bg, { yPercent: -7, scale: 1.14 }, { yPercent: 7, scale: 1.04, ease: 'none', scrollTrigger: { trigger: scene, start: 'top bottom', end: 'bottom top', scrub: true } });
        });

        gsap.to('.story-name', { yPercent: -25, opacity: 0.15, ease: 'none', scrollTrigger: { trigger: '[data-scene=hero]', start: 'top top', end: 'bottom top', scrub: true } });

        root.querySelectorAll('[data-reveal]').forEach((el) => gsap.from(el, { y: 40, opacity: 0, duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 90%', once: true } }));

        root.querySelectorAll('[data-count]').forEach((el) => {
            const end = parseFloat(el.dataset.count);
            const decimals = parseInt(el.dataset.decimals || '0', 10);
            const format = new Intl.NumberFormat('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
            const state = { v: 0 };
            gsap.to(state, { v: end, duration: 1.6, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 92%', once: true }, onUpdate: () => { el.textContent = format.format(state.v); }, onComplete: () => { el.textContent = format.format(end); } });
        });

        root.querySelectorAll('[data-bar]').forEach((bar) => gsap.from(bar, { width: 0, duration: 1.2, ease: 'power3.out', scrollTrigger: { trigger: bar, start: 'top 92%', once: true } }));

        root.querySelectorAll('[data-panel]').forEach((panel) => gsap.from(panel, { clipPath: 'polygon(0 0, 100% 0, 100% 0, 0 0)', duration: 1.1, ease: 'power3.out', scrollTrigger: { trigger: panel, start: 'top 85%', once: true } }));

        // Drone video plays only while it is on screen.
        const videos = root.querySelectorAll('[data-story-video]');
        if (videos.length && 'IntersectionObserver' in window) {
            const watcher = new IntersectionObserver((entries) => entries.forEach(({ target, isIntersecting }) => {
                if (isIntersecting) { target.preload = 'auto'; target.play().catch(() => { target.controls = true; }); } else { target.pause(); }
            }), { threshold: 0.35 });
            videos.forEach((v) => watcher.observe(v));
        }

        window.addEventListener('load', () => ScrollTrigger.refresh());
    }

    // Leaving through a boosted link must not leave smooth scroll or triggers running on the next page.
    document.addEventListener('htmx:beforeSwap', () => {
        lenis?.destroy();
        ScrollTrigger.getAll().forEach((t) => t.kill());
        document.body.classList.remove('story-loading');
    });
}
