    <div x-data="{ categoryFilterOpen: false }" class="group relative mt-4">
        <button type="button" x-on:click="categoryFilterOpen = !categoryFilterOpen"
            x-bind:aria-expanded="categoryFilterOpen" aria-controls="analysis-category-filter-options"
            class="card-3d flex w-full cursor-pointer list-none items-center justify-between rounded-2xl bg-white/70 px-4 py-3 text-left text-sm font-medium text-ink">
            @php($selectedCategoryCount = count($analysisIncomeCategoryIds) + count($analysisExpenseCategoryIds))
            <span>{{ __('ui.category_filter') }} <span
                    class="font-normal text-dark/60">({{ $selectedCategoryCount ? $selectedCategoryCount . ' ' . __('ui.selected') : __('ui.all_categories') }})</span></span>
            <x-icon name="chevron-down" x-bind:class="categoryFilterOpen ? 'rotate-180' : ''"
                class="size-4 text-dark/60 transition-transform" />
        </button>
        <div x-show="categoryFilterOpen" x-cloak id="analysis-category-filter-options"
            class="card-3d mt-2 max-h-80 overflow-y-auto rounded-2xl bg-white p-2">
            <div role="group" aria-label="{{ __('ui.category_type') }}"
                class="segmented-control grid grid-cols-2 gap-1 rounded-full bg-light p-1">
                <x-ui.button type="button" :variant="$analysisCategoryType === 'income' ? 'toggle-active' : 'toggle-inactive'" size="md" aria-pressed="{{ $analysisCategoryType === 'income' ? 'true' : 'false' }}"
                    wire:click="setAnalysisCategoryType('income')"
                    class="rounded-full">{{ __('ui.in') }}</x-ui.button>
                <x-ui.button type="button" :variant="$analysisCategoryType === 'expense' ? 'toggle-active' : 'toggle-inactive'" size="md" aria-pressed="{{ $analysisCategoryType === 'expense' ? 'true' : 'false' }}"
                    wire:click="setAnalysisCategoryType('expense')"
                    class="rounded-full">{{ __('ui.out') }}</x-ui.button>
            </div>
            <section aria-label="{{ $analysisCategoryType === 'income' ? __('ui.in') : __('ui.out') }}" class="pt-2">
                @if ($analysisCategoryType === 'income')
                    @forelse ($analysisIncomeCategories as $category)
                        @php($active = in_array((int) $category->id, array_map('intval', $analysisIncomeCategoryIds), true))
                        <button type="button" wire:key="analysis-income-category-{{ $category->id }}"
                            wire:click="toggleAnalysisCategory({{ $category->id }})"
                            aria-pressed="{{ $active ? 'true' : 'false' }}"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm hover:bg-light">
                            <span
                                class="grid size-5 place-items-center rounded border {{ $active ? 'border-dark bg-dark text-white' : 'border-dark/30' }}">
                                @if ($active)
                                    <x-icon name="check" class="size-3" />
                                @endif
                            </span>
                            <span class="min-w-0 flex-1 truncate text-ink">{{ $category->name }}</span>
                        </button>
                    @empty
                        <p class="px-3 py-2 text-sm text-dark/60">{{ __('ui.no_categories') }}</p>
                    @endforelse
                    @if ($analysisIncomeCategoryIds)
                        <button type="button" wire:click="clearAnalysisCategories('income')"
                            class="mt-1 w-full border-t border-dark/10 px-3 py-2 text-left text-xs font-medium text-blue">{{ __('ui.clear_selection') }}
                            ({{ __('ui.in') }})</button>
                    @endif
                @else
                    @forelse ($analysisExpenseCategories as $category)
                        @php($active = in_array((int) $category->id, array_map('intval', $analysisExpenseCategoryIds), true))
                        <button type="button" wire:key="analysis-expense-category-{{ $category->id }}"
                            wire:click="toggleAnalysisCategory({{ $category->id }})"
                            aria-pressed="{{ $active ? 'true' : 'false' }}"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm hover:bg-light">
                            <span
                                class="grid size-5 place-items-center rounded border {{ $active ? 'border-dark bg-dark text-white' : 'border-dark/30' }}">
                                @if ($active)
                                    <x-icon name="check" class="size-3" />
                                @endif
                            </span>
                            <span class="min-w-0 flex-1 truncate text-ink">{{ $category->name }}</span>
                        </button>
                    @empty
                        <p class="px-3 py-2 text-sm text-dark/60">{{ __('ui.no_categories') }}</p>
                    @endforelse
                    @if ($analysisExpenseCategoryIds)
                        <button type="button" wire:click="clearAnalysisCategories('expense')"
                            class="mt-1 w-full border-t border-dark/10 px-3 py-2 text-left text-xs font-medium text-blue">{{ __('ui.clear_selection') }}
                            ({{ __('ui.out') }})</button>
                    @endif
                @endif
            </section>
        </div>
    </div>
    @if ($analysisIncomeCategoryIds || $analysisExpenseCategoryIds)
        <div class="card-3d mt-3 space-y-1 rounded-2xl bg-white/70 px-4 py-3 text-xs leading-relaxed text-dark/70">
            @if ($analysisIncomeCategoryIds)
                <p>{{ __('ui.in') }}: {{ implode(', ', $selectedAnalysisIncomeCategories) }}</p>
            @endif
            @if ($analysisExpenseCategoryIds)
                <p>{{ __('ui.out') }}: {{ implode(', ', $selectedAnalysisExpenseCategories) }}</p>
            @endif
        </div>
    @endif
