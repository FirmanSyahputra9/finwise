@props(['balance', 'expense', 'income', 'margin' => 'mt-7'])
@php
    $pct = $income > 0 ? (int) round($expense / $income * 100) : null;
    $progressPct = $pct === null ? 0 : min(100, $pct);
    $progressHue = 120 - ((int) round($progressPct / 100 * 24) * 5);
    $expenseStatus = match (true) {
        $income <= 0 => __('ui.expense_status_no_income'),
        $expense > $income => __('ui.expense_status_exceeded'),
        $income > 0 && $expense === $income => __('ui.expense_status_limit'),
        $pct <= 20 => __('ui.expense_status_safe'),
        $pct <= 40 => __('ui.expense_status_controlled'),
        $pct <= 60 => __('ui.expense_status_attention'),
        default => __('ui.expense_status_high'),
    };
@endphp
<div data-summary-card class="card-3d mx-5 {{ $margin }} rounded-[26px] bg-white p-5 text-dark shadow-lg" x-data="{ showSummaryHelp: false }">
    <div class="grid grid-cols-2 text-center">
        <div class="min-w-0 border-r border-dark/10">
            <p class="summary-balance-label text-xs text-nav/65">{{ __('ui.total_balance') }}</p>
            <p data-fit-amount data-fit-min-size="8" class="summary-amount summary-balance-value text-2xl font-bold text-nav">{{ \App\Support\Money::rp($balance) }}</p>
        </div>
        <div class="min-w-0">
            <p class="text-xs text-nav/60">{{ __('ui.expense') }}</p>
            <p data-fit-amount data-fit-min-size="8" class="summary-amount text-2xl font-semibold text-rose-600">{{ \App\Support\Money::rp($expense) }}</p>
        </div>
    </div>

    <div class="mt-5 flex items-center justify-between gap-2 text-xs text-nav/60">
        <span>{{ __('ui.income') }}</span>
        <span data-fit-amount>{{ \App\Support\Money::rp($income) }}</span>
    </div>
    <div class="mt-1">
        <div class="flex items-center gap-2">
            <div class="relative h-[27px] min-w-0 flex-1 overflow-hidden rounded-full bg-mint">
                <div class="summary-progress-fill absolute inset-y-0 left-0 flex items-center rounded-full bg-nav px-3 text-xs text-mint"
                     style="--summary-progress-hue: {{ $progressHue }}; width: max(14%, {{ $progressPct }}%); background-color: hsl(var(--summary-progress-hue) 72% 30%)">{{ $pct === null ? '—' : $pct.'%' }}</div>
            </div>
            <button type="button" x-on:click="showSummaryHelp = true" x-bind:aria-expanded="showSummaryHelp" aria-haspopup="dialog" aria-label="{{ __('ui.summary_expense_help_label') }}" title="{{ __('ui.summary_expense_help_label') }}" class="grid size-7 shrink-0 place-items-center rounded-full border border-nav/25 text-xs font-semibold text-nav transition hover:bg-mint focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav">?</button>
        </div>
    </div>
    <p class="summary-expense-ratio mt-3 text-center text-[15px]" style="--summary-progress-hue: {{ $progressHue }}; color: hsl(var(--summary-progress-hue) 72% 30%)">{{ $pct === null ? $expenseStatus : __('ui.expense_ratio', ['percent' => $pct, 'advice' => $expenseStatus]) }}</p>

    <x-ui.modal-backdrop x-show="showSummaryHelp" x-cloak x-on:keydown.escape.window="showSummaryHelp = false" x-on:click.self="showSummaryHelp = false">
        <section role="dialog" aria-modal="true" aria-labelledby="summary-expense-help-title" x-on:click.stop class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7 text-center">
            <h2 id="summary-expense-help-title" class="text-xl font-bold text-dark">{{ __('ui.summary_expense_help_label') }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-dark/75">{{ __('ui.summary_expense_help') }}</p>
            <button type="button" x-on:click="showSummaryHelp = false" class="btn mt-6 w-full max-w-[218px]">{{ __('ui.understood') }}</button>
        </section>
    </x-ui.modal-backdrop>
</div>
