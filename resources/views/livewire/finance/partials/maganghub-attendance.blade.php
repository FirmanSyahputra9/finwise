        @if (request()->cookie('finwise_maganghub_visibility') === '1')
            <section wire:key="maganghub-card-{{ $magangHubConnection?->id ?? 'unconnected' }}"
                wire:init="initializeMagangHubCalendar" data-maganghub-card>
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="font-semibold">{{ __('ui.maganghub_title') }}</h2>
                </div>
                <div class="card-3d rounded-2xl p-4">
                    @if ($magangHubConnection)
                        @php
                            $magangHubToday = today()->toDateString();
                            $magangHubTodayState = $magangHubDailyLogStates[$magangHubToday] ?? null;
                            $magangHubTodayIsHoliday = in_array($magangHubToday, $magangHubHolidayDates, true);
                            $magangHubTodayIsOff = in_array(
                                strtoupper(today()->englishDayOfWeek),
                                $magangHubOffDays,
                                true,
                            );
                            $magangHubTodayStatus = $magangHubTodayIsHoliday
                                ? $magangHubHolidayNames[$magangHubToday] ?? __('ui.maganghub_legend_off')
                                : ($magangHubTodayIsOff
                                    ? __('ui.maganghub_legend_off')
                                    : match ($magangHubTodayState) {
                                        'APPROVED', 'PRESENT' => __('ui.maganghub_state_approved'),
                                        'LEAVE', 'SICK' => __('ui.maganghub_state_leave'),
                                        'ABSENT' => __('ui.maganghub_state_absent'),
                                        'REJECTED', 'DECLINED' => __('ui.maganghub_state_rejected'),
                                        'NEEDS_ACTION', 'ACTION_REQUIRED' => __('ui.maganghub_state_action'),
                                        'SUBMITTED', 'PENDING' => __('ui.maganghub_state_submitted'),
                                        'EMPTY' => __('ui.maganghub_state_empty'),
                                        default => __('ui.maganghub_summary_loading'),
                                    });
                        @endphp
                        <div class="mb-3 flex items-center justify-between gap-3 py-1">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-nav/65">{{ __('ui.maganghub_today_summary') }}</p>
                                <p class="mt-0.5 truncate text-sm font-semibold text-nav">{{ $magangHubTodayStatus }}</p>
                                <p class="mt-1 truncate text-xs text-nav/70">{{ __('ui.maganghub_connected_account') }}:
                                    {{ $magangHubParticipantName ?? ($magangHubConnection->participant_name ?? $magangHubConnection->participant_id) }}
                                </p>
                            </div>
                            <div x-data="{ open: false }" x-on:click.outside="open = false"
                                x-on:keydown.escape.window="open = false" class="relative shrink-0">
                                <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()"
                                    aria-haspopup="menu" aria-label="{{ __('ui.maganghub_connection_options') }}"
                                    title="{{ __('ui.maganghub_connection_options') }}"
                                    class="grid size-9 place-items-center rounded-lg text-nav hover:bg-nav/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">
                                    <x-icon name="more" class="size-5" />
                                </button>
                                <div x-cloak x-show="open" x-transition role="menu"
                                    class="absolute right-0 top-full z-20 mt-1 min-w-40 rounded-xl border border-nav/10 bg-light p-1 shadow-lg">
                                    <button type="button" role="menuitem" x-on:click="open = false"
                                        wire:click="disconnectMagangHub"
                                        wire:confirm="{{ __('ui.maganghub_disconnect_confirm') }}"
                                        wire:loading.attr="disabled"
                                        class="w-full rounded-lg px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">{{ __('ui.maganghub_disconnect') }}</button>
                                </div>
                            </div>
                        </div>
                        @include('livewire.finance.partials.maganghub.calendar')
                        @include('livewire.finance.partials.maganghub.daily-log')
                </div>
                </details>
            @else
                @if ($magangHubNeedsReconnect)
                    <p role="alert" class="mb-3 rounded-xl bg-light px-3 py-2 text-sm text-dark">{{ __('ui.maganghub_reconnect_required') }}</p>
                @endif
                <form wire:submit="connectMagangHub" class="space-y-3">
                    <input type="text" id="maganghub-username" name="magangHubUsername"
                        wire:model="magangHubUsername" autocomplete="username" required
                        placeholder="{{ __('ui.maganghub_username') }}"
                        class="w-full rounded-xl border border-nav/20 bg-light px-3 py-2 text-sm text-nav">
                    <input type="password" id="maganghub-password" name="magangHubPassword"
                        wire:model="magangHubPassword" autocomplete="current-password" required
                        placeholder="{{ __('ui.maganghub_password') }}"
                        class="w-full rounded-xl border border-nav/20 bg-light px-3 py-2 text-sm text-nav">
                    @error('magangHubPassword')
                        <p class="text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled"
                        class="h-10 w-full rounded-full">{{ __('ui.maganghub_connect') }}</x-ui.button>
                </form>
        @endif
        </div>
        </section>
        @endif
