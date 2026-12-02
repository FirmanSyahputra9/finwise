<header {{ $attributes->class('tambahkan keterangan di  absolute left-1/2 top-0 z-40 mx-auto mt-0 flex w-full max-w-[430px] -translate-x-1/2 items-center justify-between gap-3 border-b px-4 py-3') }}>
    <div class="w-10 shrink-0">{{ $left ?? '' }}</div>
    <div class="flex items-center gap-2 font-semibold tracking-wide">{{ $slot }}</div>
    <div class="flex w-10 shrink-0 justify-end">{{ $right ?? '' }}</div>
</header>
