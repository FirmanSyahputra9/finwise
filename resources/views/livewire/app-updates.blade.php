<x-layout.screen :title="__('ui.app_releases_title')" :subtitle="__('ui.app_releases_subtitle')" :exit-to-more="true">
    <div class="space-y-3">
        @if ($selectedReleaseData)
            <button type="button" wire:click="clearRelease" class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-medium text-dark"><x-icon name="back" class="size-4" />{{ __('ui.app_releases_back') }}</button>
            @include('livewire.partials.app-release-card', ['releaseData' => $selectedReleaseData])
        @else
            @forelse ($releaseItems as $releaseData)
                <article wire:key="release-{{ $releaseData['version'] }}" class="release-note-surface card-3d flex items-center justify-between gap-3 rounded-2xl border border-slate-500 p-4">
                    <div class="min-w-0"><p class="text-xs font-bold text-on-contrast-surface">{{ __('ui.app_release_version_label', ['version' => $releaseData['version']]) }}</p><h2 class="mt-1 truncate font-semibold">{{ $releaseData['title'] }}</h2><time class="text-xs">{{ \Illuminate\Support\Carbon::parse($releaseData['date'])->locale(app()->getLocale())->translatedFormat('d M Y') }}</time></div>
                    <button type="button" wire:click="showRelease('{{ $releaseData['version'] }}')" class="shrink-0 rounded-xl bg-light px-3 py-2 text-xs font-bold text-dark ring-1 ring-inset ring-slate-500">{{ __('ui.app_release_open') }}</button>
                </article>
            @empty
                <p class="rounded-2xl bg-white p-5 text-center text-sm text-dark">{{ __('ui.app_releases_empty') }}</p>
            @endforelse
        @endif
    </div>
</x-layout.screen>
