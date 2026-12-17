import Alpine from 'alpinejs';
import htmx from 'htmx.org';
import AOS from 'aos';

window.Alpine = Alpine;
window.htmx = htmx;

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
AOS.init({ duration: 700, once: true, offset: 40, disable: reduceMotion });

// Compare list (max 3) kept in localStorage.
Alpine.store('compare', {
    slugs: JSON.parse(localStorage.getItem('compare') || '[]'),
    has(slug) { return this.slugs.includes(slug); },
    toggle(slug) {
        this.slugs = this.has(slug) ? this.slugs.filter((s) => s !== slug) : [...this.slugs, slug].slice(-3);
        localStorage.setItem('compare', JSON.stringify(this.slugs));
    },
    get url() { return '/compare?' + this.slugs.map((s) => 'i[]=' + encodeURIComponent(s)).join('&'); },
});

// Hero parallax (off for reduced motion).
Alpine.data('parallax', () => ({
    y: 0,
    init() {
        if (reduceMotion) return;
        window.addEventListener('scroll', () => { this.y = Math.min(window.scrollY, 900) * 0.35; }, { passive: true });
    },
}));

// "Near you": ask for location only on click, then load the closest islands.
Alpine.data('nearYou', () => ({
    state: 'idle',
    locate() {
        if (!navigator.geolocation) { this.state = 'unsupported'; return; }
        this.state = 'loading';
        navigator.geolocation.getCurrentPosition(
            async ({ coords }) => {
                const res = await fetch(`/islands-near?lat=${coords.latitude}&lng=${coords.longitude}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                this.$refs.results.innerHTML = await res.text();
                this.state = 'done';
            },
            () => { this.state = 'denied'; },
        );
    },
}));

// Animated counters.
Alpine.data('counter', (target) => ({
    value: 0,
    init() {
        new IntersectionObserver(([e], o) => { if (e.isIntersecting) { this.start(); o.disconnect(); } }).observe(this.$el);
    },
    start() {
        if (reduceMotion) { this.value = target; return; }
        const t0 = performance.now();
        const tick = (now) => {
            const p = Math.min((now - t0) / 1400, 1);
            this.value = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    },
}));

// Leaflet map, loaded only when a page needs it.
Alpine.data('islandMap', (markers, single = false) => ({
    map: null,
    async init() {
        const L = (await import('leaflet')).default;
        await import('leaflet/dist/leaflet.css');
        this.$nextTick(() => this.draw(L));
    },
    draw(L) {
        if (this.map) { this.map.remove(); }
        this.map = L.map(this.$refs.map, { scrollWheelZoom: false });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 18 }).addTo(this.map);
        const pts = markers.map((m) => {
            const marker = L.circleMarker([m.lat, m.lng], { radius: 8, color: '#C9A24B', fillColor: '#1AA6B7', fillOpacity: 0.9 }).addTo(this.map);
            if (!single) marker.bindPopup(`<a href="/island/${m.slug}">${m.title}</a>`);
            return [m.lat, m.lng];
        });
        pts.length ? (single ? this.map.setView(pts[0], 9) : this.map.fitBounds(pts, { padding: [30, 30], maxZoom: 8 })) : this.map.setView([10, 120], 3);
    },
    refresh() { this.$nextTick(() => this.map?.invalidateSize()); },
}));

// Map pin picker for the listing wizard.
Alpine.data('pinMap', (lat, lng) => ({
    lat: lat ?? '', lng: lng ?? '', map: null, marker: null,
    async init() {
        const L = (await import('leaflet')).default;
        await import('leaflet/dist/leaflet.css');
        this.map = L.map(this.$refs.map).setView(lat !== null ? [lat, lng] : [10, 120], lat !== null ? 9 : 3);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 18 }).addTo(this.map);
        const place = (la, ln) => {
            this.marker ? this.marker.setLatLng([la, ln]) : (this.marker = L.circleMarker([la, ln], { radius: 9, color: '#C9A24B', fillColor: '#1AA6B7', fillOpacity: 0.9 }).addTo(this.map));
            this.lat = la.toFixed(6); this.lng = ln.toFixed(6);
        };
        if (lat !== null) place(lat, lng);
        this.map.on('click', (e) => place(e.latlng.lat, e.latlng.lng));
    },
}));

// Gallery lightbox.
Alpine.data('gallery', () => ({
    async init() {
        const GLightbox = (await import('glightbox')).default;
        await import('glightbox/dist/css/glightbox.min.css');
        GLightbox({ selector: '.glightbox', touchNavigation: true, loop: true });
    },
}));

// Rent card: date range + live price estimate.
Alpine.data('rentCard', ({ nightly, currency, blocked, minNights }) => ({
    checkIn: '', checkOut: '', guests: 2,
    get nights() {
        if (!this.checkIn || !this.checkOut) return 0;
        return Math.max(0, Math.round((new Date(this.checkOut) - new Date(this.checkIn)) / 86400000));
    },
    get estimate() { return this.nights ? `${currency} ${(this.nights * nightly).toLocaleString(undefined, { maximumFractionDigits: 0 })}` : null; },
    get tooShort() { return this.nights > 0 && minNights && this.nights < minNights; },
    async init() {
        const flatpickr = (await import('flatpickr')).default;
        await import('flatpickr/dist/flatpickr.min.css');
        flatpickr(this.$refs.range, {
            mode: 'range', minDate: 'today', disable: blocked, dateFormat: 'Y-m-d',
            onChange: ([a, b]) => {
                const fmt = (d) => d.toISOString().slice(0, 10);
                this.checkIn = a ? fmt(new Date(a.getTime() - a.getTimezoneOffset() * 60000)) : '';
                this.checkOut = b ? fmt(new Date(b.getTime() - b.getTimezoneOffset() * 60000)) : '';
            },
        });
    },
}));

Alpine.start();
