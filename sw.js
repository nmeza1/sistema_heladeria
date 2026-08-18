const CACHE = 'heladeria-cache-v2';
const STATIC_URLS = [
  '/sistema-heladeria/assets/css/app.css',
  '/sistema-heladeria/assets/js/app.js',
  '/sistema-heladeria/assets/js/print.js',
  '/sistema-heladeria/manifest.json',
  '/sistema-heladeria/offline.php'
];

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE).then(function(cache) {
      return cache.addAll(STATIC_URLS);
    })
  );
  self.skipWaiting();
});

self.addEventListener('fetch', function(event) {
  var url = new URL(event.request.url);

  // Solo interceptar peticiones de nuestro origen
  if (!url.pathname.startsWith('/sistema-heladeria/')) return;

  // Archivos estaticos: cache-first
  if (url.pathname.match(/\.(css|js|png|jpg|svg|json|ico|woff2?)$/)) {
    event.respondWith(
      caches.match(event.request).then(function(response) {
        return response || fetch(event.request).then(function(networkResponse) {
          return caches.open(CACHE).then(function(cache) {
            cache.put(event.request, networkResponse.clone());
            return networkResponse;
          });
        });
      })
    );
    return;
  }

  // PHP / HTML: network-first con fallback offline
  event.respondWith(
    fetch(event.request).then(function(networkResponse) {
      return caches.open(CACHE).then(function(cache) {
        cache.put(event.request, networkResponse.clone());
        return networkResponse;
      });
    }).catch(function() {
      return caches.match(event.request).then(function(cached) {
        return cached || caches.match('/sistema-heladeria/offline.php');
      });
    })
  );
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(names) {
      return Promise.all(names.map(function(name) {
        if (name !== CACHE) return caches.delete(name);
      }));
    }).then(function() {
      return self.clients.claim();
    })
  );
});