                <details x-data="{ calendarOpen: false }" x-on:toggle="calendarOpen = $el.open" x-bind:open="calendarOpen" class="group">
                    <summary class="flex cursor-pointer list-none items-center justify-between rounded-xl border border-nav/10 bg-light px-3 py-2.5 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">
                        {{ __('ui.maganghub_calendar_dropdown') }}
                        <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
                    </summary>
                    <div class="pt-3">
                <div wire:key="maganghub-calendar-period-{{ $magangHubPeriodOffset }}"
                    class="overflow-hidden rounded-2xl border border-nav/10 bg-light">
                    <div wire:key="maganghub-period-navigation-{{ $magangHubPeriodOffset }}"
                        class="flex items-center justify-between gap-2 border-b border-nav/10 px-2 py-2">
                        @if ($hasPreviousMagangHubPeriod)
                        <button type="button" wire:click="previousMagangHubPeriod" wire:loading.attr="disabled"
                            aria-label="{{ __('ui.maganghub_previous_period') }}" class="grid size-10 place-items-center rounded-xl bg-nav/5 text-nav hover:bg-nav/10">
                            <x-icon name="arrow-right" class="size-5 rotate-180" />
                        </button>
                        @else
                        <button type="button" disabled aria-label="{{ __('ui.maganghub_previous_period') }}"
                            class="grid size-10 place-items-center rounded-xl bg-nav/5 text-nav opacity-40">
                            <x-icon name="arrow-right" class="size-5 rotate-180" />
                        </button>
                        @endif
                        <div class="min-w-0 text-center">
                            <p class="text-sm font-semibold">{{ __('ui.maganghub_period_number', ['number' => $magangHubPeriodNumber]) }}</p>
                            <p class="text-xs text-nav/70">{{ $magangHubPeriodStart->locale(app()->getLocale())->translatedFormat('d M Y') }} - {{ $magangHubPeriodEnd->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                        </div>
                        @if ($hasNextMagangHubPeriod)
                        <button type="button" wire:click="nextMagangHubPeriod" wire:loading.attr="disabled"
                            aria-label="{{ __('ui.maganghub_next_period') }}" class="grid size-10 place-items-center rounded-xl bg-nav/5 text-nav hover:bg-nav/10">
                            <x-icon name="arrow-right" class="size-5" />
                        </button>
                        @else
                        <button type="button" disabled aria-label="{{ __('ui.maganghub_next_period') }}"
                            class="grid size-10 place-items-center rounded-xl bg-nav/5 text-nav opacity-40">
                            <x-icon name="arrow-right" class="size-5" />
                        </button>
                        @endif
                    </div>
                    <div class="grid grid-cols-7 border-b border-nav/10 bg-nav/5 text-center text-xs font-semibold text-nav/70">
                        @foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $weekday)
                            <div class="py-2">{{ __('ui.maganghub_weekday_'.$weekday) }}</div>
                        @endforeach
                    </div>
                    @if ($magangHubCalendarLoading)
                    <div class="grid grid-cols-7" role="status" aria-label="{{ __('ui.maganghub_calendar_loading') }}" aria-busy="true">
                        @foreach ($magangHubCalendarDays as $placeholderDay)
                            <div class="flex min-h-14 items-center justify-center border-b border-nav/10 py-1.5">
                                <span class="size-6 animate-pulse rounded-full bg-nav/10"></span>
                            </div>
                        @endforeach
                    </div>
                    @else
                    <div class="grid grid-cols-7">
                        @foreach ($magangHubCalendarDays as $day)
                            @php($isToday = $day['date']->toDateString() === today()->toDateString())
                            @php($dayIsHoliday = $day['is_day_off'] || $day['is_holiday'])
                            @php($dayIsUnavailable = $dayIsHoliday || $day['is_future'])
                            @php($dayMarkerLabel = match ($day['daily_log_state']) {
                                'APPROVED', 'PRESENT' => __('ui.maganghub_state_approved'),
                                'LEAVE', 'SICK' => __('ui.maganghub_state_leave'),
                                'ABSENT' => __('ui.maganghub_state_absent'),
                                'REJECTED', 'DECLINED' => __('ui.maganghub_state_rejected'),
                                'NEEDS_ACTION', 'ACTION_REQUIRED' => __('ui.maganghub_state_action'),
                                'SUBMITTED', 'PENDING' => __('ui.maganghub_state_submitted'),
                                'EMPTY' => __('ui.maganghub_state_empty'),
                                default => null,
                            })
                            <div class="flex min-h-14 flex-col items-center border-b border-nav/10 py-1.5 text-xs {{ $day['in_period'] ? ($dayIsUnavailable ? 'bg-nav/5 text-nav/45' : 'text-nav') : 'text-transparent' }}">
                                @if ($day['in_period'])
                                    @if ($dayIsHoliday)
                                        <button type="button" wire:click="showMagangHubDailyLogs('{{ $day['date']->toDateString() }}')"
                                            aria-label="{{ $day['is_holiday'] ? ($day['holiday_name'] ?? __('ui.maganghub_legend_off')) : __('ui.maganghub_legend_off') }}"
                                            title="{{ $day['is_holiday'] ? ($day['holiday_name'] ?? __('ui.maganghub_legend_off')) : __('ui.maganghub_legend_off') }}"
                                            class="grid min-h-10 min-w-10 place-items-center focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">
                                            <span @class(['grid size-7 place-items-center rounded-full border-2 border-main font-semibold' => $isToday])>{{ $day['date']->format('j') }}</span>
                                            <span class="size-2 rounded-sm bg-nav" aria-hidden="true"></span>
                                        </button>
                                    @elseif ($day['is_future'])
                                        <button type="button" wire:click="showMagangHubDailyLogs('{{ $day['date']->toDateString() }}')"
                                            aria-label="{{ __('ui.maganghub_upcoming_date') }}" title="{{ __('ui.maganghub_upcoming_date') }}"
                                            class="grid min-h-10 min-w-10 place-items-center focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">
                                            <span @class(['grid size-7 place-items-center rounded-full border-2 border-main font-semibold' => $isToday])>{{ $day['date']->format('j') }}</span>
                                        </button>
                                    @else
                                    <button type="button" wire:click="showMagangHubDailyLogs('{{ $day['date']->toDateString() }}')"
                                        aria-label="{{ $dayMarkerLabel ?? __('ui.maganghub_view_daily_log', ['date' => $day['date']->locale(app()->getLocale())->translatedFormat('d M Y')]) }}"
                                        title="{{ $dayMarkerLabel ?? __('ui.maganghub_view_daily_log', ['date' => $day['date']->locale(app()->getLocale())->translatedFormat('d M Y')]) }}"
                                        class="grid min-h-10 min-w-10 place-items-center rounded-lg hover:bg-main/15 focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav {{ $magangHubSelectedLogDate === $day['date']->toDateString() ? 'bg-main/15 font-bold' : ($day['date']->isToday() ? 'rounded-full ring-2 ring-main/40 font-semibold' : '') }}">
                                        <span @class(['grid size-7 place-items-center rounded-full border-2 border-main font-semibold' => $isToday])>{{ $day['date']->format('j') }}</span>
                                        @switch($day['daily_log_state'])
                                            @case('APPROVED') @case('PRESENT') <x-icon name="check" class="size-3 text-emerald-700" /> @break
                                            @case('LEAVE') @case('SICK') <span class="font-bold leading-none text-emerald-700" aria-hidden="true">−</span> @break
                                            @case('ABSENT') <span class="size-2 rounded-full bg-rose-700" aria-hidden="true"></span> @break
                                            @case('REJECTED') @case('DECLINED') <x-icon name="close" class="size-3 text-rose-700" /> @break
                                            @case('NEEDS_ACTION') @case('ACTION_REQUIRED') <span class="size-0 border-x-[5px] border-b-[8px] border-x-transparent border-b-amber-700" aria-hidden="true"></span> @break
                                            @case('SUBMITTED') @case('PENDING') <span class="size-2 rotate-45 bg-blue-700" aria-hidden="true"></span> @break
                                            @case('EMPTY') <span class="size-2 rounded-full border-2 border-nav/60" aria-hidden="true"></span> @break
                                        @endswitch
                                    </button>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>
                <div class="mt-3" role="list" aria-label="{{ __('ui.maganghub_calendar_legend') }}">
                    <div class="flex flex-wrap gap-x-3 gap-y-2 text-[10px] text-nav/80">
                        <span role="listitem" class="inline-flex items-center gap-1"><x-icon name="check" class="size-3 text-emerald-700" />{{ __('ui.maganghub_state_approved') }}</span>
                        <span role="listitem" class="inline-flex items-center gap-1"><span class="font-bold text-emerald-700">−</span>{{ __('ui.maganghub_state_leave') }}</span>
                        <span role="listitem" class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-rose-700"></span>{{ __('ui.maganghub_state_absent') }}</span>
                        <span role="listitem" class="inline-flex items-center gap-1"><x-icon name="close" class="size-3 text-rose-700" />{{ __('ui.maganghub_state_rejected') }}</span>
                        <span role="listitem" class="inline-flex items-center gap-1"><span class="size-0 border-x-[5px] border-b-[8px] border-x-transparent border-b-amber-700"></span>{{ __('ui.maganghub_state_action') }}</span>
                        <span role="listitem" class="inline-flex items-center gap-1"><span class="size-2 rotate-45 bg-blue-700"></span>{{ __('ui.maganghub_state_submitted') }}</span>
                        @if ($magangHubPeriodStart->lessThanOrEqualTo(today()))
                            <span role="listitem" class="inline-flex items-center gap-1"><span class="size-2 rounded-full border-2 border-nav/60"></span>{{ __('ui.maganghub_state_empty') }}</span>
                        @endif
                        <span role="listitem" class="inline-flex items-center gap-1"><span class="size-2 rounded-sm bg-nav"></span>{{ __('ui.maganghub_legend_off') }}</span>
                    </div>
                </div>
                @error('magangHubDailyLogs')<p class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                <p wire:loading wire:target="loadMagangHubCalendarStatuses,previousMagangHubPeriod,nextMagangHubPeriod" class="mt-2 text-xs text-nav/60">{{ __('ui.maganghub_calendar_loading') }}</p>
