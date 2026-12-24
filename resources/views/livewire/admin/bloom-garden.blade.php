<x-layout.screen :title="__('ui.admin_bloom_title')" :subtitle="__('ui.admin_bloom_subtitle')" :exit-to-more="true">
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
            @include('livewire.admin.partials.bloom-settings')
        @endif

        @if ($activeTab === 'players')
            @include('livewire.admin.partials.bloom-players')
        @endif
    </div>
</x-layout.screen>
