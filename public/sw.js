const CACHE_NAME = 'jawas-distributor-pwa-v3';

const PRECACHE_URLS = [
  '/app',
  '/app/login',
  '/manifest.json',
  '/js/jawas-api.js',
  '/assets/css/distributor.css',
  '/assets/js/alpine.min.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_URLS))
      .catch(() => undefined)
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

/**
 * Network-First: always try the network (bypassing the HTTP cache) so testers see
 * fresh HTML/CSS/JS on refresh; fall back to the cached copy only when offline.
 * Versioned assets (?v=filemtime) are matched with ignoreSearch so offline still works.
 */
function networkFirst(request, offlineFallbackUrl) {
  return fetch(request, { cache: 'no-store' })
    .then((response) => {
      if (response && response.status === 200 && response.type === 'basic') {
        const clone = response.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
      }
      return response;
    })
    .catch(() =>
      caches.match(request)
        .then((cached) => cached || caches.match(request, { ignoreSearch: true }))
        .then((cached) => cached || (offlineFallbackUrl ? caches.match(offlineFallbackUrl) : undefined))
    );
}

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  // Never intercept API calls — always live.
  if (url.pathname.startsWith('/api/')) {
    return;
  }

  const isStaticAsset =
    url.pathname.startsWith('/assets/') ||
    url.pathname.startsWith('/js/') ||
    url.pathname === '/manifest.json' ||
    url.pathname === '/favicon.ico';

  if (isStaticAsset) {
    event.respondWith(networkFirst(request, null));
    return;
  }

  if (request.mode === 'navigate' || url.pathname.startsWith('/app')) {
    event.respondWith(networkFirst(request, '/app'));
  }
});
