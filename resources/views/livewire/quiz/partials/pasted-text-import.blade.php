            <div class="space-y-3 rounded-2xl bg-white p-4">
                        <h3 class="font-semibold">{{ __('ui.quiz_paste_text_title') }}</h3>
                        <p class="text-sm text-dark user-text-color-control/80">{{ __('ui.quiz_paste_text_hint') }}
                        </p>
                        <div x-data="{
                            copied: false,
                            copyLabel: @js(__('ui.quiz_copy_ai_template')),
                            copiedLabel: @js(__('ui.quiz_copied')),
                            async copyTemplate() {
                                const text = this.$refs.template.textContent.trim();
                                try {
                                    if (navigator.clipboard?.writeText) { await navigator.clipboard.writeText(text); } else {
                                        const temporary = document.createElement('textarea');
                                        temporary.id = 'quiz-ai-template-copy-buffer';
                                        temporary.name = 'quiz_ai_template_copy_buffer';
                                        temporary.value = text;
                                        temporary.style.position = 'fixed';
                                        temporary.style.opacity = '0';
                                        document.body.appendChild(temporary);
                                        temporary.select();
                                        const copied = document.execCommand('copy');
                                        temporary.remove();
                                        if (!copied) throw new Error('copy_failed');
                                    }
                                    this.copied = true;
                                    window.setTimeout(() => this.copied = false, 1800);
                                } catch (_) { this.copied = false; }
                            }
                        }" class="space-y-2">
                            <div class="flex justify-end">
                                <button type="button" x-on:click="copyTemplate()"
                                    x-bind:aria-label="copied ? copiedLabel : copyLabel"
                                    class="inline-flex items-center gap-2 rounded-xl bg-light px-3 py-2 text-xs font-medium text-dark"
                                    aria-live="polite"><x-icon name="copy" class="size-4" /><span
                                        x-text="copied ? copiedLabel : copyLabel">{{ __('ui.quiz_copy_ai_template') }}</span></button>
                            </div>
                            <pre x-ref="template" class="max-h-24 overflow-auto whitespace-pre-wrap rounded-xl bg-light/70 p-3 text-xs text-dark">{{ __('ui.quiz_paste_text_example')."\n\n".__('ui.quiz_ai_image_placeholder_rule') }}</pre>
                        </div>
                        <textarea id="quiz-pasted-text" name="extracted_text" wire:model="extractedText" rows="14" maxlength="150000"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                            placeholder="{{ __('ui.quiz_paste_text_placeholder') }}"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}"
                            data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            class="w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                        <div wire:ignore data-quiz-token-menu="quiz-pasted-text"></div>
                        @error('extractedText')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <button type="button" wire:click="parseExtractedText" wire:loading.attr="disabled"
                            wire:target="parseExtractedText"
                            class="btn w-full disabled:opacity-50">{{ __('ui.quiz_parse_text_button') }}</button>
                    </div>
