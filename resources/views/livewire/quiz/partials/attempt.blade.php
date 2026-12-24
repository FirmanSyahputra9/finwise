            @if ($quizFinished)
        @include('livewire.quiz.partials.attempt-result')
    @elseif ($playingQuestion)
                @include('livewire.quiz.partials.active-question')
            @endif
            @if ($showQuestionReviewPrompt)
                <div class="fixed user-text-color-control inset-0 z-[80] flex items-center justify-center bg-black/50 py-4"
                    wire:keydown.escape.window="closeQuestionReviewPrompt">
                    <section role="alertdialog" aria-modal="true" aria-labelledby="quiz-review-prompt-title"
                        aria-describedby="quiz-review-prompt-description"
                        class="mx-4 w-[calc(100%-2rem)] max-w-[390px] space-y-4 rounded-3xl bg-white p-5 shadow-2xl"
                        wire:click.stop>
                        <div class="space-y-2">
                            <h2 id="quiz-review-prompt-title" class="text-lg font-semibold">
                                {{ __('ui.quiz_review_prompt_title') }}</h2>
                            <p id="quiz-review-prompt-description" class="text-sm text-dark/75">
                                {{ __('ui.quiz_review_prompt_message') }}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="closeQuestionReviewPrompt"
                                class="user-text-color-control button-secondary min-h-11 flex-1 px-4 text-sm font-semibold">{{ __('ui.quiz_review_prompt_back') }}</button>
                            <button type="button" wire:click="continueQuestionReview"
                                class="btn min-h-11 flex-1 px-4 text-sm font-semibold">{{ __('ui.quiz_review_prompt_continue') }}</button>
                        </div>
                    </section>
                </div>
            @endif
