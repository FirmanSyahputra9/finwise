<details class="card-3d rounded-2xl bg-mint px-4"
                                x-bind:open="appearanceGroup === 'controls'"
                                x-on:toggle="if ($el.open) appearanceGroup = 'controls'; else if (appearanceGroup === 'controls') appearanceGroup = null">
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-3 py-3 text-sm font-semibold text-dark">
                                    <span>{{ __('ui.appearance_controls') }}</span><x-icon name="chevron-down"
                                        class="appearance-section-chevron size-4 text-dark/60" />
                                </summary>
                                <div class="border-t border-dark/10 px-1">
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <span class="min-w-0"><span
                                                class="block text-sm font-medium text-dark">{{ __('ui.maganghub_dashboard_visibility') }}</span><span
                                                class="mt-1 block text-xs text-dark/60">{{ __('ui.maganghub_dashboard_visibility_hint') }}</span></span>
                                        <button type="button" role="switch"
                                            aria-label="{{ __('ui.maganghub_dashboard_visibility') }}"
                                            x-bind:aria-checked="appearance.showMagangHubAttendance.toString()"
                                            x-bind:class="appearance.showMagangHubAttendance ? 'bg-blue' : 'bg-dark/20'"
                                            x-on:click="appearance.showMagangHubAttendance = !appearance.showMagangHubAttendance; saveAppearance()"
                                            class="relative grid h-7 w-12 shrink-0 place-items-center rounded-full transition-colors">
                                            <span x-bind:class="appearance.showMagangHubAttendance ? 'translate-x-5' : 'translate-x-0'"
                                                class="absolute left-1 size-5 rounded-full bg-white shadow transition-transform"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 py-3">
                                        <span class="min-w-0"><span
                                                class="block text-sm font-medium text-dark">{{ __('ui.disable_zoom') }}</span><span
                                                class="mt-1 block text-xs text-dark/60">{{ __('ui.disable_zoom_hint') }}</span></span>
                                        <button type="button" role="switch"
                                            aria-label="{{ __('ui.disable_zoom') }}"
                                            x-bind:aria-checked="appearance.disableZoom.toString()"
                                            x-bind:class="appearance.disableZoom ? 'bg-blue' : 'bg-dark/20'"
                                            x-on:click="appearance.disableZoom = !appearance.disableZoom; saveAppearance()"
                                            class="relative grid h-7 w-12 shrink-0 place-items-center rounded-full transition-colors">
                                            <span
                                                x-bind:class="appearance.disableZoom ? 'translate-x-5' : 'translate-x-0'"
                                                class="absolute left-1 size-5 rounded-full bg-white shadow transition-transform"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 border-t border-dark/10 py-3">
                                        <span class="min-w-0"><span
                                                class="block text-sm font-medium text-dark">{{ __('ui.game_loader_animated') }}</span><span
                                                class="mt-1 block text-xs text-dark/60">{{ __('ui.game_loader_animated_hint') }}</span></span>
                                        <button type="button" role="switch"
                                            aria-label="{{ __('ui.game_loader_animated') }}"
                                            x-bind:aria-checked="appearance.gameLoaderAnimated.toString()"
                                            x-bind:class="appearance.gameLoaderAnimated ? 'bg-blue' : 'bg-dark/20'"
                                            x-on:click="appearance.gameLoaderAnimated = !appearance.gameLoaderAnimated; saveAppearance()"
                                            class="relative grid h-7 w-12 shrink-0 place-items-center rounded-full transition-colors">
                                            <span
                                                x-bind:class="appearance.gameLoaderAnimated ? 'translate-x-5' : 'translate-x-0'"
                                                class="absolute left-1 size-5 rounded-full bg-white shadow transition-transform"></span>
                                        </button>
                                    </div>
                                    <div x-show="appearance.gameLoaderAnimated" x-cloak x-transition>
                                        <div class="py-3">
                                            <div>
                                                <p class="text-sm font-medium text-dark">{{ __('ui.game_loader_style') }}
                                                </p>
                                                <p class="mt-1 text-xs text-dark/60">{{ __('ui.game_loader_style_hint') }}
                                                </p>
                                            </div>
                                            <div class="mt-3 grid grid-cols-3 gap-2" role="group"
                                                aria-label="{{ __('ui.game_loader_style') }}">
                                                @foreach (['1', '2', '3'] as $style)
                                                    <button type="button"
                                                        aria-label="{{ __('ui.game_loader_style_' . $style) }}"
                                                        x-bind:aria-pressed="(appearance.gameLoaderStyle || '1') === '{{ $style }}'"
                                                        x-bind:class="(appearance.gameLoaderStyle || '1') === '{{ $style }}' ?
                                                            'border-blue bg-white' : 'border-dark/10 bg-white'"
                                                        x-on:click="appearance.gameLoaderStyle = '{{ $style }}'; saveAppearance()"
                                                        class="min-w-0 rounded-xl border p-2 text-center text-xs font-medium text-dark transition-colors">
                                                        <span
                                                            class="relative flex h-14 items-center justify-center overflow-hidden rounded-lg bg-slate-50">
                                                            @if ($style === '1')
                                                                <x-game.loader-1 />
                                                            @elseif ($style === '2')
                                                                <x-game.loader-2 />
                                                            @else
                                                                <x-game.loader-3 />
                                                            @endif
                                                        </span>
                                                        <span
                                                            class="mt-2 block truncate">{{ __('ui.game_loader_style_' . $style) }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between gap-3 border-t border-dark/10 py-3">
                                            <span class="min-w-0"><span
                                                    class="block text-sm font-medium text-dark">{{ __('ui.game_loader_sound') }}</span><span
                                                    class="mt-1 block text-xs text-dark/60">{{ __('ui.game_loader_sound_hint') }}</span></span>
                                            <button type="button" role="switch"
                                                aria-label="{{ __('ui.game_loader_sound') }}"
                                                x-bind:aria-checked="appearance.gameLoaderSound.toString()"
                                                x-bind:class="appearance.gameLoaderSound ? 'bg-blue' : 'bg-dark/20'"
                                                x-on:click="appearance.gameLoaderSound = !appearance.gameLoaderSound; saveAppearance()"
                                                class="relative grid h-7 w-12 shrink-0 place-items-center rounded-full transition-colors">
                                                <span
                                                    x-bind:class="appearance.gameLoaderSound ? 'translate-x-5' : 'translate-x-0'"
                                                    class="absolute left-1 size-5 rounded-full bg-white shadow transition-transform"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </details>
