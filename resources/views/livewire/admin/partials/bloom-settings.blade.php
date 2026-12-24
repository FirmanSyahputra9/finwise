        <div id="admin-bloom-settings-panel" role="tabpanel" class="space-y-4">
        <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
            <div>
                <h2 class="font-semibold text-dark">{{ __('ui.admin_bloom_game_settings') }}</h2>
                <p class="mt-1 text-xs text-dark/65">{{ __('ui.admin_bloom_settings_help') }}</p>
            </div>
            <form wire:submit="saveGameSettings" class="space-y-3">
                                @include('livewire.admin.partials.bloom-settings-catalog')

                                @include('livewire.admin.partials.bloom-settings-crates')

                                @include('livewire.admin.partials.bloom-settings-pass')

                                @include('livewire.admin.partials.bloom-settings-quests')

                                @include('livewire.admin.partials.bloom-settings-fields')

                                @include('livewire.admin.partials.bloom-settings-world')

                                @include('livewire.admin.partials.bloom-settings-season-rewards')

                @error('gameSettings')<span class="block text-xs text-red-700">{{ $message }}</span>@enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="saveGameSettings" class="button-primary w-full px-4 py-3 text-sm disabled:opacity-50">
                    {{ __('ui.admin_bloom_settings_save') }}
                </button>
            </form>
        </section>
        </div>
