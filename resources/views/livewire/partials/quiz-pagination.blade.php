@php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $shownItems = min($currentPage * $paginator->perPage(), $paginator->total());
    $firstPage = max(1, min($currentPage - 1, $lastPage - 2));
    $lastVisiblePage = min($lastPage, $firstPage + 2);
    $nextPageAction = $nextPageAction ?? "nextPage('{$pageName}')";
    $stickyClasses = ($sticky ?? false)
        ? (($activeTeam ?? null)
            ? 'sticky bottom-[168px] z-20 rounded-2xl border border-dark/5 bg-pagination-surface px-2 py-2 shadow-lg backdrop-blur'
            : 'sticky bottom-[96px] z-20 rounded-2xl border border-dark/5 bg-pagination-surface px-2 py-2 shadow-lg backdrop-blur')
        : '';
@endphp

<div class="min-w-0 space-y-2 {{ $stickyClasses }}">
    <p class="truncate px-1 text-center text-xs font-semibold text-dark">{{ __('ui.quiz_pagination_progress', ['shown' => $shownItems, 'total' => $paginator->total(), 'items' => $itemsLabel ?? __('ui.quiz_pagination_items_quizzes')]) }}</p>

    <nav aria-label="{{ __('ui.quiz_pagination_label') }}">
        <div class="flex items-center justify-center gap-1">
        <button type="button" wire:click="previousPage('{{ $pageName }}')" @disabled($currentPage <= 1)
            aria-label="{{ __('ui.quiz_pagination_previous') }}"
            class="grid size-9 shrink-0 place-items-center rounded-xl border border-dark/10 text-lg leading-none text-nav disabled:cursor-not-allowed disabled:opacity-35">&lsaquo;</button>

        @for ($page = $firstPage; $page <= $lastVisiblePage; $page++)
            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" @if ($page === $currentPage) aria-current="page" @endif
                class="grid size-9 shrink-0 place-items-center rounded-xl border text-sm {{ $page === $currentPage ? 'border-nav bg-nav font-semibold text-on-nav' : 'border-dark/10 text-nav' }}">{{ $page }}</button>
        @endfor

        @if ($lastVisiblePage < $lastPage)
            <span aria-hidden="true" class="grid size-6 shrink-0 place-items-center text-sm text-dark/50">&hellip;</span>
            <button type="button" wire:click="gotoPage({{ $lastPage }}, '{{ $pageName }}')"
                class="grid size-9 shrink-0 place-items-center rounded-xl border border-dark/10 text-sm text-nav">{{ $lastPage }}</button>
        @endif

        <button type="button" wire:click="{{ $nextPageAction }}" wire:loading.attr="disabled" wire:target="{{ $nextPageAction }}" @disabled($currentPage >= $lastPage)
            aria-label="{{ __('ui.quiz_pagination_next') }}"
            class="grid size-9 shrink-0 place-items-center rounded-xl border border-dark/10 text-lg leading-none text-nav disabled:cursor-not-allowed disabled:opacity-35">&rsaquo;</button>
        </div>
    </nav>
</div>
