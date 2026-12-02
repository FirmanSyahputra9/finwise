@props(['label'])

<nav aria-label="{{ $label }}" {{ $attributes->class('game-bottom-nav fixed inset-x-0 bottom-0 z-40 mx-auto flex h-16 max-w-[430px] items-center justify-around gap-2 px-3') }}>
    {{ $slot }}
</nav>
