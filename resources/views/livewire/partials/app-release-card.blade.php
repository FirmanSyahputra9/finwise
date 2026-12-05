<article class="release-note-surface card-3d space-y-3 rounded-2xl border border-slate-500 p-4">
    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-xs font-bold text-on-contrast-surface">{{ __('ui.app_release_version_label', ['version' => $releaseData['version']]) }}</p><h2 class="mt-1 font-semibold">{{ $releaseData['title'] }}</h2></div><time class="shrink-0 text-xs">{{ \Illuminate\Support\Carbon::parse($releaseData['date'])->locale(app()->getLocale())->translatedFormat('d M Y') }}</time></div>
    @foreach (['new' => 'app_release_features', 'changed' => 'app_release_updated_since_beta', 'removed' => 'app_release_removed'] as $kind => $label)
        @if ($releaseData[$kind] !== [])
            <section class="space-y-1">
                <h3 class="text-sm font-bold">{{ __('ui.'.$label) }}</h3>
                <ul class="list-disc space-y-1 pl-5 text-sm leading-relaxed">
                    @foreach ($releaseData[$kind] as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</article>
