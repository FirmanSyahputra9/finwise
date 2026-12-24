            <section class="space-y-4">
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="resetEditor" title="{{ __('ui.quiz_back') }}"
                        aria-label="{{ __('ui.quiz_back') }}"
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon
                            name="back" class="size-5" /></button>
                    <h2 class="font-semibold">{{ $editingId ? __('ui.quiz_edit') : __('ui.quiz_create') }}</h2>
                </div>

                @if ($extractedText !== '' && !($pastingText && $questions === []))
                    <details class="rounded-xl bg-white/70 p-3">
                        <summary class="cursor-pointer text-sm font-medium">{{ __('ui.quiz_extracted_text') }}
                        </summary>
                        <textarea id="quiz-extracted-text" name="extracted_text" wire:model="extractedText" rows="8"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}"
                            data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            class="user-text-color-control mt-3 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"
                            aria-label="{{ __('ui.quiz_extracted_text') }}"></textarea>
                        <div wire:ignore data-quiz-token-menu="quiz-extracted-text"></div>
                        <div wire:ignore data-quiz-token-menu="quiz-extracted-text"></div>
                        <button type="button" wire:click="parseExtractedText" wire:loading.attr="disabled"
                            wire:target="parseExtractedText"
                            class="mt-2 rounded-xl bg-light px-3 py-2 text-sm font-medium text-dark disabled:opacity-50">{{ __('ui.quiz_reextract_text') }}</button>
                        @error('extractedText')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </details>
                @endif

                @include('livewire.quiz.partials.editor-form')
            </section>
