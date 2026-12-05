const CACHE = 'nafasi-v2';
const SHELL = ['/', '/?lang=sw', '/offline', '/offline?lang=sw', '/app.css', '/app.js', '/icon.svg',
  ...['health', 'fire', 'security'].flatMap((s) => [`/service/${s}`, `/service/${s}?lang=sw`])];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(caches.keys()
    .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
    .then(() => self.clients.claim()));
});

// Network first. The saved copy is only for when there is no connection. Result pages are never
// saved: an old status must not look current.
self.addEventListener('fetch', (event) => {
  const url = new URL(event.request.url);
  if (event.request.method !== 'GET' || url.origin !== location.origin || url.pathname.startsWith('/staff')) return;

  event.respondWith(fetch(event.request).then((response) => {
    if (response.ok && !url.pathname.includes('/area/')) {
      const copy = response.clone();
      caches.open(CACHE).then((cache) => cache.put(event.request, copy));
    }
    return response;
  }).catch(async () => (await caches.match(event.request))
    || caches.match(url.searchParams.get('lang') === 'sw' ? '/offline?lang=sw' : '/offline')));
});
