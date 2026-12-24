<div x-data="{ open: false }" x-on:saved.window="open = false">
    <x-layout.screen :title="__('ui.categories')" :exit-to-more="true">
        <x-slot:top>
            <x-finance.summary :balance="$balance" :income="$income" :expense="$expense" />
        </x-slot:top>

        <div role="group" aria-label="{{ __('ui.category_type') }}"
            class="segmented-control grid grid-cols-2 gap-1 rounded-[18px] bg-light p-1">
            @foreach (['expense' => __('ui.expense'), 'income' => __('ui.income')] as $value => $label)
                <x-ui.button type="button" :variant="$categoryType === $value ? 'toggle-active' : 'toggle-inactive'" size="md" aria-pressed="{{ $categoryType === $value ? 'true' : 'false' }}"
                    wire:click="$set('categoryType', '{{ $value }}')"
                    class="min-h-10 rounded-[14px] {{ $categoryType === $value ? 'shadow-sm' : '' }}">{{ $label }}</x-ui.button>
            @endforeach
        </div>

        <div class="mt-5 grid grid-cols-3 gap-x-4 gap-y-6">
            @foreach ($categories as $c)
                <div wire:key="c-{{ $c->id }}" class="group relative text-center">
                    <button type="button" wire:click="delete({{ $c->id }})" wire:loading.attr="disabled"
                        wire:target="delete"
                        data-confirm="{{ __('ui.delete_category_confirm', ['category' => $c->name]) }}"
                        aria-label="{{ __('ui.delete') }} {{ $c->name }}"
                        class="absolute -right-2 -top-2 z-10 grid size-7 place-items-center rounded-full bg-red-500 text-lg leading-none text-white shadow disabled:opacity-50">&times;</button>
                    <button type="button"
                        wire:click="$set('selectedCategory', {{ $selectedCategory === $c->id ? 'null' : $c->id }})"
                        class="card-3d card-3d-hover w-full grid h-[98px]  place-items-center rounded-[26px] text-4xl font-semibold {{ $selectedCategory === $c->id ? 'bg-main user-text-color-control' : 'bg-main text-on-main' }}">
                        {{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}
                    </button>
                    <p class="mt-2 truncate text-[15px] font-medium text-ink">{{ $c->name }}</p>
                </div>
            @endforeach

            <button type="button" x-on:click="open = true" class="text-center">
                <div class="card-3d grid h-[98px] place-items-center rounded-[26px] bg-sky text-on-sky"><x-icon
                        name="plus" class="size-10" /></div>
                <p class="mt-2 text-[15px] font-medium text-ink">{{ __('ui.add_category') }}</p>
            </button>
        </div>

        @if ($selectedCategory)
            <section class="card-3d mt-6 rounded-2xl bg-white/70 p-4">
                <h2 class="font-semibold">{{ __('ui.transactions_for') }} {{ $selectedCategoryName }}</h2>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <select id="category-transaction-type" name="type_filter" wire:model.live="typeFilter"
                        class="transaction-control text-sm">
                        <option value="">{{ __('ui.all_types') }}</option>
                        <option value="income">{{ __('ui.income') }}</option>
                        <option value="expense">{{ __('ui.expense') }}</option>
                    </select>
                    <span></span><input id="category-date-from" name="date_from" type="date"
                        wire:model.live="dateFrom" class="transaction-control text-sm"
                        aria-label="{{ __('ui.from_date') }}"><input id="category-date-to" name="date_to"
                        type="date" wire:model.live="dateTo" class="transaction-control text-sm"
                        aria-label="{{ __('ui.to_date') }}">
                </div>
                <ul class="mt-3 divide-y divide-dark/10">
                    @forelse ($transactions as $transaction)
                        <li class="flex justify-between gap-2 py-2 text-sm"><span class="min-w-0"><x-ui.date-label
                                    :date="$transaction->date" /> · {{ $transaction->account->name }}</span><strong
                                data-fit-amount
                                class="max-w-[52%] text-right">{{ $transaction->type->value === 'income' ? '+' : '-' }}{{ \App\Support\Money::rp($transaction->amount) }}</strong>
                    </li>@empty<li class="py-3 text-sm text-dark/60">{{ __('ui.no_transactions_filter') }}</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </x-layout.screen>

    <x-ui.modal-backdrop x-show="open" x-cloak x-on:keydown.escape.window="open = false">
        <form wire:submit="save" x-on:click.outside="open = false"
            class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-8">
            <h2 class="text-center text-xl font-bold text-dark">{{ __('ui.new_category') }}</h2>
            <input id="category-name" name="name" type="text" autocomplete="off" wire:model="name"
                placeholder="{{ __('ui.category_name_placeholder') }}" class="field mt-6">
            @error('name')
                <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
            @enderror
            <label for="category-type" class="label mt-4">{{ __('ui.category_type') }}</label>
            <select id="category-type" name="category_type" wire:model="categoryType" class="transaction-control mt-1">
                <option value="expense">{{ __('ui.expense') }}</option>
                <option value="income">{{ __('ui.income') }}</option>
            </select>
            <div class="mt-6 flex flex-col items-center gap-3">
                <button type="submit"
                    class="btn inline-flex items-center justify-center gap-2 w-full max-w-[218px]"><span wire:loading
                        wire:target="save" class="app-spinner"></span>{{ __('ui.save') }}</button>
                <button type="button" x-on:click="open = false"
                    class="btn-soft w-full max-w-[218px]">{{ __('ui.cancel') }}</button>
            </div>
        </form>
    </x-ui.modal-backdrop>
</div>
