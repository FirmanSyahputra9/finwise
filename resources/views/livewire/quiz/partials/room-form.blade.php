        @if ($selectedQuiz)
            <form wire:submit="saveRoom" class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div>
                    <h2 class="font-semibold">{{ $roomId ? __('ui.quiz_room_edit') : __('ui.quiz_room_create') }}</h2>
                    <p class="mt-1 text-sm text-dark/65">{{ $selectedQuiz->title }}</p>
                </div>
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_name') }}</span><input
                        id="quiz-room-name" name="name" wire:model="name" maxlength="120" required
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></label>
                @error('name')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_welcome') }}</span>
                    <textarea id="quiz-room-welcome" name="welcomeMessage" wire:model="welcomeMessage" maxlength="2000" rows="3"
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></textarea>
                </label>
                @error('welcomeMessage')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_start') }}</span><input
                            id="quiz-room-starts-at" name="startsAt" type="datetime-local" wire:model="startsAt"
                            required class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></label>
                    <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_end') }}</span><input
                            id="quiz-room-ends-at" name="endsAt" type="datetime-local" wire:model="endsAt" required
                            class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></label>
                </div>
                @error('startsAt')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror @error('endsAt')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_leaderboard_access') }}</span><select
                        id="quiz-room-leaderboard" name="leaderboardVisibility" wire:model="leaderboardVisibility"
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                        <option value="all_joined">{{ __('ui.quiz_room_all_members') }}</option>
                        <option value="completed_only">{{ __('ui.quiz_room_completed') }}</option>
                        <option value="none">{{ __('ui.quiz_room_no_access') }}</option>
                    </select></label>
                @error('leaderboardVisibility')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_results_access') }}</span><select
                        id="quiz-room-results" name="resultVisibility" wire:model="resultVisibility"
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                        <option value="all_members">{{ __('ui.quiz_room_all_members') }}</option>
                        <option value="completed_only">{{ __('ui.quiz_room_completed') }}</option>
                        <option value="none">{{ __('ui.quiz_room_no_access') }}</option>
                    </select></label>
                @error('resultVisibility')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <div class="flex gap-2"><x-ui.button variant="primary" class="min-h-11 rounded-xl px-4 disabled:opacity-60"
                        type="submit" wire:loading.attr="disabled"
                        wire:target="saveRoom">{{ __('ui.quiz_room_save') }}</x-ui.button><a
                        href="{{ route('quiz.rooms') }}" wire:navigate
                        class="user-text-color-control button-secondary grid min-h-11 place-items-center rounded-xl px-4">{{ __('ui.quiz_back') }}</a>
                </div>
                @if ($inviteToken !== '')
                    <div class="rounded-xl bg-light/60 p-3 text-sm">
                        <p class="font-medium">{{ __('ui.quiz_room_invite_link') }}</p>
                        <div class="mt-2 flex items-center gap-2"><input id="quiz-room-invite-url" name="inviteUrl"
                                readonly value="{{ route('quiz.room.show', $inviteToken) }}"
                                class="user-text-color-control min-w-0 flex-1 rounded-lg border border-dark/10 bg-white px-2 py-2 text-xs"><x-ui.button
                                type="button" variant="secondary"
                                x-on:click="navigator.clipboard.writeText(@js(route('quiz.room.show', $inviteToken))); window.finwiseToast?.show(@js(__('ui.quiz_room_link_copied')), 'success')"
                                class="user-text-color-control rounded-lg px-3 py-2">{{ __('ui.quiz_room_copy_link') }}</x-ui.button>
                        </div>
                    </div>
                @endif
            </form>
        @endif
