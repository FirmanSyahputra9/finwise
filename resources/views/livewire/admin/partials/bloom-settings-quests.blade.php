<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_quests') }}</summary>
                    <div class="mt-3 space-y-2">
                        @foreach ($gameSettings['questTargets'] as $questKey => $range)
                            <div class="grid grid-cols-2 gap-2 rounded-xl bg-light p-3">
                                <h3 class="col-span-2 text-sm font-semibold text-dark">{{ __('ui.admin_bloom_quest_'.$questKey) }}</h3>
                                @foreach ([0 => 'admin_bloom_minimum', 1 => 'admin_bloom_maximum'] as $bound => $label)
                                    <label for="admin-bloom-quest-{{ $questKey }}-{{ $bound }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                        <input id="admin-bloom-quest-{{ $questKey }}-{{ $bound }}" name="gameSettings[questTargets][{{ $questKey }}][{{ $bound }}]" type="number" min="1" max="1000000" step="1" wire:model="gameSettings.questTargets.{{ $questKey }}.{{ $bound }}" class="field mt-1 w-full">
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                        @foreach ([['keys', 'admin_bloom_keys'], ['coins', 'admin_bloom_coins'], ['paidCrates', 'admin_bloom_crate_paid']] as [$field, $label])
                            <label for="admin-bloom-quest-bonus-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.admin_bloom_quest_bonus').' · '.__('ui.'.$label) }}
                                <input id="admin-bloom-quest-bonus-{{ $field }}" name="gameSettings[questAllDoneBonus][{{ $field }}]" type="number" min="0" max="1000000" step="1" wire:model="gameSettings.questAllDoneBonus.{{ $field }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                    </div>
                </details>