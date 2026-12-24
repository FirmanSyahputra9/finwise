@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => null,
])

@php
    $variantClasses = [
        'primary' => 'button-primary',
        'secondary' => 'button-secondary',
        'danger' => 'button-danger',
        'icon' => 'button-icon',
        'icon-primary' => 'button-icon button-icon-primary',
        'icon-neutral' => 'button-icon button-icon-neutral',
        'icon-danger' => 'button-icon button-icon-danger',
        'toggle-active' => 'bg-main text-on-main',
        'toggle-inactive' => 'text-dark/70',
    ];
    $sizeClasses = [
        'xs' => 'px-3 py-1.5 text-[10px] font-medium',
        'sm' => 'px-3 py-2 text-xs font-medium',
        'md' => 'px-3 py-2 text-sm font-medium',
        'lg' => 'px-5 py-3 text-base font-semibold',
    ];
@endphp

<button type="{{ $type }}" {{ $attributes->class([$variantClasses[$variant] ?? '', $sizeClasses[$size] ?? '']) }}>{{ $slot }}</button>
