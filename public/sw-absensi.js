// Service Worker Minimal untuk PWA Absensi Karyawan Kios Sabun & Parfum (Android)
const CACHE_NAME = 'ksp-absensi-v1';

self.addEventListener('install', function (event) {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

// Network-first strategy: selalu pastikan data absensi & jam server akurat
self.addEventListener('fetch', function (event) {
    if (event.request.method !== 'GET') return;
    event.respondWith(
        fetch(event.request).catch(function () {
            return new Response(
                '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title></head><body style="font-family:sans-serif;text-align:center;padding:40px;background:#0f172a;color:#fff;"><h2>Koneksi Internet Terputus</h2><p>Aktifkan data seluler / WiFi HP Anda lalu muat ulang halaman Absensi KSP.</p><button onclick="location.reload()" style="padding:12px 24px;border-radius:10px;border:none;background:#0284c7;color:#fff;font-weight:bold;">Muat Ulang</button></body></html>',
                { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
            );
        })
    );
});
