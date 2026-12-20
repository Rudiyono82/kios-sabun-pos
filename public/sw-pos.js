// Service Worker untuk Mode Offline Kasir POS Kios Sabun & Parfum
const POS_CACHE_NAME = 'ksp-pos-offline-v1';

const PRECACHE_ASSETS = [
    '/assets/js/pos-offline.js',
    '/assets/images/logo_ksp_thermal.png',
    '/assets/images/qris_ksp.jpg'
];

const CDN_HOSTS = [
    'cdn.jsdelivr.net',
    'code.jquery.com',
    'cdn.datatables.net',
    'fonts.googleapis.com',
    'fonts.gstatic.com'
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(POS_CACHE_NAME).then(function (cache) {
            return Promise.allSettled(
                PRECACHE_ASSETS.map(function (url) {
                    return cache.add(url).catch(function () { return null; });
                })
            );
        }).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.filter(function (k) {
                    return k.indexOf('ksp-pos-offline-') === 0 && k !== POS_CACHE_NAME;
                }).map(function (k) {
                    return caches.delete(k);
                })
            );
        }).then(function () {
            return self.clients.claim();
        })
    );
});

function isPosPageRequest(url) {
    if (url.origin !== self.location.origin) return false;
    var p = url.pathname.replace(/\/+$/, '');
    return p === '/pos' || p.endsWith('/pos');
}

function isLocalAsset(url) {
    if (url.origin !== self.location.origin) return false;
    var p = url.pathname;
    return p.indexOf('/assets/js/pos-offline.js') !== -1 ||
           p.indexOf('/assets/images/logo_ksp_thermal.png') !== -1 ||
           p.indexOf('/assets/images/qris_ksp.jpg') !== -1 ||
           p.indexOf('/uploads/barang/') !== -1;
}

function isCdnAsset(url) {
    return CDN_HOSTS.indexOf(url.hostname) !== -1;
}

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') return;

    var url;
    try {
        url = new URL(req.url);
    } catch (e) {
        return;
    }

    // 1. Halaman Kasir POS: Network-First dengan fallback cache saat offline
    if (req.mode === 'navigate' && isPosPageRequest(url)) {
        event.respondWith(
            fetch(req).then(function (resp) {
                if (resp && resp.ok) {
                    var clone = resp.clone();
                    caches.open(POS_CACHE_NAME).then(function (cache) {
                        cache.put(req, clone).catch(function () {});
                    });
                }
                return resp;
            }).catch(function () {
                return caches.match(req, { ignoreSearch: true }).then(function (cached) {
                    if (cached) return cached;
                    return caches.open(POS_CACHE_NAME).then(function (cache) {
                        return cache.match('/pos');
                    });
                }).then(function (cached) {
                    if (cached) return cached;
                    return new Response(
                        '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>POS Offline</title></head><body style="font-family:sans-serif;text-align:center;padding:40px;background:#0f172a;color:#fff;"><h2>Koneksi Internet Terputus</h2><p>Halaman Kasir POS belum sempat tersimpan di cache browser ini. Silakan hubungkan internet sekali untuk membuka POS terlebih dahulu.</p><button onclick="location.reload()" style="padding:12px 24px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-weight:bold;cursor:pointer;">Coba Muat Ulang</button></body></html>',
                        { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                    );
                });
            })
        );
        return;
    }

    // 2. Aset lokal POS & CDN (CSS/JS/Fonts): Cache-First dengan pembaruan latar belakang (Stale-While-Revalidate)
    if (isLocalAsset(url) || isCdnAsset(url)) {
        event.respondWith(
            caches.match(req).then(function (cached) {
                var fetchPromise = fetch(req).then(function (resp) {
                    if (resp && (resp.ok || resp.type === 'opaque')) {
                        var clone = resp.clone();
                        caches.open(POS_CACHE_NAME).then(function (cache) {
                            cache.put(req, clone).catch(function () {});
                        });
                    }
                    return resp;
                }).catch(function () {
                    return cached || Response.error();
                });

                return cached || fetchPromise;
            })
        );
    }
});
