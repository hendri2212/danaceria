const CACHE_NAME = "danaceria-static-v3";
const STATIC_ASSETS = ["/manifest.json", "/icons/icon.svg"];

self.addEventListener("install", (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)),
    );
    self.skipWaiting();
});

self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter(
                            (key) =>
                                key.startsWith("tabungan-ceria-") ||
                                (key.startsWith("danaceria-static-") &&
                                    key !== CACHE_NAME),
                        )
                        .map((key) => caches.delete(key)),
                ),
            ),
    );
    self.clients.claim();
});

self.addEventListener("fetch", (event) => {
    const url = new URL(event.request.url);
    if (
        event.request.method !== "GET" ||
        url.origin !== self.location.origin ||
        !STATIC_ASSETS.includes(url.pathname)
    )
        return;

    // Only public branding assets are cached. Account pages always use the network.
    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    event.waitUntil(
                        caches
                            .open(CACHE_NAME)
                            .then((cache) => cache.put(event.request, copy)),
                    );
                }
                return response;
            })
            .catch(() => caches.match(event.request)),
    );
});
