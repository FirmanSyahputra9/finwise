<details class="card-3d rounded-2xl bg-mint px-4"
                                x-bind:open="appearanceGroup === 'colors'"
                                x-on:toggle="if ($el.open) appearanceGroup = 'colors'; else if (appearanceGroup === 'colors') appearanceGroup = null">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-3 py-3 text-sm font-semibold text-dark">
                                    <span>{{ __('ui.appearance_colors') }}</span><x-icon name="chevron-down"
                                        class="appearance-section-chevron size-4 text-dark/60" />
                                </summary>
                                <div class="divide-y divide-dark/10 border-t border-dark/10 px-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.theme') }}</p>
                                        <div class="flex gap-2" role="group" aria-label="{{ __('ui.theme') }}">
                                            <button type="button"
                                                class="appearance-choice grid size-9 place-items-center p-0"
                                                aria-label="{{ __('ui.light') }}" title="{{ __('ui.light') }}"
                                                x-bind:aria-pressed="appearance.theme === 'light'"
                                                x-on:click="appearance.theme = 'light'; saveAppearance()"><x-icon
                                                    name="sun" class="size-4" /></button>
                                            <button type="button"
                                                class="appearance-choice grid size-9 place-items-center p-0"
                                                aria-label="{{ __('ui.dark') }}" title="{{ __('ui.dark') }}"
                                                x-bind:aria-pressed="appearance.theme === 'dark'"
                                                x-on:click="appearance.theme = 'dark'; saveAppearance()"><x-icon
                                                    name="moon" class="size-4" /></button>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.accent') }}</p>
                                        <div class="flex gap-2" role="group" aria-label="{{ __('ui.accent') }}">
                                            @foreach ([['green', '#00d09e', __('ui.theme_green')], ['blue', '#3984d8', __('ui.theme_blue')], ['pink', '#e779ad', __('ui.theme_pink')], ['purple', '#9272dc', __('ui.theme_purple')], ['orange', '#f0a24d', __('ui.theme_orange')], ['red', '#e66e70', __('ui.theme_red')]] as [$value, $color, $label])
                                                <button type="button" class="appearance-dot"
                                                    style="background:{{ $color }}"
                                                    aria-label="{{ $label }}" title="{{ $label }}"
                                                    x-bind:aria-pressed="appearance.accent === '{{ $value }}'"
                                                    x-on:click="appearance.accent = '{{ $value }}'; saveAppearance()"></button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.pattern') }}</p>
                                        <div class="flex flex-wrap gap-2 " role="group"
                                            aria-label="{{ __('ui.pattern') }}">
                                            <button type="button"
                                                class="appearance-choice grid size-9 place-items-center p-0"
                                                aria-label="{{ __('ui.pattern_none') }}"
                                                title="{{ __('ui.pattern_none') }}"
                                                x-bind:aria-pressed="appearance.pattern === 'none'"
                                                x-on:click="appearance.pattern = 'none'; saveAppearance()"><x-icon
                                                    name="image-off" class="size-4" /></button>
                                            <button type="button" class="appearance-choice flex items-center gap-2"
                                                x-bind:aria-pressed="appearance.pattern === 'fuzzy-duck-40'"
                                                x-on:click="appearance.pattern = 'fuzzy-duck-40'; saveAppearance()"><span
                                                    aria-hidden="true"
                                                    class="pattern-fuzzy-duck-40 size-7 rounded-md"></span> <span
                                                    class="user-text-color-control">{{ __('ui.pattern_fuzzy_duck') }}</span></button>
                                            <button type="button" class="appearance-choice flex items-center gap-2"
                                                x-bind:aria-pressed="appearance.pattern === 'rare-snake-68'"
                                                x-on:click="appearance.pattern = 'rare-snake-68'; saveAppearance()"><span
                                                    aria-hidden="true"
                                                    class="pattern-rare-snake-68 size-7 rounded-md"></span><span
                                                    class="user-text-color-control">{{ __('ui.pattern_rare_snake') }}</span></button>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.text_color') }}</p>
                                        <div class="flex gap-2" role="group"
                                            aria-label="{{ __('ui.text_color') }}">
                                            @foreach ([['default', 'linear-gradient(135deg,#111827 50%,#f8fafc 50%)', __('ui.auto_theme')], ['black', '#111827', __('ui.black')], ['white', '#f8fafc', __('ui.white')], ['blue', '#1d4ed8', __('ui.theme_blue')], ['pink', '#be185d', __('ui.theme_pink')], ['green', '#047857', __('ui.theme_green')]] as [$value, $color, $label])
                                                <button type="button" class="appearance-dot"
                                                    style="background:{{ $color }}"
                                                    aria-label="{{ $label }}" title="{{ $label }}"
                                                    x-bind:aria-pressed="appearance.textColor === '{{ $value }}'"
                                                    x-on:click="appearance.textColor = '{{ $value }}'; saveAppearance()"></button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </details>