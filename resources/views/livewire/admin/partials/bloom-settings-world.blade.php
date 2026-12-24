<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_weather_wheel_season') }}</summary>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ($gameSettings['weatherBonuses'] as $weather => $bonus)
                            <label for="admin-bloom-weather-{{ $weather }}" class="text-xs text-dark/70">{{ __('ui.bloom.'.$weather) }} (%)
                                <input id="admin-bloom-weather-{{ $weather }}" name="gameSettings[weatherBonuses][{{ $weather }}]" type="number" min="0" max="1000000" step="1" wire:model="gameSettings.weatherBonuses.{{ $weather }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                        @foreach ([['mutationPercent', 'admin_bloom_mutation_percent'], ['bonusKeyDropPercent', 'admin_bloom_key_drop_percent'], ['weatherDurationMinutes', 'admin_bloom_weather_minutes'], ['prismaticCrateKeyCost', 'admin_bloom_prismatic_key_cost'], ['seasonLengthDays', 'admin_bloom_season_days'], ['seasonParticipationReward', 'admin_bloom_participation_coins'], ['questRefreshMinutes', 'admin_bloom_quest_refresh_minutes'], ['questRerollMaxPerDay', 'admin_bloom_daily_rerolls']] as [$field, $label])
                            <label for="admin-bloom-global-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                <input id="admin-bloom-global-{{ $field }}" name="gameSettings[{{ $field }}]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.{{ $field }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                        @foreach ([['maxSpins', 'admin_bloom_wheel_max_spins'], ['regenMinutes', 'admin_bloom_wheel_regen_minutes'], ['slotRefreshHours', 'admin_bloom_wheel_refresh_hours'], ['paidSpinCost', 'admin_bloom_wheel_paid_price']] as [$field, $label])
                            <label for="admin-bloom-wheel-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                <input id="admin-bloom-wheel-{{ $field }}" name="gameSettings[wheel][{{ $field }}]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.wheel.{{ $field }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                    </div>
                    <details class="mt-3 rounded-xl bg-light p-3">
                        <summary class="cursor-pointer text-sm font-semibold text-dark">{{ __('ui.admin_bloom_wheel_slots') }}</summary>
                        <div class="mt-2 space-y-2">
                            @foreach ($gameSettings['wheel']['slots'] as $index => $slot)
                                <div class="grid grid-cols-2 gap-2 rounded-lg bg-white p-2">
                                    <span class="col-span-2 text-xs font-semibold text-dark">{{ __('ui.admin_bloom_wheel_slot', ['number' => $index + 1]) }}</span>
                                    <label for="admin-bloom-wheel-slot-{{ $index }}-rarity" class="text-xs text-dark/70">{{ __('ui.admin_bloom_rarity') }}
                                        <select id="admin-bloom-wheel-slot-{{ $index }}-rarity" name="gameSettings[wheel][slots][{{ $index }}][rarity]" wire:model="gameSettings.wheel.slots.{{ $index }}.rarity" class="field mt-1 w-full">
                                            @foreach (['common', 'rare', 'epic', 'legendary'] as $rarity)
                                                <option value="{{ $rarity }}">{{ __('ui.bloom.'.($rarity === 'common' ? 'ordinary' : $rarity)) }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    @foreach ([['chance', 'admin_bloom_chance_percent'], ['qtyRange.0', 'admin_bloom_minimum'], ['qtyRange.1', 'admin_bloom_maximum']] as [$field, $label])
                                        <label for="admin-bloom-wheel-slot-{{ $index }}-{{ str_replace('.', '-', $field) }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                            <input id="admin-bloom-wheel-slot-{{ $index }}-{{ str_replace('.', '-', $field) }}" name="gameSettings[wheel][slots][{{ $index }}][{{ $field }}]" type="number" min="0" max="1000000" step="1" wire:model="gameSettings.wheel.slots.{{ $index }}.{{ $field }}" class="field mt-1 w-full">
                                        </label>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </details>
                </details>