                    <details id="appearance-settings" @if (request()->query('section') === 'appearance') open @endif
                        class="card-3d group mt-6 rounded-[24px] bg-white/70 p-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                            <span><span
                                    class="block text-base font-semibold text-ink">{{ __('ui.appearance') }}</span><span
                                    class="mt-1 block text-xs text-dark/60">{{ __('ui.appearance_hint') }}</span></span>
                            <x-icon name="chevron-down"
                                class="size-4 text-dark/60 transition-transform group-open:rotate-180" />
                        </summary>
                        <div
                            class="sticky top-12 z-20 mt-4 flex items-center justify-between rounded-2xl bg-white p-3 shadow-md ring-1 ring-dark/10">
                            <div>
                                <p class="text-xs text-dark/60">{{ __('ui.preview') }}</p>
                                <p class="mt-1 text-sm font-medium text-ink">{{ __('ui.preview_text') }}</p>
                            </div>
                            <x-mascot.cat id="profile-cat-preview"
                                aria-label="Pratinjau warna kucing dan bola" class="h-20 w-20 shrink-0" />
                        </div>
                        <div class="mt-3">
                            <label
                                class="card-3d block rounded-2xl bg-mint p-3 text-sm font-medium text-dark">{{ __('ui.language') }}
                                <select id="profile-language" name="language" wire:model.live="language"
                                    class="field mt-1 user-text-color-control" aria-label="{{ __('ui.language') }}">
                                    <option value="id">Indonesia</option>
                                    <option value="en">English</option>
                                    <option value="ja">Japanese</option>
                                </select>
                                <span class="mt-1 block text-xs text-dark/60">{{ __('ui.language_hint') }}</span>
                            </label>
                        </div>
                        <div class="mt-3 space-y-2">
                                                @include('livewire.profile.partials.appearance-colors')
                                                @include('livewire.profile.partials.appearance-typography')
                                                @include('livewire.profile.partials.appearance-controls')
                        </div>
                                            @include('livewire.profile.partials.appearance-mascot')
                    </details>
