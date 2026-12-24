@props(['type' => 'text'])

<input {{ $attributes->merge(['type' => $type]) }}>
