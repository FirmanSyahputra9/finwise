    <div class="mb-3 mt-6 flex items-center justify-between">
        <h2 class="text-[15px] font-medium text-ink">{{ __('ui.monthly_budget') }}</h2>
        <button type="button" wire:click="createBudget" aria-label="{{ __('ui.add_budget') }}"
            title="{{ __('ui.add_budget') }}"
            class="dark-contrast-action button-icon button-icon-primary size-9"><x-icon name="plus"
                class="size-4" /></button>
    </div>
    <form wire:submit="saveMonthlyBudget" class="card-3d mb-4 rounded-2xl bg-light p-4">
        <label for="monthly-budget" class="label mt-0">{{ __('ui.monthly_budget_limit') }}</label>
        <div class="flex gap-2"><x-forms.money-input id="monthly-budget" model="monthlyBudget" :value="$monthlyBudget"
                name="monthly_budget" placeholder="1,500,000" class="field user-text-color-control" /><button
                class="btn inline-flex shrink-0 items-center gap-2 px-5"><span wire:loading
                    wire:target="saveMonthlyBudget" class="app-spinner"></span>{{ __('ui.save') }}</button></div>
        @error('monthlyBudget')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        @if ($monthlyBudget)
            <p class="mt-3 flex min-w-0 items-center gap-2 text-[10px] leading-tight text-dark/70">
                <span class="min-w-0 flex-1 truncate">{{ __('ui.remaining_month') }}</span>
                <span data-fit-amount
                    class="shrink-0 whitespace-nowrap text-right">{{ \App\Support\Money::rp($monthlyBudget - $expense) }}</span>
            </p>
        @endif
    </form>
    <div class="grid grid-cols-2 gap-4">
        @if ($budgetCards->isEmpty())
            <p class="col-span-2 text-center text-sm text-nav/60">
                {{ $monthlyBudget ? __('ui.no_category_budget') : __('ui.no_budget') }}</p>
        @endif
        @foreach ($budgetCards as $card)
            <div wire:key="budget-{{ $card['id'] }}"
                class="card-3d relative flex h-[190px] flex-col items-center justify-center gap-2 rounded-[36px] bg-sky px-2 text-on-sky">
                <div class="absolute right-3 top-3 flex gap-2 text-xs font-medium">
                    <button type="button" wire:click="editBudget({{ $card['id'] }})"
                        aria-label="{{ __('ui.edit_budget') }}" title="{{ __('ui.edit_budget') }}"
                        class="grid size-6 place-items-center rounded-full bg-contrast-surface text-on-contrast-surface"><x-icon
                            name="edit" class="size-2.5" /></button>
                    <button type="button" wire:click="deleteBudget({{ $card['id'] }})"
                        wire:loading.attr="disabled" wire:target="deleteBudget"
                        data-confirm="{{ __('ui.delete_category_budget') }}" aria-label="{{ __('ui.delete') }}"
                        title="{{ __('ui.delete') }}"
                        class="grid size-6 place-items-center rounded-full bg-contrast-surface text-on-contrast-surface disabled:opacity-50"><x-icon
                            name="trash" class="size-2.5" /></button>
                </div>
                <div class="grid size-[96px] place-items-center rounded-full"
                    style="background: conic-gradient(var(--color-ocean) {{ $card['percentage'] }}%, #F1FFF3 0)">
                    <div
                        class="analysis-budget-percent grid size-[74px] place-items-center rounded-full bg-sky text-xl font-semibold text-on-sky">
                        {{ $card['percentage'] }}%</div>
                </div>
                <p class="truncate text-[15px] font-medium">{{ $card['name'] }}</p>
                <p data-fit-amount class="max-w-full text-center text-[10px]">
                    {{ \App\Support\Money::rp($card['spent']) }} / {{ \App\Support\Money::rp($card['amount']) }}</p>
            </div>
        @endforeach
    </div>
    <div x-data="{ open: @entangle('budgetModal') }">
        <x-ui.modal-backdrop x-show="open" x-cloak x-on:keydown.escape.window="open = false">
            <form wire:submit="saveBudget" x-on:click.outside="open = false"
                class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7">
                <h2 class="text-center text-xl font-bold text-dark">
                    {{ $budgetId ? __('ui.edit_budget') : __('ui.new_budget') }}</h2>
                <label for="budget-category" class="label">{{ __('ui.expense_category') }}</label>
                <select id="budget-category" name="category_id" autocomplete="off" wire:model="categoryId"
                    class="user-text-color-control field">
                    <option value="">{{ __('ui.choose_category') }}</option>
                    @foreach ($expenseCategories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('categoryId')
                    <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
                @enderror
                <label for="budget-amount" class="label">{{ __('ui.budget_limit_rp') }}</label>
                <x-forms.money-input id="budget-amount" model="budgetAmount" :value="$budgetAmount" name="amount"
                    placeholder="1,000,000" class="user-text-color-control field" />
                @error('budgetAmount')
                    <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
                @enderror
                <div class="mt-6 flex flex-col items-center gap-3"><button
                        class="btn inline-flex items-center justify-center gap-2 w-full max-w-[218px]"><span
                            wire:loading wire:target="saveBudget"
                            class="app-spinner"></span>{{ __('ui.save') }}</button><button type="button"
                        x-on:click="open = false"
                        class="user-text-color-control btn-soft w-full max-w-[218px]">{{ __('ui.cancel') }}</button>
                </div>
            </form>
        </x-ui.modal-backdrop>
    </div>
