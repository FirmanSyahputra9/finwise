                @if ($advancedQuizImport)
                    <form wire:submit="saveQuiz" class="space-y-4">
                    @include('livewire.quiz.partials.advanced-quiz-settings')
                        @if ($advancedWarnings !== [])
                            <section role="status"
                                class="space-y-1 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                                <h3 class="font-semibold">{{ __('ui.quiz_import_warnings') }}</h3>
                                @foreach ($advancedWarnings as $warning)
                                    <p>{{ $warning }}</p>
                                @endforeach
                            </section>
                        @endif
                        <div x-data="{ openCategory: null, openQuestion: null, openMenu: null }" class="space-y-4">
                        @include('livewire.quiz.partials.advanced-categories')
                        </div>
                        <button type="button" wire:click="addAdvancedCategory"
                            class="card-3d w-full rounded-xl bg-white px-4 py-3 text-sm font-semibold text-dark">{{ __('ui.quiz_add_category') }}</button>
                        <div
                            class="sticky bottom-[88px] z-30 flex items-center gap-2 rounded-2xl bg-mint/95 p-3 shadow-[0_-8px_24px_rgba(5,34,36,.1)] backdrop-blur">
                            <button type="button" wire:click="syncExtractedTextFromAdvancedQuiz"
                                wire:loading.attr="disabled" wire:target="syncExtractedTextFromAdvancedQuiz"
                                aria-label="{{ __('ui.quiz_sync_extracted_text') }}"
                                title="{{ __('ui.quiz_sync_extracted_text') }}"
                                class="grid size-11 shrink-0 place-items-center rounded-xl bg-light text-dark disabled:opacity-50"><x-icon
                                    name="refresh" class="size-5" wire:loading.class="animate-spin"
                                    wire:target="syncExtractedTextFromAdvancedQuiz" /></button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveQuiz"
                                class="btn min-h-11 flex-1 disabled:opacity-50">{{ __('ui.quiz_save') }}</button>
                        </div>
                    </form>
                @elseif ($pastingText && $questions === [])
                    @include('livewire.quiz.partials.pasted-text-import')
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
                                const choices = liveChoices.length ?
                                    liveChoices.map(choice => [choice.dataset.quizCopyLiveChoice, choice.value]) :
                                    Object.entries(snapshot.choices);
                                choices.forEach(([letter, choice]) => {
                                    const value = choice.trim();
                                    if (value) lines.push(`${letter}. ${value}`);
                                });
                                const liveAnswers = [...question.querySelectorAll('[data-quiz-copy-live-answer]')];
                                const answers = liveAnswers.length ?
                                    liveAnswers.filter(answer => answer.checked).map(answer => answer.value) :
                                    snapshot.answers;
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
                            const questionNavigation = form.querySelector('[data-quiz-copy-question-navigation]')?.checked || false;
                            if (title) metadata.push(`${this.titlePrefix}: ${title}`);
                            if (description) metadata.push(`${this.descriptionPrefix}: ${description}`);
                            if (duration) metadata.push(`${this.durationPrefix}: ${duration}`);
                            if (questionNavigation) metadata.push('Navigasi nomor soal: Ya');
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
                            <div class="flex justify-between gap-2">
                                <button type="button" wire:click="convertLegacyQuizToCategorized"
                                    class="rounded-xl bg-light px-3 py-2 text-xs font-medium text-dark">{{ __('ui.quiz_convert_to_categories') }}</button>
                                <button type="button" x-on:click="copyAsText($el.closest('form'))"
                                    x-bind:title="copied ? copiedLabel : copyLabel"
                                    x-bind:aria-label="copied ? copiedLabel : copyLabel"
                                    class="grid size-10 place-items-center rounded-xl bg-light text-dark"><x-icon
                                        name="copy" class="size-4" /></button>
                                <span class="sr-only" role="status" x-cloak x-show="copied"
                                    x-text="copiedLabel"></span>
                            </div>
                        @endif
                        <label class="block text-sm font-medium">{{ __('ui.quiz_name') }}
                            <input id="quiz-editor-title" name="title" wire:model="title" data-quiz-copy-title
                                maxlength="120"
                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                            @error('title')
                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="block text-sm font-medium">{{ __('ui.quiz_description') }}
                            <textarea id="quiz-editor-description" name="description" wire:model="description" data-quiz-copy-description
                                rows="3" maxlength="1000" placeholder="{{ __('ui.quiz_description_placeholder') }}"
                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                            @error('description')
                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="block text-sm font-medium">{{ __('ui.quiz_duration') }}
                            <input id="quiz-editor-duration" name="duration_minutes" wire:model="durationMinutes"
                                data-quiz-copy-duration type="number" min="1" max="180" required
                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                            <span class="mt-1 block text-xs text-dark/60">{{ __('ui.quiz_duration_hint') }}</span>
                            @error('durationMinutes')
                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="flex items-center gap-2 rounded-xl bg-white p-3 text-sm"><input
                                id="quiz-editor-number-navigation" name="question_number_navigation" type="checkbox"
                                wire:model="questionNumberNavigation" data-quiz-copy-question-navigation
                                class="accent-emerald-600">{{ __('ui.quiz_question_number_navigation') }}</label>

                        @include('livewire.quiz.partials.standard-questions')

                        @error('questions')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <div
                            class="sticky bottom-[88px] z-30 -mx-2 mt-4 flex items-center gap-3 rounded-2xl bg-mint/95 p-3 shadow-[0_-8px_24px_rgba(5,34,36,.1)] backdrop-blur">
                            <button type="button" wire:click="addQuestion"
                                title="{{ __('ui.quiz_add_question') }}"
                                aria-label="{{ __('ui.quiz_add_question') }}"
                                class="grid size-11 shrink-0 place-items-center rounded-xl border border-dark/15 bg-white text-dark"><x-icon
                                    name="plus" class="size-5" /></button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveQuiz"
                                class="btn min-h-11 flex-1 disabled:opacity-50">{{ __('ui.quiz_save') }}</button>
                        </div>
                    </form>
                @endif
