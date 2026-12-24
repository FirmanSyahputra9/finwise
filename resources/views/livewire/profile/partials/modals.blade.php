        <x-ui.modal-backdrop x-show="edit" x-cloak x-on:keydown.escape.window="edit = false">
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
                </x-ui.modal-backdrop>

                <x-ui.modal-backdrop x-show="security" x-cloak x-on:keydown.escape.window="security = false">
                    <form wire:submit="updatePassword" x-on:click.outside="security = false"
                        class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7">
                        <input id="password-username" name="username" type="text" autocomplete="username"
                            value="{{ $user->email }}" aria-label="{{ __('ui.email') }}" tabindex="-1"
                            class="sr-only">
                        <h2 class="text-center text-xl font-bold text-dark">{{ __('ui.security') }}</h2>
                        <label for="current-password"
                            class="label">{{ __('ui.current_password') }}</label><x-forms.password-input
                            id="current-password" name="current_password" autocomplete="current-password"
                            wire:model="currentPassword" class="user-text-color-control field w-full" />
                        @error('currentPassword')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <label for="new-password"
                            class="label">{{ __('ui.new_password') }}</label><x-forms.password-input id="new-password"
                            name="new_password" autocomplete="new-password" wire:model="newPassword"
                            class="user-text-color-control field w-full" />
                        @error('newPassword')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <label for="new-password-confirmation"
                            class="label">{{ __('ui.repeat_password') }}</label><x-forms.password-input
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
                </x-ui.modal-backdrop>

                <x-ui.modal-backdrop x-show="help" x-cloak x-on:keydown.escape.window="help = false">
                    <div x-on:click.outside="help = false"
                        class="card-3d w-full max-w-[339px] rounded-[20px] bg-white p-7 text-center">
                        <h2 class="text-xl font-bold text-dark">{{ __('ui.help') }}</h2>
                        <p class="mt-3 text-sm leading-relaxed text-dark/75">{{ __('ui.help_text') }}</p>
                        <button type="button" x-on:click="help = false"
                            class="btn mt-6 w-full max-w-[218px]">{{ __('ui.understood') }}</button>
                    </div>
                </x-ui.modal-backdrop>

                <x-ui.modal-backdrop x-show="open" x-cloak x-on:keydown.escape.window="open = false">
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
                </x-ui.modal-backdrop>