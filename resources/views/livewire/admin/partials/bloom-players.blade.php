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
