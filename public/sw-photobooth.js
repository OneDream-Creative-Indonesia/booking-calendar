const CACHE_NAME = 'snapfun-photobooth-offline-v3';
const PRECACHE_URLS = [
    '/photobooth',
    '/manifest-photobooth.json',
    '/js/sf-qrcode.js',
    '/js/sf-offline-store.js',
    '/img/logo/snapfun-booth-receipt.png',
    '/img/Pinpin-01.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return Promise.allSettled(PRECACHE_URLS.map((url) => cache.add(url)));
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Jangan cache API dinamis
    if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/livewire/')) {
        return;
    }

    // Cache-first untuk aset offline inti
    if (PRECACHE_URLS.includes(url.pathname) || url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(req).then((cached) => {
                if (cached) return cached;
                return fetch(req).then((res) => {
                    if (res && res.status === 200) {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
                    }
                    return res;
                }).catch(() => cached);
            })
        );
        return;
    }

    // Network-first + fallback cache untuk halaman /photobooth
    if (url.pathname === '/photobooth') {
        event.respondWith(
            fetch(req)
                .then((res) => {
                    if (res && res.status === 200) {
                        const clone = res.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
                    }
                    return res;
                })
                .catch(() => caches.match(req))
        );
    }
});
