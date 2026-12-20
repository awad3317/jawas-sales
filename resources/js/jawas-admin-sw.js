const CACHE_NAME = 'jawas-admin-pwa-v27';

const PRECACHE_URLS = [
  '/admin',
  '/admin/manifest.json',
  '/assets/css/admin.css',
  '/assets/css/admin-overrides.css',
  '/js/jawas-image.js',
  '/js/jawas-admin-api.js',
  '/js/jawas-admin-offline.js',
  '/js/jawas-admin-app.js',
  '/assets/js/alpine.min.js',
  '/assets/admin-icons/icon-192.png',
  '/assets/admin-icons/icon-512.png',
  '/assets/admin-icons/icon-maskable-512.png',
  '/assets/admin-icons/icon.svg'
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
        keys
          .filter((key) => key.startsWith('jawas-admin-pwa-') && key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

/**
 * Stale-While-Revalidate strategy for /admin shell navigations:
 * Returns cached shell immediately (<50ms) and updates the cache silently in the background.
 */
function handleStaleWhileRevalidate(event, request, offlineFallbackUrl) {
  event.respondWith(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.match(request)
        .then((cached) => cached || cache.match(request, { ignoreSearch: true }))
        .then((cached) => {
          const networkFetch = fetch(request, { cache: 'no-store' })
            .then((response) => {
              if (response && response.status === 200 && response.type === 'basic') {
                cache.put(request, response.clone());
              }
              return response;
            })
            .catch(() => cached || (offlineFallbackUrl ? cache.match(offlineFallbackUrl) : undefined));

          if (cached) {
            event.waitUntil(networkFetch.catch(() => undefined));
            return cached;
          }

          return networkFetch;
        });
    })
  );
}

/**
 * Cache-first strategy for versioned static Admin CSS, JS, fonts, and icon assets.
 */
function cacheFirst(request) {
  return caches.match(request)
    .then((cached) => cached || caches.match(request, { ignoreSearch: true }))
    .then((cached) => {
      if (cached) {
        return cached;
      }

      return fetch(request).then((response) => {
        if (response && response.status === 200 && response.type === 'basic') {
          const clone = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
        }
        return response;
      });
    });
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

  // Keep all API endpoints strictly network-only (IndexedDB handles offline data)
  if (url.pathname.startsWith('/api/')) {
    return;
  }

  const isAdminStaticAsset =
    url.pathname.startsWith('/assets/css/admin') ||
    url.pathname.startsWith('/assets/admin-icons/') ||
    url.pathname.startsWith('/assets/fonts/') ||
    url.pathname === '/assets/js/alpine.min.js' ||
    url.pathname === '/js/jawas-image.js' ||
    url.pathname.startsWith('/js/jawas-admin-');

  if (isAdminStaticAsset) {
    event.respondWith(cacheFirst(request));
    return;
  }

  if (url.pathname === '/admin/sw.js') {
    return;
  }

  if (request.mode === 'navigate' || url.pathname === '/admin' || url.pathname.startsWith('/admin/')) {
    handleStaleWhileRevalidate(event, request, '/admin');
  }
});
