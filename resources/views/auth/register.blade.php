@extends('layouts.guest')

@section('title', __('ui.register').' · finWise')

@section('content')
    <main class="mx-auto flex min-h-dvh w-full max-w-md flex-col justify-center px-6 py-12 text-ink">
        <a href="{{ route('home') }}" class="auth-home-link mb-6 grid size-11 place-items-center self-start rounded-full border" aria-label="{{ __('ui.home') }}" title="{{ __('ui.home') }}"><x-icon name="home" class="size-5" /></a>
        <p class="auth-brand text-sm font-semibold uppercase tracking-[.2em]">finWise</p>
        <h1 class="auth-title mt-3 text-3xl font-bold">{{ __('ui.create_account') }}</h1>
        <p class="auth-muted mt-2 text-sm">{{ __('ui.register_intro') }}</p>
        <form method="post" action="{{ route('register.store') }}" class="auth-card card-3d mt-8 space-y-4 rounded-3xl bg-white p-6">
            @csrf
            <label class="block text-sm font-medium">{{ __('ui.name') }}<input class="field mt-2" name="name" value="{{ old('name') }}" required autocomplete="name"></label>
            @error('name')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <label class="block text-sm font-medium">{{ __('ui.email') }}<input class="field mt-2" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            @error('email')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <label for="password" class="block text-sm font-medium">{{ __('ui.new_password') }}</label>
            <x-forms.password-input id="password" name="password" required autocomplete="new-password" class="field mt-2 w-full" />
            @error('password')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <label for="password_confirmation" class="block text-sm font-medium">{{ __('ui.repeat_password_short') }}</label>
            <x-forms.password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="field mt-2 w-full" />
            <button class="btn w-full">{{ __('ui.register') }}</button>
        </form>
        <p class="auth-muted mt-6 text-center text-sm">{{ __('ui.already_account') }} <a class="auth-link font-semibold" href="{{ route('login') }}">{{ __('ui.login') }}</a></p>
    </main>
@endsection
