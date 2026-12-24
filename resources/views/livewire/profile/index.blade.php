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
                <x-layout.screen :title="__('ui.profile')">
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

                    @include('livewire.profile.partials.appearance-settings')

                    <livewire:deleted-items />

                    <div class="mt-8 space-y-8">
                        <x-profile.action icon="edit"
                            x-on:click="edit = true">{{ __('ui.edit_profile') }}</x-profile.action>
                        <x-profile.action icon="security"
                            x-on:click="security = true">{{ __('ui.security') }}</x-profile.action>
                        <x-profile.action icon="help"
                            x-on:click="help = true">{{ __('ui.help') }}</x-profile.action>
                        <x-profile.action icon="logout"
                            x-on:click="open = true">{{ __('ui.logout') }}</x-profile.action>
                    </div>
                </x-layout.screen>

                @include('livewire.profile.partials.modals')
            </div>
