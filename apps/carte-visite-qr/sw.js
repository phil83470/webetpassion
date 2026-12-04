const CACHE_NAME = "wep-carte-v2";
const STATIC_ASSETS = [
    "style.css",
    "app.js",
    "manifest.json"
];

self.addEventListener("install", function (event) {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then(function (cache) {
            return cache.addAll(STATIC_ASSETS);
        })
    );
});

self.addEventListener("activate", function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (key) {
                    return key !== CACHE_NAME;
                }).map(function (key) {
                    return caches.delete(key);
                })
            );
        }).then(function () {
            return self.clients.claim();
        })
    );
});

self.addEventListener("fetch", function (event) {
    if (event.request.method !== "GET") {
        return;
    }

    const url = new URL(event.request.url);

    // Ne jamais mettre en cache ni servir depuis le cache les pages PHP, vCard, navigations ou jetons d'essai
    if (
        event.request.mode === "navigate" ||
        url.pathname.endsWith(".php") ||
        url.pathname.endsWith("/") ||
        url.searchParams.has("trial") ||
        url.searchParams.has("action")
    ) {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(function () {
            return caches.match(event.request);
        })
    );
});
