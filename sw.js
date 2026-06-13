const CACHE_NAME = 'radhika-menu-v1';
const ASSETS = [
  'index.php',
  'assets/css/style.css',
  'assets/js/qrcode.min.js',
  'manifest.json'
];

// Install Service Worker
self.addEventListener('install', (e) => {
  e.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(ASSETS);
    }).then(() => self.skipWaiting())
  );
});

// Activate Service Worker & Clean Old Caches
self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Network-First with Cache-Fallback Strategy
self.addEventListener('fetch', (e) => {
  // Only process GET requests and do not cache API endpoints or admin/staff dashboards
  if (
    e.request.method !== 'GET' || 
    e.request.url.includes('/api/') || 
    e.request.url.includes('/admin/') || 
    e.request.url.includes('/cashier/') || 
    e.request.url.includes('/kitchen/')
  ) {
    return;
  }

  e.respondWith(
    fetch(e.request)
      .then((res) => {
        // Cache the updated page response
        const resClone = res.clone();
        caches.open(CACHE_NAME).then((cache) => {
          cache.put(e.request, resClone);
        });
        return res;
      })
      .catch(() => {
        // Fallback to cache if network is unavailable
        return caches.match(e.request);
      })
  );
});
