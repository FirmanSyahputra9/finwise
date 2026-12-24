        @if ($myAttempts->isNotEmpty())
            <section class="card-3d space-y-2 rounded-2xl bg-white p-5">
                <h2 class="font-semibold">{{ __('ui.quiz_room_my_result') }}</h2>
                @foreach ($myAttempts as $attempt)
                    <button type="button" wire:key="my-room-result-{{ $attempt->id }}"
                        wire:click="showAttemptResult({{ $attempt->id }})"
                        class="flex w-full justify-between rounded-xl border border-dark/10 p-3 text-sm"><span class="user-text-color-control">{{ __('ui.quiz_room_status_completed') }}</span><span
                            class="tabular-nums">{{ $attempt->score_points ?? $attempt->score }} /
                            {{ $attempt->max_score_points ?? $attempt->total_questions }}</span></button>
                @endforeach
            </section>
        @endif
