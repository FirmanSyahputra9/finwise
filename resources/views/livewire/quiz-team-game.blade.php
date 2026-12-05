<div @if ($room->status === 'active') wire:poll.3s="pollRoom" @endif>
    <x-screen :title="$room->team->name" :subtitle="$room->quiz->title" variant="quiz-game">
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
                    <h2 class="whitespace-pre-line break-words text-lg font-semibold">{{ $question['prompt'] }}</h2>
                    @php($isLeader = (int) $room->team->leader_id === (int) auth()->id())

                    @if (! $isLeader && ! $isFinalized)
                        @if ($multipleAnswers)
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_multiple_answer_hint') }}</p>
                        @endif
                        <fieldset class="space-y-2">
                            <legend class="sr-only">{{ __('ui.quiz_team_your_choice') }}</legend>
                            @foreach ($question['choices'] as $letter => $choice)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-dark/10 p-3">
                                    @if ($multipleAnswers)
                                        <input name="selected_answers[]" type="checkbox" wire:model="selectedAnswers" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @else
                                        <input type="radio" name="team-member-single-answer" wire:model="selectedSingleAnswer" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ $choice }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                        @error('selectedAnswers') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="button" wire:click="saveSelection" wire:loading.attr="disabled" wire:target="saveSelection" class="btn w-full disabled:opacity-50">{{ __('ui.quiz_team_submit_choice') }}</button>
                    @elseif ($isFinalized)
                        <fieldset class="space-y-2" disabled>
                            <legend class="sr-only">{{ __('ui.quiz_team_final_answer') }}</legend>
                            @foreach ($question['choices'] as $letter => $choice)
                                @php($isCorrectOption = in_array($letter, $correctAnswers, true))
                                @php($isFinalWrongOption = in_array($letter, $room->final_answers, true) && ! $isCorrectOption)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-dark/10 p-3 {{ $isCorrectOption ? 'border-emerald-500 bg-emerald-50' : '' }} {{ $isFinalWrongOption ? 'border-red-400 bg-red-50' : '' }}">
                                    @if ($multipleAnswers)
                                        <input name="final_answers_preview[]" type="checkbox" @checked(in_array($letter, $room->final_answers, true)) class="mt-1 accent-nav">
                                    @else
                                        <input type="radio" name="team-final-answer-result" @checked(in_array($letter, $room->final_answers, true)) class="mt-1 accent-nav">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ $choice }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif

                    <section class="space-y-2 rounded-xl bg-light/60 p-3">
                        <h3 class="text-sm font-semibold">{{ __('ui.quiz_team_choices') }}</h3>
                        @foreach ($room->roster_snapshot as $member)
                            @continue(! $isLeader && (int) $member['id'] === (int) $room->team->leader_id)
                            @php($memberAnswer = $memberAnswers->get($member['id']))
                            <p class="text-sm">
                                <span class="font-medium">{{ $member['name'] }}:</span>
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

                    @if ($isFinalized)
                        <p role="status" class="text-sm font-medium {{ $finalAnswerCorrect ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $finalAnswerCorrect ? __('ui.quiz_correct') : __('ui.quiz_wrong') }}
                        </p>
                        <p class="rounded-xl bg-light/70 p-3 text-sm"><strong>{{ __('ui.quiz_answer_key') }}:</strong> {{ implode(', ', $correctAnswers) }}</p>
                        @if (trim($question['explanation']) !== '')
                            <div class="rounded-xl bg-blue-50 p-3 text-sm text-blue-950">
                                <h3 class="font-semibold">{{ __('ui.quiz_explanation') }}</h3>
                                <p class="mt-1 whitespace-pre-line">{{ $question['explanation'] }}</p>
                            </div>
                        @endif
                        @if ($isLeader)
                            <button type="button" wire:click="nextQuestion" wire:loading.attr="disabled" wire:target="nextQuestion" class="btn w-full disabled:opacity-50">
                                {{ $isLastQuestion ? __('ui.quiz_team_finish') : __('ui.quiz_next') }}
                            </button>
                        @else
                            <p class="text-center text-sm text-dark/60">{{ __('ui.quiz_team_waiting_leader') }}</p>
                        @endif
                    @elseif ($isLeader)
                        @if ($multipleAnswers)
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_multiple_answer_hint') }}</p>
                        @endif
                        <fieldset class="space-y-2 rounded-xl border border-nav/15 p-3">
                            <legend class="px-1 text-sm font-semibold">{{ __('ui.quiz_team_final_answer') }}</legend>
                            @foreach ($question['choices'] as $letter => $choice)
                                <label class="flex items-start gap-2 text-sm">
                                    @if ($multipleAnswers)
                                        <input name="final_answers[]" type="checkbox" wire:model="finalAnswers" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @else
                                        <input type="radio" name="team-final-single-answer" wire:model="finalSingleAnswer" value="{{ $letter }}" class="mt-1 accent-nav">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ $choice }}</span>
                                </label>
                            @endforeach
                            @error('finalAnswers') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </fieldset>
                        <button type="button" wire:click="finalizeAnswer" wire:loading.attr="disabled" wire:target="finalizeAnswer" class="btn w-full disabled:opacity-50">{{ __('ui.quiz_team_finalize') }}</button>
                    @else
                        <p class="text-center text-sm text-dark/60">{{ __('ui.quiz_team_waiting_leader') }}</p>
                    @endif
                @endif
            </section>
        </div>
    </x-screen>
</div>
