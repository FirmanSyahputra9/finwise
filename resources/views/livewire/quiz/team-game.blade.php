<div @if ($room->status === 'active') wire:poll.3s="pollRoom" @endif>
    <x-layout.screen :title="$room->team->name" :subtitle="$room->quiz->title" variant="quiz-game">
        <div class="flex min-h-0 flex-1 flex-col">
            <section class="card-3d flex min-h-0 flex-1 flex-col space-y-4 overflow-y-auto overscroll-contain rounded-2xl bg-white p-5">
                <div class="flex items-center justify-between gap-3 text-sm text-nav/70">
                    <button type="button" wire:click="backToTeams" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon name="back" class="size-5" /></button>
                    <span class="text-right">
                        @if ($room->status === 'active')
                            {{ __('ui.quiz_progress', ['current' => $room->question_index + 1, 'total' => count($room->questions_snapshot)]) }}
                            <span class="ml-2 tabular-nums" x-data="{ remaining: {{ $remainingSeconds }}, tick() { if (this.remaining > 0) this.remaining--; } }" x-init="setInterval(() => tick(), 1000)" x-text="Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0')"></span>
                        @else
                            {{ __('ui.quiz_finished') }}
                        @endif
                    </span>
                </div>

                @if ($room->status === 'completed')
                    <div class="my-auto space-y-3 py-8 text-center">
                        <h2 class="text-lg font-semibold">{{ __('ui.quiz_team_finished', ['name' => $room->team->name]) }}</h2>
                        <p class="text-3xl font-bold text-nav">{{ $room->score }} / {{ count($room->questions_snapshot) }}</p>
                        <p class="text-sm text-dark/60">{{ __('ui.quiz_team_members') }}: {{ collect($room->roster_snapshot)->pluck('name')->join(', ') }}</p>
                    </div>
                    <a href="{{ route('quiz.teams.for', $room->quiz_id) }}" wire:navigate class="btn w-full text-center">{{ __('ui.quiz_team_back') }}</a>
                @else
                    <h2 class="whitespace-pre-wrap break-words text-lg font-semibold">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $question['prompt'], null, $question['prompt_images']) }}</h2>
                    @php($isLeader = (int) $room->team->leader_id === (int) auth()->id())

                    @if (! $isLeader && ! $isFinalized)
                        @if ($multipleAnswers)
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_multiple_answer_hint') }}</p>
                        @endif
                        <fieldset class="space-y-2">
                            <legend class="sr-only">{{ __('ui.quiz_team_your_choice') }}</legend>
                            @foreach ($question['choices'] as $letter => $choice)
                                <label wire:key="team-{{ $room->id }}-question-{{ $room->question_index }}-choice-{{ $letter }}" class="quiz-choice-card">
                                    @if ($multipleAnswers)
                                        <input name="selected_answers[]" type="checkbox" wire:model="selectedAnswers" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @else
                                        <input type="radio" name="team-member-single-answer" wire:model="selectedSingleAnswer" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ \App\Support\Quiz\QuizTextFormatter::render((string) $choice, null, $question['choice_images'][$letter] ?? []) }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                        @error('selectedAnswers') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="button" wire:click="saveSelection" wire:loading.attr="disabled" wire:target="saveSelection" class="btn w-full disabled:opacity-50">{{ __('ui.quiz_team_submit_choice') }}</button>
                    @elseif ($isFinalized)
                        <fieldset class="space-y-2" disabled>
                            <legend class="sr-only">{{ __('ui.quiz_team_final_answer') }}</legend>
                            @foreach ($question['choices'] as $letter => $choice)
                                @php($choiceId = (string) $letter)
                                @php($isCorrectOption = in_array($choiceId, $correctAnswers, true))
                                @php($isFinalWrongOption = in_array($choiceId, $room->final_answers, true) && ! $isCorrectOption)
                                <label wire:key="team-{{ $room->id }}-question-{{ $room->question_index }}-result-choice-{{ $letter }}" class="quiz-choice-card {{ $isCorrectOption ? 'quiz-choice-correct' : '' }} {{ $isFinalWrongOption ? 'quiz-choice-incorrect' : '' }}">
                                    @if ($multipleAnswers)
                                        <input name="final_answers_preview[]" type="checkbox" @checked(in_array($letter, $room->final_answers, true)) class="mt-1 accent-nav">
                                    @else
                                        <input type="radio" name="team-final-answer-result" @checked(in_array($letter, $room->final_answers, true)) class="mt-1 accent-nav">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ \App\Support\Quiz\QuizTextFormatter::render((string) $choice, null, $question['choice_images'][$letter] ?? []) }}</span>
                                    @if ($isCorrectOption)
                                        <span data-answer-feedback="correct" class="ml-auto grid size-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700" aria-label="{{ __('ui.quiz_correct') }}"><x-icon name="check" class="size-4" /></span>
                                    @elseif ($isFinalWrongOption)
                                        <span data-answer-feedback="incorrect" class="ml-auto grid size-6 shrink-0 place-items-center rounded-full bg-red-100 text-red-700" aria-label="{{ __('ui.quiz_wrong') }}"><x-icon name="close" class="size-4" /></span>
                                    @endif
                                </label>
                            @endforeach
                        </fieldset>
                    @endif

                    @if ($isLeader)
                        @if (! $isFinalized)
                        @if ($multipleAnswers)
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_multiple_answer_hint') }}</p>
                        @endif
                        <fieldset class="space-y-2 rounded-xl border border-nav/15 p-3">
                            <legend class="px-1 text-sm font-semibold">{{ __('ui.quiz_team_final_answer') }}</legend>
                            @foreach ($question['choices'] as $letter => $choice)
                                <label wire:key="team-{{ $room->id }}-question-{{ $room->question_index }}-leader-choice-{{ $letter }}" class="quiz-choice-card">
                                    @if ($multipleAnswers)
                                        <input name="final_answers[]" type="checkbox" wire:model="finalAnswers" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @else
                                        <input type="radio" name="team-final-single-answer" wire:model="finalSingleAnswer" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ \App\Support\Quiz\QuizTextFormatter::render((string) $choice, null, $question['choice_images'][$letter] ?? []) }}</span>
                                </label>
                            @endforeach
                            @error('finalAnswers') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </fieldset>
                        @endif
                        <button type="button" wire:click="{{ $isFinalized ? 'nextQuestion' : 'finalizeAnswer' }}" wire:loading.attr="disabled" wire:target="{{ $isFinalized ? 'nextQuestion' : 'finalizeAnswer' }}" class="btn w-full disabled:opacity-50">
                            {{ $isFinalized ? ($isLastQuestion ? __('ui.quiz_team_finish') : __('ui.quiz_next')) : __('ui.quiz_team_finalize') }}
                        </button>
                    @elseif ($isFinalized)
                        <p class="text-center text-sm text-dark/60">{{ __('ui.quiz_team_waiting_leader') }}</p>
                    @endif

                    @if ($isFinalized)
                        <p role="status" class="text-sm font-medium {{ $finalAnswerCorrect ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $finalAnswerCorrect ? __('ui.quiz_correct') : __('ui.quiz_wrong') }}
                        </p>
                        <p class="rounded-xl bg-light/70 p-3 text-sm"><strong>{{ __('ui.quiz_answer_key') }}:</strong> {{ implode(', ', $correctAnswers) }}</p>
                        @if (trim($question['explanation']) !== '')
                            <div class="rounded-xl bg-blue-50 p-3 text-sm text-blue-950">
                                <h3 class="font-semibold">{{ __('ui.quiz_explanation') }}</h3>
                                <p class="mt-1 whitespace-pre-wrap break-words">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $question['explanation'], null, $question['explanation_images']) }}</p>
                            </div>
                        @endif
                    @endif

                    <section class="space-y-2 rounded-xl bg-light/60 p-3">
                        <h3 class="text-sm font-semibold">{{ __('ui.quiz_team_choices') }}</h3>
                        @foreach ($roster as $member)
                            @continue(! $isLeader && (int) $member['id'] === (int) $room->team->leader_id)
                            @php($memberAnswer = $memberAnswers->get($member['id']))
                            <p class="text-sm">
                                <span class="font-medium">{{ $member['display_name'] }}:</span>@if ($member['display_name'] !== $member['name'])<span class="ml-1 text-[10px] text-dark/50">({{ $member['name'] }})</span>@endif
                                @if ($isLeader && (int) $member['id'] === (int) $room->team->leader_id)
                                    <span class="text-dark/50">{{ __('ui.quiz_team_waiting_choice') }}</span>
                                @elseif ($memberAnswer)
                                    {{ $memberSelections->get($member['id']) }}
                                @else
                                    <span class="text-dark/50">{{ __('ui.quiz_team_waiting_choice') }}</span>
                                @endif
                            </p>
                        @endforeach
                    </section>
                @endif
            </section>
        </div>
    </x-layout.screen>
</div>
