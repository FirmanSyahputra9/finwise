<x-screen :title="$activeQuizId && $playingQuiz ? null : __('ui.quiz_title')" :subtitle="$activeQuizId && $playingQuiz ? null : __('ui.quiz_subtitle')" :variant="$activeQuizId && $playingQuiz ? 'quiz-game' : 'default'">
    <div @if (! $activeQuizId) wire:poll.5s @endif class="{{ $activeQuizId && $playingQuiz ? 'flex min-h-0 flex-1 flex-col' : 'space-y-5' }}">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        @if (! $activeQuizId && $pendingTeamInvitationCount > 0)
            <a href="{{ route('quiz.teams') }}" wire:navigate class="flex items-center justify-between gap-3 rounded-2xl border border-nav/15 bg-white px-4 py-3 text-sm font-semibold text-nav shadow-sm">
                <span>{{ __('ui.quiz_team_invitation_notice', ['count' => $pendingTeamInvitationCount]) }}</span>
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-red-600 text-xs text-white">{{ $pendingTeamInvitationCount }}</span>
            </a>
        @endif

        @if ($showingGlobalRanking)
            <section class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="back" class="size-5" /></button>
                        <div class="min-w-0"><h2 class="font-semibold">{{ __('ui.quiz_global_ranking') }}</h2><p class="mt-1 text-xs text-dark/60">{{ __('ui.quiz_global_ranking_hint') }}</p></div>
                    </div>
                    @if ($globalPlayerRank !== false && $globalPlayerRank !== null)<span class="rounded-full bg-light px-3 py-1 text-xs font-semibold">#{{ $globalPlayerRank + 1 }}</span>@endif
                </div>
                @if ($globalLeaderboard->isEmpty())
                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_global_ranking_empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[360px] border-collapse text-left text-xs">
                            <thead><tr class="border-b border-dark/10 text-dark/50"><th class="py-2 pr-2">{{ __('ui.quiz_rank') }}</th><th class="py-2 pr-2">{{ __('ui.quiz_player') }}</th><th class="py-2 text-right">{{ __('ui.quiz_global_score') }}</th><th class="py-2 text-right">{{ __('ui.quiz_average_rank') }}</th><th class="py-2 text-right">{{ __('ui.quiz_completed_quizzes') }}</th></tr></thead>
                            <tbody>
                                @foreach ($globalLeaderboard as $index => $player)
                                    <tr wire:key="quiz-global-rank-{{ $player->user_id }}" class="border-b border-dark/5 {{ (int) $player->user_id === (int) auth()->id() ? 'bg-light/70 font-semibold' : '' }}">
                                        <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                        <td class="max-w-32 truncate py-2.5 pr-2">{{ $player->name }} @if ((int) $player->user_id === (int) auth()->id())<span class="text-[10px] text-dark/50">({{ __('ui.quiz_you') }})</span>@endif</td>
                                        <td class="py-2.5 text-right tabular-nums">{{ number_format($player->average_percentile, 1) }}%</td>
                                        <td class="py-2.5 text-right tabular-nums">{{ number_format($player->average_rank, 2) }}</td>
                                        <td class="py-2.5 text-right tabular-nums">{{ $player->quiz_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif ($activeQuizId && $playingQuiz)
            @if ($showingRanking)
                <section class="card-3d my-auto w-full space-y-4 rounded-2xl bg-white p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="back" class="size-5" /></button>
                            <div class="min-w-0"><h2 class="font-semibold">{{ __('ui.quiz_ranking') }}</h2><p class="mt-1 truncate text-xs text-dark/60">{{ $playingQuiz->title }}</p></div>
                        </div>
                        @if ($playerRank !== false && $playerRank !== null)<span class="rounded-full bg-light px-3 py-1 text-xs font-semibold">#{{ $playerRank + 1 }}</span>@endif
                    </div>
                    @if ($quizLeaderboard->isEmpty())
                        <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_ranking_empty') }}</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[300px] border-collapse text-left text-xs">
                                <thead><tr class="border-b border-dark/10 text-dark/50"><th class="py-2 pr-2">{{ __('ui.quiz_rank') }}</th><th class="py-2 pr-2">{{ __('ui.quiz_player') }}</th><th class="py-2 text-right">{{ __('ui.quiz_score') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($quizLeaderboard as $index => $player)
                                        <tr wire:key="quiz-rank-{{ $player->user_id }}" class="border-b border-dark/5 {{ (int) $player->user_id === (int) auth()->id() ? 'bg-light/70 font-semibold' : '' }}">
                                            <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                            <td class="max-w-40 truncate py-2.5 pr-2">{{ $player->name }} @if ((int) $player->user_id === (int) auth()->id())<span class="text-[10px] text-dark/50">({{ __('ui.quiz_you') }})</span>@endif</td>
                                            <td class="py-2.5 text-right tabular-nums">{{ $player->best_score }} / {{ $player->total_questions }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @elseif ($quizFinished)
                @php($resultTotalQuestions = count($playingQuiz->questions))
                @php($resultElapsedSeconds = $quizElapsedSeconds ?? 0)
                @php($resultAccuracy = $resultTotalQuestions > 0 ? (int) round(($score / $resultTotalQuestions) * 100) : 0)
                <section class="card-3d my-auto w-full space-y-4 rounded-2xl bg-white p-5">
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="back" class="size-5" /></button>
                        <h2 class="font-semibold">{{ __('ui.quiz_finished') }}</h2>
                    </div>
                    <p class="truncate text-sm font-medium text-dark/70">{{ $playingQuiz->title }}</p>
                    <div class="rounded-2xl bg-light/70 px-4 py-5 text-center">
                        <p class="text-xs font-medium text-dark/60">{{ __('ui.quiz_result_score_label') }}</p>
                        <p class="mt-1 text-4xl font-bold tabular-nums text-nav">{{ $score }} / {{ $resultTotalQuestions }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-light/50 p-3">
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_result_duration_label') }}</p>
                            <p class="mt-1 text-sm font-semibold text-dark">{{ __('ui.quiz_result_time_format', ['minutes' => intdiv($resultElapsedSeconds, 60), 'seconds' => $resultElapsedSeconds % 60]) }}</p>
                        </div>
                        <div class="rounded-xl bg-light/50 p-3">
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_result_accuracy_label') }}</p>
                            <p class="mt-1 text-sm font-semibold text-dark">{{ $resultAccuracy }}%</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-dark/10 px-3 py-2.5 text-sm">
                        <span class="text-dark/60">{{ __('ui.quiz_duration') }}</span>
                        <span class="font-medium text-dark">{{ __('ui.quiz_intro_duration', ['minutes' => $quizDurationMinutes ?? $playingQuiz->duration_minutes]) }}</span>
                    </div>
                    <div class="flex justify-center pt-1">
                        <button type="button" wire:click="showQuizRanking({{ $playingQuiz->id }})" title="{{ __('ui.quiz_ranking') }}" aria-label="{{ __('ui.quiz_ranking') }}" class="grid size-11 place-items-center rounded-xl bg-light text-dark"><x-icon name="trophy" class="size-5" /></button>
                    </div>
                </section>
            @elseif ($playingQuestion)
                <section class="card-3d flex min-h-0 flex-1 flex-col space-y-4 overflow-y-auto overscroll-contain rounded-2xl bg-white p-5" x-data="{ remaining: 0, expired: false, updateTimer() { const end = {{ ($quizStartedAt ?? now()->timestamp) + (($quizDurationMinutes ?? $playingQuiz->duration_minutes) * 60) }}; this.remaining = Math.max(0, end - Math.floor(Date.now() / 1000)); if (this.remaining === 0 && !this.expired) { this.expired = true; this.$wire.expireQuiz(); } } }" x-init="updateTimer(); setInterval(() => updateTimer(), 1000)">
                    <div class="flex items-center justify-between gap-3 text-sm text-nav/70">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="back" class="size-5" /></button>
                        <span class="text-right"><span>{{ __('ui.quiz_progress', ['current' => $activeQuestionIndex + 1, 'total' => count($playingQuiz->questions)]) }}</span><span class="ml-2 tabular-nums" x-text="Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0')"></span></span>
                    </div>
                    <h2 class="whitespace-pre-line break-words text-lg font-semibold">{{ $playingQuestion['prompt'] }}</h2>
                    @php($correctAnswers = $playingQuestion['answers'] ?? (isset($playingQuestion['answer']) ? [$playingQuestion['answer']] : []))
                    <div class="space-y-2">
                        @foreach ($playingQuestion['choices'] as $letter => $choice)
                            @php($isCorrectOption = in_array($letter, $correctAnswers, true))
                            @php($isSelectedOption = count($correctAnswers) > 1 ? in_array($letter, $selectedAnswers, true) : $selectedAnswer === $letter)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-dark/10 p-3 {{ $answerChecked && $isCorrectOption ? 'border-emerald-500 bg-emerald-50' : '' }} {{ $answerChecked && $isSelectedOption && ! $isCorrectOption ? 'border-red-400 bg-red-50' : '' }}">
                                @if (count($correctAnswers) > 1)
                                    <input name="selected_answers[]" type="checkbox" wire:model="selectedAnswers" value="{{ $letter }}" @disabled($answerChecked) class="mt-1 accent-emerald-600">
                                @else
                                    <input name="selected_answer" type="radio" wire:model="selectedAnswer" value="{{ $letter }}" @disabled($answerChecked) class="mt-1 accent-emerald-600">
                                @endif
                                <span><strong>{{ $letter }}.</strong> {{ $choice }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($answerChecked)
                        @php($nextActionLabel = $activeQuestionIndex + 1 === count($playingQuiz->questions) ? __('ui.quiz_show_result') : __('ui.quiz_next'))
                        <button type="button" wire:click="nextQuestion" class="btn h-12 w-full px-8 py-3 text-base">{{ $nextActionLabel }}</button>
                    @else
                        @error('selectedAnswer') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="button" wire:click="submitAnswer" class="btn h-12 w-full px-8 py-3 text-base">{{ __('ui.quiz_check') }}</button>
                    @endif
                    @if ($answerChecked)
                        <p role="status" class="text-sm font-medium {{ $lastAnswerCorrect ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $lastAnswerCorrect ? __('ui.quiz_correct') : __('ui.quiz_wrong') }}
                        </p>
                        <p class="rounded-xl bg-light/70 p-3 text-sm"><strong>{{ __('ui.quiz_answer_key') }}:</strong> {{ implode(', ', $correctAnswers) }}</p>
                        @if (trim((string) ($playingQuestion['explanation'] ?? '')) !== '')
                            <div class="rounded-xl bg-blue-50 p-3 text-sm text-blue-950">
                                <h3 class="font-semibold">{{ __('ui.quiz_explanation') }}</h3>
                                <p class="mt-1 whitespace-pre-line">{{ $playingQuestion['explanation'] }}</p>
                            </div>
                        @endif
                    @endif
                </section>
            @endif
        @elseif ($pdfUploadId && $pdfPageCount > 0)
            <section class="space-y-4">
                <div>
                    <h2 class="font-semibold">{{ __('ui.quiz_select_pages_title') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-dark/65">{{ __('ui.quiz_select_pages_hint', ['limit' => 50, 'count' => $pdfPageCount]) }}</p>
                </div>
                @if ($selectedPdfPages !== [])
                    <div data-pdf-crop-preview
                        data-pdf-url="{{ route('quiz.import.preview', ['uploadId' => $pdfUploadId]) }}"
                        data-source-pages="{{ implode(',', array_values($selectedPdfPages)) }}"
                        class="overflow-hidden rounded-xl border border-dark/15 bg-white">
                        <p data-pdf-crop-loading class="p-4 text-center text-sm text-dark/60">{{ __('ui.quiz_pdf_preview_building') }}</p>
                        <iframe wire:ignore data-pdf-crop-frame title="{{ __('ui.quiz_pdf_preview') }}" hidden class="h-[55dvh] min-h-64 w-full bg-white"></iframe>
                        <p data-pdf-crop-error hidden role="alert" class="p-4 text-sm text-red-600">{{ __('ui.quiz_pdf_preview_failed') }}</p>
                    </div>
                @else
                    <p class="rounded-xl bg-white p-4 text-center text-sm text-dark/60">{{ __('ui.quiz_page_range_preview_empty') }}</p>
                @endif
                <form wire:submit="processSelectedPages" class="space-y-3">
                    <div class="space-y-2 rounded-xl bg-white p-3">
                        <label for="pdf-page-range" class="block text-sm font-medium">{{ __('ui.quiz_page_range_label') }}</label>
                        <div class="flex gap-2">
                            <input id="pdf-page-range" type="text" wire:model="pdfPageRange" placeholder="1-10, 15, 20-25" class="min-w-0 flex-1 rounded-xl border border-dark/15 bg-white px-3 py-2 text-sm">
                            <button type="button" wire:click="applyPdfPageRange" title="{{ __('ui.quiz_page_range_apply') }}" aria-label="{{ __('ui.quiz_page_range_apply') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark"><x-icon name="check" class="size-4" /></button>
                        </div>
                        <p class="text-xs text-dark/60">{{ __('ui.quiz_page_range_hint', ['limit' => 50]) }}</p>
                        @error('pdfPageRange') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-sm font-medium text-dark/70">{{ __('ui.quiz_pages_selected', ['count' => count($selectedPdfPages)]) }}</p>
                    @error('selectedPdfPages') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('selectedPdfPages.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <button type="submit" wire:loading.attr="disabled" wire:target="processSelectedPages" class="btn w-full disabled:opacity-50">{{ __('ui.quiz_process_selected_pages') }}</button>
                </form>
                <button type="button" wire:click="resetEditor" class="w-full rounded-xl border border-dark/15 py-3 text-sm font-medium">{{ __('ui.quiz_back') }}</button>
            </section>
        @elseif ($editingId || count($questions) > 0 || $extractedText !== '' || $pastingText)
            <section class="space-y-4">
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="resetEditor" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon name="back" class="size-5" /></button>
                    <h2 class="font-semibold">{{ $editingId ? __('ui.quiz_edit') : __('ui.quiz_create') }}</h2>
                </div>

                @if ($extractedText !== '' && ! ($pastingText && $questions === []))
                    <details class="rounded-xl bg-white/70 p-3">
                        <summary class="cursor-pointer text-sm font-medium">{{ __('ui.quiz_extracted_text') }}</summary>
                        <textarea id="quiz-extracted-text" name="extracted_text" wire:model="extractedText" rows="8" class="mt-3 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm" aria-label="{{ __('ui.quiz_extracted_text') }}"></textarea>
                        <button type="button" wire:click="parseExtractedText" title="{{ __('ui.quiz_parse_again') }}" aria-label="{{ __('ui.quiz_parse_again') }}" class="mt-2 grid size-10 place-items-center rounded-xl bg-light text-dark"><x-icon name="undo" class="size-4" /></button>
                        @error('extractedText') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </details>
                @endif
                @error('selectedPdfPages') <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">{{ $message }}</p> @enderror

                @if ($pastingText && $questions === [])
                    <div class="space-y-3 rounded-2xl bg-white p-4">
                        <h3 class="font-semibold">{{ __('ui.quiz_paste_text_title') }}</h3>
                        <p class="text-sm text-dark/65">{{ __('ui.quiz_paste_text_hint') }}</p>
                        <pre class="overflow-x-auto whitespace-pre-wrap rounded-xl bg-light/70 p-3 text-xs text-dark">{{ __('ui.quiz_paste_text_example') }}</pre>
                        <textarea id="quiz-pasted-text" name="extracted_text" wire:model="extractedText" rows="14" maxlength="150000" placeholder="{{ __('ui.quiz_paste_text_placeholder') }}" class="w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                        @error('extractedText') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="button" wire:click="parseExtractedText" wire:loading.attr="disabled" wire:target="parseExtractedText" class="btn w-full disabled:opacity-50">{{ __('ui.quiz_parse_text_button') }}</button>
                    </div>
                @else

                <form wire:submit="saveQuiz" class="space-y-4" x-data="{
                    copied: false,
                    copyLabel: @js(__('ui.quiz_copy_text')),
                    copiedLabel: @js(__('ui.quiz_copied')),
                    titlePrefix: @js(__('ui.quiz_name')),
                    descriptionPrefix: @js(__('ui.quiz_description')),
                    durationPrefix: @js(__('ui.quiz_duration')),
                    answerPrefix: @js(__('ui.quiz_copy_answer_prefix')),
                    explanationPrefix: @js(__('ui.quiz_copy_explanation_prefix')),
                    async copyAsText(form) {
                        const questions = [...form.querySelectorAll('[data-quiz-copy-question]')];
                        const questionText = questions.map((question, index) => {
                            const encodedSnapshot = atob(question.dataset.quizCopySnapshot);
                            const snapshot = JSON.parse(new TextDecoder().decode(Uint8Array.from(encodedSnapshot, character => character.charCodeAt(0))));
                            const promptInput = question.querySelector('[data-quiz-copy-live-prompt]');
                            const prompt = (promptInput ? promptInput.value : snapshot.prompt).trim();
                            const lines = [`${index + 1}. ${prompt}`];
                            const liveChoices = [...question.querySelectorAll('[data-quiz-copy-live-choice]')];
                            const choices = liveChoices.length
                                ? liveChoices.map(choice => [choice.dataset.quizCopyLiveChoice, choice.value])
                                : Object.entries(snapshot.choices);
                            choices.forEach(([letter, choice]) => {
                                const value = choice.trim();
                                if (value) lines.push(`${letter}. ${value}`);
                            });
                            const liveAnswers = [...question.querySelectorAll('[data-quiz-copy-live-answer]')];
                            const answers = liveAnswers.length
                                ? liveAnswers.filter(answer => answer.checked).map(answer => answer.value)
                                : snapshot.answers;
                            if (answers.length) lines.push(`${this.answerPrefix}: ${answers.join(', ')}`);
                            const explanationInput = question.querySelector('[data-quiz-copy-live-explanation]');
                            const explanation = (explanationInput ? explanationInput.value : snapshot.explanation).trim();
                            if (explanation) lines.push(`${this.explanationPrefix}: ${explanation}`);
                            return lines.join('\n');
                        }).join('\n\n');
                        const metadata = [];
                        const title = form.querySelector('[data-quiz-copy-title]')?.value.trim() || '';
                        const description = form.querySelector('[data-quiz-copy-description]')?.value.trim().replace(/\s+/g, ' ') || '';
                        const duration = form.querySelector('[data-quiz-copy-duration]')?.value.trim() || '';
                        if (title) metadata.push(`${this.titlePrefix}: ${title}`);
                        if (description) metadata.push(`${this.descriptionPrefix}: ${description}`);
                        if (duration) metadata.push(`${this.durationPrefix}: ${duration}`);
                        const text = metadata.length ? `${metadata.join('\n')}\n\n${questionText}` : questionText;
                        try {
                            if (navigator.clipboard?.writeText) {
                                await navigator.clipboard.writeText(text);
                            } else {
                                const temporary = document.createElement('textarea');
                                temporary.id = 'quiz-copy-buffer';
                                temporary.value = text;
                                temporary.style.position = 'fixed';
                                temporary.style.opacity = '0';
                                document.body.appendChild(temporary);
                                temporary.select();
                                const successful = document.execCommand('copy');
                                temporary.remove();
                                if (!successful) throw new Error('copy_failed');
                            }
                            this.copied = true;
                            setTimeout(() => this.copied = false, 1800);
                        } catch (_) {
                            this.copied = false;
                        }
                    }
                }">
                    @if ($editingId)
                        <div class="flex justify-end">
                            <button type="button" x-on:click="copyAsText($el.closest('form'))" x-bind:title="copied ? copiedLabel : copyLabel" x-bind:aria-label="copied ? copiedLabel : copyLabel" class="grid size-10 place-items-center rounded-xl bg-light text-dark"><x-icon name="copy" class="size-4" /></button>
                            <span class="sr-only" role="status" x-cloak x-show="copied" x-text="copiedLabel"></span>
                        </div>
                    @endif
                    <label class="block text-sm font-medium">{{ __('ui.quiz_name') }}
                        <input id="quiz-editor-title" name="title" wire:model="title" data-quiz-copy-title maxlength="120" class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                        @error('title') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm font-medium">{{ __('ui.quiz_description') }}
                        <textarea id="quiz-editor-description" name="description" wire:model="description" data-quiz-copy-description rows="3" maxlength="1000" placeholder="{{ __('ui.quiz_description_placeholder') }}" class="mt-1 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                        @error('description') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm font-medium">{{ __('ui.quiz_duration') }}
                        <input id="quiz-editor-duration" name="duration_minutes" wire:model="durationMinutes" data-quiz-copy-duration type="number" min="1" max="180" required class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                        <span class="mt-1 block text-xs text-dark/60">{{ __('ui.quiz_duration_hint') }}</span>
                        @error('durationMinutes') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                    </label>

                    @foreach ($questions as $questionIndex => $question)
                        <article wire:key="quiz-question-{{ $questionIndex }}" data-quiz-copy-question data-quiz-copy-snapshot="{{ base64_encode(json_encode(['prompt' => $question['prompt'], 'choices' => $question['choices'], 'answers' => $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []), 'explanation' => $question['explanation'] ?? ''], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) }}" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between gap-2">
                                <button type="button" wire:click="toggleQuestion({{ $questionIndex }})" aria-expanded="{{ $openQuestionIndex === $questionIndex ? 'true' : 'false' }}" class="flex min-w-0 flex-1 items-center gap-3 text-left">
                                    <span class="shrink-0 text-sm font-semibold">{{ __('ui.quiz_question_number', ['number' => $questionIndex + 1]) }}</span>
                                    <span class="min-w-0 flex-1 truncate text-sm text-dark/65">{{ filled($question['prompt']) ? $question['prompt'] : __('ui.quiz_question_placeholder') }}</span>
                                    <x-icon name="{{ $openQuestionIndex === $questionIndex ? 'chevron-up' : 'chevron-down' }}" class="size-4 shrink-0" />
                                </button>
                                <button type="button" wire:click="removeQuestion({{ $questionIndex }})" title="{{ __('ui.quiz_remove_question') }}" aria-label="{{ __('ui.quiz_remove_question') }}" class="grid size-9 place-items-center rounded-lg bg-red-50 text-red-700"><x-icon name="trash" class="size-4" /></button>
                            </div>
                            @if ($openQuestionIndex === $questionIndex)
                            <textarea id="quiz-question-{{ $questionIndex }}-prompt" name="questions[{{ $questionIndex }}][prompt]" wire:model="questions.{{ $questionIndex }}.prompt" data-quiz-copy-live-prompt rows="3" maxlength="3000" placeholder="{{ __('ui.quiz_question_placeholder') }}" class="w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                            @error("questions.$questionIndex.prompt") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                            @foreach ($question['choices'] as $letter => $choice)
                                <div class="flex items-end gap-2">
                                    <label class="block min-w-0 flex-1 text-xs font-medium text-nav/70">{{ __('ui.quiz_option', ['letter' => $letter]) }}
                                        <input id="quiz-question-{{ $questionIndex }}-choice-{{ $letter }}" name="questions[{{ $questionIndex }}][choices][{{ $letter }}]" wire:model="questions.{{ $questionIndex }}.choices.{{ $letter }}" data-quiz-copy-live-choice="{{ $letter }}" maxlength="500" class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2 text-sm text-dark">
                                        @error("questions.$questionIndex.choices.$letter") <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                                    </label>
                                    @if (count($question['choices']) > 1)
                                        <button type="button" wire:click="removeChoice({{ $questionIndex }}, '{{ $letter }}')" title="{{ __('ui.quiz_remove_option') }} {{ $letter }}" aria-label="{{ __('ui.quiz_remove_option') }} {{ $letter }}" class="mb-1 grid size-9 place-items-center rounded-lg bg-red-50 text-red-700"><x-icon name="close" class="size-4" /></button>
                                    @endif
                                </div>
                            @endforeach
                            @if (count($question['choices']) < 5)
                                <button type="button" wire:click="addChoice({{ $questionIndex }})" title="{{ __('ui.quiz_add_option') }}" aria-label="{{ __('ui.quiz_add_option') }}" class="grid size-9 place-items-center rounded-lg bg-light text-dark"><x-icon name="plus" class="size-4" /></button>
                            @endif
                            <fieldset class="space-y-2">
                                <legend class="text-sm font-medium">{{ __('ui.quiz_correct_answer') }}</legend>
                                <p class="text-xs text-dark/60">{{ __('ui.quiz_multiple_answer_hint') }}</p>
                                @foreach (array_keys($question['choices']) as $letter)
                                    <label class="flex items-center gap-2 text-sm"><input id="quiz-question-{{ $questionIndex }}-answer-{{ $letter }}" name="questions[{{ $questionIndex }}][answers][]" type="checkbox" wire:model="questions.{{ $questionIndex }}.answers" data-quiz-copy-live-answer value="{{ $letter }}" class="accent-emerald-600">{{ __('ui.quiz_option', ['letter' => $letter]) }}</label>
                                @endforeach
                                @error("questions.$questionIndex.answers") <span class="block text-sm text-red-600">{{ $message }}</span> @enderror
                                @error("questions.$questionIndex.answers.*") <span class="block text-sm text-red-600">{{ $message }}</span> @enderror
                            </fieldset>
                            <label class="block text-sm font-medium">{{ __('ui.quiz_explanation') }}
                                <textarea id="quiz-question-{{ $questionIndex }}-explanation" name="questions[{{ $questionIndex }}][explanation]" wire:model="questions.{{ $questionIndex }}.explanation" data-quiz-copy-live-explanation rows="3" maxlength="2000" placeholder="{{ __('ui.quiz_explanation_placeholder') }}" class="mt-1 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                                @error("questions.$questionIndex.explanation") <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                            </label>
                            @endif
                        </article>
                    @endforeach

                    @error('questions') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <div class="sticky bottom-[88px] z-30 -mx-2 mt-4 flex items-center gap-3 rounded-2xl bg-mint/95 p-3 shadow-[0_-8px_24px_rgba(5,34,36,.1)] backdrop-blur">
                        <button type="button" wire:click="addQuestion" title="{{ __('ui.quiz_add_question') }}" aria-label="{{ __('ui.quiz_add_question') }}" class="grid size-11 shrink-0 place-items-center rounded-xl border border-dark/15 bg-white text-dark"><x-icon name="plus" class="size-5" /></button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveQuiz" class="btn min-h-11 flex-1 disabled:opacity-50">{{ __('ui.quiz_save') }}</button>
                    </div>
                </form>
                @endif
            </section>
        @else
            <section class="card-3d space-y-4 rounded-2xl bg-white p-4">
                <nav class="flex items-center gap-2" aria-label="{{ __('ui.quiz_import_title') }}">
                    <button type="button" wire:click="toggleImportPanel('pdf')" title="{{ __('ui.quiz_import_title') }}" aria-label="{{ __('ui.quiz_import_title') }}" aria-expanded="{{ $activeImportPanel === 'pdf' ? 'true' : 'false' }}" class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'pdf' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon name="download" class="size-5" /></button>
                    <button type="button" wire:click="toggleImportPanel('text')" title="{{ __('ui.quiz_create_from_text') }}" aria-label="{{ __('ui.quiz_create_from_text') }}" aria-expanded="{{ $activeImportPanel === 'text' ? 'true' : 'false' }}" class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'text' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon name="language" class="size-5" /></button>
                    <button type="button" wire:click="toggleImportPanel('manual')" title="{{ __('ui.quiz_create_manual') }}" aria-label="{{ __('ui.quiz_create_manual') }}" aria-expanded="{{ $activeImportPanel === 'manual' ? 'true' : 'false' }}" class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'manual' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon name="edit" class="size-5" /></button>
                </nav>
                @if ($activeImportPanel === 'pdf')
                <div>
                    <h2 class="font-semibold">{{ __('ui.quiz_import_title') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-dark/65">{{ __('ui.quiz_import_hint') }}</p>
                    <p class="mt-2 rounded-xl bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-800">{{ __('ui.quiz_import_experimental') }}</p>
                </div>
                <form data-chunk-url="{{ route('quiz.import.chunk') }}" data-complete-url="{{ route('quiz.import.complete') }}" data-cancel-url="{{ route('quiz.import.cancel') }}" method="POST" enctype="multipart/form-data" class="space-y-3"
                    x-data="{
                        uploadProgress: 0,
                        uploading: false,
                        uploadError: false,
                        uploadErrorMessage: '',
                        async upload(event) {
                            const form = event.currentTarget;
                            const file = form.querySelector('[name=pdf]').files[0];
                            if (!file) return;
                            if (file.size === 0) {
                                this.uploadError = true;
                                this.uploadErrorMessage = '{{ __('ui.quiz_pdf_invalid') }}';
                                return;
                            }
                            if (file.size > 15 * 1024 * 1024) {
                                this.uploadError = true;
                                this.uploadErrorMessage = '{{ __('ui.quiz_pdf_limit') }}';
                                return;
                            }

                            const chunkSize = 512 * 1024;
                            const total = Math.ceil(file.size / chunkSize);
                            const uploadId = window.crypto?.randomUUID
                                ? window.crypto.randomUUID()
                                : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, char => {
                                    const random = Math.random() * 16 | 0;
                                    return (char === 'x' ? random : (random & 3 | 8)).toString(16);
                                });
                            const token = form.querySelector('[name=_token]').value;
                            this.uploading = true;
                            this.uploadError = false;
                            this.uploadErrorMessage = '';
                            this.uploadProgress = 0;
                            const sendChunk = (index, chunk) => new Promise((resolve, reject) => {
                                const data = new FormData();
                                data.append('_token', token);
                                data.append('upload_id', uploadId);
                                data.append('index', index);
                                data.append('total', total);
                                data.append('chunk', chunk, file.name + '.part');

                                const request = new XMLHttpRequest();
                                request.open('POST', form.dataset.chunkUrl);
                                request.setRequestHeader('Accept', 'application/json');
                                request.upload.addEventListener('progress', (progressEvent) => {
                                    if (!progressEvent.lengthComputable) return;
                                    const sent = chunk.size * Math.min(1, progressEvent.loaded / progressEvent.total);
                                    this.uploadProgress = Math.floor(((index * chunkSize + sent) / file.size) * 100);
                                });
                                request.addEventListener('load', () => {
                                    let response = {};
                                    try { response = JSON.parse(request.responseText); } catch (_) {}
                                    if (request.status >= 200 && request.status < 300 && response.next_index === index + 1) {
                                        resolve();
                                    } else {
                                        reject(new Error(response.message || '{{ __('ui.quiz_upload_failed') }}'));
                                    }
                                });
                                request.addEventListener('error', () => reject(new Error('{{ __('ui.quiz_upload_failed') }}')));
                                request.send(data);
                            });

                            try {
                                for (let index = 0; index < total; index++) {
                                    const start = index * chunkSize;
                                    const chunk = file.slice(start, Math.min(start + chunkSize, file.size));
                                    await sendChunk(index, chunk);
                                    this.uploadProgress = Math.floor(Math.min(start + chunk.size, file.size) / file.size * 100);
                                }

                                const data = new FormData();
                                data.append('_token', token);
                                data.append('upload_id', uploadId);
                                data.append('total', total);
                                data.append('filename', file.name);
                                const response = await fetch(form.dataset.completeUrl, {
                                    method: 'POST',
                                    headers: { Accept: 'application/json' },
                                    credentials: 'same-origin',
                                    body: data,
                                });
                                const result = await response.json();
                                if (!response.ok || !result.redirect) throw new Error(result.message || '{{ __('ui.quiz_upload_failed') }}');
                                this.uploadProgress = 100;
                                window.location.assign(result.redirect);
                            } catch (error) {
                                const cancelData = new FormData();
                                cancelData.append('_token', token);
                                cancelData.append('upload_id', uploadId);
                                try {
                                    await fetch(form.dataset.cancelUrl, { method: 'POST', headers: { Accept: 'application/json' }, credentials: 'same-origin', body: cancelData });
                                } catch (_) {}
                                this.uploading = false;
                                this.uploadError = true;
                                this.uploadErrorMessage = error.message || '{{ __('ui.quiz_upload_failed') }}';
                            }
                        }
                    }"
                    x-on:submit.prevent="upload($event)">
                    @csrf
                    <input type="file" name="pdf" accept="application/pdf,.pdf" required :disabled="uploading" class="block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-light file:px-4 file:py-2 file:font-medium">
                    @error('pdf') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <div x-cloak x-show="uploading" class="space-y-2" aria-live="polite">
                        <div class="h-2 overflow-hidden rounded-full bg-dark/10" role="progressbar" aria-label="{{ __('ui.quiz_uploading') }}" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="uploadProgress">
                            <div class="h-full rounded-full bg-emerald-500 transition-[width] duration-150" x-bind:style="`width: ${uploadProgress}%`"></div>
                        </div>
                        <p class="text-center text-xs text-nav/70" x-text="uploadProgress < 100 ? '{{ __('ui.quiz_uploading') }} ' + uploadProgress + '%' : '{{ __('ui.quiz_processing') }}'"></p>
                    </div>
                    <p x-cloak x-show="uploadError" x-text="uploadErrorMessage || '{{ __('ui.quiz_upload_failed') }}'" role="alert" class="text-sm text-red-600"></p>
                    <button type="submit" :disabled="uploading" class="btn w-full disabled:opacity-50">{{ __('ui.quiz_extract_pdf') }}</button>
                </form>
                @elseif ($activeImportPanel === 'text')
                    <section class="card-3d rounded-2xl bg-white p-4">
                        <h2 class="text-sm font-semibold text-dark">{{ __('ui.quiz_create_from_text') }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-dark/65">{{ __('ui.quiz_create_from_text_hint') }}</p>
                        <button type="button" wire:click="startTextImport" class="btn mt-3 w-full">{{ __('ui.quiz_paste_text_title') }}</button>
                    </section>
                @elseif ($activeImportPanel === 'manual')
                    <section class="card-3d rounded-2xl bg-white p-4">
                        <h2 class="text-sm font-semibold text-dark">{{ __('ui.quiz_create_manual') }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-dark/65">{{ __('ui.quiz_create_manual_hint') }}</p>
                        <button type="button" wire:click="newQuiz" class="btn mt-3 w-full">{{ __('ui.quiz_create') }}</button>
                    </section>
                @endif
            </section>

            <section class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    @if ($showingAllQuizzes)
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button" wire:click="showQuizLibrary" title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}" class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon name="back" class="size-5" /></button>
                            <h2 class="font-semibold">{{ __('ui.quiz_all') }}</h2>
                        </div>
                    @else
                        <h2 class="font-semibold">{{ __('ui.quiz_my_quizzes') }}</h2>
                        <div class="flex gap-2">
                            <a href="{{ route('quiz.teams') }}" wire:navigate title="{{ __('ui.quiz_teams') }}" aria-label="{{ __('ui.quiz_teams') }}" class="grid size-10 shrink-0 place-items-center rounded-2xl card-3d bg-white text-dark"><x-icon name="users" class="size-5" /></a>
                            <button type="button" wire:click="showGlobalRanking" title="{{ __('ui.quiz_global_ranking') }}" aria-label="{{ __('ui.quiz_global_ranking') }}" class="grid size-10 shrink-0 place-items-center rounded-2xl card-3d bg-white text-dark"><x-icon name="trophy" class="size-5" /></button>
                        </div>
                    @endif
                </div>
                <label class="sr-only" for="quiz-search">{{ __('ui.quiz_search') }}</label>
                <input id="quiz-search" type="search" wire:model.live.debounce.300ms="quizSearch" placeholder="{{ __('ui.quiz_search') }}" class="w-full rounded-xl border border-dark/15 bg-white px-4 py-3 text-sm">
                @if ($showingAllQuizzes)
                    <label class="sr-only" for="quiz-creator-filter">{{ __('ui.quiz_creator_filter') }}</label>
                    <select id="quiz-creator-filter" wire:model.live="quizCreatorFilter" class="w-full rounded-xl border border-dark/15 bg-white px-4 py-3 text-sm">
                        <option value="all">{{ __('ui.quiz_creator_all') }}</option>
                        <option value="mine">{{ __('ui.quiz_creator_mine') }}</option>
                        <option value="others">{{ __('ui.quiz_creator_others') }}</option>
                    </select>
                @endif
            </section>
            @if (trim($quizSearch) !== '')
                <section class="space-y-3">
                    <h2 class="font-semibold">{{ __('ui.quiz_search_results') }}</h2>
                    @forelse ($searchResults as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_search_empty') }}</x-empty-state>
                    @endforelse
                    @if ($searchResults->hasPages())
                        @include('livewire.partials.quiz-pagination', ['paginator' => $searchResults, 'pageName' => 'searchPage'])
                    @endif
                </section>
            @elseif ($showingAllQuizzes)
                <section class="space-y-3">
                    @forelse ($allQuizzes as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_empty') }}</x-empty-state>
                    @endforelse
                    @if ($allQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', ['paginator' => $allQuizzes, 'pageName' => 'allPage'])
                    @endif
                </section>
            @else
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ __('ui.quiz_your_quizzes') }}</h2>
                        <button type="button" wire:click="showMyQuizzes" class="text-sm font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_view_all') }}</button>
                    </div>
                    @forelse ($ownQuizzes as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_empty') }}</x-empty-state>
                    @endforelse
                    @if ($ownQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', ['paginator' => $ownQuizzes, 'pageName' => 'ownPage', 'sticky' => true])
                    @endif
                </section>
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ __('ui.quiz_popular') }}</h2>
                        <button type="button" wire:click="showAllQuizzes" class="text-sm font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_view_all') }}</button>
                    </div>
                    @forelse ($popularQuizzes as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => (int) $quiz->player_count])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_popular_empty') }}</x-empty-state>
                    @endforelse
                    @if ($popularQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', ['paginator' => $popularQuizzes, 'pageName' => 'popularPage', 'sticky' => true, 'nextPageAction' => 'nextPopularPage'])
                    @endif
                </section>
            @endif
        @endif

        @if ($activeTeam && ! $activeQuizId && ! $showingGlobalRanking)
            <div class="h-24 shrink-0" aria-hidden="true"></div>
        @endif
    </div>

    @if ($activeTeam && ! $activeQuizId && ! $showingGlobalRanking)
        <div class="fixed bottom-[100px] left-1/2 z-40 flex w-[min(390px,calc(100vw-32px))] -translate-x-1/2 items-center justify-between gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-dark/10">
            <div class="min-w-0">
                <p class="text-[11px] font-medium text-dark/55">{{ __('ui.quiz_team_active_banner') }}</p>
                <p class="truncate text-sm font-semibold text-dark">{{ $activeTeam->name }}</p>
            </div>
                            <a href="{{ route('quiz.teams.for', $activeTeam->quiz_id) }}" wire:navigate class="grid min-h-10 shrink-0 place-items-center rounded-xl bg-main px-3 text-center text-xs font-semibold text-on-main">{{ __('ui.quiz_team_enter') }}</a>
        </div>
    @endif

    @if ($pendingQuiz)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 px-6 py-4" wire:keydown.escape.window="cancelQuizIntro">
            <section role="dialog" aria-modal="true" aria-labelledby="quiz-intro-title" class="mx-auto max-h-[calc(100dvh-2rem)] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl" wire:click.stop>
                <div>
                    <h2 id="quiz-intro-title" class="text-lg font-semibold">{{ __('ui.quiz_intro_title') }}</h2>
                    <p class="mt-1 text-sm text-dark/75">{{ $pendingQuiz->title }}</p>
                </div>
                @if (filled($pendingQuiz->description))
                    <p class="whitespace-pre-line text-sm leading-relaxed text-dark/75">{{ $pendingQuiz->description }}</p>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-dark/10 bg-white p-3">
                        <p class="text-xs text-dark/75">{{ __('ui.quiz_question_count_label') }}</p>
                        <p class="mt-1 font-semibold">{{ __('ui.quiz_question_count', ['count' => count($pendingQuiz->questions)]) }}</p>
                    </div>
                    <div class="rounded-2xl border border-dark/10 bg-white p-3">
                        <p class="text-xs text-dark/75">{{ __('ui.quiz_intro_duration_label') }}</p>
                        <p class="mt-1 font-semibold">{{ __('ui.quiz_intro_duration', ['minutes' => $pendingQuiz->duration_minutes]) }}</p>
                    </div>
                </div>
                <p class="text-xs text-dark/75">{{ __('ui.quiz_intro_timer_note') }}</p>
                <div class="flex gap-2">
                    <button type="button" wire:click="cancelQuizIntro" class="min-h-11 flex-1 rounded-xl bg-light px-4 text-sm font-semibold text-dark">{{ __('ui.cancel') }}</button>
                    <button type="button" wire:click="beginQuiz" class="btn min-h-11 flex-1">{{ __('ui.quiz_intro_start') }}</button>
                </div>
            </section>
        </div>
    @endif

    @if ($showActiveTeamModal && $activeTeam)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 px-6 py-4" wire:keydown.escape.window="closeActiveTeamModal">
            <section role="dialog" aria-modal="true" aria-labelledby="quiz-active-team-title" class="mx-auto max-h-[calc(100dvh-2rem)] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl" wire:click.stop>
                <div>
                    <h2 id="quiz-active-team-title" class="text-lg font-semibold">{{ __('ui.quiz_team_active_title') }}</h2>
                    <p class="mt-2 text-sm text-dark/75">{{ __('ui.quiz_team_active_message', ['name' => $activeTeam->name]) }}</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="closeActiveTeamModal" class="grid min-h-11 min-w-0 flex-1 place-items-center rounded-xl bg-light px-4 text-center text-sm font-semibold text-dark">{{ __('ui.cancel') }}</button>
                    <a href="{{ route('quiz.teams.for', $activeTeam->quiz_id) }}" wire:navigate class="grid min-h-11 min-w-0 flex-1 place-items-center rounded-xl bg-main px-4 text-center text-sm font-semibold text-on-main">{{ __('ui.quiz_team_see_active') }}</a>
                </div>
            </section>
        </div>
    @endif
</x-screen>
