<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-game-launch="{{ request()->query('game_launch') === '1' ? 'true' : 'false' }}" data-maganghub-visible="{{ request()->cookie('finwise_maganghub_visibility') === '1' ? 'true' : 'false' }}" data-pwa-version="{{ config('pwa.manifest.version') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#00D09E">
    <style>
        html[data-balance-hidden="true"] [data-balance-value]:not([data-game-title]) { position: relative !important; color: transparent !important; -webkit-text-fill-color: transparent !important; }
        html[data-balance-hidden="true"] [data-balance-value]:not([data-game-title])::after { content: "••••••"; position: absolute; inset: 0; overflow: hidden; color: var(--color-nav, #052224) !important; -webkit-text-fill-color: currentColor !important; white-space: nowrap; pointer-events: none; }
    </style>
    <script>
        try { document.documentElement.dataset.balanceHidden = String(localStorage.getItem('finwise-balance-hidden') === 'true'); }
        catch (_) { document.documentElement.dataset.balanceHidden = 'false'; }
    </script>
    <script>
        (() => {
            if (window.finwiseAppearance) return;
            const defaults = { theme: 'light', accent: 'green', textColor: 'default', font: 'poppins', size: '16', pattern: 'none', analysisChart: 'bar', disableZoom: true, gameLoaderAnimated: false, gameLoaderSound: false, gameLoaderStyle: '1', showMagangHubAttendance: false };
            const allowed = {
                theme: ['light', 'dark'],
                accent: ['green', 'blue', 'pink', 'purple', 'orange', 'red'],
                textColor: ['default', 'black', 'white', 'blue', 'pink', 'green'],
                font: ['poppins', 'system', 'arial', 'georgia'],
                size: ['14', '16', '18', '20'],
                pattern: ['none', 'fuzzy-duck-40', 'rare-snake-68'],
                analysisChart: ['bar', 'line', 'pie'],
                disableZoom: [true, false],
                gameLoaderAnimated: [true, false],
                gameLoaderSound: [true, false],
                gameLoaderStyle: ['1', '2', '3'],
                showMagangHubAttendance: [true, false],
            };
            const normalize = (value = {}) => Object.fromEntries(
                Object.keys(defaults).map((key) => [key, allowed[key].includes(value[key]) ? value[key] : defaults[key]])
            );
            const syncMagangHubCookie = (settings) => {
                document.cookie = settings.showMagangHubAttendance
                    ? 'finwise_maganghub_visibility=1; Path=/; SameSite=Lax; Max-Age=31536000'
                    : 'finwise_maganghub_visibility=; Path=/; SameSite=Lax; Max-Age=0';
            };
            const root = document.documentElement;
            if (root.dataset.gameLaunch === 'true') {
                const launchUrl = new URL(window.location.href);
                launchUrl.searchParams.delete('game_launch');
                launchUrl.searchParams.delete('game_icon');
                launchUrl.searchParams.delete('game_loader_style');
                launchUrl.searchParams.delete('game_loader_started_at');
                window.history.replaceState(window.history.state, '', launchUrl);
            }
            const apply = (value) => {
                const settings = normalize(value);
                root.dataset.theme = settings.theme;
                root.dataset.accent = settings.accent;
                root.dataset.textColor = settings.textColor;
                root.dataset.font = settings.font;
                root.dataset.fontSize = settings.size;
                root.dataset.pattern = settings.pattern;
                root.dataset.gameLoaderStyle = settings.gameLoaderStyle;
                root.dataset.gameLoaderAnimated = String(settings.gameLoaderAnimated);
                root.dataset.disableZoom = String(settings.disableZoom);
                root.style.touchAction = settings.disableZoom ? 'pan-x pan-y' : '';
                const viewport = document.querySelector('meta[name="viewport"]');
                if (viewport) viewport.content = settings.disableZoom
                    ? 'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no'
                    : 'width=device-width, initial-scale=1';
                return settings;
            };
            window.finwiseAppearance = {
                read() {
                    try {
                        const saved = JSON.parse(localStorage.getItem('finwise-appearance') || '{}');
                        if (saved.gameLoaderStyleVersion !== 2) {
                            saved.gameLoaderStyle = defaults.gameLoaderStyle;
                            saved.gameLoaderStyleVersion = 2;
                            localStorage.setItem('finwise-appearance', JSON.stringify(saved));
                        }
                        return normalize(saved);
                    }
                    catch (_) { return { ...defaults }; }
                },
                save(value) {
                    const settings = apply(value);
                    try { localStorage.setItem('finwise-appearance', JSON.stringify({ ...settings, gameLoaderStyleVersion: 2 })); } catch (_) {}
                    syncMagangHubCookie(settings);
                    return settings;
                },
                apply,
            };
            const initialSettings = window.finwiseAppearance.read();
            initialSettings.showMagangHubAttendance = root.dataset.maganghubVisible === 'true';
            apply(initialSettings);
            syncMagangHubCookie(initialSettings);
            try { localStorage.setItem('finwise-appearance', JSON.stringify({ ...initialSettings, gameLoaderStyleVersion: 2 })); } catch (_) {}
            document.addEventListener('livewire:navigated', () => {
                window.finwiseAppearance.apply(window.finwiseAppearance.read());
            });
            window.addEventListener('storage', (event) => {
                if (event.key === 'finwise-appearance') {
                    try {
                        const settings = apply(JSON.parse(event.newValue || '{}'));
                        syncMagangHubCookie(settings);
                        if (settings.showMagangHubAttendance !== (root.dataset.maganghubVisible === 'true')) window.location.reload();
                    } catch (_) {
                        const settings = apply(defaults);
                        syncMagangHubCookie(settings);
                        if (settings.showMagangHubAttendance !== (root.dataset.maganghubVisible === 'true')) window.location.reload();
                    }
                }
            });
            const appearanceAttributes = ['data-theme', 'data-accent', 'data-text-color', 'data-font', 'data-font-size', 'data-pattern', 'data-game-loader-style'];
            new MutationObserver(() => {
                const settings = window.finwiseAppearance.read();
                const values = [settings.theme, settings.accent, settings.textColor, settings.font, settings.size, settings.pattern, settings.gameLoaderStyle];
                if (appearanceAttributes.some((attribute, index) => root.getAttribute(attribute) !== values[index])) apply(settings);
            }).observe(root, { attributes: true, attributeFilter: appearanceAttributes });
        })();
    </script>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('icons/finwise.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('app/icons/finwise-180.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <title>{{ $title ?? 'finWise' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@300;400;500;600&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('pattern/fuzzy-duck-40/style.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('pattern/rare-snake-68/style.css') }}?v=3">
    @livewireStyles
</head>
<body class="bg-slate-200 font-poppins">
    <div class="app-shell relative mx-auto min-h-dvh max-w-[430px] bg-main shadow-xl">
        @if (request()->query('game_launch') === '1')
        <div id="game-loading-screen" class="game-loading-screen" style="display:flex" role="status" aria-live="polite">
            @if (request()->query('game_launch') === '1')
            <div class="game-loading-launch-icon" aria-hidden="true">
                @if (request()->query('game_icon') === 'mario')
                    <div class="game-launch-icon-tile"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt=""></div>
                @elseif (request()->query('game_icon') === 'sudoku')
                    <div class="game-launch-icon-tile grid place-items-center"><x-icon name="sudoku" /></div>
                @elseif (request()->query('game_icon') === 'bloom')
                    <div class="game-launch-icon-tile grid place-items-center"><x-icon name="bloom" /></div>
                @else
                    @if (request()->query('game_icon') === 'quiz')
                        <div class="game-launch-icon-tile grid place-items-center"><x-icon name="quiz" data-game-launch-symbol="quiz" /></div>
                    @else
                        <div class="game-launch-icon-tile grid place-items-center"><x-icon name="gamepad" /></div>
                    @endif
                @endif
            </div>
            @endif
            <div class="game-loader-variant" data-game-loader-variant="1"><x-game.loader-1 /></div>
            <div class="game-loader-variant" data-game-loader-variant="2"><x-game.loader-2 /></div>
            <div class="game-loader-variant" data-game-loader-variant="3"><x-game.loader-3 /></div>
            <span class="sr-only">{{ __('ui.sudoku_loading') }}</span>
        </div>
        <audio id="game-loading-audio"
            data-src-classic="{{ asset('games/audio/game-loader-sound.mp4') }}"
            data-src-orbit="{{ asset('games/audio/game-loader-sound-2.mp4') }}"
            data-src-progress="{{ asset('games/audio/game-loader-sound-3.mp4') }}"
            preload="none" playsinline aria-hidden="true" tabindex="-1"></audio>
        @endif
        <div data-game-launch-content>{{ $slot }}</div>
        <livewire:deletion-undo />
        <div id="app-confirm-modal" class="fixed inset-0 z-[80] hidden items-center justify-center bg-black/50 p-5" role="presentation" aria-hidden="true" inert data-confirm-modal>
            <section class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl" role="alertdialog" aria-modal="true" aria-labelledby="app-confirm-title" aria-describedby="app-confirm-message">
                <h2 id="app-confirm-title" class="text-lg font-semibold text-dark">{{ __('ui.confirmation') }}</h2>
                <p id="app-confirm-message" class="mt-3 text-sm leading-relaxed text-dark/70"></p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" data-confirm-cancel class="user-text-color-control button-secondary rounded-full px-5 py-2 text-sm font-medium">{{ __('ui.cancel') }}</button>
                    <button type="button" data-confirm-accept class="rounded-full bg-red-600 px-5 py-2 text-sm font-medium text-white">{{ __('ui.confirm') }}</button>
                </div>
            </section>
        </div>
        <div id="offline-sync-status" class="fixed top-20 left-1/2 z-40 hidden w-[min(390px,calc(100vw-32px))] -translate-x-1/2 rounded-xl bg-white p-3 text-xs text-dark shadow-lg" role="status"></div>
        @persist('pwa-install-prompt')
        <div id="pwa-install-prompt" class="fixed z-50 hidden flex items-center gap-1 rounded-full bg-mint p-1 text-ink shadow-lg">
            <button id="pwa-install-button" type="button" class="rounded-full bg-main px-4 py-2 text-xs font-medium text-on-main transition hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ __('ui.install_app') }}</button>
            <button id="pwa-install-dismiss" type="button" aria-label="{{ __('ui.close') }}" title="{{ __('ui.close') }}" class="grid size-8 place-items-center rounded-full text-ink transition hover:bg-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">&times;</button>
        </div>
        @endpersist
        <div data-install-help class="fixed inset-0 z-[95] hidden items-center justify-center bg-black/55 p-5" role="dialog" aria-modal="true" aria-labelledby="install-help-title">
            <section class="w-full max-w-sm rounded-3xl bg-white p-6 text-dark shadow-2xl">
                <h2 id="install-help-title" class="text-lg font-semibold">{{ __('ui.install_help_title') }}</h2>
                <p data-install-help-ios class="mt-3 text-sm leading-relaxed" hidden>{{ __('ui.install_ios_steps') }}</p>
                <p data-install-help-browser class="mt-3 text-sm leading-relaxed" hidden>{{ __('ui.install_browser_steps') }}</p>
                <button type="button" data-install-help-close class="button-primary mt-5 w-full rounded-full px-5 py-3 text-sm font-semibold">{{ __('ui.install_help_close') }}</button>
            </section>
        </div>
        @auth
        @if ($pushPublicKey = app(\App\Support\WebPush\WebPushSettings::class)->publicKey())
        <div data-push-first-prompt hidden class="fixed inset-0 z-[90] flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="push-first-title">
            <section class="w-full max-w-sm rounded-3xl bg-white p-6 text-dark shadow-2xl">
                <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-emerald-100 text-2xl" aria-hidden="true">🔔</div>
                <h2 id="push-first-title" class="mt-4 text-center text-lg font-semibold">{{ __('ui.push_prompt_title') }}</h2>
                <p class="mt-2 text-center text-sm leading-relaxed text-dark/70">{{ __('ui.push_prompt_message') }}</p>
                <div class="mt-6 grid grid-cols-2 gap-3">
                    <button type="button" data-push-prompt-dismiss class="rounded-full bg-light px-4 py-3 text-sm font-medium">{{ __('ui.push_prompt_later') }}</button>
                    <button type="button" data-enable-notifications data-push-first-allow data-user-id="{{ auth()->id() }}" data-vapid-key="{{ $pushPublicKey }}" data-subscription-url="{{ route('notifications.push-subscription.store') }}" data-granted-label="{{ __('ui.notifications_allowed') }}" data-denied-label="{{ __('ui.notifications_blocked') }}" data-enable-label="{{ __('ui.enable_notifications') }}" data-error-label="{{ __('ui.notifications_setup_failed') }}" class="button-primary rounded-full px-4 py-3 text-sm font-semibold">{{ __('ui.push_prompt_allow') }}</button>
                </div>
            </section>
        </div>
        @endif
        <div data-voice-call-manager wire:ignore data-incoming-url="{{ route('chat.calls.incoming') }}" data-csrf="{{ csrf_token() }}"
            data-label-calling="{{ __('ui.chat_call_calling') }}" data-label-connecting="{{ __('ui.chat_call_connecting') }}"
            data-label-active="{{ __('ui.chat_call_active') }}" data-label-permission="{{ __('ui.chat_call_permission') }}"
            data-label-failed="{{ __('ui.chat_call_failed') }}" data-label-ended="{{ __('ui.chat_call_ended') }}"
            data-label-incoming="{{ __('ui.chat_call_incoming') }}" data-label-missed="{{ __('ui.chat_call_missed') }}">
            <div data-call-overlay hidden role="dialog" aria-modal="true" aria-label="{{ __('ui.chat_call_title') }}" class="fixed inset-0 z-[120] flex items-center justify-center bg-black/50 p-5">
                <section class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl">
                    <div class="mx-auto grid size-20 place-items-center rounded-full bg-sky/15 text-4xl text-nav">☎</div>
                    <h2 data-call-title class="mt-4 text-lg font-semibold text-dark">{{ __('ui.chat_call_title') }}</h2>
                    <p data-call-account-name hidden class="mt-0.5 text-xs text-dark/55"></p>
                    <p data-call-status aria-live="polite" class="mt-2 text-sm text-dark/60"></p>
                    <audio data-call-remote autoplay playsinline></audio>
                    <div data-call-incoming-actions hidden class="mt-6 flex justify-center gap-3">
                        <button type="button" data-call-reject class="rounded-full bg-red-600 px-5 py-3 font-medium text-white">{{ __('ui.chat_call_reject') }}</button>
                        <button type="button" data-call-accept class="rounded-full bg-emerald-600 px-5 py-3 font-medium text-white">{{ __('ui.chat_call_accept') }}</button>
                    </div>
                    <div data-call-active-actions hidden class="mt-6 flex justify-center gap-3">
                        <button type="button" data-call-mute aria-pressed="false" class="rounded-full bg-light px-5 py-3 text-sm font-medium text-dark">{{ __('ui.chat_call_mute') }}</button>
                        <button type="button" data-call-end class="rounded-full bg-red-600 px-5 py-3 font-medium text-white">{{ __('ui.chat_call_end') }}</button>
                    </div>
                </section>
            </div>
        </div>
        @endauth

        @unless(request()->routeIs('chat.conversation'))
        @persist('bottom-navigation')
        <nav id="bottom-navigation" class="fixed inset-x-0 bottom-0 z-40 mx-auto flex h-[88px] max-w-[430px] items-center justify-around gap-1.5 rounded-t-[36px] bg-light px-3 shadow-[0_-8px_30px_rgba(20,50,45,.12)]">
            @foreach ([['dashboard', 'home', __('ui.home')], ['analysis', 'analysis', __('ui.analysis')], ['transactions', 'transactions', __('ui.transactions')], ['savings-goals', 'savings', __('ui.savings')], ['profile', 'profile', __('ui.profile')]] as [$route, $icon, $label])
                <a href="{{ route($route) }}" wire:navigate
                   data-bottom-nav-item="{{ $loop->index }}" data-bottom-nav-route="{{ $route }}" aria-current="{{ request()->routeIs($route) ? 'page' : 'false' }}" aria-label="{{ $label }}" class="flex h-[58px] min-w-14 flex-1 flex-col items-center justify-center gap-1 rounded-[18px] px-1 {{ request()->routeIs($route) ? 'bg-main text-on-main' : 'text-nav' }}">
                    <x-icon :name="$icon" class="size-5" />
                    <span class="text-[10px] font-medium leading-none">{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        @endpersist
        @endunless
    </div>
    @livewireScripts
    @if (request()->query('game_launch') === '1')
    <script>
        (() => {
            const splash = document.getElementById('game-loading-screen');
            if (!splash) return;
            if (document.documentElement.dataset.gameLaunch !== 'true') {
                splash.remove();
                document.getElementById('game-loading-audio')?.remove();
                return;
            }
            splash.style.display = 'flex';

            const audio = document.getElementById('game-loading-audio');
            const appearance = window.finwiseAppearance?.read?.() ?? {};
            if (appearance.gameLoaderAnimated !== true) {
                const hideImmediately = () => {
                    splash.remove();
                    delete document.documentElement.dataset.gameLaunch;
                };
                if (document.readyState === 'complete') hideImmediately();
                else window.addEventListener('load', hideImmediately, { once: true });
                return;
            }
            const soundEnabled = appearance.gameLoaderSound === true;
            const loaderStyle = appearance.gameLoaderStyle || '1';
            const cycleDurationMs = { '1': 3200, '2': 1200, '3': 3000 }[loaderStyle] || 3200;
            const audioSources = { '1': audio?.dataset.srcProgress, '2': audio?.dataset.srcOrbit, '3': audio?.dataset.srcClassic };
            splash.dataset.loaderSynced = 'true';
            const noSoundDurationMs = cycleDurationMs < 3000
                ? Math.floor(3000 / cycleDurationMs) * cycleDurationMs
                : cycleDurationMs;
            const progressBar = loaderStyle === '1' ? splash.querySelector('.game-loader-1-bar') : null;
            const progressStartedAt = performance.now();
            let displayedProgress = 0;
            let pageReady = document.readyState === 'complete';
            let audioDone = !audio;
            let hidden = false;
            let finishing = false;
            const updateProgress = () => {
                if (!progressBar || hidden || finishing) return;
                const elapsed = performance.now() - progressStartedAt;
                const audioDuration = Number(audio?.duration);
                const audioProgress = soundEnabled && Number.isFinite(audioDuration) && audioDuration > 0
                    ? (audio.currentTime / audioDuration) * 0.94
                    : null;
                const timeProgress = 0.94 * (1 - Math.exp(-elapsed / Math.max(1, noSoundDurationMs / 3)));
                displayedProgress = Math.max(displayedProgress, Math.min(0.94, audioProgress ?? timeProgress));
                progressBar.style.transform = 'scaleX(' + displayedProgress + ')';
                window.requestAnimationFrame(updateProgress);
            };
            updateProgress();
            const hide = () => {
                if (hidden) return;
                hidden = true;
                splash.classList.add('game-loading-screen-hidden');
                window.setTimeout(() => {
                    splash.remove();
                    delete document.documentElement.dataset.gameLaunch;
                }, 250);
            };
            const hideWhenReady = () => {
                if (!pageReady || !audioDone || finishing) return;
                finishing = true;
                if (progressBar) {
                    splash.classList.add('game-loader-progress-complete');
                    window.setTimeout(hide, 350);
                } else {
                    hide();
                }
            };
            if (loaderStyle === '3') {
                window.setTimeout(() => {
                    if (!hidden) splash.classList.add('game-loader-classic-hold');
                }, cycleDurationMs);
            }
            const finishTrack = () => {
                if (audioDone) return;
                window.setTimeout(() => { audioDone = true; hideWhenReady(); }, noSoundDurationMs);
            };
            if (!pageReady) window.addEventListener('load', () => { pageReady = true; hideWhenReady(); }, { once: true });
            if (audio && soundEnabled) {
                audio.src = audioSources[loaderStyle];
                audio.addEventListener('ended', () => { audioDone = true; hideWhenReady(); }, { once: true });
                audio.addEventListener('error', finishTrack, { once: true });
                try {
                    const playback = audio.play();
                    if (playback && typeof playback.catch === 'function') playback.catch(finishTrack);
                } catch (_) { finishTrack(); }
            } else if (audio) finishTrack();
        })();
    </script>
    @endif
    <script src="{{ asset('offline.js') }}" defer data-navigate-once></script>
    @stack('scripts')
</body>
</html>
