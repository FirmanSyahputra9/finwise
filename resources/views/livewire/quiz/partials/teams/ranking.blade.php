        @if ($quiz)
            <section class="space-y-3">
                <h2 class="font-semibold">{{ __('ui.quiz_team_ranking') }} · {{ $quiz->title }}</h2>
                @forelse ($topTeamScores as $index => $teamScore)
                    <article wire:key="quiz-team-score-{{ $teamScore->id }}" class="card-3d rounded-2xl bg-white p-4">
                        <div class="flex items-center gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-light text-xs font-bold">{{ $index + 1 }}</span>
                            <button type="button" wire:click="toggleTeamRoster({{ $teamScore->id }})" class="min-w-0 flex-1 truncate text-left font-semibold text-nav underline underline-offset-2">{{ $teamScore->team->name }}</button>
                            <span class="shrink-0 text-sm font-semibold tabular-nums">{{ $teamScore->score }} / {{ count($teamScore->questions_snapshot) }}</span>
                        </div>
                        @if ($expandedTeamSessionId === $teamScore->id)
                            <div class="mt-3 space-y-1 border-t border-dark/5 pt-3 text-sm">
                                @foreach ($teamScore->roster_snapshot as $member)
                                    <p>{{ $member['display_name'] ?? $member['name'] }}@if (($member['display_name'] ?? $member['name']) !== $member['name']) <span class="text-[10px] text-dark/50">({{ $member['name'] }})</span>@endif</p>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @empty
                    <x-ui.empty-state>{{ __('ui.quiz_team_ranking_empty') }}</x-ui.empty-state>
                @endforelse
            </section>
        @endif