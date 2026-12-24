@props(['variant' => 'neutral'])

@php
    $variantClasses = [
        'neutral' => 'rounded-full bg-light px-2 py-1 text-xs',
        'success' => 'rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-800',
    ];
@endphp

<span {{ $attributes->class($variantClasses[$variant] ?? $variantClasses['neutral']) }}>{{ $slot }}</span>
