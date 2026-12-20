const CACHE_NAME = 'jawas-distributor-pwa-v30';

const PRECACHE_URLS = [
  '/app',
  '/app/login',
  '/app/statement/1',
  '/app/pos',
  '/app/custody',
  '/app/inventory',
  '/manifest.json',
  '/favicon.ico',
  '/favicon.svg',
  '/assets/icons/jawas-logo.svg',
  '/assets/icons/icon-192.png',
  '/assets/icons/icon-512.png',
  '/assets/icons/icon-maskable-512.png',
  '/assets/icons/apple-touch-icon.png',
  '/js/jawas-image.js',
  '/js/jawas-api.js',
  '/js/jawas-offline.js',
  '/js/jawas-statement-image.js',
  '/assets/css/distributor.css',
  '/assets/css/distributor-overrides.css',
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
 * Network-First strategy for HTML, CSS, and JS assets:
 * Always attempts live network first (bypassing stale HTTP cache) and falls back to Cache Storage when offline.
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

  // Never intercept Admin PWA routes, Service Worker, manifest, or Admin static assets
  if (
    url.pathname === '/admin' ||
    url.pathname.startsWith('/admin/') ||
    url.pathname.startsWith('/assets/css/admin') ||
    url.pathname.startsWith('/assets/admin-icons/') ||
    url.pathname.startsWith('/js/jawas-admin-')
  ) {
    return;
  }

  // Keep /api/* strictly network-only
  if (url.pathname.startsWith('/api/')) {
    return;
  }

  const isStaticAsset =
    url.pathname.startsWith('/assets/') ||
    url.pathname.startsWith('/js/') ||
    url.pathname === '/manifest.json' ||
    url.pathname === '/favicon.ico' ||
    url.pathname === '/favicon.svg';

  if (isStaticAsset) {
    event.respondWith(networkFirst(request, null));
    return;
  }

  if (request.mode === 'navigate' || url.pathname.startsWith('/app')) {
    event.respondWith(networkFirst(request, '/app'));
  }
});
