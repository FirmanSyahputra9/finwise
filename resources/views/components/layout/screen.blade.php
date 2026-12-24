@props(['title' => null, 'subtitle' => null, 'left' => false, 'variant' => 'default', 'exitToMore' => false])
<div data-screen-scroll data-screen-variant="{{ $variant }}"
    class="flex min-w-0 flex-col {{ $variant === 'quiz-game' ? 'h-dvh min-h-dvh overflow-hidden' : 'min-h-dvh' }}">
    <header data-screen-header
        class="{{ $variant === 'quiz-game' ? 'hidden' : 'app-screen-header sticky top-0 z-30 bg-contrast-surface px-5 pt-12 sm:px-9 sm:pt-14' }}">
        @if (isset($header))
            {{ $header }}
        @elseif ($title || $exitToMore)
            <div data-screen-title class="relative flex min-h-8  items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3 text-left">
                    @if ($exitToMore)
                        <x-layout.exit-to-more />
                    @endif
                    <div class="min-w-0 ">
                        @if ($title)
                            <h1 class="truncate user-text-color-control text-lg font-semibold leading-tight text-on-main">
                                {{ $title }}</h1>
                        @endif
                        @if ($subtitle)
                            <p class="truncate font-spartan text-sm text-on-main">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <x-finance.balance-visibility-toggle />
                    <livewire:notifications-menu :key="'screen-notifications'" />
                </div>
            </div>
        @endif
    </header>
    <div data-screen-hero
        class="{{ in_array($variant, ['wallet', 'quiz-game'], true) ? ($variant === 'quiz-game' ? 'hidden' : 'wallet-screen-hero') : '' }}">
        {{ $top ?? '' }}</div>

    <main wire:transition.navigate
        class="min-w-0 flex-1 bg-mint {{ $variant === 'quiz-game' ? 'flex min-h-0 flex-col px-4 py-4' : 'rounded-t-[50px] px-5 pb-32 pt-7 sm:px-9 sm:pt-8 mt-7' }} {{ $variant === 'wallet' ? 'wallet-screen-panel' : '' }}"
        @if ($variant === 'quiz-game') style="padding-top: max(env(safe-area-inset-top), 1rem); padding-bottom: max(env(safe-area-inset-bottom), 1rem)" @endif>
        {{ $slot }}
    </main>
</div>
