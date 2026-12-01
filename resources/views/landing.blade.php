<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#eaf6f1">
    <link rel="icon" href="{{ asset('icons/finwise.svg') }}" type="image/svg+xml">
    <title>{{ __('ui.landing_title') }}</title>
    <script>
        (() => {
            try {
                const settings = JSON.parse(localStorage.getItem('finwise-appearance') || '{}');
                if (['light', 'dark'].includes(settings.theme)) document.documentElement.dataset.theme = settings.theme;
                if (['green', 'blue', 'pink', 'purple', 'orange', 'red'].includes(settings.accent)) document.documentElement.dataset.accent = settings.accent;
                if (['fuzzy-duck-40', 'rare-snake-68'].includes(settings.pattern)) document.documentElement.dataset.pattern = settings.pattern;
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('pattern/fuzzy-duck-40/style.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('pattern/rare-snake-68/style.css') }}?v=3">
</head>
<body class="min-h-dvh bg-slate-200 font-poppins text-[#12342e]">
    <div class="relative mx-auto min-h-dvh w-[min(100dvw,430px)] bg-main shadow-xl">
    <main class="min-h-dvh px-5 py-5">
        <header data-screen-header class="sticky top-0 z-50 -mx-5 flex items-center justify-between border-b border-[#cfe2d9]/70 bg-[#eaf6f1]/90 px-5 py-3 text-[#12342e] shadow-sm backdrop-blur-xl">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold" aria-label="finWise">
                <img src="{{ asset('icons/finwise.svg') }}" alt="" class="size-9">
                <span>finWise</span>
            </a>
            <nav class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-full bg-[#116b56] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0d5747]">{{ __('ui.landing_dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-full px-4 py-2 text-sm font-semibold hover:bg-white/70">{{ __('ui.login') }}</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-[#116b56] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0d5747]">{{ __('ui.register') }}</a>
                @endauth
            </nav>
        </header>
        <section class="flex min-h-dvh w-full flex-col">
        <div class="grid flex-1 content-center items-center gap-8 py-10">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/80 px-3 py-1.5 text-xs font-semibold text-[#116b56]">
                    <x-icon name="security" class="size-4" />{{ __('ui.landing_eyebrow') }}
                </p>
                <h1 class="mt-6 text-4xl font-bold leading-tight tracking-tight">{{ __('ui.landing_headline') }}</h1>
                <p class="mt-5 text-base leading-7 text-[#42645d]">{{ __('ui.landing_intro') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="inline-flex items-center gap-2 rounded-full bg-[#116b56] px-6 py-3 font-semibold text-white shadow-lg shadow-[#116b56]/15 hover:bg-[#0d5747]">
                        {{ auth()->check() ? __('ui.landing_dashboard') : __('ui.landing_cta') }}<x-icon name="arrow-right" class="size-4" />
                    </a>
                    @guest
                        <a href="{{ route('login') }}" class="rounded-full border border-[#b9d4cb] bg-white/70 px-6 py-3 font-semibold hover:bg-white">{{ __('ui.login') }}</a>
                    @endguest
                </div>
                <div class="mt-10 inline-flex items-center gap-3 rounded-2xl border border-[#cee1d9] bg-white/75 px-4 py-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-[#e0f2e9] text-[#116b56]"><x-icon name="users" class="size-5" /></span>
                    <span><strong class="block text-xl leading-6">{{ number_format($userCount, 0, ',', '.') }}</strong><span class="text-sm text-[#58756e]">{{ __('ui.landing_users') }}</span></span>
                </div>
            </div>
        </div>
        </section>

        <section class="grid min-h-dvh w-full content-center border-t border-[#cfe2d9] py-10">
            <div data-screen-header class="sticky top-[68px] z-40 -mx-5 mb-5 border-b border-[#cfe2d9]/60 bg-[#eaf6f1]/90 px-5 py-3 backdrop-blur-xl">
                <h2 data-screen-title class="text-xl font-bold">{{ __('ui.landing_preview_label') }}</h2>
            </div>
            <div class="relative mx-auto w-full">
                <div class="absolute -inset-5 rounded-[2.5rem] bg-[#bfe3d3]/60 blur-2xl"></div>
                <div class="relative rounded-[2rem] border border-white bg-white p-5 shadow-2xl shadow-[#164b3b]/10 sm:p-7">
                    <div class="flex items-center justify-between">
                        <div><p class="text-sm text-[#68847c]">{{ __('ui.landing_preview_label') }}</p><p class="mt-1 text-lg font-bold">{{ __('ui.landing_preview_title') }}</p></div>
                        <span class="grid size-11 place-items-center rounded-2xl bg-[#e5f5eb] text-[#16805f]"><x-icon name="analysis" class="size-5" /></span>
                    </div>
                    <div class="mt-6 rounded-2xl bg-[#f2f8f5] p-5">
                        <p class="text-sm text-[#68847c]">{{ __('ui.landing_balance') }}</p>
                        <div class="mt-2 flex items-end justify-between gap-3"><strong class="text-3xl font-bold sm:text-4xl">Rp 8.450.000</strong><span class="rounded-full bg-[#ddf3e6] px-2.5 py-1 text-xs font-semibold text-[#16805f]">+12,8%</span></div>
                        <div class="mt-7 flex h-32 items-end gap-2" aria-hidden="true">
                            @foreach ([35, 52, 43, 72, 57, 84, 68, 96, 76, 100, 82, 92] as $height)
                                <span class="flex-1 rounded-t-md bg-gradient-to-t from-[#16805f] to-[#8bd3ae]" style="height: {{ $height }}%"></span>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl border border-[#e5eee9] p-4"><span class="grid size-9 place-items-center rounded-xl bg-[#eaf6f1] text-[#16805f]"><x-icon name="send" class="size-4" /></span><p class="mt-3 text-xs text-[#68847c]">{{ __('ui.landing_income') }}</p><strong class="mt-1 block text-sm">Rp 5.200.000</strong></div>
                        <div class="rounded-2xl border border-[#e5eee9] p-4"><span class="grid size-9 place-items-center rounded-xl bg-[#fff2e7] text-[#c87332]"><x-icon name="transactions" class="size-4" /></span><p class="mt-3 text-xs text-[#68847c]">{{ __('ui.landing_expense') }}</p><strong class="mt-1 block text-sm">Rp 2.150.000</strong></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid min-h-dvh w-full content-center gap-5 border-t border-[#cfe2d9] py-10">
            <div data-screen-header class="sticky top-[68px] z-40 -mx-5 mb-2 border-b border-[#cfe2d9]/60 bg-[#eaf6f1]/90 px-5 py-3 backdrop-blur-xl">
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-[#16805f]">{{ __('ui.landing_features_eyebrow') }}</p>
                <h2 data-screen-title class="mt-1 text-2xl font-bold leading-tight">{{ __('ui.landing_features_title') }}</h2>
            </div>
            @foreach (['transactions', 'analysis', 'security'] as $feature)
                <article class="flex gap-4 rounded-2xl border border-[#d4e5dd] bg-white/75 p-5 shadow-sm shadow-[#164b3b]/5">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#e5f5eb] text-[#116b56]"><x-icon :name="$feature" class="size-5" /></span>
                    <div><h3 class="font-semibold">{{ __('ui.landing_feature_'.$feature) }}</h3>
                    <p class="mt-1 text-sm leading-6 text-[#58756e]">{{ __('ui.landing_feature_'.$feature.'_text') }}</p></div>
                </article>
            @endforeach
        </section>

        <section class="grid min-h-dvh w-full content-center gap-6 border-t border-[#cfe2d9] py-10">
            <div data-screen-header class="sticky top-[68px] z-40 -mx-5 border-b border-[#cfe2d9]/60 bg-[#eaf6f1]/90 px-5 py-3 backdrop-blur-xl">
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-[#16805f]">{{ __('ui.landing_steps_eyebrow') }}</p>
                <h2 data-screen-title class="mt-1 text-2xl font-bold leading-tight">{{ __('ui.landing_steps_title') }}</h2>
            </div>
            @foreach ([1, 2, 3] as $step)
                <article class="flex items-start gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-[#116b56] text-lg font-bold text-white">{{ $step }}</span>
                    <div class="pt-1"><h3 class="font-semibold">{{ __('ui.landing_step_'.$step) }}</h3><p class="mt-1 text-sm leading-6 text-[#58756e]">{{ __('ui.landing_step_'.$step.'_text') }}</p></div>
                </article>
            @endforeach
        </section>

        <section class="relative grid min-h-dvh w-full content-center overflow-hidden border-t border-[#cfe2d9] py-10">
            <div class="rounded-[2rem] bg-[#123f35] px-6 py-10 text-white shadow-xl shadow-[#164b3b]/15">
                <span class="grid size-11 place-items-center rounded-2xl bg-white/10 text-[#a7e4c2]"><x-icon name="arrow-right" class="size-5" /></span>
                <h2 class="mt-6 text-3xl font-bold leading-tight">{{ __('ui.landing_final_title') }}</h2>
                <p class="mt-3 text-sm leading-6 text-white/75">{{ __('ui.landing_final_text') }}</p>
                <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#a7e4c2] px-5 py-3 font-semibold text-[#123f35] hover:bg-white">
                    {{ auth()->check() ? __('ui.landing_dashboard') : __('ui.landing_cta') }}<x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
        </section>
        <footer class="flex flex-wrap items-center justify-between gap-3 py-5 text-sm text-[#68847c]">
            <span>© {{ date('Y') }} finWise</span>
            <span>{{ __('ui.app_tagline') }}</span>
        </footer>
    </main>
    </div>
</body>
</html>
