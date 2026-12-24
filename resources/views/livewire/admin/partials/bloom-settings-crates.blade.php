<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_crates') }}</summary>
                    <div class="mt-3 space-y-3">
                        @foreach ($gameSettings['crates'] as $crateKey => $crate)
                            <div class="rounded-xl bg-light p-3">
                                <h3 class="mb-2 text-sm font-semibold text-dark">{{ __('ui.admin_bloom_crate_'.$crateKey) }}</h3>
                                <div class="grid grid-cols-2 gap-2">
                                    <label for="admin-bloom-crate-{{ $crateKey }}-cost" class="text-xs text-dark/70">{{ __('ui.admin_bloom_price') }}
                                        <input id="admin-bloom-crate-{{ $crateKey }}-cost" name="gameSettings[crates][{{ $crateKey }}][costAmount]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.crates.{{ $crateKey }}.costAmount" class="field mt-1 w-full">
                                    </label>
                                    <label for="admin-bloom-crate-{{ $crateKey }}-cooldown" class="text-xs text-dark/70">{{ __('ui.admin_bloom_cooldown_minutes') }}
                                        <input id="admin-bloom-crate-{{ $crateKey }}-cooldown" name="gameSettings[crates][{{ $crateKey }}][cooldownMinutes]" type="number" min="0" max="525600" step="1" wire:model="gameSettings.crates.{{ $crateKey }}.cooldownMinutes" class="field mt-1 w-full">
                                    </label>
                                    @foreach ($crate['odds'] as $rarity => $chance)
                                        <label for="admin-bloom-crate-{{ $crateKey }}-{{ $rarity }}" class="text-xs text-dark/70">{{ __('ui.bloom.'.$rarity) }} (%)
                                            <input id="admin-bloom-crate-{{ $crateKey }}-{{ $rarity }}" name="gameSettings[crates][{{ $crateKey }}][odds][{{ $rarity }}]" type="number" min="0" max="100" step="1" wire:model="gameSettings.crates.{{ $crateKey }}.odds.{{ $rarity }}" class="field mt-1 w-full">
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>