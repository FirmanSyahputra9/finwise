@props(['class' => 'grid size-10 shrink-0 place-items-center rounded-full border border-white/20 text-white/80 transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mint'])

<a href="{{ route('more') }}" wire:navigate aria-label="{{ __('ui.sudoku_exit_app') }}" title="{{ __('ui.sudoku_exit_app') }}" {{ $attributes->merge(['class' => $class]) }}>
    <x-icon name="logout" class="size-5" />
</a>
