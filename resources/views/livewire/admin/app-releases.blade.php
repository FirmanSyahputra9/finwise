<x-layout.screen :title="__('ui.app_releases_admin_title')" :subtitle="__('ui.app_releases_admin_subtitle')">
    <div class="space-y-4">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-white px-4 py-3 text-sm text-dark">{{ session('status') }}</p>
        @endif

        @if ($editingReleaseId === null)
            <button type="button" wire:click="create" class="primary-button w-full px-4 py-3 text-sm">{{ __('ui.app_release_create') }}</button>
        @endif

        @if ($formOpen)
            <form wire:submit="save" class="card-3d space-y-4 rounded-2xl bg-white p-4">
                <h2 class="font-semibold">{{ $editingReleaseId ? __('ui.app_release_edit') : __('ui.app_release_create') }}</h2>
                <div class="grid grid-cols-3 gap-2">
                    <label class="col-span-1 text-sm">{{ __('ui.app_release_version') }}<input id="app-release-version" name="version" wire:model="version" maxlength="32" class="field mt-1 w-full">@error('version')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label class="col-span-2 text-sm">{{ __('ui.app_release_title') }}<input id="app-release-title" name="title" wire:model="title" maxlength="160" class="field mt-1 w-full">@error('title')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                </div>
                @foreach ([['code' => 'id', 'label' => 'Bahasa Indonesia'], ['code' => 'en', 'label' => 'English'], ['code' => 'ja', 'label' => '日本語']] as $locale)
                    <section class="space-y-2 rounded-xl bg-light p-3">
                        <h3 class="text-sm font-semibold">{{ $locale['label'] }}</h3>
                        @foreach (['new' => 'app_release_new', 'changed' => 'app_release_changed', 'removed' => 'app_release_removed'] as $kind => $label)
                            <label class="block text-xs">{{ __('ui.'.$label) }}
                                <textarea id="app-release-feature-{{ $locale['code'] }}-{{ $kind }}" name="features[{{ $locale['code'] }}][{{ $kind }}]" wire:model="features.{{ $locale['code'] }}.{{ $kind }}" rows="2" class="field mt-1 w-full" placeholder="{{ __('ui.app_release_one_per_line') }}"></textarea>
                                @error('features.'.$locale['code'].'.'.$kind)<span class="text-red-600">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                    </section>
                @endforeach
                <p class="text-xs text-dark/60">{{ __('ui.app_release_publish_hint') }}</p>
                <div class="flex gap-2"><button type="submit" wire:loading.attr="disabled" wire:target="save" class="primary-button flex-1 px-4 py-3 text-sm disabled:opacity-50">{{ __('ui.app_release_publish') }}</button><button type="button" wire:click="cancelEdit" class="rounded-xl bg-light px-4 py-3 text-sm">{{ __('ui.cancel') }}</button></div>
            </form>
        @endif

        <section class="space-y-2">
            <h2 class="font-semibold">{{ __('ui.app_releases_admin_list') }}</h2>
            @forelse ($releases as $release)
                <article wire:key="release-admin-{{ $release->id }}" class="card-3d flex items-center justify-between gap-3 rounded-2xl bg-white p-3">
                    <div class="min-w-0"><p class="truncate text-xs font-semibold text-nav">{{ $release->version }}</p><p class="truncate text-sm font-medium text-dark">{{ $release->title }}</p><p class="text-[10px] text-dark/50">{{ $release->published_at?->format('d M Y H:i') }}</p></div>
                    <button type="button" wire:click="edit({{ $release->id }})" class="shrink-0 rounded-lg bg-light px-3 py-2 text-xs font-semibold text-dark">{{ __('ui.edit_profile') }}</button>
                </article>
            @empty
                <p class="rounded-xl bg-white p-4 text-sm text-dark/60">{{ __('ui.app_releases_empty') }}</p>
            @endforelse
            {{ $releases->links() }}
        </section>
    </div>
</x-layout.screen>
