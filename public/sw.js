const CACHE_NAME = 'jawas-distributor-pwa-v36';
const NAV_BACKGROUND_TIMEOUT_MS = 4000;
const NAV_UNCACHED_TIMEOUT_MS = 3000;
const STATIC_MISS_TIMEOUT_MS = 6000;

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
  '/js/jawas-image.js?v=36',
  '/js/jawas-api.js?v=36',
  '/js/jawas-offline.js?v=36',
  '/js/jawas-statement-image.js?v=36',
  '/js/jawas-distributor-app.js?v=36',
  '/assets/css/distributor.css',
  '/assets/css/distributor-overrides.css?v=36',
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
        keys
          .filter((key) => !key.startsWith('jawas-admin-pwa-') && key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

/**
 * Perform a fetch bounded by an AbortController timeout so Lie-Fi requests never hang sockets.
 */
function fetchWithTimeout(request, timeoutMs, initOptions) {
  const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
  const timer = controller ? setTimeout(() => controller.abort(), timeoutMs) : null;
  const opts = Object.assign({}, initOptions || {});
  if (controller) {
    opts.signal = controller.signal;
  }

  return fetch(request, opts)
    .finally(() => {
      if (timer) {
        clearTimeout(timer);
      }
    });
}

function resolveOfflineShell(cache, pathname, offlineFallbackUrl) {
  if (pathname && pathname.startsWith('/app/statement/')) {
    return cache.match('/app/statement/1')
      .then((stmtShell) => stmtShell || (offlineFallbackUrl ? cache.match(offlineFallbackUrl) : undefined));
  }
  return offlineFallbackUrl ? cache.match(offlineFallbackUrl) : Promise.resolve(undefined);
}

/**
 * Instant Stale-While-Revalidate strategy for /app and /app/* navigations:
 * - Cached routes return in 0ms while refreshing silently in the background (4000ms cap).
 * - Uncached dynamic routes (e.g. /app/statement/15) race network against 3000ms and fall back cleanly to the cached shell.
 */
function handleStaleWhileRevalidate(event, request, pathname, offlineFallbackUrl) {
  event.respondWith(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.match(request)
        .then((cached) => cached || cache.match(request, { ignoreSearch: true }))
        .then((cached) => {
          if (cached) {
            const bgRefresh = fetchWithTimeout(request, NAV_BACKGROUND_TIMEOUT_MS, { cache: 'no-store' })
              .then((response) => {
                if (response && response.status === 200 && response.type === 'basic') {
                  return cache.put(request, response.clone());
                }
                return undefined;
              })
              .catch(() => undefined);

            event.waitUntil(bgRefresh);
            return cached;
          }

          return fetchWithTimeout(request, NAV_UNCACHED_TIMEOUT_MS, { cache: 'no-store' })
            .then((response) => {
              if (response && response.status === 200 && response.type === 'basic') {
                cache.put(request, response.clone());
              }
              return response;
            })
            .catch(() => resolveOfflineShell(cache, pathname, offlineFallbackUrl));
        });
    })
  );
}

/**
 * Cache-First strategy for same-origin static assets.
 * Versioned assets (?v=...) match strictly first and only fall back to ignoreSearch when offline
 * so a deploy bump (?v=36) can never serve a stale older cached JS/CSS file online.
 */
function cacheFirst(request) {
  let hasVersionParam = false;
  try {
    hasVersionParam = new URL(request.url).searchParams.has('v');
  } catch (err) {}

  return caches.match(request)
    .then((cached) => {
      if (cached) {
        return cached;
      }

      if (hasVersionParam) {
        return fetchWithTimeout(request, STATIC_MISS_TIMEOUT_MS)
          .then((response) => {
            if (response && response.status === 200 && response.type === 'basic') {
              const clone = response.clone();
              caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
            }
            return response;
          })
          .catch(() => caches.match(request, { ignoreSearch: true }));
      }

      return caches.match(request, { ignoreSearch: true }).then((looseCached) => {
        if (looseCached) {
          return looseCached;
        }
        return fetchWithTimeout(request, STATIC_MISS_TIMEOUT_MS)
          .then((response) => {
            if (response && response.status === 200 && response.type === 'basic') {
              const clone = response.clone();
              caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
            }
            return response;
          });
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

  // Always let the browser check /sw.js updates directly from network
  if (url.pathname === '/sw.js') {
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
    event.respondWith(cacheFirst(request));
    return;
  }

  if (request.mode === 'navigate' || url.pathname.startsWith('/app')) {
    handleStaleWhileRevalidate(event, request, url.pathname, '/app');
  }
});
