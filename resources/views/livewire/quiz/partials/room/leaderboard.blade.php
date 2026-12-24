        @if ($canSeeLeaderboard)
            <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
                <h2 class="font-semibold">{{ __('ui.quiz_room_leaderboard') }}</h2>
                @forelse ($leaderboard as $index => $attempt)
                    @php($canOpenAttemptResult = $isCreator || (int) $attempt->user_id === (int) auth()->id() || $canSeeOtherResults)
                    @if ($canOpenAttemptResult)
                        <button type="button" wire:key="room-rank-{{ $attempt->id }}"
                            wire:click="showAttemptResult({{ $attempt->id }})"
                            class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left text-sm">
                        @else
                            <div wire:key="room-rank-{{ $attempt->id }}"
                                class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left text-sm">
                    @endif
                    <span class="flex min-w-0 items-center gap-2"><span
                            class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                            @if ($attempt->user->profile_photo_path)
                                <img src="{{ route('profile.photo.show', ['path' => $attempt->user->profile_photo_path]) }}"
                                    alt=""
                                    class="h-full w-full object-cover">@else{{ $attempt->user->initials() }}
                            @endif
                        </span>
                        <span class="truncate">#{{ (int) $leaderboard->firstItem() + $index }} ·
                            {{ $attempt->user->display_name ?? $attempt->user->name }}@if (($attempt->user->display_name ?? $attempt->user->name) !== $attempt->user->name)<span class="block truncate text-[10px] text-dark/50">{{ $attempt->user->name }}</span>@endif</span></span><span
                        class="shrink-0 text-right tabular-nums">{{ $attempt->score_points ?? $attempt->score }} /
                        {{ $attempt->max_score_points ?? $attempt->total_questions }}<span
                            class="block text-xs text-dark/60">
                            {{-- {{ __('ui.quiz_room_status_completed') }} · --}}
                            {{ $attempt->duration_seconds !== null ? __('ui.quiz_result_time_format', ['minutes' => intdiv($attempt->duration_seconds, 60), 'seconds' => $attempt->duration_seconds % 60]) : '—' }}</span></span>
                    @if ($canOpenAttemptResult)
                        </button>
                    @else
    </div>
    @endif
@empty<p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_room_leaderboard_empty') }}</p>
    @endforelse
    @if ($leaderboard->hasPages())
        @include('livewire.partials.quiz-pagination', [
            'paginator' => $leaderboard,
            'pageName' => 'leaderboardPage',
            'itemsLabel' => __('ui.quiz_pagination_items_leaderboard'),
            'sticky' => true,
        ])
    @endif
    </section>
    @endif
