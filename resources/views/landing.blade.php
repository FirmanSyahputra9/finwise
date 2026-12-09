<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#eaf6f1">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="icon" href="{{ asset('icons/finwise.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('app/icons/finwise-180.png') }}">
    <title>{{ __('ui.landing_title') }}</title>
    <script>
        (() => {
            try {
                const settings = JSON.parse(localStorage.getItem('finwise-appearance') || '{}');
                if (['light', 'dark'].includes(settings.theme)) document.documentElement.dataset.theme = settings.theme;
                if (['green', 'blue', 'pink', 'purple', 'orange', 'red'].includes(settings.accent)) document
                    .documentElement.dataset.accent = settings.accent;
                if (['fuzzy-duck-40', 'rare-snake-68'].includes(settings.pattern)) document.documentElement.dataset
                    .pattern = settings.pattern;
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('pattern/fuzzy-duck-40/style.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('pattern/rare-snake-68/style.css') }}?v=3">
    @livewireStyles
    <script>
        (() => {
            let installEvent = null;
            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                installEvent = event;
            });
            document.addEventListener('click', async (event) => {
                if (!event.target.closest?.('[data-landing-install]') || !installEvent) return;
                const pending = installEvent;
                installEvent = null;
                await pending.prompt();
                await pending.userChoice;
            });
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/service-worker.js?v={{ rawurlencode(config('pwa.manifest.version')) }}', { updateViaCache: 'none' }).catch(() => {});
            }
        })();
    </script>
</head>

<body class="landing-page min-h-dvh bg-slate-200 font-poppins text-[#12342e]">
    <div class="app-shell landing-shell relative mx-auto min-h-dvh w-full max-w-[430px] bg-main shadow-xl">
        <main class="min-h-dvh w-full px-5 py-5">
            <header data-screen-header
                class="sticky top-0 z-50 -mx-5 flex items-center justify-between border-b border-[#cfe2d9]/70 bg-[#eaf6f1]/90 px-5 py-3 text-[#12342e] shadow-sm backdrop-blur-xl">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold" aria-label="finWise">
                    <img src="{{ asset('icons/finwise.svg') }}" alt="" class="size-9">
                    <span>finWise</span>
                </a>
                <nav class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" aria-label="{{ __('ui.landing_dashboard') }}"
                            title="{{ __('ui.landing_dashboard') }}"
                            class="grid size-10 place-items-center rounded-full bg-[#116b56] text-white hover:bg-[#0d5747]"><x-icon
                                name="home" class="size-5" /></a>
                    @else
                        <a href="{{ route('login') }}" aria-label="{{ __('ui.login') }}" title="{{ __('ui.login') }}"
                            class="grid size-10 place-items-center rounded-full hover:bg-white/70"><x-icon name="profile"
                                class="size-5" /></a>
                    @endauth
                </nav>
            </header>
            <div id="landing-settings-drawer" data-landing-drawer hidden class="landing-drawer fixed inset-0 z-[100]">
                <button type="button" data-landing-drawer-close
                    class="landing-drawer-backdrop absolute inset-0 bg-black/45"
                    aria-label="{{ __('ui.close') }}"></button>
                <aside
                    class="landing-drawer-panel absolute inset-y-0 left-0 flex w-[min(340px,88vw)] flex-col p-5 shadow-2xl"
                    role="dialog" aria-modal="true" aria-labelledby="landing-settings-title" tabindex="-1">
                    <div class="mb-5 flex items-center justify-between gap-3">
                        <h2 id="landing-settings-title" class="text-lg font-semibold text-dark">
                            {{ __('ui.appearance_settings') }}</h2>
                    </div>
                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto pr-1">
                        <div class="border-b border-dark/10 pb-3">@livewire('landing-language')</div>
                        <div class="flex items-center justify-between gap-3 border-b border-dark/10 py-3">
                            <span class="text-sm font-medium text-dark">{{ __('ui.theme') }}</span>
                            <div class="flex gap-2" role="group" aria-label="{{ __('ui.theme') }}">
                                <button type="button" class="appearance-choice grid size-9 place-items-center p-0" data-landing-appearance="theme"
                                    data-value="light" aria-label="{{ __('ui.light') }}" title="{{ __('ui.light') }}"
                                    aria-pressed="false"><x-icon name="sun" class="size-4" /></button>
                                <button type="button" class="appearance-choice grid size-9 place-items-center p-0" data-landing-appearance="theme"
                                    data-value="dark" aria-label="{{ __('ui.dark') }}" title="{{ __('ui.dark') }}"
                                    aria-pressed="false"><x-icon name="moon" class="size-4" /></button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-dark/10 py-3">
                            <span class="text-sm font-medium text-dark">{{ __('ui.accent') }}</span>
                            <div class="flex gap-2" role="group" aria-label="{{ __('ui.accent') }}">
                                @foreach ([['green', '#00d09e', __('ui.theme_green')], ['blue', '#3984d8', __('ui.theme_blue')], ['pink', '#e779ad', __('ui.theme_pink')], ['purple', '#9272dc', __('ui.theme_purple')], ['orange', '#f0a24d', __('ui.theme_orange')], ['red', '#e66e70', __('ui.theme_red')]] as [$value, $color, $label])
                                    <button type="button" class="appearance-dot" data-landing-appearance="accent"
                                        data-value="{{ $value }}" style="background:{{ $color }}"
                                        aria-label="{{ $label }}" title="{{ $label }}"
                                        aria-pressed="false"></button>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-3">
                            <span class="text-sm font-medium text-dark">{{ __('ui.pattern') }}</span>
                            <div class="flex flex-wrap justify-end gap-2" role="group"
                                aria-label="{{ __('ui.pattern') }}">
                                <button type="button" class="appearance-choice grid size-9 place-items-center p-0" data-landing-appearance="pattern"
                                    data-value="none" aria-label="{{ __('ui.pattern_none') }}"
                                    title="{{ __('ui.pattern_none') }}" aria-pressed="false"><x-icon name="image-off"
                                        class="size-4" /></button>
                                <button type="button" class="appearance-choice" data-landing-appearance="pattern"
                                    data-value="fuzzy-duck-40" aria-label="{{ __('ui.pattern_fuzzy_duck') }}"
                                    title="{{ __('ui.pattern_fuzzy_duck') }}" aria-pressed="false"><span
                                        aria-hidden="true"
                                        class="pattern-fuzzy-duck-40 inline-block size-6 rounded-md align-middle"></span></button>
                                <button type="button" class="appearance-choice" data-landing-appearance="pattern"
                                    data-value="rare-snake-68" aria-label="{{ __('ui.pattern_rare_snake') }}"
                                    title="{{ __('ui.pattern_rare_snake') }}" aria-pressed="false"><span
                                        aria-hidden="true"
                                        class="pattern-rare-snake-68 inline-block size-6 rounded-md align-middle"></span></button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
            <button type="button" data-landing-drawer-open data-open-label="{{ __('ui.appearance_settings') }}"
                data-close-label="{{ __('ui.close') }}" aria-controls="landing-settings-drawer"
                aria-expanded="false" aria-label="{{ __('ui.appearance_settings') }}"
                title="{{ __('ui.appearance_settings') }}"
                class="landing-drawer-toggle grid size-11 place-items-center border border-[#cfe2d9] bg-white/90 shadow-lg">
                <x-icon name="menu" class="size-5" data-landing-menu-icon />
                <x-icon name="close" class="hidden size-5" data-landing-close-icon />
            </button>
            <section class="landing-hero flex min-h-dvh w-full flex-col">
                <div class="grid flex-1 content-center items-center gap-8 py-10">
                    <div class="landing-hero-copy">
                        <p
                            class="inline-flex items-center gap-2 rounded-full bg-white/80 px-3 py-1.5 text-xs font-semibold text-[#116b56]">
                            <x-icon name="security" class="size-4" />{{ __('ui.landing_eyebrow') }}
                        </p>
                        <h1 class="mt-6 text-4xl font-bold leading-tight tracking-tight">
                            {{ __('ui.landing_headline') }}</h1>
                        <p class="mt-5 text-base leading-7 text-[#42645d]">{{ __('ui.landing_intro') }}</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                                class="inline-flex items-center gap-2 rounded-full bg-[#116b56] px-6 py-3 font-semibold text-white shadow-lg shadow-[#116b56]/15 hover:bg-[#0d5747]">
                                {{ auth()->check() ? __('ui.landing_dashboard') : __('ui.landing_cta') }}<x-icon
                                    name="arrow-right" class="size-4" />
                            </a>
                            @guest
                                <a href="{{ route('login') }}"
                                    class="rounded-full border border-[#b9d4cb] bg-white/70 px-6 py-3 font-semibold hover:bg-white">{{ __('ui.login') }}</a>
                            @endguest
                        </div>
                        <div
                            class="mt-10 inline-flex items-center gap-3 rounded-2xl border border-[#cee1d9] bg-white/75 px-4 py-3">
                            <span
                                class="grid size-10 place-items-center rounded-xl bg-[#e0f2e9] text-[#116b56]"><x-icon
                                    name="users" class="size-5" /></span>
                            <span><strong
                                    class="block text-xl leading-6">{{ number_format($userCount, 0, ',', '.') }}</strong><span
                                    class="text-sm text-[#58756e]">{{ __('ui.landing_users') }}</span></span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid min-h-dvh w-full content-center py-10">
                <div class="landing-section-heading mb-7">
                    <p class="landing-section-eyebrow">{{ __('ui.landing_preview_label') }}</p>
                </div>
                <div class="relative mx-auto w-full">
                    <div class="absolute -inset-5 rounded-[2.5rem] bg-[#bfe3d3]/60 blur-2xl"></div>
                    <div data-landing-reveal data-landing-tilt
                        class="landing-preview-card relative rounded-[2rem] border border-white bg-white p-5 shadow-2xl shadow-[#164b3b]/10 sm:p-7">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-[#68847c]">{{ __('ui.landing_preview_label') }}</p>
                                <p class="mt-1 text-lg font-bold">{{ __('ui.landing_preview_title') }}</p>
                            </div>
                            <span
                                class="grid size-11 place-items-center rounded-2xl bg-[#e5f5eb] text-[#16805f]"><x-icon
                                    name="analysis" class="size-5" /></span>
                        </div>
                        <div class="mt-6 rounded-2xl bg-[#f2f8f5] p-5">
                            <p class="text-sm text-[#68847c]">{{ __('ui.landing_balance') }}</p>
                            <div class="mt-2 flex items-end justify-between gap-3"><strong
                                    class="text-3xl font-bold sm:text-4xl">Rp 8.450.000</strong><span
                                    class="rounded-full bg-[#ddf3e6] px-2.5 py-1 text-xs font-semibold text-[#16805f]">+12,8%</span>
                            </div>
                            <div class="mt-7 flex h-32 items-end gap-2" aria-hidden="true">
                                @foreach ([35, 52, 43, 72, 57, 84, 68, 96, 76, 100, 82, 92] as $height)
                                    <span
                                        class="landing-chart-bar flex-1 rounded-t-md bg-gradient-to-t from-[#16805f] to-[#8bd3ae]"
                                        style="--bar-height: {{ $height }}%"></span>
                                @endforeach
                            </div>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-2xl border border-[#e5eee9] p-4"><span
                                    class="grid size-9 place-items-center rounded-xl bg-[#eaf6f1] text-[#16805f]"><x-icon
                                        name="send" class="size-4" /></span>
                                <p class="mt-3 text-xs text-[#68847c]">{{ __('ui.landing_income') }}</p><strong
                                    class="mt-1 block text-sm">Rp 5.200.000</strong>
                            </div>
                            <div class="rounded-2xl border border-[#e5eee9] p-4"><span
                                    class="grid size-9 place-items-center rounded-xl bg-[#fff2e7] text-[#c87332]"><x-icon
                                        name="transactions" class="size-4" /></span>
                                <p class="mt-3 text-xs text-[#68847c]">{{ __('ui.landing_expense') }}</p><strong
                                    class="mt-1 block text-sm">Rp 2.150.000</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid min-h-dvh w-full content-center gap-5 py-10">
                <div class="landing-section-heading mb-2">
                    <p class="landing-section-eyebrow">{{ __('ui.landing_features_eyebrow') }}</p>
                </div>
                @foreach (['transactions', 'analysis', 'security'] as $feature)
                    <article data-landing-reveal
                        class="landing-feature-card flex gap-4 rounded-2xl border border-[#d4e5dd] bg-white/75 p-5 shadow-sm shadow-[#164b3b]/5">
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#e5f5eb] text-[#116b56]"><x-icon
                                :name="$feature" class="size-5" /></span>
                        <div>
                            <h3 class="font-semibold">{{ __('ui.landing_feature_' . $feature) }}</h3>
                            <p class="mt-1 text-sm leading-6 text-[#58756e]">
                                {{ __('ui.landing_feature_' . $feature . '_text') }}</p>
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="grid min-h-dvh w-full content-center gap-6 py-10">
                <div class="landing-section-heading mb-2">
                    <p class="landing-section-eyebrow">{{ __('ui.landing_steps_eyebrow') }}</p>
                </div>
                @foreach ([1, 2, 3] as $step)
                    <article data-landing-reveal class="landing-step flex items-start gap-4">
                        <span
                            class="grid size-11 shrink-0 place-items-center rounded-2xl bg-[#116b56] text-lg font-bold text-white">{{ $step }}</span>
                        <div class="pt-1">
                            <h3 class="font-semibold">{{ __('ui.landing_step_' . $step) }}</h3>
                            <p class="mt-1 text-sm leading-6 text-[#58756e]">
                                {{ __('ui.landing_step_' . $step . '_text') }}</p>
                        </div>
                    </article>
                @endforeach
            </section>

            <section class="relative grid min-h-dvh w-full content-center overflow-hidden py-10">
                <div data-landing-reveal
                    class="landing-final-card rounded-[2rem] bg-[#123f35] px-6 py-10 text-white shadow-xl shadow-[#164b3b]/15">
                    <span class="grid size-11 place-items-center rounded-2xl bg-white/10 text-[#a7e4c2]"><x-icon
                            name="arrow-right" class="size-5" /></span>
                    <h2 class="mt-6 text-3xl font-bold leading-tight">{{ __('ui.landing_final_title') }}</h2>
                    <p class="mt-3 text-sm leading-6 text-white/75">{{ __('ui.landing_final_text') }}</p>
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                        class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#a7e4c2] px-5 py-3 font-semibold text-[#123f35] hover:bg-white">
                        {{ auth()->check() ? __('ui.landing_dashboard') : __('ui.landing_cta') }}<x-icon
                            name="arrow-right" class="size-4" />
                    </a>
                </div>
            </section>
            <footer class="flex flex-wrap items-center justify-between gap-3 py-5 text-sm text-[#68847c]">
                <span>© {{ date('Y') }} finWise</span>
                <span>{{ __('ui.app_tagline') }}</span>
                <button type="button" data-landing-install class="rounded-full border border-[#b9d4cb] bg-white/70 px-4 py-2 font-semibold text-[#42645d] hover:bg-white">{{ __('ui.install_app') }}</button>
            </footer>
        </main>
    </div>
    @livewireScripts
</body>

</html>
