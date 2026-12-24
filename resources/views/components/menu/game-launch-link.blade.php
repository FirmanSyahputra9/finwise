@props(['gameName', 'gameIcon'])

<x-menu.link data-game-name="{{ $gameName }}" data-game-icon="{{ $gameIcon }}" {{ $attributes->class(['min-w-0', 'gap-2']) }}>
    @isset($icon)
        {{ $icon }}
    @endisset
    <span data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">{{ $slot }}</span>
    @isset($badge)
        {{ $badge }}
    @endisset
</x-menu.link>
