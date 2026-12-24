@props(['class' => 'grid size-10 shrink-0 place-items-center rounded-full border border-contrast-border/60 text-on-contrast-surface transition hover:bg-contrast-surface-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-contrast-focus'])

<a href="{{ route('more') }}" wire:navigate aria-label="{{ __('ui.sudoku_exit_app') }}" title="{{ __('ui.sudoku_exit_app') }}" {{ $attributes->merge(['class' => $class]) }}>
    <x-icon name="logout" class="size-5" />
</a>
