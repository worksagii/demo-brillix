const CACHE_NAME = 'academy-erp-cache-v1';
const STATIC_ASSETS = [
  './assets/js/tailwind.js',
  './assets/js/lucide.js',
  './assets/js/chart.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(STATIC_ASSETS).catch(() => {});
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(keys.map((k) => k !== CACHE_NAME ? caches.delete(k) : null));
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  // We only cache GET requests and static assets, bypassing dynamic PHP files
  const url = new URL(event.request.url);
  if (event.request.method !== 'GET' || url.pathname.endsWith('.php')) {
    return; // Let network handle it directly
  }

  event.respondWith(
    caches.match(event.request).then((cached) => {
      return cached || fetch(event.request).then((response) => {
        if (response.status === 200 && (url.pathname.includes('/assets/') || url.pathname.includes('/uploads/'))) {
          const cacheCopy = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(event.request, cacheCopy));
        }
        return response;
      }).catch(() => {});
    })
  );
});
