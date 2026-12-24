<details class="card-3d mt-3 rounded-2xl bg-mint px-4"
                            x-bind:open="appearanceGroup === 'mascot'"
                            x-on:toggle="if ($el.open) appearanceGroup = 'mascot'; else if (appearanceGroup === 'mascot') appearanceGroup = null">
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between gap-3 py-3 text-sm font-semibold text-dark">
                                <span>{{ __('ui.appearance_mascot') }}</span><x-icon name="chevron-down"
                                    class="appearance-section-chevron size-4 text-dark/60" />
                            </summary>
                            <div class="divide-y divide-dark/10 border-t border-dark/10">
                                <div class="flex items-center justify-between gap-3 py-3">
                                    <p class="text-sm font-medium text-dark">{{ __('ui.cat_color') }}</p>
                                    <div class="flex gap-3" role="group" aria-label="{{ __('ui.cat_color') }}">
                                        <button type="button" class="cat-color-swatch" data-pet-kind="coat"
                                            data-pet-color="black" aria-label="{{ __('ui.black') }}"
                                            title="{{ __('ui.black') }}" style="background:#2b2b3a"></button>
                                        <button type="button" class="cat-color-swatch" data-pet-kind="coat"
                                            data-pet-color="gray" aria-label="{{ __('ui.gray') }}"
                                            title="{{ __('ui.gray') }}" style="background:#858895"></button>
                                        <button type="button" class="cat-color-swatch" data-pet-kind="coat"
                                            data-pet-color="white" aria-label="{{ __('ui.white') }}"
                                            title="{{ __('ui.white') }}" style="background:#f7f4eb"></button>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-3">
                                    <p class="text-sm font-medium text-dark">{{ __('ui.ball_color') }}</p>
                                    <div class="flex gap-3" role="group" aria-label="{{ __('ui.ball_color') }}">
                                        <button type="button" class="cat-color-swatch" data-pet-kind="ball"
                                            data-pet-color="pink" aria-label="{{ __('ui.theme_pink') }}"
                                            title="{{ __('ui.theme_pink') }}" style="background:#e5516b"></button>
                                        <button type="button" class="cat-color-swatch" data-pet-kind="ball"
                                            data-pet-color="blue" aria-label="{{ __('ui.theme_blue') }}"
                                            title="{{ __('ui.theme_blue') }}" style="background:#3984d8"></button>
                                        <button type="button" class="cat-color-swatch" data-pet-kind="ball"
                                            data-pet-color="yellow" aria-label="{{ __('ui.yellow') }}"
                                            title="{{ __('ui.yellow') }}" style="background:#eabf37"></button>
                                        <button type="button" class="cat-color-swatch" data-pet-kind="ball"
                                            data-pet-color="purple" aria-label="{{ __('ui.theme_purple') }}"
                                            title="{{ __('ui.theme_purple') }}" style="background:#9272dc"></button>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <p class="text-sm font-medium text-dark">{{ __('ui.sparkle_style') }}</p>
                                    <div class="flex gap-2" role="group"
                                        aria-label="{{ __('ui.sparkle_style') }}">
                                        @foreach ([['heart', '♥', __('ui.sparkle_heart')], ['star', '★', __('ui.sparkle_star')], ['twinkle', '✦', __('ui.sparkle_twinkle')], ['flower', '❀', __('ui.sparkle_flower')]] as [$value, $symbol, $label])
                                            <button type="button"
                                                class="appearance-choice user-text-color-control min-w-9 px-2 text-base"
                                                data-sparkle-setting="type" data-sparkle-value="{{ $value }}"
                                                aria-label="{{ $label }}"
                                                title="{{ $label }}">{{ $symbol }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <p class="text-sm font-medium text-dark">{{ __('ui.sparkle_count') }}</p>
                                    <div class="flex gap-2" role="group"
                                        aria-label="{{ __('ui.sparkle_count') }}">
                                        @foreach ([4, 8, 12, 16] as $count)
                                            <button type="button"
                                                class="appearance-choice user-text-color-control min-w-9 px-2"
                                                data-sparkle-setting="count"
                                                data-sparkle-value="{{ $count }}">{{ $count }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <p class="text-sm font-medium text-dark">{{ __('ui.sparkle_color') }}</p>
                                    <div class="flex gap-2" role="group"
                                        aria-label="{{ __('ui.sparkle_color') }}">
                                        @foreach ([['pink', '#e5516b', __('ui.theme_pink')], ['yellow', '#eabf37', __('ui.yellow')], ['blue', '#3984d8', __('ui.theme_blue')], ['purple', '#9272dc', __('ui.theme_purple')], ['green', '#00a982', __('ui.theme_green')], ['red', '#e66e70', __('ui.theme_red')]] as [$value, $color, $label])
                                            <button type="button" class="appearance-dot"
                                                data-sparkle-setting="color"
                                                data-sparkle-value="{{ $value }}"
                                                style="background:{{ $color }}"
                                                aria-label="{{ $label }}"
                                                title="{{ $label }}"></button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </details>