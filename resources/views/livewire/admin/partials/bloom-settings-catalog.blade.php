<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_catalog') }} ({{ count($gameSettings['plants']) }})</summary>
                    <div class="mt-3 space-y-2">
                        @foreach ($gameSettings['plants'] as $plantKey => $plant)
                            <div wire:key="admin-bloom-plant-{{ $plantKey }}" class="rounded-xl bg-light p-3">
                                <h3 class="mb-2 text-sm font-semibold text-dark">{{ $plantNames[$plantKey] ?? str($plantKey)->headline() }}</h3>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ([['growTime', 'admin_bloom_grow_seconds'], ['sellPrice', 'admin_bloom_sell_price'], ['seedPrice', 'admin_bloom_seed_price']] as [$field, $label])
                                        <label for="admin-bloom-plant-{{ $plantKey }}-{{ $field }}" class="text-xs text-dark/70">
                                            {{ __('ui.'.$label) }}
                                            <input id="admin-bloom-plant-{{ $plantKey }}-{{ $field }}" name="gameSettings[plants][{{ $plantKey }}][{{ $field }}]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.plants.{{ $plantKey }}.{{ $field }}" class="field mt-1 w-full">
                                        </label>
                                    @endforeach
                                    <label for="admin-bloom-plant-{{ $plantKey }}-rarity" class="text-xs text-dark/70">
                                        {{ __('ui.admin_bloom_rarity') }}
                                        <select id="admin-bloom-plant-{{ $plantKey }}-rarity" name="gameSettings[plants][{{ $plantKey }}][rarity]" wire:model="gameSettings.plants.{{ $plantKey }}.rarity" class="field mt-1 w-full">
                                            @foreach (['common', 'rare', 'epic', 'legendary', 'prismatic'] as $rarity)
                                                <option value="{{ $rarity }}">{{ __('ui.bloom.'.($rarity === 'common' ? 'ordinary' : $rarity)) }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>