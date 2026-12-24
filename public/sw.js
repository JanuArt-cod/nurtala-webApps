const CACHE_NAME = 'nurtala-shell-v5';
const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/favicon.svg',
    '/favicon.ico',
    '/favicon-32x32.png',
    '/apple-touch-icon.png',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-maskable-512.png',
];

const NO_CACHE_DATA_PREFIXES = [
    '/kebaikan/data',
    '/dakwah/data',
    '/belajar-al-quran/surat',
    '/belajar-al-quran/surah/',
    '/ibadah/jadwal-salat',
    '/ibadah/imsakiyah',
    '/ibadah/wilayah/',
    '/ibadah/doa',
];

const BYPASS_EXACT_PATHS = [
    '/robots.txt',
    '/sitemap.xml',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
});

// Aktivasi SW baru hanya dilakukan saat pengguna menyetujui (tidak memaksa reload saat membaca)
self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;
    if (url.pathname === '/admin' || url.pathname.startsWith('/admin/')) return;
    if (url.pathname === '/api' || url.pathname.startsWith('/api/')) return;
    if (BYPASS_EXACT_PATHS.includes(url.pathname)) return;
    if (request.headers.has('X-Inertia')) return;
    if (request.destination === 'audio' || request.destination === 'video') return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const fallback = await caches.match('/offline.html');
                return (
                    fallback ||
                    new Response('Koneksi terputus.', {
                        status: 503,
                        headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                    })
                );
            })
        );
        return;
    }

    const acceptHeader = request.headers.get('Accept') || '';
    const isPublicJsonEndpoint =
        acceptHeader.includes('application/json') ||
        NO_CACHE_DATA_PREFIXES.some((prefix) => url.pathname.startsWith(prefix)) ||
        /^\/quran\/surah\/[^/]+\/tafsir$/.test(url.pathname);

    if (isPublicJsonEndpoint) return;

    if (PRECACHE_URLS.includes(url.pathname)) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request))
        );
    }
});
