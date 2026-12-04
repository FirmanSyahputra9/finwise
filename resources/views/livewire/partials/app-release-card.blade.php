<article class="card-3d space-y-3 rounded-2xl bg-white p-4">
    <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-xs font-semibold text-nav">{{ __('ui.app_release_version_label', ['version' => $releaseData['version']]) }}</p><h2 class="mt-1 font-semibold text-dark">{{ $releaseData['title'] }}</h2></div><time class="shrink-0 text-[10px] text-dark/50">{{ \Illuminate\Support\Carbon::parse($releaseData['date'])->locale(app()->getLocale())->translatedFormat('d M Y') }}</time></div>
    @foreach (['new' => 'app_release_features', 'changed' => 'app_release_updated_since_beta', 'removed' => 'app_release_removed'] as $kind => $label)
        @if ($releaseData[$kind] !== [])
            <section class="space-y-1">
                <h3 class="text-xs font-semibold text-dark/70">{{ __('ui.'.$label) }}</h3>
                <ul class="list-disc space-y-1 pl-5 text-sm text-dark/80">
                    @foreach ($releaseData[$kind] as $feature)
                        <li>{{ $feature }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</article>
