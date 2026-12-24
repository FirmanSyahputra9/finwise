            <form id="transaction-form" wire:submit="save"
                class="card-3d w-full min-w-0 space-y-4 rounded-[24px] bg-white/70 p-3 min-[380px]:p-4">
                <input id="transaction-type" name="type" type="hidden" autocomplete="off" data-offline-field="type"
                    value="{{ $type }}">
                <h2 class="text-base font-semibold text-dark">
                    {{ $editingId ? __('ui.edit_transaction') : __('ui.new_transaction') }}</h2>
                <div role="group" aria-label="{{ __('ui.transaction_kind') }}"
                    class="segmented-control grid grid-cols-3 gap-1 rounded-[18px] bg-light p-1">
                    @foreach (['expense' => __('ui.expense'), 'income' => __('ui.income'), 'transfer' => __('ui.transfer')] as $value => $label)
                        <x-ui.button type="button" :variant="$type === $value ? 'toggle-active' : 'toggle-inactive'" aria-pressed="{{ $type === $value ? 'true' : 'false' }}"
                            data-offline-type="{{ $value }}" wire:click="$set('type', '{{ $value }}')"
                            class="min-h-11 min-w-0 rounded-[14px] px-1 py-2 text-center text-[clamp(0.65rem,3.4vw,0.8rem)] font-medium leading-tight transition {{ $type === $value ? 'shadow-sm' : 'bg-transparent' }}">
                            <span
                                class="min-[380px]:hidden">{{ ['expense' => __('ui.out_short'), 'income' => __('ui.in_short'), 'transfer' => __('ui.transfer')][$value] }}</span>
                            <span class="hidden min-[380px]:inline">{{ $label }}</span>
                        </x-ui.button>
                    @endforeach
                </div>

                <label for="transaction-amount"
                    class="block text-xs font-medium text-dark/70">{{ __('ui.transaction_amount') }}
                    <span
                        class="mt-1 flex min-w-0 items-center gap-2 rounded-[18px] bg-light px-3 min-[380px]:gap-3 min-[380px]:px-4">
                        <span class="shrink-0 text-base font-semibold text-dark/60">IDR</span>
                        <x-forms.money-input id="transaction-amount" model="amount" :value="$amount" name="amount"
                            placeholder="0" class="transaction-amount user-text-color-control" offline-field="amount" />
                    </span>
                </label>
                @error('amount')
                    <x-forms.error>{{ $message }}</x-forms.error>
                @enderror

                <x-forms.select id="transaction-account" name="account_id" autocomplete="off" data-offline-field="account_id"
                    wire:model="account_id" class="transaction-control user-text-color-control">
                    @foreach ($accounts as $a)
                        <option value="{{ $a->id }}">{{ $a->name }}</option>
                    @endforeach
                </x-forms.select>
                <a href="{{ route('dashboard') }}" wire:navigate
                    class="block text-right text-xs text-dark">{{ __('ui.manage_accounts') }}</a>

                <div id="transaction-to-account-wrap" @if ($type !== 'transfer') hidden @endif>
                    <x-forms.select id="transaction-to-account" name="to_account_id" autocomplete="off"
                        data-offline-field="to_account_id" wire:model="to_account_id"
                        class="transaction-control user-text-color-control">
                        <option value="">{{ __('ui.to_account') }}</option>
                        @foreach ($accounts as $a)
                            <option value="{{ $a->id }}">{{ $a->name }}</option>
                        @endforeach
                    </x-forms.select>
                    @error('to_account_id')
                        <x-forms.error>{{ $message }}</x-forms.error>
                    @enderror
                </div>
                <div id="transaction-category-wrap" @if ($type === 'transfer') hidden @endif>
                    <x-forms.select id="transaction-category" name="category_id" autocomplete="off"
                        data-offline-field="category_id" wire:model="category_id"
                        class="transaction-control user-text-color-control">
                        <option value="">{{ __('ui.category') }}</option>
                        @foreach ($allCategories->filter(fn($category) => $category->type->value === $type) as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </x-forms.select>
                    @error('category_id')
                        <x-forms.error>{{ $message }}</x-forms.error>
                    @enderror
                </div>

                <x-forms.input id="transaction-date" name="date" type="date" autocomplete="off" data-offline-field="date"
                    wire:model="date" class="transaction-control user-text-color-control" />
                <x-forms.input id="transaction-note" name="note" type="text" autocomplete="off" data-offline-field="note"
                    wire:model="note" placeholder="{{ __('ui.optional_note') }}"
                    class="transaction-control user-text-color-control" />

                <button class="btn inline-flex items-center justify-center gap-2 w-full"><span wire:loading
                        wire:target="save"
                        class="app-spinner"></span>{{ $editingId ? __('ui.save_changes') : __('ui.save_transaction') }}</button>
                @if ($editingId)
                    <button type="button" wire:click="cancelEdit"
                        class="btn-soft w-full">{{ __('ui.cancel_edit') }}</button>
                @endif
            </form>
