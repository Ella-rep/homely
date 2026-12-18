'use strict';

var VERSION = 'homely-v1';
var STATIC_CACHE = VERSION + '-static';
var SHELL = ['/offline.html', '/assets/style.css', '/assets/app.js', '/assets/icons/icon-192.png'];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then(function (cache) { return cache.addAll(SHELL); })
            .then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) {
                return Promise.all(keys.filter(function (k) { return k !== STATIC_CACHE; }).map(function (k) { return caches.delete(k); }));
            })
            .then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') return;

    var url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (url.pathname.indexOf('/api') === 0) return;

    // Pages : réseau d'abord, jamais mises en cache (données du foyer, CSRF) ; repli hors ligne.
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(function () { return caches.match('/offline.html'); })
        );
        return;
    }

    // Assets statiques : stale-while-revalidate.
    if (url.pathname.indexOf('/assets/') === 0) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(function (cache) {
                return cache.match(req).then(function (cached) {
                    var network = fetch(req).then(function (res) {
                        if (res.ok) cache.put(req, res.clone());
                        return res;
                    }).catch(function () { return cached; });
                    return cached || network;
                });
            })
        );
    }
});
