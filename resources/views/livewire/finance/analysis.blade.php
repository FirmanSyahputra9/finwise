<x-layout.screen :title="__('ui.analysis')">
    <x-slot:top>
        <x-finance.summary :balance="$balance" :income="$income" :expense="$expense" margin="mt-7" />
    </x-slot:top>

    <div role="group" aria-label="{{ __('ui.period') }}"
        class="segmented-control flex gap-1 rounded-[22px] bg-light p-1.5">
        @foreach (['daily' => __('ui.daily'), 'weekly' => __('ui.weekly'), 'monthly' => __('ui.monthly'), 'yearly' => __('ui.yearly')] as $key => $label)
            <x-ui.button type="button" :variant="$period === $key ? 'toggle-active' : 'toggle-inactive'" aria-pressed="{{ $period === $key ? 'true' : 'false' }}"
                wire:click="$set('period', '{{ $key }}')"
                class="h-[50px] flex-1 rounded-[19px] text-[15px] {{ $period !== $key ? 'text-nav' : '' }}">{{ $label }}</x-ui.button>
        @endforeach
    </div>

    @include('livewire.finance.partials.category-filter')

    <div wire:key="analysis-chart-{{ $chartType }}" x-data="{ savedChart: window.finwiseAppearance.read().analysisChart }" x-init="if (savedChart !== @js($chartType)) $wire.set('chartType', savedChart)"
        class="card-3d mt-5 rounded-[36px] bg-light px-6 py-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-[15px] font-medium text-ink">
                @if ($chartType === 'pie')
                    {{ __('ui.category_distribution') }} <span
                        class="font-normal text-dark/60">({{ $analysisCategoryType === 'income' ? __('ui.in') : __('ui.out') }})</span>
                @else
                    {{ __('ui.income_expense') }}
                @endif
            </p>
            @unless ($chartType === 'pie')
                <div role="group" aria-label="{{ __('ui.average_basis') }}"
                    class="segmented-control flex gap-1 rounded-full bg-white/70 p-1">
                    @foreach (['all' => __('ui.average_all_periods'), 'active' => __('ui.average_active_periods')] as $value => $label)
                        <x-ui.button type="button" :variant="$averageMode === $value ? 'toggle-active' : 'toggle-inactive'" size="xs" aria-pressed="{{ $averageMode === $value ? 'true' : 'false' }}"
                            wire:click="$set('averageMode', '{{ $value }}')"
                            class="rounded-full">{{ $label }}</x-ui.button>
                    @endforeach
                </div>
            @endunless
        </div>
        @if ($chartType === 'bar' || $chartType === 'line')
            <div class="mt-3 flex justify-center gap-4 text-[11px] text-dark/70">
                <span><span class="mr-1 inline-block size-2 rounded-full bg-main"></span>{{ __('ui.in') }}</span>
                <span><span class="mr-1 inline-block size-2 rounded-full bg-ocean"></span>{{ __('ui.out') }}</span>
            </div>
            @if ($chartType === 'bar')
                <div class="mt-3 flex h-[132px] items-end justify-around gap-2 border-b border-dark px-2">
                    @foreach ($rows as $r)
                        <div class="flex h-full min-w-0 flex-1 items-end justify-center gap-1">
                            <span
                                title="{{ $r['label'] }} - {{ __('ui.in') }} IDR {{ number_format($r['income'], 0, ',', '.') }}"
                                aria-label="{{ $r['label'] }} - {{ __('ui.in') }} IDR {{ number_format($r['income'], 0, ',', '.') }}"
                                class="w-2 flex-1 max-w-4 rounded-t-full bg-main"
                                style="height: {{ $r['income'] ? max(4, (int) round(($r['income'] / $max) * 132)) : 0 }}px"></span>
                            <span
                                title="{{ $r['label'] }} - {{ __('ui.out') }} IDR {{ number_format($r['expense'], 0, ',', '.') }}"
                                aria-label="{{ $r['label'] }} - {{ __('ui.out') }} IDR {{ number_format($r['expense'], 0, ',', '.') }}"
                                class="w-2 flex-1 max-w-4 rounded-t-full bg-ocean"
                                style="height: {{ $r['expense'] ? max(4, (int) round(($r['expense'] / $max) * 132)) : 0 }}px"></span>
                        </div>
                    @endforeach
                </div>
            @else
                <svg viewBox="0 0 280 132" role="img" aria-label="{{ __('ui.income_expense') }}"
                    class="mt-3 h-[132px] w-full overflow-visible border-b border-dark">
                    <path d="M8 10H272 M8 68H272 M8 126H272" stroke="currentColor" stroke-opacity=".1" />
                    <polyline points="{{ $incomeLinePoints }}" fill="none" stroke="var(--color-main)"
                        stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    <polyline points="{{ $expenseLinePoints }}" fill="none" stroke="var(--color-ocean)"
                        stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                    @foreach ($rows as $index => $r)
                        @php($x = $chartCoordinates[$index]['x'])
                        <circle cx="{{ $x }}" cy="{{ $chartCoordinates[$index]['incomeY'] }}" r="3.5"
                            fill="var(--color-main)">
                            <title>{{ $r['label'] }} - {{ __('ui.in') }} IDR
                                {{ number_format($r['income'], 0, ',', '.') }}</title>
                        </circle>
                        <circle cx="{{ $x }}" cy="{{ $chartCoordinates[$index]['expenseY'] }}" r="3.5"
                            fill="var(--color-ocean)">
                            <title>{{ $r['label'] }} - {{ __('ui.out') }} IDR
                                {{ number_format($r['expense'], 0, ',', '.') }}</title>
                        </circle>
                    @endforeach
                </svg>
            @endif
            <div class="flex justify-between px-1 pt-1.5 font-spartan text-sm text-dark">
                @foreach ($rows as $r)
                    <span>{{ $r['label'] }}</span>
                @endforeach
            </div>
        @else
            @if ($pieTotal > 0)
                <div class="mt-4 flex h-[132px] items-center gap-4">
                    <svg viewBox="0 0 100 100" role="img"
                        aria-label="{{ __('ui.category_distribution') }} - {{ $analysisCategoryType === 'income' ? __('ui.in') : __('ui.out') }}"
                        class="size-[112px] shrink-0">
                        <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor"
                            stroke-opacity=".12" stroke-width="18" />
                        @foreach ($pieCategories as $slice)
                            <circle cx="50" cy="50" r="40" fill="none"
                                stroke="{{ $slice['color'] }}" stroke-width="18"
                                stroke-dasharray="{{ number_format($slice['length'], 3, '.', '') }} {{ number_format($pieCircumference, 3, '.', '') }}"
                                stroke-dashoffset="-{{ number_format($slice['offset'], 3, '.', '') }}"
                                transform="rotate(-90 50 50)">
                                <title>{{ $slice['name'] }} - IDR {{ number_format($slice['amount'], 0, ',', '.') }}
                                </title>
                            </circle>
                        @endforeach
                        <text x="50" y="53" text-anchor="middle" class="fill-ink" font-size="8"
                            font-weight="600">{{ number_format($pieTotal, 0, ',', '.') }}</text>
                    </svg>
                    <div class="max-h-[132px] min-w-0 flex-1 space-y-1 overflow-y-auto">
                        @foreach ($pieCategories as $slice)
                            <div title="{{ $slice['name'] }}" class="flex items-center gap-2 text-[10px] text-dark">
                                <span class="size-2 shrink-0 rounded-full"
                                    style="background: {{ $slice['color'] }}"></span>
                                <span class="min-w-0 flex-1 truncate">{{ $slice['name'] }}</span>
                                <span class="shrink-0">{{ \App\Support\Money::rp($slice['amount']) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <p class="py-10 text-center text-sm text-dark/60">{{ __('ui.no_transactions') }}</p>
            @endif
        @endif
        @unless ($chartType === 'pie')
            <div class="mt-5 grid grid-cols-2 text-center">
                <div>
                    <p class="text-[12px] font-medium text-ink"><span
                            class="mr-1 inline-block size-2 rounded-full bg-main"></span>{{ __('ui.average_income_period') }}
                    </p>
                    <p data-fit-amount class="text-lg font-semibold text-ink">{{ \App\Support\Money::rp($averageIncome) }}
                    </p>
                </div>
                <div>
                    <p class="text-[12px] font-medium text-ink"><span
                            class="mr-1 inline-block size-2 rounded-full bg-ocean"></span>{{ __('ui.average_expense_period') }}
                    </p>
                    <p data-fit-amount class="text-lg font-semibold text-ocean">
                        {{ \App\Support\Money::rp($averageExpense) }}</p>
                </div>
            </div>
        @endunless
    </div>
    @include('livewire.finance.partials.budgets')
</x-layout.screen>
