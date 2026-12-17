<?php

use App\Models\User;

it('publishes PNG icons for installed applications and uses the finWise iOS icon', function () {
    $this->get(route('pwa.manifest'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8')
        ->assertJsonPath('icons.0.src', '/app/icons/finwise-192.png')
        ->assertJsonPath('icons.0.sizes', '192x192')
        ->assertJsonPath('icons.0.type', 'image/png')
        ->assertJsonPath('icons.1.src', '/app/icons/finwise-512.png')
        ->assertJsonPath('icons.1.sizes', '512x512')
        ->assertJsonPath('icons.1.type', 'image/png');

    expect(getimagesize(public_path('apple-touch-icon.png'))[0])->toBe(180)
        ->and(getimagesize(public_path('apple-touch-icon.png'))[1])->toBe(180)
        ->and(file_get_contents(public_path('favicon.svg')))->toBe(file_get_contents(public_path('icons/finwise.svg')))
        ->and(file_get_contents(public_path('service-worker.js')))
        ->toContain('/app/icons/finwise-180.png')
        ->toContain('/app/icons/finwise-192.png')
        ->toContain('/app/icons/finwise-512.png');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('app/icons/finwise-180.png').'"', false)
        ->assertSee('rel="manifest"', false);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('app/icons/finwise-180.png').'"', false);

    $this->get(route('mario'))
        ->assertOk()
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('app/icons/finwise-180.png').'"', false);
});

it('caches previously opened pages and their assets for offline viewing and clears page cache at logout', function () {
    $serviceWorker = file_get_contents(public_path('service-worker.js'));
    $offlineScript = file_get_contents(public_path('offline.js'));
    $transactionsView = file_get_contents(resource_path('views/livewire/transactions/index.blade.php'));

    expect($serviceWorker)
        ->toContain('PAGE_CACHE_NAME')
        ->toContain("request.mode === 'navigate'")
        ->toContain("request.headers.has('X-Livewire-Navigate')")
        ->toContain('cache.match(request, { ignoreSearch: true })')
        ->toContain('const PAGE_CACHE_TTL_MS = 7 * 24 * 60 * 60 * 1000')
        ->toContain('Date.now() - lastActivity > PAGE_CACHE_TTL_MS')
        ->toContain('function normalizePageResponse(response)')
        ->toContain("headers.delete('vary')")
        ->toContain("const STATIC_ASSET_PREFIXES = ['/build/', '/app/', '/games/', '/pattern/', '/icons/', '/profile-photo/']")
        ->toContain('if (isCacheableAsset(url))')
        ->toContain("response.headers.get('content-type')?.includes('text/css')")
        ->toContain('stylesheet.matchAll(/url\\(["\']?([^"\')]+)["\']?\\)/gi)')
        ->toContain("event.data?.type === 'FINWISE_CACHE_CURRENT_VIEW'")
        ->toContain('async function latestCachedPage()')
        ->toContain("url.pathname === '/offline.html' ? null : await cachedPage(request)")
        ->toContain("new URL(key.url).pathname === '/offline.html'")
        ->toContain("response.redirected && responseUrl?.pathname === '/login'")
        ->toContain('[url.pathname, responseUrl.pathname]')
        ->toContain("event.data?.type === 'FINWISE_CLEAR_PAGE_CACHE'")
        ->toContain("event.data?.type === 'FINWISE_RESET_PAGE_CACHE'")
        ->toContain("'/transactions/sync'")
        ->toContain("'/livewire/'");
    expect($serviceWorker)->not->toContain("caches.match('/offline.html')");

    expect($offlineScript)
        ->toContain("updateCachedPages('FINWISE_CLEAR_PAGE_CACHE')")
        ->toContain("updateCachedPages('FINWISE_RESET_PAGE_CACHE')")
        ->toContain('function cacheCurrentOfflineView()')
        ->toContain('document.querySelectorAll(\'script[src], link[rel~="stylesheet"][href], img[src], audio[src], source[src]\')')
        ->toContain("type: 'FINWISE_CACHE_CURRENT_VIEW', pageUrl: location.href, assetUrls")
        ->toContain('href="/transactions"')
        ->toContain("['/login', '/register'].includes(new URL(form.action, location.href).pathname)");
    expect($offlineScript)->not->toContain('offline.html');

    expect($transactionsView)
        ->toContain('id="offline-pending-list"')
        ->and(file_exists(public_path('offline.html')))->toBeFalse();
});
