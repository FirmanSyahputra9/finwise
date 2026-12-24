    @if ($showingRanking && $rankingQuiz)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 py-4"
            wire:click="closeQuizRanking" wire:keydown.escape.window="closeQuizRanking">
            <section role="dialog" aria-modal="true" aria-labelledby="quiz-ranking-title"
                class="mx-4 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl"
                wire:click.stop>
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="quiz-ranking-title" class="font-semibold">{{ __('ui.quiz_ranking') }}</h2>
                        <p class="mt-1 truncate text-xs text-dark/60">{{ $rankingQuiz->title }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($playerRank !== false && $playerRank !== null)
                            <span
                                class="rounded-full bg-light px-3 py-1 text-xs font-semibold">#{{ $playerRank + 1 }}</span>
                        @endif
                        <button type="button" wire:click="closeQuizRanking" aria-label="{{ __('ui.cancel') }}"
                            title="{{ __('ui.cancel') }}"
                            class="grid size-9 place-items-center rounded-lg bg-light text-dark"><x-icon
                                name="close" class="size-4" /></button>
                    </div>
                </div>
                @if ($quizLeaderboard->isEmpty())
                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_ranking_empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[300px] border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-dark/10 text-dark/50">
                                    <th class="py-2 pr-2">{{ __('ui.quiz_rank') }}</th>
                                    <th class="py-2 pr-2">{{ __('ui.quiz_player') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_score') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($quizLeaderboard as $index => $player)
                                    <tr wire:key="quiz-rank-{{ $player->user_id }}"
                                        class="border-b border-dark/5 {{ (int) $player->user_id === (int) auth()->id() ? 'bg-light/70 font-semibold' : '' }}">
                                        <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                        <td class="max-w-40 py-2.5 pr-2"><span class="block truncate">{{ $player->display_name ?? $player->name }} @if ((int) $player->user_id === (int) auth()->id())
                                                <span
                                                    class="text-[10px] text-dark/50">({{ __('ui.quiz_you') }})</span>
                                            @endif</span>@if (($player->display_name ?? $player->name) !== $player->name)<span class="block truncate text-[10px] text-dark/50">{{ $player->name }}</span>@endif
                                        </td>
                                        <td class="py-2.5 text-right tabular-nums">{{ $player->best_score }} /
                                            {{ $player->total_questions }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    @endif
