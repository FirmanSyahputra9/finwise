    @if ($visibleResults?->isNotEmpty())
        <section class="card-3d space-y-2 rounded-2xl bg-white p-5">
            <h2 class="font-semibold">{{ __('ui.quiz_room_results_access') }}</h2>
            @foreach ($visibleResults as $attempt)
                <button type="button" wire:key="room-result-{{ $attempt->id }}"
                    wire:click="showAttemptResult({{ $attempt->id }})"
                    class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left text-sm"><span
                        class="flex min-w-0 items-center gap-2"><span
                            class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                            @if ($attempt->user->profile_photo_path)
                                <img src="{{ route('profile.photo.show', ['path' => $attempt->user->profile_photo_path]) }}"
                                    alt=""
                                    class="h-full w-full object-cover">@else{{ $attempt->user->initials() }}
                            @endif
                        </span>
                        <span class="min-w-0"><span class="block truncate">{{ $attempt->user->display_name ?? $attempt->user->name }}</span>@if (($attempt->user->display_name ?? $attempt->user->name) !== $attempt->user->name)<span class="block truncate text-[10px] text-dark/50">{{ $attempt->user->name }}</span>@endif</span></span><span
                        class="shrink-0 tabular-nums">{{ $attempt->score_points ?? $attempt->score }} /
                        {{ $attempt->max_score_points ?? $attempt->total_questions }}</span></button>
                @endforeach @if ($visibleResults->hasPages())
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $visibleResults,
                        'pageName' => 'resultsPage',
                        'itemsLabel' => __('ui.quiz_pagination_items_results'),
                    ])
                @endif
        </section>
    @endif
    </div>
