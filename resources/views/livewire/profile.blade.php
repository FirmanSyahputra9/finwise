            <div x-data="{
                open: false,
                edit: false,
                security: false,
                help: false,
                appearanceGroup: null,
                appearance: { theme: 'light', accent: 'green', textColor: 'default', font: 'poppins', size: '16', pattern: 'none', analysisChart: 'bar', disableZoom: true, gameLoaderAnimated: false, gameLoaderSound: false, gameLoaderStyle: '1', showMagangHubAttendance: false },
                init() { this.appearance = window.finwiseAppearance.read() },
                saveAppearance() {
                    this.appearance = window.finwiseAppearance.save(this.appearance);
                    window.dispatchEvent(new CustomEvent('app-toast', { detail: { message: @js(__('ui.saved')), type: 'success' } }))
                }
            }" x-on:profile-updated.window="edit = false"
                x-on:password-updated.window="security = false">
                <x-screen :title="__('ui.profile')">
                    <x-slot:top>
                        @if (session('verification_error'))
                            <p role="alert" class="mx-5 mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('verification_error') }}</p>
                        @endif
                        <div class="mt-6 flex justify-center" data-profile-photo-area>
                            <div data-profile-avatar
                                class="size-[117px] overflow-hidden rounded-full bg-sky text-on-sky ring-4 ring-light">
                                @if ($user->profile_photo_path)
                                    <img src="{{ route('profile.photo.show', ['path' => $user->profile_photo_path]) }}"
                                        alt="{{ __('ui.profile_photo') }}" class="h-full w-full object-cover">
                                @else
                                    <div class="grid h-full w-full place-items-center text-5xl font-semibold">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="mt-4 flex flex-col items-center">
                            <label for="profile-photo-upload" aria-label="{{ __('ui.change_photo') }}"
                                title="{{ __('ui.change_photo') }}"
                                class="btn grid size-10 cursor-pointer place-items-center rounded-full p-0"><x-icon
                                    name="camera" class="size-5" /></label>
                            <input id="profile-photo-upload" type="file"
                                accept=".webp,.png,.jpg,.jpeg,.svg,image/webp,image/png,image/jpeg,image/svg+xml"
                                class="sr-only" data-profile-photo-input data-photo-url="{{ route('profile.photo') }}"
                                data-photo-converting="{{ __('ui.photo_converting') }}"
                                data-photo-uploading="{{ __('ui.photo_uploading') }}"
                                data-photo-error="{{ __('ui.photo_convert_error') }}"
                                data-photo-upload-error="{{ __('ui.photo_upload_error') }}"
                                data-photo-save-error="{{ __('ui.photo_save_error') }}"
                                data-photo-saved="{{ __('ui.photo_saved') }}"
                                data-photo-alt="{{ __('ui.profile_photo') }}"
                                data-photo-crop="{{ __('ui.photo_crop_hint') }}">
                            <div data-photo-crop-modal hidden
                                class="fixed inset-0 z-[70] grid place-items-center bg-black/60 p-5">
                                <div class="card-3d w-full max-w-sm rounded-3xl bg-white p-5 text-center">
                                    <h2 class="text-lg font-semibold text-dark">{{ __('ui.photo_crop') }}</h2>
                                    <p class="mt-1 text-xs text-dark/60">{{ __('ui.photo_crop_hint') }}</p>
                                    <canvas data-photo-crop-canvas width="280" height="280"
                                        class="mx-auto mt-4 touch-none rounded-2xl"></canvas>
                                    <label class="mt-4 block text-sm text-dark">{{ __('ui.photo_zoom') }}
                                        <input id="photo-crop-zoom" name="photo_zoom" data-photo-crop-zoom
                                            type="range" min="1" max="3" step="0.01" value="1"
                                            class="mt-2 w-full">
                                    </label>
                                    <div class="mt-5 flex gap-3">
                                        <button type="button" data-photo-crop-cancel
                                            class="user-text-color-control btn-soft flex-1">{{ __('ui.cancel') }}</button>
                                        <button type="button" data-photo-crop-save
                                            class="btn flex-1">{{ __('ui.save') }}</button>
                                    </div>
                                </div>
                            </div>
                            <p data-profile-photo-status aria-live="polite" class="sr-only"></p>
                        </div>
                    </x-slot:top>

                    <div class="text-center">
                        <p class="text-xl font-bold capitalize text-dark">{{ $user->name }}</p>
                        <div x-data="{
                            async shareAccount() {
                                const text = @js(__('ui.profile_share_text', ['name' => $user->name, 'id' => $user->profileId()]));
                                const url = @js(url('/'));
                                const message = `${text}\n${url}`;
                                try {
                                    if (navigator.share) {
                                        await navigator.share({ title: @js(__('ui.profile_share_title')), text: message });
                                        return;
                                    }
                                    await navigator.clipboard.writeText(message);
                                    window.finwiseToast?.show(@js(__('ui.profile_share_copied')), 'success');
                                } catch (error) {
                                    if (error?.name === 'AbortError') return;
                                    window.finwiseToast?.show(@js(__('ui.profile_share_error')), 'error');
                                }
                            }
                        }" class="mt-1 flex flex-wrap items-center justify-center gap-2">
                            <p class="text-[13px] font-semibold text-ink">{{ __('ui.account_id') }}:
                                {{ $user->profileId() }}</p>
                            <button type="button" x-on:click="shareAccount()"
                                aria-label="{{ __('ui.profile_share_account') }}"
                                title="{{ __('ui.profile_share_account') }}"
                                class="button-icon bg-main size-9 shadow-sm transition hover:-translate-y-0.5  hover:shadow-md active:translate-y-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav">
                                <x-icon name="share" class="size-4" />
                            </button>
                        </div>
                        <button type="button" data-profile-install
                            class="button-secondary bg-main text-on-main rounded-lg p-2 mt-4">{{ __('ui.install_app') }}</button>
                    </div>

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
                            class="sticky top-2 z-20 mt-4 flex items-center justify-between rounded-2xl bg-white p-3 shadow-md ring-1 ring-dark/10">
                            <div>
                                <p class="text-xs text-dark/60">{{ __('ui.preview') }}</p>
                                <p class="mt-1 text-sm font-medium text-ink">{{ __('ui.preview_text') }}</p>
                            </div>
                            <svg id="profile-cat-preview" data-coat="black" data-ball="pink" viewBox="0 0 240 220"
                                role="img" aria-label="Pratinjau warna kucing dan bola" class="h-20 w-20 shrink-0">
                                <defs>
                                    <radialGradient id="profile-fur" cx="34%" cy="24%" r="78%">
                                        <stop offset="0%" stop-color="var(--cat-highlight)" />
                                        <stop offset="58%" stop-color="var(--cat-coat)" />
                                        <stop offset="100%" stop-color="var(--cat-shadow)" />
                                    </radialGradient>
                                    <linearGradient id="profile-tail" x1="0" y1="0" x2="1"
                                        y2="1">
                                        <stop stop-color="var(--cat-highlight)" />
                                        <stop offset="100%" stop-color="var(--cat-shadow)" />
                                    </linearGradient>
                                    <linearGradient id="profile-ear" x1="0" y1="0" x2="1"
                                        y2="1">
                                        <stop stop-color="var(--cat-ear-light)" />
                                        <stop offset="100%" stop-color="var(--cat-ear-color)" />
                                    </linearGradient>
                                    <radialGradient id="profile-ball" cx="30%" cy="25%" r="75%">
                                        <stop stop-color="var(--cat-ball-highlight)" />
                                        <stop offset="100%" stop-color="var(--cat-ball-color)" />
                                    </radialGradient>
                                </defs>
                                <path class="cat-tail cat-coat-stroke" d="M145 145 C195 145 200 95 178 75"
                                    stroke-width="12" stroke-linecap="round" fill="none" />
                                <ellipse cx="120" cy="145" rx="43" ry="38"
                                    class="cat-coat" />
                                <ellipse cx="100" cy="174" rx="12" ry="6"
                                    class="cat-shade" />
                                <ellipse cx="140" cy="174" rx="12" ry="6"
                                    class="cat-shade" />
                                <polygon points="88,61 86,28 112,47" class="cat-coat" />
                                <polygon points="91,56 90,38 105,47" class="cat-ear" />
                                <polygon points="152,61 154,28 128,47" class="cat-coat" />
                                <polygon points="149,56 150,38 135,47" class="cat-ear" />
                                <circle cx="120" cy="82" r="36" class="cat-coat" />
                                <ellipse cx="105" cy="81" rx="7" ry="9"
                                    fill="#ffd84d" />
                                <ellipse cx="135" cy="81" rx="7" ry="9"
                                    fill="#ffd84d" />
                                <ellipse cx="105" cy="81" rx="2.5" ry="7"
                                    fill="#111" />
                                <ellipse cx="135" cy="81" rx="2.5" ry="7"
                                    fill="#111" />
                                <path d="M116 94 h8 l-4 5 z" fill="#f7a8b8" />
                                <g transform="translate(194 182)" class="cat-ball-spin">
                                    <circle r="12" class="cat-ball-fill" />
                                    <path d="M-9 -4 q9 6 18 0 M-10 3 q10 6 20 0" class="cat-ball-thread"
                                        stroke-width="1.8" stroke-linecap="round" fill="none" />
                                    <ellipse cx="-3" cy="-7" rx="3" ry="1.5"
                                        fill="white" opacity=".4" />
                                </g>
                            </svg>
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
                                    <div class="border-t border-dark/10 py-3">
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
                                </div>
                            </details>
                        </div>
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
                    </details>

                    <livewire:deleted-items />

                    <div class="mt-8 space-y-8">
                        <x-profile-action icon="edit"
                            x-on:click="edit = true">{{ __('ui.edit_profile') }}</x-profile-action>
                        <x-profile-action icon="security"
                            x-on:click="security = true">{{ __('ui.security') }}</x-profile-action>
                        <x-profile-action icon="help"
                            x-on:click="help = true">{{ __('ui.help') }}</x-profile-action>
                        <x-profile-action icon="logout"
                            x-on:click="open = true">{{ __('ui.logout') }}</x-profile-action>
                    </div>
                </x-screen>

                <x-modal-backdrop x-show="edit" x-cloak x-on:keydown.escape.window="edit = false">
                    <form wire:submit="updateProfile" x-on:click.outside="edit = false"
                        class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7">
                        <h2 class="text-center text-xl font-bold text-dark">{{ __('ui.edit_profile') }}</h2>
                        <label for="profile-name" class="label">{{ __('ui.name') }}</label><input
                            id="profile-name" name="name" autocomplete="name" wire:model="name"
                            class="field user-text-color-control">
                        @error('name')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <label for="profile-email" class="label">{{ __('ui.email') }}</label><input
                            id="profile-email" name="email" type="email" autocomplete="email"
                            wire:model="email" class="field user-text-color-control">
                        @error('email')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        @if ($pendingEmailChange)
                           <p class="mt-2 rounded-xl bg-light px-3 py-2 text-xs text-dark/70">{{ __('ui.profile_email_pending', ['email' => $pendingEmailChange]) }}</p>
                           <div class="mt-2 flex gap-2">
                               <button type="button" wire:click="resendPendingEmailChange" wire:loading.attr="disabled" class="btn-soft flex-1 px-3 py-2 text-xs disabled:opacity-50">{{ __('ui.profile_email_resend') }}</button>
                               <button type="button" wire:click="cancelPendingEmailChange" class="btn-soft flex-1 px-3 py-2 text-xs">{{ __('ui.profile_email_cancel') }}</button>
                           </div>
                        @endif
                        <div class="mt-6 flex flex-col items-center gap-3"><button
                                class="btn inline-flex items-center justify-center gap-2 w-full max-w-[218px]"><span
                                    wire:loading wire:target="updateProfile"
                                    class="app-spinner"></span>{{ __('ui.save') }}</button><button type="button"
                                x-on:click="edit = false"
                                class="user-text-color-control btn-soft w-full max-w-[218px]">{{ __('ui.cancel') }}</button>
                        </div>
                    </form>
                </x-modal-backdrop>

                <x-modal-backdrop x-show="security" x-cloak x-on:keydown.escape.window="security = false">
                    <form wire:submit="updatePassword" x-on:click.outside="security = false"
                        class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7">
                        <input id="password-username" name="username" type="text" autocomplete="username"
                            value="{{ $user->email }}" aria-label="{{ __('ui.email') }}" tabindex="-1"
                            class="sr-only">
                        <h2 class="text-center text-xl font-bold text-dark">{{ __('ui.security') }}</h2>
                        <label for="current-password"
                            class="label">{{ __('ui.current_password') }}</label><x-password-input
                            id="current-password" name="current_password" autocomplete="current-password"
                            wire:model="currentPassword" class="user-text-color-control field w-full" />
                        @error('currentPassword')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <label for="new-password"
                            class="label">{{ __('ui.new_password') }}</label><x-password-input id="new-password"
                            name="new_password" autocomplete="new-password" wire:model="newPassword"
                            class="user-text-color-control field w-full" />
                        @error('newPassword')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <label for="new-password-confirmation"
                            class="label">{{ __('ui.repeat_password') }}</label><x-password-input
                            id="new-password-confirmation" name="new_password_confirmation"
                            autocomplete="new-password" wire:model="newPassword_confirmation"
                            class="user-text-color-control field w-full" />
                        <div class="mt-6 flex flex-col items-center gap-3"><button
                                class="btn inline-flex items-center justify-center gap-2 w-full max-w-[218px]"><span
                                    wire:loading wire:target="updatePassword"
                                    class="app-spinner"></span>{{ __('ui.update') }}</button><button type="button"
                                x-on:click="security = false"
                                class="user-text-color-control btn-soft w-full max-w-[218px]">{{ __('ui.cancel') }}</button>
                        </div>
                    </form>
                </x-modal-backdrop>

                <x-modal-backdrop x-show="help" x-cloak x-on:keydown.escape.window="help = false">
                    <div x-on:click.outside="help = false"
                        class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7 text-center">
                        <h2 class="text-xl font-bold text-dark">{{ __('ui.help') }}</h2>
                        <p class="mt-3 text-sm leading-relaxed text-dark/75">{{ __('ui.help_text') }}</p>
                        <button type="button" x-on:click="help = false"
                            class="btn mt-6 w-full max-w-[218px]">{{ __('ui.understood') }}</button>
                    </div>
                </x-modal-backdrop>

                <x-modal-backdrop x-show="open" x-cloak x-on:keydown.escape.window="open = false">
                    <div x-on:click.outside="open = false"
                        class="card-3d w-full max-w-[339px] rounded-[20px] bg-white px-8 py-10 text-center">
                        <h2 class="text-xl font-bold capitalize text-dark">{{ __('ui.end_session') }}</h2>
                        <p class="mt-3 font-spartan text-[17px] text-dark/75">{{ __('ui.logout_confirm') }}</p>
                        <div class="mt-8 flex flex-col items-center gap-3">
                            <button wire:click="logout"
                                class="btn w-full max-w-[218px]">{{ __('ui.yes_logout') }}</button>
                            <button x-on:click="open = false"
                                class="user-text-color-control btn-soft w-full max-w-[218px]">{{ __('ui.cancel') }}</button>
                        </div>
                    </div>
                </x-modal-backdrop>
            </div>
