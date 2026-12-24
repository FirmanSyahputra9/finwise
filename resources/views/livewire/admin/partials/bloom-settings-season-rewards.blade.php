<details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_season_rewards') }}</summary>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ($gameSettings['seasonRewards'] as $index => $reward)
                            <label for="admin-bloom-season-reward-{{ $index }}-coins" class="text-xs text-dark/70">{{ __('ui.admin_bloom_season_rank_reward', ['rank' => $index + 1, 'type' => __('ui.admin_bloom_coins')]) }}
                                <input id="admin-bloom-season-reward-{{ $index }}-coins" name="gameSettings[seasonRewards][{{ $index }}][coins]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.seasonRewards.{{ $index }}.coins" class="field mt-1 w-full">
                            </label>
                            <label for="admin-bloom-season-reward-{{ $index }}-crates" class="text-xs text-dark/70">{{ __('ui.admin_bloom_season_rank_reward', ['rank' => $index + 1, 'type' => __('ui.admin_bloom_xp_crates')]) }}
                                <input id="admin-bloom-season-reward-{{ $index }}-crates" name="gameSettings[seasonRewards][{{ $index }}][crates]" type="number" min="0" max="1000000" step="1" wire:model="gameSettings.seasonRewards.{{ $index }}.crates" class="field mt-1 w-full">
                            </label>
                        @endforeach
                    </div>
                </details>