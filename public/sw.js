/* Keeps the island pages a signed-out visitor has opened, so they still open without a connection. Nothing else is stored. */
const CACHE = 'uniqueisland-v2';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((c) => c.add('/offline.html')));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

// New-island notifications the visitor asked for in the site footer.
self.addEventListener('push', (event) => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = {}; }
    const url = typeof data.url === 'string' && data.url.startsWith(self.location.origin) ? data.url : self.location.origin + '/islands';
    event.waitUntil(self.registration.showNotification(data.title || 'New island', { body: data.body || '', icon: data.icon || '/favicon.svg', data: { url } }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || self.location.origin;
    event.waitUntil(self.clients.openWindow(url));
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || request.mode !== 'navigate' || url.origin !== self.location.origin) return;

    event.respondWith(
        fetch(request)
            .then((response) => {
                // The server marks a page as safe to keep (a public island page seen by a signed-out visitor). Account, host and admin pages are never stored.
                if (response.ok && response.headers.get('X-Offline-OK') === '1') {
                    const copy = response.clone();
                    caches.open(CACHE).then((c) => c.put(request, copy));
                }
                return response;
            })
            .catch(() => caches.match(request).then((cached) => cached || caches.match('/offline.html')))
    );
});
