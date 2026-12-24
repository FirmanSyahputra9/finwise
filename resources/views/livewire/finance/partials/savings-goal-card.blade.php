                @php($pct = $goal->target_amount > 0 ? min(100, (int) floor(($goal->saved_amount / $goal->target_amount) * 100)) : 0)
                <article wire:key="goal-{{ $goal->id }}" class="card-3d rounded-[22px] bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold text-ink">{{ $goal->name }}</h3>
                            <p class="mt-1 text-xs text-dark/60">{{ $goal->target_date ? __('ui.target') . ' ' : '' }}
                                @if ($goal->target_date)
                                    <x-ui.date-label :date="$goal->target_date" />@else{{ __('ui.no_deadline') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <button type="button" wire:click="edit({{ $goal->id }})"
                                aria-label="{{ __('ui.edit') }} {{ $goal->name }}" title="{{ __('ui.edit') }}"
                                class="grid size-6 place-items-center rounded-full bg-light text-dark"><x-icon
                                    name="edit" class="size-2.5" /></button>
                            <button type="button" wire:click="delete({{ $goal->id }})"
                                wire:loading.attr="disabled" wire:target="delete"
                                data-confirm="{{ __('ui.delete') }} {{ $goal->name }}?"
                                aria-label="{{ __('ui.delete') }} {{ $goal->name }}" title="{{ __('ui.delete') }}"
                                class="grid size-6 place-items-center rounded-full bg-red-50 text-red-600 disabled:opacity-50"><x-icon
                                    name="trash" class="size-2.5" /></button>
                        </div>
                    </div>
                    <div class="savings-progress-card mt-4 rounded-2xl p-3">
                        <div class="flex min-w-0 items-end justify-between gap-2">
                            <p data-fit-amount class="savings-saved-amount min-w-0 text-lg font-bold text-dark">
                                {{ $rp($goal->saved_amount) }}</p>
                            <p class="savings-progress-detail min-w-0 text-right text-xs text-dark/60">
                                {{ __('ui.from_amount') }} {{ $rp($goal->target_amount) }}</p>
                        </div>
                        <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-light">
                            <div class="h-full rounded-full bg-main transition-all"
                                style="width: {{ $pct }}%"></div>
                        </div>
                        <div class="mt-1 flex min-w-0 justify-between gap-2 text-[11px] text-dark/60"><span
                                class="goal-progress-percent shrink-0">{{ $pct }}{{ __('ui.collected') }}</span><span
                                class="savings-progress-detail min-w-0 text-right">{{ $goal->saved_amount >= $goal->target_amount ? __('ui.reached') : __('ui.short_by') . ' ' . $rp($goal->target_amount - $goal->saved_amount) }}</span>
                        </div>
                    </div>
                    <form wire:submit="addContribution({{ $goal->id }})" class="mt-4 flex gap-2">
                        <x-forms.money-input model="contribution" :value="$contribution" name="contribution"
                            placeholder="{{ __('ui.savings_amount') }}" class="field flex-1 user-text-color-control"
                            aria-label="{{ __('ui.savings_amount') }}" />
                        <button type="submit"
                            class="user-text-color-control inline-flex items-center gap-2 rounded-full bg-main px-4 text-xs font-medium text-on-main"><span
                                wire:loading wire:target="addContribution"
                                class="app-spinner size-3"></span>{{ __('ui.add') }}</button>
                    </form>
                    @error('contribution')
                        <x-forms.error class="mt-1">{{ $message }}</x-forms.error>
                    @enderror
                </article>