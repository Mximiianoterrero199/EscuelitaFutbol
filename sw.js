/**
 * EFI — Service Worker v1.2
 * Estrategia: Network-first para páginas PHP, Cache-first para assets estáticos.
 */

const CACHE_NAME = 'efi-cache-v1';

// Derivar el base path automáticamente desde la ubicación del SW
// El SW está en /ESCUELITA/sw.js → base = /ESCUELITA/
const SW_URL  = new URL(self.location.href);
const BASE    = SW_URL.pathname.replace(/sw\.js$/, ''); // ej: /ESCUELITA/
const OFFLINE_URL = BASE + 'offline';

// Assets estáticos que se precargan al instalar el SW
const PRECACHE_URLS = [
    BASE + 'offline',
    BASE + 'assets/css/style.css',
    BASE + 'assets/js/script.js',
    BASE + 'assets/icons/icon-192x192.png',
    BASE + 'assets/icons/icon-512x512.png',
];

// ── Instalación ─────────────────────────────────────────────────────────────
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(PRECACHE_URLS))
    );
    self.skipWaiting();
});

// ── Activación ───────────────────────────────────────────────────────────────
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(k => k !== CACHE_NAME)
                    .map(k => caches.delete(k))
            )
        )
    );
    self.clients.claim();
});

// ── Fetch ────────────────────────────────────────────────────────────────────
self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);

    // Solo interceptar requests de nuestro propio origen
    if (url.origin !== location.origin) return;

    // Ignorar peticiones que no son GET
    if (request.method !== 'GET') return;

    // Assets estáticos → Cache-first
    const isStatic = /\.(css|js|png|jpg|jpeg|webp|svg|woff2?|ico)$/i.test(url.pathname);

    if (isStatic) {
        event.respondWith(
            caches.match(request).then(cached => {
                if (cached) return cached;
                return fetch(request).then(response => {
                    if (response && response.status === 200) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then(cache => cache.put(request, clone));
                    }
                    return response;
                }).catch(() => caches.match(BASE + 'assets/icons/icon-192x192.png'));
            })
        );
        return;
    }

    // Páginas PHP → Network-first, con fallback offline
    event.respondWith(
        fetch(request)
            .then(response => {
                // Guardar en cache solo respuestas exitosas (evitar cachear redirecciones de login)
                if (response && response.status === 200 && response.type === 'basic') {
                    const clone = response.clone();
                    caches.open(CACHE_NAME).then(cache => cache.put(request, clone));
                }
                return response;
            })
            .catch(async () => {
                // Offline: intentar cache, si no hay → página offline
                const cached = await caches.match(request);
                return cached || caches.match(OFFLINE_URL);
            })
    );
});

// ── Push Notifications (preparado para futuro) ──────────────────────────────
self.addEventListener('push', event => {
    if (!event.data) return;
    const data = event.data.json();
    self.registration.showNotification(data.title || 'Escuelita de Fútbol', {
        body:  data.body  || '',
        icon:  BASE + 'assets/icons/icon-192x192.png',
        badge: BASE + 'assets/icons/icon-192x192.png',
    });
});
