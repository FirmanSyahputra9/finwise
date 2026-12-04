<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-game-launch="{{ request()->query('game_launch') === '1' ? 'true' : 'false' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#071c22">
    <script>
        (() => {
            const defaults = { theme: 'light', accent: 'green', textColor: 'default', font: 'poppins', size: '16', pattern: 'none', analysisChart: 'bar', disableZoom: true, gameLoaderSound: false, gameLoaderStyle: '1' };
            const allowed = {
                theme: ['light', 'dark'],
                accent: ['green', 'blue', 'pink', 'purple', 'orange', 'red'],
                textColor: ['default', 'black', 'white', 'blue', 'pink', 'green'],
                font: ['poppins', 'system', 'arial', 'georgia'],
                size: ['14', '16', '18', '20'],
                pattern: ['none', 'fuzzy-duck-40', 'rare-snake-68'],
                analysisChart: ['bar', 'line', 'pie'],
                disableZoom: [true, false],
                gameLoaderSound: [true, false],
                gameLoaderStyle: ['1', '2', '3'],
            };
            const normalize = (value = {}) => Object.fromEntries(
                Object.keys(defaults).map((key) => [key, allowed[key].includes(value[key]) ? value[key] : defaults[key]])
            );
            const root = document.documentElement;
            if (root.dataset.gameLaunch === 'true') {
                const launchUrl = new URL(window.location.href);
                launchUrl.searchParams.delete('game_launch');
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
                    try { return normalize(JSON.parse(localStorage.getItem('finwise-appearance') || '{}')); }
                    catch (_) { return { ...defaults }; }
                },
                save(value) {
                    const settings = apply(value);
                    try { localStorage.setItem('finwise-appearance', JSON.stringify(settings)); } catch (_) {}
                    return settings;
                },
                apply,
            };
            apply(window.finwiseAppearance.read());
            window.addEventListener('storage', (event) => {
                if (event.key === 'finwise-appearance') {
                    try { apply(JSON.parse(event.newValue || '{}')); } catch (_) { apply(defaults); }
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
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <title>{{ __('ui.sudoku_title') }} · finWise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@300;400;500;600&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('pattern/fuzzy-duck-40/style.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('pattern/rare-snake-68/style.css') }}?v=3">
    @livewireStyles
</head>
<body class="min-h-dvh bg-slate-200 font-poppins">
    <div class="app-shell relative mx-auto min-h-dvh max-w-[430px] bg-main shadow-xl">
    <div id="game-loading-screen" class="game-loading-screen" style="display:{{ request()->query('game_launch') === '1' ? 'flex' : 'none' }}" role="status" aria-live="polite">
        <div class="game-loader-variant" data-game-loader-variant="1"><x-game.loader /></div>
        <div class="game-loader-variant" data-game-loader-variant="2"><x-game.loader-2 /></div>
        <div class="game-loader-variant" data-game-loader-variant="3"><x-game.loader-3 /></div>
        <span class="sr-only">{{ __('ui.sudoku_loading') }}</span>
    </div>
    <audio id="game-loading-audio" data-src="{{ asset('games/audio/game-loader-sound.mp4') }}" preload="none" playsinline aria-hidden="true" tabindex="-1"></audio>

    <div data-game-launch-content>{{ $slot }}</div>

    <div id="app-confirm-modal" class="fixed inset-0 z-[120] hidden items-center justify-center bg-black/60 p-5" role="presentation" aria-hidden="true" inert data-confirm-modal>
        <section class="w-full max-w-sm rounded-3xl bg-white p-6 text-dark shadow-2xl" role="alertdialog" aria-modal="true" aria-labelledby="app-confirm-title" aria-describedby="app-confirm-message">
            <h2 id="app-confirm-title" class="text-lg font-semibold">{{ __('ui.confirmation') }}</h2>
            <p id="app-confirm-message" class="mt-3 text-sm leading-relaxed text-dark/70"></p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" data-confirm-cancel class="rounded-full bg-light px-5 py-2 text-sm font-medium text-dark">{{ __('ui.cancel') }}</button>
                <button type="button" data-confirm-accept class="rounded-full bg-main px-5 py-2 text-sm font-semibold text-dark">{{ __('ui.confirm') }}</button>
            </div>
        </section>
    </div>
    </div>

    @livewireScripts
    <script src="{{ asset('offline.js') }}" defer></script>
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
            const soundEnabled = appearance.gameLoaderSound === true;
            let pageReady = document.readyState === 'complete';
            let audioDone = !audio;
            let fallbackScheduled = false;
            let hidden = false;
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
                if (pageReady && audioDone) hide();
            };
            window.setTimeout(hide, 12000);

            const finishAfterTrackDuration = () => {
                if (fallbackScheduled || audioDone) return;
                fallbackScheduled = true;
                const duration = Number.isFinite(audio?.duration) && audio.duration > 0 ? audio.duration : 3.2;
                window.setTimeout(() => {
                    audioDone = true;
                    hideWhenReady();
                }, duration * 1000 + 100);
            };

            if (!pageReady) {
                window.addEventListener('load', () => {
                    pageReady = true;
                    hideWhenReady();
                }, { once: true });
            }

            if (audio) {
                if (soundEnabled) {
                    audio.src = audio.dataset.src;
                    audio.addEventListener('ended', () => {
                        audioDone = true;
                        hideWhenReady();
                    }, { once: true });
                    audio.addEventListener('error', finishAfterTrackDuration, { once: true });

                    try {
                        const playback = audio.play();
                        if (playback && typeof playback.catch === 'function') playback.catch(finishAfterTrackDuration);
                    } catch (_) {
                        finishAfterTrackDuration();
                    }
                } else {
                    finishAfterTrackDuration();
                }
            }

        })();
    </script>
</body>
</html>
