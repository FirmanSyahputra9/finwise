            <section class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}"
                            aria-label="{{ __('ui.quiz_back') }}"
                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon
                                name="back" class="size-5" /></button>
                        <div class="min-w-0">
                            <h2 class="font-semibold">{{ __('ui.quiz_global_ranking') }}</h2>
                            <p class="mt-1 text-xs text-dark/60">{{ __('ui.quiz_global_ranking_hint') }}</p>
                        </div>
                    </div>
                    @if ($globalPlayerRank !== false && $globalPlayerRank !== null)
                        <span
                            class="rounded-full bg-light px-3 py-1 text-xs font-semibold">#{{ $globalPlayerRank + 1 }}</span>
                    @endif
                </div>
                @if ($globalLeaderboard->isEmpty())
                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_global_ranking_empty') }}
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[360px] border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-dark/10 text-dark/50">
                                    <th class="py-2 pr-2">{{ __('ui.quiz_rank') }}</th>
                                    <th class="py-2 pr-2">{{ __('ui.quiz_player') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_global_score') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_average_rank') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_completed_quizzes') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($globalLeaderboard as $index => $player)
                                    <tr wire:key="quiz-global-rank-{{ $player->user_id }}"
                                        class="border-b border-dark/5 {{ (int) $player->user_id === (int) auth()->id() ? 'bg-light/70 font-semibold' : '' }}">
                                        <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                        <td class="max-w-32 py-2.5 pr-2"><span class="block truncate">{{ $player->display_name ?? $player->name }} @if ((int) $player->user_id === (int) auth()->id())
                                                <span class="text-[10px] text-dark/50">({{ __('ui.quiz_you') }})</span>
                                            @endif</span>@if (($player->display_name ?? $player->name) !== $player->name)<span class="block truncate text-[10px] text-dark/50">{{ $player->name }}</span>@endif
                                        </td>
                                        <td class="py-2.5 text-right tabular-nums">
                                            {{ number_format($player->average_percentile, 1) }}%</td>
                                        <td class="py-2.5 text-right tabular-nums">
                                            {{ number_format($player->average_rank, 2) }}</td>
                                        <td class="py-2.5 text-right tabular-nums">{{ $player->quiz_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
