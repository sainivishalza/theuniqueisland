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
            gsap.to(state, { shown: (done / urls.length) * 100, duration: quiet ? 0 : 0.5, onUpdate: () => { if (!loader.classList.contains('is-done')) counter.textContent = Math.round(state.shown); } });
            if (done === urls.length) resolve(); // the counter is decoration: never wait for an animation (throttled in background tabs)
        };
        urls.forEach((url) => { const img = new Image(); img.src = url; img.decode().catch(() => {}).finally(tick); });
        setTimeout(resolve, 1500); // never keep a visitor waiting on a slow image
    });

    // Progress line, chapter dots and enquiry bar work with or without motion.
    const progress = document.getElementById('story-progress');
    const bar = document.getElementById('story-bar');
    const dots = document.getElementById('story-dots');
    const chapters = [...root.querySelectorAll('[data-chapter]')];

    chapters.forEach((chapter) => {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.title = chapter.dataset.chapter;
        dot.setAttribute('aria-label', chapter.dataset.chapter);
        dot.onclick = () => (lenis ? lenis.scrollTo(chapter) : chapter.scrollIntoView({ behavior: quiet ? 'auto' : 'smooth' }));
        dots.append(dot);
    });

    const onScroll = () => {
        const span = document.documentElement.scrollHeight - window.innerHeight;
        progress.style.transform = `scaleX(${span > 0 ? Math.min(1, window.scrollY / span) : 0})`;
        const last = chapters.at(-1);
        bar.classList.toggle('is-on', window.scrollY > window.innerHeight * 0.8 && last.getBoundingClientRect().top > window.innerHeight * 0.6);
        let current = 0;
        chapters.forEach((chapter, i) => { if (chapter.getBoundingClientRect().top <= window.innerHeight * 0.5) current = i; });
        [...dots.children].forEach((dot, i) => dot.setAttribute('aria-current', String(i === current)));
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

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
            if (bg) gsap.fromTo(bg, { yPercent: -7, scale: 1.14 }, { yPercent: 7, scale: 1.14, ease: 'none', scrollTrigger: { trigger: scene, start: 'top bottom', end: 'bottom top', scrub: true } });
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
        window.removeEventListener('scroll', onScroll);
        ScrollTrigger.getAll().forEach((t) => t.kill());
        document.body.classList.remove('story-loading');
    });
}
