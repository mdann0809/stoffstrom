/*
 * Stoffstrom – Service-Worker (PWA).
 * Bewusst schlicht: Daten werden NICHT im Handy gespeichert (Datenschutz, immer aktueller Stand).
 * Nur wenn keine Verbindung besteht, erscheint statt einer Browser-Fehlerseite ein Hinweis.
 */
const OFFLINE_URL = '/offline.html';
const CACHE = 'stoffstrom-offline-v1';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.add(OFFLINE_URL)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    // Nur Seitenaufrufe abfangen – alles andere geht direkt ans Netz
    if (event.request.mode !== 'navigate') return;
    event.respondWith(
        fetch(event.request).catch(() => caches.match(OFFLINE_URL))
    );
});
