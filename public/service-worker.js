const CACHE_VERSION = new URL(self.location.href).searchParams.get('v') || '1.0.6.0';
const CACHE_NAME = `finwise-shell-${CACHE_VERSION}`;
const PAGE_CACHE_NAME = `finwise-pages-${CACHE_VERSION}`;
const PAGE_CACHE_TTL_MS = 7 * 24 * 60 * 60 * 1000;
const PAGE_ACTIVITY_URL = new URL('/__finwise-page-cache-activity__', self.location.origin).href;
const APP_SHELL = ['/offline.js', '/manifest.webmanifest', '/favicon.ico', '/apple-touch-icon.png', '/icons/finwise.svg', '/app/icons/finwise-180.png', '/app/icons/finwise-192.png', '/app/icons/finwise-512.png'];
const PAGE_CACHE_EXCLUSIONS = ['/login', '/register', '/logout', '/transactions/sync', '/livewire/'];
const STATIC_ASSET_PREFIXES = ['/build/', '/app/', '/games/', '/pattern/', '/icons/', '/profile-photo/'];

function isCacheableAsset(url) {
    return STATIC_ASSET_PREFIXES.some((prefix) => url.pathname.startsWith(prefix))
        || ['/favicon.ico', '/apple-touch-icon.png', '/manifest.webmanifest'].includes(url.pathname)
        || (url.pathname.startsWith('/livewire/') && /\.(?:js|css)$/.test(url.pathname));
}

function canCachePage(request, response) {
    const url = new URL(request.url);
    const responseUrl = response.url ? new URL(response.url) : url;
    return response.ok
        && response.headers.get('content-type')?.includes('text/html')
        && responseUrl.origin === self.location.origin
        && !PAGE_CACHE_EXCLUSIONS.some((path) => [url.pathname, responseUrl.pathname]
            .some((pathname) => pathname === path || pathname.startsWith(`${path}/`)));
}

async function fetchAndCachePage(request) {
    const response = await fetch(request);
    const responseUrl = response.url ? new URL(response.url) : null;
    if (response.redirected && responseUrl?.pathname === '/login') {
        try {
            const cache = await caches.open(PAGE_CACHE_NAME);
            const keys = await cache.keys();
            if (keys.some((key) => key.url !== PAGE_ACTIVITY_URL)) await touchPageCache(cache);
        } catch (_) {}
    }
    if (canCachePage(request, response)) {
        try {
            const cache = await caches.open(PAGE_CACHE_NAME);
            await cache.put(request, normalizePageResponse(response));
            await touchPageCache(cache, request.url);
        } catch (_) {}
    }
    return response;
}

function normalizePageResponse(response) {
    const headers = new Headers(response.headers);
    headers.delete('vary');

    const copy = response.clone();
    return new Response(copy.body, { status: copy.status, statusText: copy.statusText, headers });
}

async function cacheAsset(urlValue) {
    const url = new URL(urlValue, self.location.origin);
    if (url.origin !== self.location.origin || !isCacheableAsset(url)) return;

    const request = new Request(url.href, { credentials: 'same-origin' });
    const cache = await caches.open(CACHE_NAME);
    if (!url.pathname.startsWith('/profile-photo/') && await cache.match(request, { ignoreSearch: true })) return;
    const response = await fetch(request);
    if (!response.ok || response.headers.get('content-type')?.includes('text/html')) return;

    try {
        await cache.put(request, normalizePageResponse(response));
    } catch (_) {}

    if (response.headers.get('content-type')?.includes('text/css')) {
        const stylesheet = await response.clone().text();
        const dependencies = [...stylesheet.matchAll(/url\(["']?([^"')]+)["']?\)/gi)]
            .map((match) => new URL(match[1], url).href)
            .filter((dependency) => /\.(?:woff2?|ttf|otf|png|jpe?g|webp|svg)(?:$|\?)/i.test(new URL(dependency).pathname));
        await Promise.all(dependencies.map((dependency) => cacheAsset(dependency).catch(() => {})));
    }
}

async function touchPageCache(cache, pageUrl = null) {
    const previous = await cache.match(PAGE_ACTIVITY_URL);
    const previousActivity = previous ? await previous.json() : {};
    await cache.put(PAGE_ACTIVITY_URL, new Response(JSON.stringify({
        lastActivity: Date.now(),
        lastPageUrl: pageUrl || previousActivity.lastPageUrl || null,
    }), {
        headers: { 'Content-Type': 'application/json' },
    }));
}

async function isPageCacheFresh(cache) {
    const activity = await cache.match(PAGE_ACTIVITY_URL);
    let lastActivity = activity ? Number((await activity.json()).lastActivity) : 0;
    if (!lastActivity) {
        const cachedRequests = await cache.keys();
        const cachedPages = await Promise.all(cachedRequests
            .filter((cachedRequest) => cachedRequest.url !== PAGE_ACTIVITY_URL)
            .map((cachedRequest) => cache.match(cachedRequest)));
        lastActivity = Math.max(0, ...cachedPages.map((cachedPage) => Date.parse(cachedPage?.headers.get('date') || '') || 0));
    }

    if (!lastActivity || Date.now() - lastActivity > PAGE_CACHE_TTL_MS) {
        await caches.delete(PAGE_CACHE_NAME);
        return null;
    }

    return true;
}

async function cachedPage(request) {
    const cache = await caches.open(PAGE_CACHE_NAME);
    if (!await isPageCacheFresh(cache)) return null;
    return (await cache.match(request)) || (await cache.match(request, { ignoreSearch: true })) || null;
}

async function latestCachedPage() {
    const cache = await caches.open(PAGE_CACHE_NAME);
    if (!await isPageCacheFresh(cache)) return null;

    const activityResponse = await cache.match(PAGE_ACTIVITY_URL);
    const activity = activityResponse ? await activityResponse.json() : {};
    if (activity.lastPageUrl && new URL(activity.lastPageUrl).pathname !== '/offline.html') {
        const lastPage = await cache.match(activity.lastPageUrl, { ignoreSearch: true });
        if (lastPage) return lastPage;
    }

    const keys = (await cache.keys()).reverse();
    for (const key of keys) {
        if (key.url === PAGE_ACTIVITY_URL || new URL(key.url).pathname === '/offline.html') continue;
        const page = await cache.match(key);
        if (page) return page;
    }

    return null;
}

async function resetPageCache() {
    await clearPageCache();
    await touchPageCache(await caches.open(PAGE_CACHE_NAME));
}

async function clearPageCache() {
    await caches.delete(PAGE_CACHE_NAME);
    const assets = await caches.open(CACHE_NAME);
    const privateImages = (await assets.keys()).filter((request) => new URL(request.url).pathname.startsWith('/profile-photo/'));
    await Promise.all(privateImages.map((request) => assets.delete(request)));
}

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('finwise-shell-') && key !== CACHE_NAME).map((key) => caches.delete(key)))));
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Daily freshness checks are initiated by the open page, never by the worker.
    if (url.pathname === '/offline.js' && url.searchParams.has('__finwise_daily_check')) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetchAndCachePage(request).catch(async () => {
            const cached = url.pathname === '/offline.html' ? null : await cachedPage(request);
            return cached || (await latestCachedPage()) || Response.error();
        }));
        return;
    }

    // Livewire's wire:navigate requests use GET HTML fetches rather than browser navigations.
    if (request.method === 'GET' && request.headers.has('X-Livewire-Navigate') && request.headers.get('accept')?.includes('text/html')) {
        event.respondWith(fetchAndCachePage(request).catch(async () => (await cachedPage(request)) || (await latestCachedPage()) || Response.error()));
        return;
    }

    if (isCacheableAsset(url)) {
        const cachePromise = caches.open(CACHE_NAME);
        const update = fetch(request).then(async (response) => {
            if (response.ok) {
                try { await (await cachePromise).put(request, normalizePageResponse(response)); } catch (_) {}
            }
            return response;
        });
        event.waitUntil(update.catch(() => {}));
        event.respondWith(cachePromise.then(async (cache) => (await cache.match(request)) || cache.match(request, { ignoreSearch: true })).then((cached) => {
            if (cached) return cached;
            return update;
        }));
        return;
    }

    if (APP_SHELL.includes(url.pathname)) {
        if (url.pathname === '/offline.js') {
            event.respondWith(caches.open(CACHE_NAME).then(async (cache) => {
                const cached = await cache.match(request);
                if (cached) return cached;
                const response = await fetch(request);
                if (response.ok) await cache.put(request, response.clone());
                return response;
            }));
            return;
        }

        event.respondWith(caches.match(request).then((cached) => cached || fetch(request)));
    }
});

self.addEventListener('sync', (event) => {
    if (event.tag === 'finwise-transaction-sync') {
        event.waitUntil(syncPendingTransactions());
    }
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'FINWISE_CACHE_CURRENT_VIEW') {
        const pageUrl = new URL(event.data.pageUrl || '/', self.location.origin);
        const assetUrls = Array.isArray(event.data.assetUrls) ? event.data.assetUrls.slice(0, 100) : [];
        event.waitUntil(Promise.all([
            pageUrl.origin === self.location.origin
                ? fetchAndCachePage(new Request(pageUrl.href, { credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Livewire-Navigate': '1' } })).catch(() => {})
                : Promise.resolve(),
            ...assetUrls.map((assetUrl) => cacheAsset(assetUrl).catch(() => {})),
        ]));
        return;
    }

    if (event.data?.type === 'FINWISE_CLEAR_PAGE_CACHE') {
        event.waitUntil(clearPageCache());
        return;
    }

    if (event.data?.type === 'FINWISE_RESET_PAGE_CACHE') {
        event.waitUntil(resetPageCache());
        return;
    }

    if (event.data?.type !== 'FINWISE_SHOW_NOTIFICATION' || Notification.permission !== 'granted') return;
    event.waitUntil(self.registration.showNotification(event.data.title, {
        body: event.data.body,
        icon: '/icons/finwise.svg',
        badge: '/icons/finwise.svg',
        data: { url: '/' },
    }));
});

self.addEventListener('push', (event) => {
    let message = {};
    try { message = event.data?.json() || {}; }
    catch (_) { message = { body: event.data?.text() || '' }; }

    event.waitUntil(self.registration.showNotification(message.title || 'finWise', {
        body: message.body || '',
        icon: '/icons/finwise.svg',
        badge: '/icons/finwise.svg',
        data: { url: message.url || '/dashboard' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
        const targetUrl = new URL(event.notification.data?.url || '/dashboard', self.location.origin).href;
        const app = clients.find((client) => new URL(client.url).origin === self.location.origin);
        if (app) return app.navigate(targetUrl).then(() => app.focus());
        return self.clients.openWindow(targetUrl);
    }));
});

async function readStore(storeName, requestName) {
    const db = await new Promise((resolve, reject) => {
        const request = indexedDB.open('finwise-offline');
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('meta')) db.createObjectStore('meta', { keyPath: 'id' });
            if (!db.objectStoreNames.contains('queue')) db.createObjectStore('queue', { keyPath: 'client_id' });
            if (!db.objectStoreNames.contains('snapshot')) db.createObjectStore('snapshot', { keyPath: 'id' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
    return new Promise((resolve, reject) => {
        const transaction = db.transaction(storeName, 'readonly');
        const request = transaction.objectStore(storeName)[requestName]();
        request.onsuccess = () => resolve({ value: request.result, db });
        request.onerror = () => { db.close(); reject(request.error); };
    });
}

async function syncPendingTransactions() {
    try {
        const { value: meta, db: metaDb } = await readStore('meta', 'getAll');
        metaDb.close();
        const owner = meta.find((item) => item.id === 'finance');
        if (!owner) return;

        const { value: queue, db } = await readStore('queue', 'getAll');
        const pending = queue.filter((item) => item.owner_id === owner.userId).slice(0, 50);
        db.close();
        if (!pending.length) return;

        const response = await fetch('/transactions/sync', {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': owner.csrfToken },
            body: JSON.stringify({ owner_id: owner.userId, transactions: pending }),
        });
        if (!response.ok) throw new Error('Sync not accepted');
        const result = await response.json();
        if (result.synced?.length) {
            const { db: writeDb } = await readStore('queue', 'getAll');
            const transaction = writeDb.transaction('queue', 'readwrite');
            result.synced.forEach((id) => transaction.objectStore('queue').delete(id));
            await new Promise((resolve, reject) => { transaction.oncomplete = resolve; transaction.onerror = () => reject(transaction.error); });
            writeDb.close();
        }
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        clients.forEach((client) => client.postMessage({ type: 'FINWISE_SYNC' }));
    } catch (_) {
        // The browser retries background sync when the network or session becomes available.
    }
}
