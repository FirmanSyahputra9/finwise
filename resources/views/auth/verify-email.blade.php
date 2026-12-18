@extends('layouts.guest')

@section('title', __('ui.verify_email_title').' · finWise')

@section('content')
    <main class="mx-auto flex min-h-dvh w-full max-w-md flex-col px-6 py-8 text-ink">
        <div class="flex items-center gap-3">
            <img src="{{ asset('app/icons/finwise-512.png') }}" alt="finWise" class="size-11 rounded-2xl shadow-md">
            <div>
                <p class="auth-brand text-base font-bold tracking-tight">finWise</p>
                <p class="auth-muted text-xs">{{ __('ui.verify_email_account_security') }}</p>
            </div>
        </div>

        <section class="auth-card card-3d my-auto rounded-[28px] bg-white p-6 text-center">
            <div class="mx-auto grid size-20 place-items-center rounded-full bg-main/15 text-main">
                <x-icon name="inbox" class="size-10" />
            </div>

            <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-main">{{ __('ui.verify_email_status') }}</p>
            <h1 class="auth-title mt-2 text-2xl font-bold">{{ __('ui.verify_email_title') }}</h1>
            <p class="auth-muted mt-3 text-sm leading-relaxed">{{ __('ui.verify_email_intro') }}</p>

            @if (auth()->user()?->email)
                <p class="mt-4 truncate rounded-2xl bg-light px-3 py-2.5 text-sm font-semibold text-dark" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</p>
            @endif

            @if (session('status') === 'verification-link-sent')
                <p role="status" class="mt-4 rounded-2xl bg-emerald-50 px-3 py-3 text-left text-sm text-emerald-800">
                    {{ __('ui.verify_email_sent') }}
                </p>
            @endif
            @if (session('verification_error'))
                <p role="alert" class="mt-4 rounded-2xl bg-red-50 px-3 py-3 text-left text-sm text-red-700">
                    {{ session('verification_error') }}
                </p>
            @endif

            @php($initialCooldown = max(0, $resendAvailableAt - now()->timestamp))
            <form method="post" action="{{ route('verification.send') }}" class="mt-5"
                x-data="{ remaining: {{ $initialCooldown }} }"
                x-init="
                    if (remaining > 0) {
                        window.setInterval(() => {
                            remaining = Math.max(0, remaining - 1);
                        }, 1000);
                    }
                ">
                @csrf
                <button type="submit" :disabled="remaining > 0"
                    class="primary-button flex w-full items-center justify-center gap-2 px-4 py-3 text-sm disabled:cursor-not-allowed disabled:opacity-60">
                    <x-icon name="refresh" class="size-4" />
                    <span>{{ __('ui.verify_email_resend') }}</span>
                    <span x-bind:class="remaining > 0 ? 'tabular-nums font-semibold' : 'hidden'">
                        (<span x-text="String(remaining).padStart(2, '0')"></span>)
                    </span>
                </button>
            </form>

            <form method="post" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn-soft flex w-full items-center justify-center gap-2 px-4 py-3 text-sm">
                    <x-icon name="logout" class="size-4" />
                    {{ __('ui.logout') }}
                </button>
            </form>

            <p class="auth-muted mt-5 text-xs leading-relaxed">{{ __('ui.verify_email_check_folder') }}</p>
        </section>
    </main>
@endsection
