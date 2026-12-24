<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_pass') }}</summary>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ([['maxLevel', 'admin_bloom_pass_max_level'], ['xpPerLevel', 'admin_bloom_xp_per_level'], ['unlockPrice', 'admin_bloom_pass_price']] as [$field, $label])
                            <label for="admin-bloom-pass-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                <input id="admin-bloom-pass-{{ $field }}" name="gameSettings[pass][{{ $field }}]" type="number" min="1" max="1000000" step="1" wire:model="gameSettings.pass.{{ $field }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                    </div>
                    @foreach (['free' => 'admin_bloom_free_rewards', 'paid' => 'admin_bloom_paid_rewards'] as $track => $trackLabel)
                        <details class="mt-3 rounded-xl bg-light p-3">
                            <summary class="cursor-pointer text-sm font-semibold text-dark">{{ __('ui.'.$trackLabel) }} ({{ count($gameSettings['pass'][$track.'Rewards']) }})</summary>
                            <div class="mt-2 space-y-2">
                                @foreach ($gameSettings['pass'][$track.'Rewards'] as $index => $reward)
                                    <div wire:key="admin-bloom-reward-{{ $track }}-{{ $index }}" class="grid grid-cols-2 gap-2 rounded-lg bg-white p-2">
                                        <span class="col-span-2 text-xs font-semibold text-dark">{{ __('ui.admin_bloom_pass_level', ['level' => $index + 1]) }}</span>
                                        <label for="admin-bloom-reward-{{ $track }}-{{ $index }}-type" class="text-xs text-dark/70">{{ __('ui.admin_bloom_reward') }}
                                            <select id="admin-bloom-reward-{{ $track }}-{{ $index }}-type" name="gameSettings[pass][{{ $track }}Rewards][{{ $index }}][type]" wire:model="gameSettings.pass.{{ $track }}Rewards.{{ $index }}.type" class="field mt-1 w-full">
                                                @foreach (['coins', 'crate', 'tool', 'seed', 'keys', 'epic_random', 'final_free', 'final_paid'] as $type)
                                                    <option value="{{ $type }}">{{ __('ui.admin_bloom_reward_type_'.$type) }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label for="admin-bloom-reward-{{ $track }}-{{ $index }}-amount" class="text-xs text-dark/70">{{ __('ui.admin_bloom_amount') }}
                                            <input id="admin-bloom-reward-{{ $track }}-{{ $index }}-amount" name="gameSettings[pass][{{ $track }}Rewards][{{ $index }}][amount]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.pass.{{ $track }}Rewards.{{ $index }}.amount" class="field mt-1 w-full">
                                        </label>
                                        <label for="admin-bloom-reward-{{ $track }}-{{ $index }}-qty" class="text-xs text-dark/70">{{ __('ui.admin_bloom_quantity') }}
                                            <input id="admin-bloom-reward-{{ $track }}-{{ $index }}-qty" name="gameSettings[pass][{{ $track }}Rewards][{{ $index }}][qty]" type="number" min="1" max="1000000" step="1" wire:model="gameSettings.pass.{{ $track }}Rewards.{{ $index }}.qty" class="field mt-1 w-full">
                                        </label>
                                        <label for="admin-bloom-reward-{{ $track }}-{{ $index }}-kind" class="text-xs text-dark/70">{{ __('ui.admin_bloom_reward_kind') }}
                                            <select id="admin-bloom-reward-{{ $track }}-{{ $index }}-kind" name="gameSettings[pass][{{ $track }}Rewards][{{ $index }}][kind]" wire:model="gameSettings.pass.{{ $track }}Rewards.{{ $index }}.kind" class="field mt-1 w-full">
                                                @foreach (['free', 'paid', 'xp', 'water', 'shovel'] as $kind)
                                                    <option value="{{ $kind }}">{{ __('ui.admin_bloom_reward_kind_'.$kind) }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label for="admin-bloom-reward-{{ $track }}-{{ $index }}-plant" class="text-xs text-dark/70">{{ __('ui.admin_bloom_reward_plant') }}
                                            <select id="admin-bloom-reward-{{ $track }}-{{ $index }}-plant" name="gameSettings[pass][{{ $track }}Rewards][{{ $index }}][plantKey]" wire:model="gameSettings.pass.{{ $track }}Rewards.{{ $index }}.plantKey" class="field mt-1 w-full">
                                                @foreach (array_keys($gameSettings['plants']) as $plantKey)
                                                    <option value="{{ $plantKey }}">{{ str($plantKey)->headline() }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </details>