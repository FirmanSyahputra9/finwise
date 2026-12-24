@props(['title'])

<section {{ $attributes }}>
    <h2 class="mb-3 font-semibold">{{ $title }}</h2>
    <div class="grid grid-cols-2 gap-3">{{ $slot }}</div>
</section>
