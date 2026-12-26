import Alpine from 'alpinejs';
import htmx from 'htmx.org';

window.Alpine = Alpine;
window.htmx = htmx;
htmx.config.globalViewTransitions = true; // smooth hx-boost navigations (CSS turns this off for reduced motion)

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Compare list (max 3) kept in localStorage.
// Islands a guest keeps without an account: in this browser only.
Alpine.store('saved', {
    slugs: JSON.parse(localStorage.getItem('saved') || '[]'),
    has(slug) { return this.slugs.includes(slug); },
    toggle(slug) {
        this.slugs = this.has(slug) ? this.slugs.filter((s) => s !== slug) : [...this.slugs, slug].slice(-20);
        localStorage.setItem('saved', JSON.stringify(this.slugs));
    },
    get url() { return '/saved?' + this.slugs.map((s) => 'i[]=' + encodeURIComponent(s)).join('&'); },
});

Alpine.store('compare', {
    slugs: JSON.parse(localStorage.getItem('compare') || '[]'),
    has(slug) { return this.slugs.includes(slug); },
    toggle(slug) {
        this.slugs = this.has(slug) ? this.slugs.filter((s) => s !== slug) : [...this.slugs, slug].slice(-4);
        localStorage.setItem('compare', JSON.stringify(this.slugs));
    },
    get url() { return '/compare?' + this.slugs.map((s) => 'i[]=' + encodeURIComponent(s)).join('&'); },
});

// Recently viewed islands live in this browser only (nothing is sent to the server).
Alpine.store('recent', {
    items: JSON.parse(localStorage.getItem('recent') || '[]'),
    add(item) {
        this.items = [item, ...this.items.filter((i) => i.slug !== item.slug)].slice(0, 6);
        localStorage.setItem('recent', JSON.stringify(this.items));
    },
});

// The 360 viewer is a separate file, fetched only when someone presses the button.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-tour-open]');
    if (!button) return;
    button.disabled = true;
    try {
        (await import('./tour.js')).openTour(button);
    } finally {
        button.disabled = false;
    }
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-model-open]');
    if (!button) return;
    button.disabled = true;
    try {
        (await import('./model.js')).openModel();
    } finally {
        button.disabled = false;
    }
});

// Offline support: only public island pages seen while signed out are kept (see public/sw.js).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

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
                try {
                    const res = await fetch(`/islands-near?lat=${coords.latitude}&lng=${coords.longitude}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!res.ok) throw new Error(res.status);
                    this.$refs.results.innerHTML = await res.text();
                    this.state = 'done';
                } catch {
                    this.state = 'error';
                }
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

// Video that plays quietly while it is on screen. Nothing is downloaded until then, and never for reduced motion or data saver.
Alpine.data('lazyVideo', () => ({
    playing: false,
    paused: false,
    toggle() {
        const v = this.$refs.video;
        this.paused = !v.paused;
        v.paused ? v.play().catch(() => {}) : v.pause();
    },
    init() {
        this.$refs.video.addEventListener('play', () => { this.playing = true; });
        this.$refs.video.addEventListener('pause', () => { this.playing = false; });
        const quiet = reduceMotion || navigator.connection?.saveData;
        if (quiet || !('IntersectionObserver' in window)) { this.$refs.video.controls = true; return; }
        new IntersectionObserver(([e]) => {
            const v = this.$refs.video;
            if (e.isIntersecting && !this.paused) { v.preload = 'auto'; v.play().catch(() => { v.controls = true; }); } else { v.pause(); }
        }, { threshold: 0.4 }).observe(this.$el);
    },
}));

// Leaflet map: the ~150 KB library is fetched only when the map is about to be seen.
Alpine.data('islandMap', (markers, single = false, labels = {}) => ({
    map: null,
    satellite: null,
    street: null,
    init() {
        const load = async () => {
            const L = (await import('leaflet')).default;
            await import('leaflet/dist/leaflet.css');
            this.$nextTick(() => this.draw(L));
        };
        if (!('IntersectionObserver' in window)) { load(); return; }
        new IntersectionObserver(([e], o) => { if (e.isIntersecting) { o.disconnect(); load(); } }, { rootMargin: '300px' }).observe(this.$el);
    },
    draw(L) {
        if (this.map) { this.map.remove(); }
        this.map = L.map(this.$refs.map, { scrollWheelZoom: false });
        this.street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 18 }).addTo(this.map);
        const pts = markers.map((m) => [m.lat, m.lng]);
        if (single) {
            // Satellite tiles are fetched only when someone picks that layer or presses "Fly to the island".
            this.satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics and the GIS User Community', maxZoom: 18, maxNativeZoom: 17 });
            const sea = L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', { attribution: 'Sea marks &copy; OpenSeaMap contributors', maxZoom: 18 });
            L.control.layers({ [labels.map ?? 'Map']: this.street, [labels.satellite ?? 'Satellite']: this.satellite }, { [labels.sea ?? 'Sea marks and ferries']: sea }, { collapsed: false }).addTo(this.map);
            markers.forEach((m) => L.circleMarker([m.lat, m.lng], { radius: 8, color: '#C9A24B', fillColor: '#1AA6B7', fillOpacity: 0.9 }).addTo(this.map));
        } else {
            // Many islands close together are shown as one numbered circle; zoom in and they separate. Grouping is done on screen position, so no library is needed.
            this.layer = L.layerGroup().addTo(this.map);
            const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics and the GIS User Community', maxZoom: 18, maxNativeZoom: 17 });
            L.control.layers({ [labels.map ?? 'Map']: this.street, [labels.satellite ?? 'Satellite']: satellite }).addTo(this.map);
            const cluster = () => this.cluster(L, markers);
            this.map.on('zoomend moveend', cluster);
        }
        pts.length ? (single ? this.map.setView(pts[0], 9) : this.map.fitBounds(pts, { padding: [30, 30], maxZoom: 8 })) : this.map.setView([10, 120], 3);
        if (!single) this.cluster(L, markers);
    },
    /** Hospitals, airfields and ferry terminals within 100 km, asked from OpenStreetMap only when the visitor presses the button. */
    nearby: '',
    async findNearby() {
        if (!this.map) return;
        const [m] = markers;
        this.nearby = 'loading';
        const around = `(around:100000,${m.lat},${m.lng})`;
        const query = `[out:json][timeout:20];(nwr["amenity"="hospital"]${around};nwr["aeroway"="aerodrome"]${around};nwr["amenity"="ferry_terminal"]${around};);out center 60;`;
        try {
            const res = await fetch('https://overpass-api.de/api/interpreter', { method: 'POST', body: new URLSearchParams({ data: query }) });
            if (!res.ok) throw new Error(res.status);
            const found = (await res.json()).elements;
            const L = (await import('leaflet')).default;
            const colour = { hospital: '#B42318', aerodrome: '#0B1D2A', ferry_terminal: '#C9A24B' };
            found.forEach((e) => {
                const lat = e.lat ?? e.center?.lat;
                const lng = e.lon ?? e.center?.lon;
                const kind = e.tags.amenity ?? e.tags.aeroway;
                if (lat === undefined) return;
                const label = document.createElement('span');
                label.textContent = `${e.tags.name ?? kind.replace('_', ' ')} (${kind.replace('_', ' ')})`;
                L.circleMarker([lat, lng], { radius: 6, color: '#FFFFFF', fillColor: colour[kind], fillOpacity: 1 }).bindPopup(label).addTo(this.map);
            });
            this.map.setZoom(Math.min(this.map.getZoom(), 8));
            this.nearby = found.length ? 'done' : 'none';
        } catch {
            this.nearby = 'error';
        }
    },
    /** Satellite view and a slow zoom from far away down to the island (instant for reduced motion). */
    fly() {
        if (!this.map || !this.satellite) return;
        const [m] = markers;
        this.street.remove();
        this.satellite.addTo(this.map);
        const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.map.setView([m.lat, m.lng], 4, { animate: false });
        still ? this.map.setView([m.lat, m.lng], 14, { animate: false }) : this.map.flyTo([m.lat, m.lng], 14, { duration: 4 });
    },
    /** The little card shown when a pin is hovered: name and price, built with text nodes so nothing is injected. */
    tip(m) {
        const box = document.createElement('div');
        if (m.img) { const im = new Image(); im.src = m.img; im.alt = ''; im.width = 160; im.height = 104; im.className = 'map-tip-img'; box.append(im); }
        const name = document.createElement('strong');
        name.textContent = m.title;
        box.append(name);
        if (m.price) { const price = document.createElement('div'); price.textContent = m.price; box.append(price); }
        return box;
    },
    cluster(L, markers) {
        const CELL = 56; // pixels: islands closer than this on screen are grouped
        this.layer.clearLayers();
        const cells = new Map();
        markers.forEach((m) => {
            const p = this.map.project([m.lat, m.lng]);
            const key = Math.floor(p.x / CELL) + ':' + Math.floor(p.y / CELL);
            (cells.get(key) ?? cells.set(key, []).get(key)).push(m);
        });
        cells.forEach((group) => {
            if (group.length === 1) {
                const m = group[0];
                L.circleMarker([m.lat, m.lng], { radius: 8, color: '#FFFFFF', fillColor: ({ title: '#12707C', lease: '#C9A24B', other: '#7A8791' })[m.own] ?? '#12707C', fillOpacity: 0.9 }).bindTooltip(() => this.tip(m), { direction: 'top', offset: [0, -8], opacity: 1, className: 'map-tip' }).bindPopup(`<a href="/island/${m.slug}">${m.title.replace(/[<>&"]/g, '')}</a>`).addTo(this.layer);
                return;
            }
            const lat = group.reduce((s, m) => s + m.lat, 0) / group.length;
            const lng = group.reduce((s, m) => s + m.lng, 0) / group.length;
            const icon = L.divIcon({ html: `<span>${group.length}</span>`, className: 'map-cluster', iconSize: [38, 38] });
            L.marker([lat, lng], { icon, keyboard: true, title: `${group.length} islands: zoom in` })
                .on('click', () => this.map.fitBounds(group.map((m) => [m.lat, m.lng]), { padding: [40, 40], maxZoom: 12 })).addTo(this.layer);
        });
    },
    // Reload the list with only the islands inside the part of the world currently on screen.
    searchArea() {
        if (!this.map) return;
        const b = this.map.getBounds();
        const url = new URL(window.location.href);
        url.searchParams.set('bbox', [b.getSouth(), b.getWest(), b.getNorth(), b.getEast()].map((v) => v.toFixed(4)).join(','));
        url.searchParams.delete('page');
        window.location.href = url.toString();
    },
    refresh() { this.$nextTick(() => this.map?.invalidateSize()); },
}));

// Map pin picker for the listing wizard.
Alpine.data('pinMap', (lat, lng, satellite = false, near = null) => ({
    lat: lat ?? '', lng: lng ?? '', map: null, marker: null,
    async init() {
        const L = (await import('leaflet')).default;
        await import('leaflet/dist/leaflet.css');
        this.map = L.map(this.$refs.map).setView(lat !== null ? [lat, lng] : (near ?? [10, 120]), lat !== null ? (satellite ? 14 : 9) : (near ? 6 : 3));
        satellite
            ? L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Imagery &copy; Esri and its data providers', maxZoom: 18 }).addTo(this.map)
            : L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 18 }).addTo(this.map);
        const place = (la, ln) => {
            this.marker ? this.marker.setLatLng([la, ln]) : (this.marker = L.circleMarker([la, ln], { radius: 9, color: '#C9A24B', fillColor: '#1AA6B7', fillOpacity: 0.9 }).addTo(this.map));
            this.lat = la.toFixed(6); this.lng = ln.toFixed(6);
        };
        if (lat !== null) place(lat, lng);
        this.map.on('click', (e) => place(e.latlng.lat, e.latlng.lng));
    },
}));

// Gallery lightbox: loaded on the first click, then opened at the clicked photo.
// A signature drawn with mouse or finger, sent with the form as a small PNG.
Alpine.data('signature', () => ({
    drawing: false,
    point(e) { const r = this.$refs.pad.getBoundingClientRect(); return [(e.clientX - r.left) * (this.$refs.pad.width / r.width), (e.clientY - r.top) * (this.$refs.pad.height / r.height)]; },
    start(e) { this.drawing = true; const c = this.$refs.pad.getContext('2d'); c.lineWidth = 2.5; c.lineCap = 'round'; c.beginPath(); c.moveTo(...this.point(e)); },
    move(e) { if (!this.drawing) return; const c = this.$refs.pad.getContext('2d'); c.lineTo(...this.point(e)); c.stroke(); },
    stop() { if (!this.drawing) return; this.drawing = false; this.$refs.out.value = this.$refs.pad.toDataURL('image/png'); },
    clear() { this.$refs.pad.getContext('2d').clearRect(0, 0, this.$refs.pad.width, this.$refs.pad.height); this.$refs.out.value = ''; },
}));

// Photos of one listing, slowly zooming and fading into each other on a canvas, so the browser can also record them as a video.
Alpine.data('slideshow', (urls, name) => ({
    playing: true, recording: false, canRecord: !!window.MediaRecorder && !!HTMLCanvasElement.prototype.captureStream, images: [], start_: 0, held: 0,
    init() {
        this.images = urls.map((url) => { const i = new Image(); i.src = url; return i; });
        this.playing = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.start_ = performance.now();
        const tick = (now) => { if (!this.$refs.screen?.isConnected) return; this.draw(this.playing ? now - this.start_ : this.held); requestAnimationFrame(tick); };
        requestAnimationFrame(tick);
    },
    draw(time) {
        const canvas = this.$refs.screen, c = canvas.getContext('2d'), each = 3500, index = Math.floor(time / each) % this.images.length, part = (time % each) / each;
        const paint = (image, alpha, zoom) => {
            if (!image.complete || !image.naturalWidth) return;
            const scale = Math.max(canvas.width / image.naturalWidth, canvas.height / image.naturalHeight) * zoom;
            c.globalAlpha = alpha;
            c.drawImage(image, (canvas.width - image.naturalWidth * scale) / 2, (canvas.height - image.naturalHeight * scale) / 2, image.naturalWidth * scale, image.naturalHeight * scale);
        };
        c.globalAlpha = 1; c.fillStyle = '#000000'; c.fillRect(0, 0, canvas.width, canvas.height);
        paint(this.images[index], 1, 1 + part * 0.08);
        if (part > 0.8) paint(this.images[(index + 1) % this.images.length], (part - 0.8) / 0.2, 1);
        c.globalAlpha = 1; c.font = '600 26px sans-serif'; c.fillStyle = '#ffffff'; c.shadowColor = '#000000'; c.shadowBlur = 8; c.fillText(name, 24, canvas.height - 24); c.shadowBlur = 0;
    },
    toggle() {
        if (this.playing) { this.held = performance.now() - this.start_; this.playing = false; return; }
        this.start_ = performance.now() - this.held; this.playing = true;
    },
    record() {
        const recorder = new MediaRecorder(this.$refs.screen.captureStream(30)), parts = [];
        recorder.ondataavailable = (e) => parts.push(e.data);
        recorder.onstop = () => { const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(parts, { type: recorder.mimeType })); a.download = name.replace(/[^a-z0-9]+/gi, '-').toLowerCase() + (recorder.mimeType.includes('mp4') ? '.mp4' : '.webm'); a.click(); this.recording = false; };
        this.recording = true; this.playing = true; this.start_ = performance.now(); recorder.start();
        setTimeout(() => recorder.stop(), this.images.length * 3500);
    },
}));

Alpine.data('gallery', () => ({
    lightbox: null,
    init() {
        this.$root.addEventListener('click', async (e) => {
            const link = e.target.closest('.glightbox, [data-gallery-start]');
            if (!link) return;
            e.preventDefault();
            const links = [...this.$root.querySelectorAll('.glightbox')];
            if (!this.lightbox) {
                const GLightbox = (await import('glightbox')).default;
                await import('glightbox/dist/css/glightbox.min.css');
                this.lightbox = GLightbox({ selector: '.glightbox', touchNavigation: true, loop: true });
                // A strip of small pictures under the big one: tap one to jump to it.
                let strip = null;
                this.lightbox.on('open', () => {
                    strip = document.createElement('div');
                    strip.className = 'gl-thumbs';
                    links.forEach((a, i) => {
                        if (!a.dataset.thumb) return;
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.setAttribute('aria-label', `Photo ${i + 1}`);
                        const im = new Image();
                        im.src = a.dataset.thumb; im.alt = ''; im.loading = 'lazy';
                        b.append(im);
                        b.addEventListener('click', () => this.lightbox.goToSlide(i));
                        strip.append(b);
                    });
                    document.querySelector('.glightbox-container')?.append(strip);
                });
                this.lightbox.on('slide_changed', ({ current }) => strip?.querySelectorAll('button').forEach((b, i) => b.setAttribute('aria-current', String(i === current.index))));
                this.lightbox.on('close', () => { strip?.remove(); strip = null; });
            }
            this.lightbox.openAt(link.hasAttribute('data-gallery-start') ? 0 : links.indexOf(link));
        });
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
    picker: null,
    init() {
        const open = async () => {
            if (this.picker) return;
            const flatpickr = (await import('flatpickr')).default;
            await import('flatpickr/dist/flatpickr.min.css');
            this.picker = flatpickr(this.$refs.range, {
                mode: 'range', minDate: 'today', disable: blocked, dateFormat: 'Y-m-d',
                onChange: ([a, b]) => {
                    const fmt = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
                    this.checkIn = a ? fmt(a) : '';
                    this.checkOut = b ? fmt(b) : '';
                },
            });
            this.picker.open();
        };
        this.$refs.range.addEventListener('focus', open, { once: true });
        this.$refs.range.addEventListener('click', open, { once: true });
    },
}));

/** Forms that grew up with placeholders only: each field gets a visible label made from its placeholder (or aria-label), so a filled-in value is never a mystery. */
Alpine.data('labelled', () => ({
    init() {
        let n = 0;
        this.$root.querySelectorAll('input[placeholder], textarea[placeholder], select[aria-label]').forEach((el) => {
            if (['hidden', 'file', 'checkbox', 'radio'].includes(el.type) || el.closest('label') || (el.id && this.$root.querySelector(`label[for="${el.id}"]`))) return;
            const text = el.getAttribute('placeholder') || el.getAttribute('aria-label');
            if (!text) return;
            el.id ||= `lf-${n++}-${el.name || 'field'}`;
            const wrap = document.createElement('div');
            wrap.className = [...el.classList].filter((c) => /(^|:)(col-span|row-span)|^flex-1$|^min-w|^max-w/.test(c)).join(' ');
            if ([...el.classList].some((c) => /^w-\d/.test(c))) el.classList.forEach((c) => /^w-\d/.test(c) && (el.classList.remove(c), wrap.classList.add(c)));
            const label = document.createElement('label');
            label.htmlFor = el.id;
            label.className = 'mb-1 block text-xs font-semibold text-navy/70';
            label.textContent = text;
            el.replaceWith(wrap);
            wrap.append(label, el);
            el.removeAttribute('placeholder');
        });
    },
}));

/** The home page search: type-to-filter country list, a live result count, and the last search remembered in this browser. */
Alpine.data('heroSearch', (countries, countUrl, words) => ({
    mode: 'buy', more: false, country: '', price: '', ha: '', q: '',
    open: false, term: '', at: 0, count: null, run: 0,
    init() {
        let last = {};
        try { last = JSON.parse(localStorage.getItem('heroSearch') || '{}'); } catch { /* private window or bad value */ }
        if (countries[last.mode]) this.mode = last.mode;
        if (countries[this.mode].some((c) => c.code === last.country)) this.country = last.country;
        if (last.price) this.$nextTick(() => { this.price = String(last.price); this.changed(); });
        if (this.country) this.changed();
    },
    list() { return [{ code: '', name: words.all, n: 0 }, ...countries[this.mode]]; },
    matches() {
        const plain = (s) => s.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
        const term = plain(this.term.trim());
        return term ? countries[this.mode].filter((c) => plain(c.name).includes(term)) : this.list();
    },
    chosen() { const c = this.list().find((x) => x.code === this.country); return c && c.code ? `${c.name} (${c.n})` : words.all; },
    openList() { this.open = true; this.term = ''; this.at = Math.max(0, this.list().findIndex((c) => c.code === this.country)); this.$nextTick(() => this.$refs.filter.focus()); },
    closeList() { this.open = false; this.$refs.trigger.focus(); },
    move(step) { const n = this.matches().length; if (!n) return; this.at = (this.at + step + n) % n; this.$nextTick(() => document.getElementById('country-' + this.at)?.scrollIntoView({ block: 'nearest' })); },
    choose(c) { if (!c) return; this.country = c.code; this.closeList(); this.changed(); },
    setMode(mode) { this.mode = mode; this.price = ''; if (!countries[mode].some((c) => c.code === this.country)) this.country = ''; this.changed(); },
    remember() { try { localStorage.setItem('heroSearch', JSON.stringify({ mode: this.mode, country: this.country, price: this.price })); } catch { /* storage off */ } },
    button() { if (this.count === null) return words.search; return this.count === 1 ? words.one : words.many.replace('__N__', this.count); },
    async changed() {
        this.remember();
        const params = new URLSearchParams({ listing: this.mode === 'rent' ? 'rent' : 'sale' });
        Object.entries({ country: this.country, q: this.q.trim(), max_price: this.price, min_ha: this.ha }).forEach(([k, v]) => v && params.set(k, v));
        const run = ++this.run;
        if ([...params.keys()].length === 1) { this.count = null; return; }
        try {
            const res = await fetch(`${countUrl}?${params}`, { headers: { Accept: 'application/json' } });
            const data = res.ok ? await res.json() : null;
            if (run === this.run) this.count = data ? data.count : null;
        } catch { if (run === this.run) this.count = null; }
    },
}));

Alpine.start();

// Analytics events. window.gtag exists only for visitors who accepted cookies; nothing typed into a form is sent.
document.addEventListener('click', (event) => {
    if (event.target.closest?.('a[href*="wa.me"], a[href*="whatsapp"]')) window.gtag?.('event', 'whatsapp_click');
});
document.addEventListener('submit', (event) => {
    const path = new URL(event.target.action || location.href, location.href).pathname;
    if (/enquir/.test(path)) window.gtag?.('event', 'enquiry_sent');
    else if (/call-request/.test(path)) window.gtag?.('event', 'call_request');
});
