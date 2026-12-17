import Alpine from 'alpinejs';
import htmx from 'htmx.org';
import AOS from 'aos';

window.Alpine = Alpine;
window.htmx = htmx;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
AOS.init({ duration: 700, once: true, offset: 40, disable: reduceMotion });

Alpine.start();
