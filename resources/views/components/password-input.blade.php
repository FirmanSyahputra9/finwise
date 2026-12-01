@props([])

<div class="relative">
    <input {{ $attributes->merge(['type' => 'password', 'class' => 'pr-11']) }} data-password-input>
    <button type="button" data-password-toggle data-show-label="{{ __('ui.show_password') }}" data-hide-label="{{ __('ui.hide_password') }}" aria-label="{{ __('ui.show_password') }}" title="{{ __('ui.show_password') }}" aria-pressed="false" class="absolute right-3 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-full text-dark/60 hover:bg-light hover:text-dark">
        <x-icon name="eye" data-password-eye-show class="size-4" />
        <x-icon name="eye-off" data-password-eye-hide class="hidden size-4" />
    </button>
</div>
