<x-screen :title="__('ui.app_releases_title')" :subtitle="__('ui.app_releases_subtitle')">
    <div class="space-y-3">
        @if ($selectedReleaseData)
            <button type="button" wire:click="clearRelease" class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-medium text-dark"><x-icon name="back" class="size-4" />{{ __('ui.app_releases_back') }}</button>
            @include('livewire.partials.app-release-card', ['releaseData' => $selectedReleaseData])
        @else
            @forelse ($releaseItems as $releaseData)
                <article wire:key="release-{{ $releaseData['release']->id }}" class="card-3d flex items-center justify-between gap-3 rounded-2xl bg-white p-4">
                    <div class="min-w-0"><p class="text-xs font-semibold text-nav">{{ __('ui.app_release_version_label', ['version' => $releaseData['release']->version]) }}</p><h2 class="mt-1 truncate font-semibold text-dark">{{ $releaseData['release']->title }}</h2><time class="text-[10px] text-dark/50">{{ $releaseData['release']->published_at?->format('d M Y') }}</time></div>
                    <button type="button" wire:click="showRelease({{ $releaseData['release']->id }})" class="shrink-0 rounded-xl bg-light px-3 py-2 text-xs font-semibold text-dark">{{ __('ui.app_release_open') }}</button>
                </article>
            @empty
                <p class="rounded-2xl bg-white p-5 text-center text-sm text-dark/65">{{ __('ui.app_releases_empty') }}</p>
            @endforelse
            {{ $releases->links() }}
        @endif
    </div>
</x-screen>
