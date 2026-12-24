            <div
                class="flex min-w-0 flex-col gap-2 min-[380px]:flex-row min-[380px]:items-center min-[380px]:justify-between">
                <h2 class="font-semibold">{{ __('ui.history') }}</h2>
                <x-forms.select id="transaction-filter-type" name="filter_type" autocomplete="off" wire:model.live="filterType"
                    class="user-text-color-control transaction-control w-full min-w-0 text-sm min-[380px]:w-auto">
                    <option value="">{{ __('ui.all') }}</option>
                    @foreach ($filterTypes as $availableType)
                        <option value="{{ $availableType }}">
                            {{ ['income' => __('ui.income'), 'expense' => __('ui.expense'), 'transfer' => __('ui.transfer')][$availableType] ?? ucfirst($availableType) }}
                        </option>
                    @endforeach
                </x-forms.select>
            </div>

            <div
                class="card-3d grid w-full min-w-0 grid-cols-1 gap-2 rounded-2xl bg-white/70 p-2 min-[380px]:p-3 min-[400px]:grid-cols-2">
                <x-forms.input id="transaction-search" name="search" type="search" autocomplete="off"
                    wire:model.live.debounce.300ms="search" placeholder="{{ __('ui.search_transactions') }}"
                    class="field user-text-color-control min-w-0 min-[400px]:col-span-2" />
                <x-forms.select id="transaction-filter-account" name="filter_account" autocomplete="off"
                    wire:model.live="filterAccount"
                    class="transaction-control user-text-color-control min-w-0 text-sm">
                    <option value="">{{ __('ui.all_accounts') }}</option>
                    @foreach ($filterAccounts as $a)
                        <option value="{{ $a->id }}">{{ $a->name }}</option>
                    @endforeach
                </x-forms.select>
                <x-forms.select id="transaction-filter-category" name="filter_category" autocomplete="off"
                    wire:model.live="filterCategory"
                    class="transaction-control user-text-color-control min-w-0 text-sm">
                    <option value="">{{ __('ui.all_categories_filter') }}</option>
                    @foreach ($filterCategories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </x-forms.select>
                <label for="transaction-date-from" class="min-w-0 text-xs text-dark/70">{{ __('ui.from') }}<x-forms.input
                        id="transaction-date-from" name="date_from" type="date" autocomplete="off"
                        wire:model.live="dateFrom"
                        class="transaction-control user-text-color-control mt-1 min-w-0 text-sm" /></label>
                <label for="transaction-date-to" class="min-w-0 text-xs text-dark/70">{{ __('ui.until') }}<x-forms.input
                        id="transaction-date-to" name="date_to" type="date" autocomplete="off"
                        wire:model.live="dateTo"
                        class="transaction-control user-text-color-control mt-1 min-w-0 text-sm" /></label>
                <button type="button" wire:click="resetFilters"
                    class="text-right text-xs text-blue min-[400px]:col-span-2">{{ __('ui.reset_filter') }}</button>
            </div>

            <ul class="card-3d divide-y divide-dark/10 rounded-2xl bg-white/70">
                @forelse ($transactions as $t)
                    <li class="grid min-w-0 grid-cols-1 items-center gap-2 p-3 text-sm min-[380px]:grid-cols-[minmax(0,1fr)_auto]"
                        wire:key="t-{{ $t->id }}">
                        <div class="min-w-0">
                            <p class="user-text-color-control break-words font-medium">
                                {{ $t->category?->name ?? ($t->type->value === 'transfer' ? __('ui.transfer_to') . ' ' . $t->toAccount?->name : $t->type->label()) }}
                            </p>
                            <p class="text-gray-500"><x-ui.date-label :date="$t->date" /> ·
                                {{ $t->account->name }}{{ $t->note ? ' · ' . $t->note : '' }}</p>
                        </div>
                        <div
                            class="flex min-w-0 items-center justify-between gap-2 min-[380px]:flex-col min-[380px]:items-end">
                            <span data-fit-amount
                                class="max-w-[58%] min-w-0 whitespace-nowrap text-xs font-semibold tabular-nums sm:text-sm {{ $t->type->value === 'income' ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $t->type->value === 'income' ? '+' : '-' }}{{ $rp($t->amount) }}
                            </span>
                            <div class="flex shrink-0 gap-3">
                                <button type="button" wire:click="edit({{ $t->id }})"
                                    aria-label="{{ __('ui.edit') }}" title="{{ __('ui.edit') }}"
                                    class="grid size-6 place-items-center rounded-full bg-light text-blue"><x-icon
                                        name="edit" class="size-2.5" /></button>
                                <button type="button" wire:click="delete({{ $t->id }})"
                                    wire:loading.attr="disabled" wire:target="delete"
                                    data-confirm="{{ __('ui.delete_transaction_confirm') }}"
                                    aria-label="{{ __('ui.delete') }}" title="{{ __('ui.delete') }}"
                                    class="grid size-6 place-items-center rounded-full bg-red-50 text-red-600 disabled:opacity-50"><x-icon
                                        name="trash" class="size-2.5" /></button>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-3 text-sm text-gray-500">{{ __('ui.no_transactions') }}</li>
                @endforelse
            </ul>

            {{ $transactions->links() }}
