<details class="card-3d rounded-2xl bg-mint px-4"
                                x-bind:open="appearanceGroup === 'text'"
                                x-on:toggle="if ($el.open) appearanceGroup = 'text'; else if (appearanceGroup === 'text') appearanceGroup = null">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-3 py-3 text-sm font-semibold text-dark">
                                    <span>{{ __('ui.appearance_text') }}</span><x-icon name="chevron-down"
                                        class="appearance-section-chevron size-4 text-dark/60" />
                                </summary>
                                <div class="divide-y divide-dark/10 border-t border-dark/10 px-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.font') }}</p>
                                        <div class="flex gap-2" role="group" aria-label="{{ __('ui.font') }}">
                                            @foreach ([['poppins', 'Poppins'], ['system', 'System'], ['arial', 'Arial'], ['georgia', 'Georgia']] as [$value, $label])
                                                <button type="button"
                                                    class="appearance-choice user-text-color-control px-2"
                                                    x-bind:aria-pressed="appearance.font === '{{ $value }}'"
                                                    x-on:click="appearance.font = '{{ $value }}'; saveAppearance()">{{ $label }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.font_size') }}</p>
                                        <div class="flex gap-2" role="group"
                                            aria-label="{{ __('ui.font_size') }}">
                                            @foreach (['14', '16', '18', '20'] as $size)
                                                <button type="button"
                                                    class="appearance-choice user-text-color-control min-w-9 px-2"
                                                    x-bind:aria-pressed="appearance.size === '{{ $size }}'"
                                                    x-on:click="appearance.size = '{{ $size }}'; saveAppearance()">{{ $size }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <p class="text-sm font-medium text-dark">{{ __('ui.analysis_chart') }}</p>
                                        <div class="flex gap-2" role="group"
                                            aria-label="{{ __('ui.analysis_chart') }}">
                                            @foreach ([['bar', __('ui.chart_bar')], ['line', __('ui.chart_line')], ['pie', __('ui.chart_pie')]] as [$value, $label])
                                                <button type="button"
                                                    class="appearance-choice user-text-color-control"
                                                    x-bind:aria-pressed="appearance.analysisChart === '{{ $value }}'"
                                                    x-on:click="appearance.analysisChart = '{{ $value }}'; saveAppearance()">{{ $label }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </details>