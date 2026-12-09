<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#00D09E">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('icons/finwise.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('app/icons/finwise-180.png') }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <title>@yield('title', 'finWise')</title>
    <script>
        (() => {
            try {
                const settings = JSON.parse(localStorage.getItem('finwise-appearance') || '{}');
                const root = document.documentElement;
                const allowed = {
                    theme: ['light', 'dark'], accent: ['green', 'blue', 'pink', 'purple', 'orange', 'red'],
                    textColor: ['default', 'black', 'white', 'blue', 'pink', 'green'],
                    font: ['poppins', 'system', 'arial', 'georgia'], size: ['14', '16', '18', '20'],
                    pattern: ['none', 'fuzzy-duck-40', 'rare-snake-68'],
                };
                const defaults = { theme: 'light', accent: 'green', textColor: 'default', font: 'poppins', size: '16', pattern: 'none' };
                Object.entries(allowed).forEach(([key, values]) => {
                    const value = values.includes(settings[key]) ? settings[key] : defaults[key];
                    root.dataset[key === 'size' ? 'fontSize' : key] = value;
                });
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('pattern/fuzzy-duck-40/style.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('pattern/rare-snake-68/style.css') }}?v=3">
</head>
<body class="auth-page bg-slate-200 font-poppins">
    <div class="app-shell auth-shell relative mx-auto min-h-dvh w-full max-w-[430px] bg-main shadow-xl">
        @yield('content')
    </div>
</body>
</html>
