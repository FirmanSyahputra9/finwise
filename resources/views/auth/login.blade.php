@extends('layouts.guest')

@section('title', __('ui.login_title'))

@section('content')
    <main class="mx-auto flex min-h-dvh w-full max-w-md flex-col justify-center px-6 py-12 text-ink">
        <a href="{{ route('home') }}" class="auth-home-link mb-6 grid size-11 place-items-center self-start rounded-full border" aria-label="{{ __('ui.home') }}" title="{{ __('ui.home') }}"><x-icon name="home" class="size-5" /></a>
        <p class="auth-brand text-sm font-semibold uppercase tracking-[.2em]">finWise</p>
        <h1 class="auth-title mt-3 text-3xl font-bold">{{ __('ui.login_headline') }}</h1>
        <p class="auth-muted mt-2 text-sm">{{ __('ui.login_intro') }}</p>
        <form method="post" action="{{ route('login.store') }}" class="auth-card card-3d mt-8 space-y-4 rounded-3xl bg-white p-6">
            @csrf
            <label class="block text-sm font-medium">{{ __('ui.email') }}<input class="field mt-2" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
            <label for="password" class="block text-sm font-medium">{{ __('ui.current_password') }}</label>
            <x-forms.password-input id="password" name="password" required autocomplete="current-password" class="field mt-2 w-full" />
            @error('email')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <label class="flex items-center gap-2 text-sm"><input id="remember-me" type="checkbox" name="remember" value="1" autocomplete="off"> {{ __('ui.remember_me') }}</label>
            <button class="btn w-full">{{ __('ui.login') }}</button>
        </form>
        <p class="auth-muted mt-6 text-center text-sm">{{ __('ui.no_account') }} <a class="auth-link font-semibold" href="{{ route('register') }}">{{ __('ui.register') }}</a></p>
    </main>
@endsection
