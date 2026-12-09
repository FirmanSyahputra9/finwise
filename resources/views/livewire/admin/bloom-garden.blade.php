<x-screen :title="__('ui.admin_bloom_title')" :subtitle="__('ui.admin_bloom_subtitle')" :exit-to-more="true">
    <div class="space-y-4">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-white px-4 py-3 text-sm text-dark">{{ session('status') }}</p>
        @endif

        <div role="group" aria-label="{{ __('ui.admin_bloom_title') }}" class="grid grid-cols-2 gap-2 rounded-2xl bg-white p-2">
            <button type="button" aria-pressed="{{ $activeTab === 'settings' ? 'true' : 'false' }}"
                wire:click="switchTab('settings')" class="rounded-xl px-3 py-3 text-sm font-semibold {{ $activeTab === 'settings' ? 'bg-nav text-on-nav' : 'bg-light text-dark' }}">
                {{ __('ui.admin_bloom_tab_settings') }}
            </button>
            <button type="button" aria-pressed="{{ $activeTab === 'players' ? 'true' : 'false' }}"
                wire:click="switchTab('players')" class="rounded-xl px-3 py-3 text-sm font-semibold {{ $activeTab === 'players' ? 'bg-nav text-on-nav' : 'bg-light text-dark' }}">
                {{ __('ui.admin_bloom_tab_players') }}
            </button>
        </div>

        @if ($activeTab === 'settings')
        <div id="admin-bloom-settings-panel" role="tabpanel" class="space-y-4">
        <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
            <div>
                <h2 class="font-semibold text-dark">{{ __('ui.admin_bloom_game_settings') }}</h2>
                <p class="mt-1 text-xs text-dark/65">{{ __('ui.admin_bloom_settings_help') }}</p>
            </div>
            <form wire:submit="saveGameSettings" class="space-y-3">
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

                <details class="rounded-xl border border-dark/10 p-3">
                    <summary class="cursor-pointer font-semibold text-dark">{{ __('ui.admin_bloom_shop_fields') }}</summary>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        @foreach ([['secondFieldPrice', 'admin_bloom_second_field_price'], ['autoSellerPrice', 'admin_bloom_auto_seller_price'], ['shopRefreshMinutes', 'admin_bloom_shop_refresh_minutes']] as [$field, $label])
                            <label for="admin-bloom-shop-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                <input id="admin-bloom-shop-{{ $field }}" name="gameSettings[{{ $field }}]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.{{ $field }}" class="field mt-1 w-full">
                            </label>
                        @endforeach
                        @foreach ($gameSettings['toolShop'] as $index => $tool)
                            <label for="admin-bloom-tool-{{ $tool['id'] }}" class="text-xs text-dark/70">{{ __('ui.admin_bloom_tool_'.$tool['id']) }}
                                <input id="admin-bloom-tool-{{ $tool['id'] }}" name="gameSettings[toolShop][{{ $index }}][price]" type="number" min="0" max="1000000000" step="1" wire:model="gameSettings.toolShop.{{ $index }}.price" class="field mt-1 w-full">
                            </label>
                        @endforeach
                        @foreach ($gameSettings['fieldStages'] as $index => $stage)
                            <div class="col-span-2 rounded-xl bg-light p-3">
                                <h3 class="mb-2 text-xs font-semibold text-dark">{{ __('ui.admin_bloom_field_stage_price', ['level' => $index + 1]) }} · {{ $stage['plots'] }} {{ __('ui.admin_bloom_plots') }}</h3>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ([['price', 'admin_bloom_price'], ['plots', 'admin_bloom_plots'], ['cols', 'admin_bloom_columns'], ['rows', 'admin_bloom_rows']] as [$field, $label])
                                        <label for="admin-bloom-field-{{ $index }}-{{ $field }}" class="text-xs text-dark/70">{{ __('ui.'.$label) }}
                                            <input id="admin-bloom-field-{{ $index }}-{{ $field }}" name="gameSettings[fieldStages][{{ $index }}][{{ $field }}]" type="number" min="0" max="1000000" step="1" wire:model="gameSettings.fieldStages.{{ $index }}.{{ $field }}" class="field mt-1 w-full">
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>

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

                @error('gameSettings')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="saveGameSettings" class="button-primary w-full px-4 py-3 text-sm disabled:opacity-50">
                    {{ __('ui.admin_bloom_settings_save') }}
                </button>
            </form>
        </section>
        </div>
        @endif

        @if ($activeTab === 'players')
        <div id="admin-bloom-players-panel" role="tabpanel" class="space-y-4">
        <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
            <h2 class="font-semibold">{{ __('ui.admin_bloom_players') }}</h2>
            <label class="block">
                <span class="sr-only">{{ __('ui.admin_bloom_search') }}</span>
                <input id="admin-bloom-search" name="search" type="search" wire:model.live.debounce.250ms="search"
                    class="field w-full" placeholder="{{ __('ui.admin_bloom_search') }}">
            </label>
            <div class="space-y-2">
                @forelse ($saves as $save)
                    @php($state = $save->game_state ?? [])
                    <button type="button" wire:key="admin-bloom-save-{{ $save->id }}" wire:click="selectSave({{ $save->id }})"
                        @if ($selectedSave?->id === $save->id) aria-current="true" @endif
                        class="w-full rounded-xl border p-3 text-left transition {{ $selectedSave?->id === $save->id ? 'border-nav bg-sky/20' : 'border-dark/10 bg-light hover:bg-sky/10' }}">
                        <span class="flex items-center justify-between gap-3">
                            <span class="min-w-0 truncate font-semibold text-dark">{{ $save->user?->name ?? $save->nickname }}</span>
                            <span class="shrink-0 text-xs text-dark/60">{{ __('ui.admin_bloom_coins') }}: {{ number_format((int) ($state['coins'] ?? 0)) }}</span>
                        </span>
                        <span class="mt-1 block text-xs text-dark/60">
                            {{ __('ui.admin_bloom_total_earned') }}: {{ number_format($save->total_coins_earned) }}
                            <span aria-hidden="true">·</span> {{ __('ui.admin_bloom_updated') }} {{ $save->updated_at?->timezone(config('app.display_timezone'))->format('Y-m-d H:i') }}
                        </span>
                    </button>
                @empty
                    <p class="rounded-xl bg-light p-4 text-center text-sm text-dark/60">{{ __('ui.admin_bloom_empty') }}</p>
                @endforelse
            </div>
            {{ $saves->links() }}
        </section>

        @if ($selectedSave)
            <section class="card-3d space-y-4 rounded-2xl bg-white p-4">
                <div>
                    <h2 class="font-semibold text-dark">{{ $selectedSave->user?->name ?? $selectedSave->nickname }}</h2>
                    <p class="text-xs text-dark/60">{{ __('ui.admin_bloom_user_id', ['id' => $selectedSave->user_id]) }}</p>
                </div>

                <div class="grid grid-cols-2 gap-2 text-sm">
                    <p class="rounded-xl bg-light p-3"><span class="block text-xs text-dark/60">{{ __('ui.admin_bloom_total_earned') }}</span><strong>{{ number_format($selectedSave->total_coins_earned) }}</strong></p>
                    <p class="rounded-xl bg-light p-3"><span class="block text-xs text-dark/60">{{ __('ui.admin_bloom_season_earned') }}</span><strong>{{ number_format($selectedSave->season_coins_earned) }}</strong></p>
                    <p class="rounded-xl bg-light p-3"><span class="block text-xs text-dark/60">{{ __('ui.admin_bloom_pass_xp') }}</span><strong>{{ number_format((int) data_get($gameState, 'pass.xp', 0)) }}</strong></p>
                    <p class="rounded-xl bg-light p-3"><span class="block text-xs text-dark/60">{{ __('ui.admin_bloom_wheel_spins') }}</span><strong>{{ number_format((int) data_get($gameState, 'wheel.spins', 0)) }}</strong></p>
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-semibold">{{ __('ui.admin_bloom_fields') }}</h3>
                    @forelse ($fields as $field)
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-light px-3 py-2 text-xs text-dark">
                            <span class="font-medium">{{ $field['name'] }}</span>
                            <span>{{ $field['planted'] }}/{{ $field['plots'] }} · {{ __('ui.admin_bloom_level') }} {{ $field['level'] }}</span>
                            <span>{{ $field['unlocked'] ? __('ui.admin_bloom_unlocked') : __('ui.admin_bloom_locked') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-dark/60">{{ __('ui.admin_bloom_no_fields') }}</p>
                    @endforelse
                </div>

                <div class="space-y-2">
                    <h3 class="text-sm font-semibold">{{ __('ui.admin_bloom_inventory') }}</h3>
                    @if ($inventory->isEmpty())
                        <p class="text-xs text-dark/60">{{ __('ui.admin_bloom_inventory_empty') }}</p>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach ($inventory as $item)
                                <span wire:key="admin-bloom-item-{{ $loop->index }}" class="rounded-full bg-sky/20 px-3 py-1 text-xs text-dark">{{ $item['name'] }} ×{{ number_format($item['count']) }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <form wire:submit="saveResources" class="space-y-3 border-t border-dark/10 pt-4">
                    <h3 class="font-semibold">{{ __('ui.admin_bloom_resources') }}</h3>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([['coins', 'admin_bloom_coins'], ['fragments', 'admin_bloom_fragments'], ['keys', 'admin_bloom_keys'], ['xpCrates', 'admin_bloom_xp_crates']] as [$property, $label])
                            <label for="admin-bloom-{{ $property }}" class="min-w-0 text-sm text-dark">
                                {{ __('ui.'.$label) }}
                                <input id="admin-bloom-{{ $property }}" name="{{ $property }}" type="number" min="0" max="1000000000" step="1"
                                    wire:model="{{ $property }}" class="field mt-1 w-full">
                                @if ($property === 'fragments')
                                    <span class="text-xs text-dark/60">{{ __('ui.admin_bloom_fragments_hint') }}</span>
                                @endif
                                @error($property)<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveResources" class="button-primary w-full px-4 py-3 text-sm disabled:opacity-50">
                        {{ __('ui.admin_bloom_save') }}
                    </button>
                </form>
            </section>
        @else
            <p class="rounded-2xl bg-white p-5 text-center text-sm text-dark/65">{{ __('ui.admin_bloom_select_player') }}</p>
        @endif
        </div>
        @endif
    </div>
</x-screen>
