'use strict';

var VERSION = 'homely-v2';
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

// Notifications push : affichage + pastille sur l'icône de l'app.
self.addEventListener('push', function (event) {
    var data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = {}; }

    var options = {
        body: data.body || '',
        icon: '/assets/icons/icon-192.png',
        badge: '/assets/icons/badge-96.png',
        data: { url: data.url || '/' }
    };
    if (data.tag) {
        options.tag = data.tag;
        options.renotify = true;
    }

    var tasks = [self.registration.showNotification(data.title || 'Homely', options)];

    var nav = self.navigator;
    if (typeof data.badge === 'number' && nav && nav.setAppBadge) {
        tasks.push((data.badge > 0 ? nav.setAppBadge(data.badge) : nav.clearAppBadge()).catch(function () {}));
    }

    event.waitUntil(Promise.all(tasks));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var target = new URL((event.notification.data && event.notification.data.url) || '/', self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windows) {
            for (var i = 0; i < windows.length; i++) {
                if (windows[i].url.indexOf(self.location.origin) === 0 && 'focus' in windows[i]) {
                    return windows[i].focus().then(function (client) {
                        return client.navigate ? client.navigate(target) : client;
                    });
                }
            }
            return self.clients.openWindow(target);
        })
    );
});
