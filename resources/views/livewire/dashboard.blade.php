@php($rp = fn($n) => 'IDR ' . number_format($n, 0, ',', '.'))
<x-screen variant="wallet">
    <script type="application/json" id="offline-finance-data">{!! $offlineDataJson !!}</script>
    <x-slot:header>
        <div class="wallet-header-row flex min-h-7 items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-3">
                <a href="{{ route('profile') }}" wire:navigate aria-label="{{ __('ui.profile') }}"
                    class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-white/20 text-xs font-semibold text-white ring-2 ring-white/50">
                    @if (auth()->user()->profile_photo_path)
                        <img src="{{ route('profile.photo.show', ['path' => auth()->user()->profile_photo_path]) }}"
                            alt="" class="h-full w-full object-cover">
                    @else
                        {{ auth()->user()->initials() }}
                    @endif
                </a>
                <div class="min-w-0 text-left text-white">
                    <p data-balance-value data-fit-amount
                        class="truncate user-text-color-control text-base font-bold leading-tight tracking-tight">
                        {{ $rp($totalBalance) }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-balance-visibility-toggle />
                <livewire:notifications-menu :key="'dashboard-notifications'" />
            </div>
        </div>
    </x-slot:header>
    <x-slot:top>
        <div class="relative min-h-[320px] px-5 pb-12 pt-24">
            <svg id="dashboard-cat" data-sound="{{ asset('app/sound/mascot/cat001.mp3') }}" viewBox="0 0 240 220"
                role="button" tabindex="0" aria-label="Ajak kucing bermain"
                title="Gerakkan pointer untuk mengarahkan matanya, klik untuk bermain"
                class="absolute -top-1 right-5 z-10 h-36 w-auto cursor-pointer touch-manipulation sm:right-10 sm:h-40">
                <defs>
                    <radialGradient id="dashboard-fur" cx="34%" cy="24%" r="78%">
                        <stop offset="0%" stop-color="var(--cat-highlight)" />
                        <stop offset="58%" stop-color="var(--cat-coat)" />
                        <stop offset="100%" stop-color="var(--cat-shadow)" />
                    </radialGradient>
                    <linearGradient id="dashboard-tail" x1="0" y1="0" x2="1" y2="1">
                        <stop stop-color="var(--cat-highlight)" />
                        <stop offset="100%" stop-color="var(--cat-shadow)" />
                    </linearGradient>
                    <linearGradient id="dashboard-ear" x1="0" y1="0" x2="1" y2="1">
                        <stop stop-color="var(--cat-ear-light)" />
                        <stop offset="100%" stop-color="var(--cat-ear-color)" />
                    </linearGradient>
                    <radialGradient id="dashboard-ball" cx="30%" cy="25%" r="75%">
                        <stop stop-color="var(--cat-ball-highlight)" />
                        <stop offset="100%" stop-color="var(--cat-ball-color)" />
                    </radialGradient>
                </defs>
                <ellipse cx="120" cy="206" rx="100" ry="7" fill="#000" opacity=".1" />
                <path class="cat-tail cat-coat-stroke" d="M150 150 C200 150 205 90 178 74" stroke-width="14"
                    stroke-linecap="round" fill="none" />
                <ellipse cx="120" cy="140" rx="44" ry="40" class="cat-coat" />
                <ellipse cx="100" cy="172" rx="12" ry="7" class="cat-shade" />
                <ellipse cx="140" cy="172" rx="12" ry="7" class="cat-shade" />
                <g class="cat-twitch">
                    <polygon points="88,62 86,28 112,46" class="cat-coat" />
                    <polygon points="91,56 90,38 105,46" class="cat-ear" />
                </g>
                <polygon points="152,62 154,28 128,46" class="cat-coat" />
                <polygon points="149,56 150,38 135,46" class="cat-ear" />
                <circle cx="120" cy="82" r="36" class="cat-coat" />
                <g class="cat-blink">
                    <ellipse cx="105" cy="80" rx="9" ry="10" fill="#FFD84D" />
                    <ellipse cx="135" cy="80" rx="9" ry="10" fill="#FFD84D" />
                    <g class="cat-look">
                        <g class="cat-pupils">
                            <ellipse cx="105" cy="80" rx="3.2" ry="8" fill="#111" />
                            <ellipse cx="135" cy="80" rx="3.2" ry="8" fill="#111" />
                        </g>
                    </g>
                </g>
                <path d="M116 93 h8 l-4 5 z" fill="#F7A8B8" />
                <path class="cat-mouth-closed" d="M120 98 q-5 5 -10 1 M120 98 q5 5 10 1" stroke="#aaa"
                    stroke-width="1.8" stroke-linecap="round" fill="none" />
                <g class="cat-mouth-open">
                    <ellipse cx="120" cy="102" rx="6" ry="5" fill="#4a2630" />
                    <path d="M116 104 q4 -3 8 0 q-4 5 -8 0" fill="#f58b9d" />
                </g>
                <path d="M94 95 l-22 -3 M94 99 l-22 4 M146 95 l22 -3 M146 99 l22 4" stroke="#ddd" stroke-width="1.5"
                    stroke-linecap="round" opacity=".85" />
                <g transform="translate(120 190)">
                    <g class="cat-ball-x">
                        <g class="cat-ball-y">
                            <g class="cat-ball-spin">
                                <circle r="11" class="cat-ball-fill" />
                                <path d="M-9 -4 q9 6 18 0 M-10 3 q10 6 20 0 M-4 -10 q6 10 0 20" class="cat-ball-thread"
                                    stroke-width="1.8" stroke-linecap="round" fill="none" />
                                <ellipse cx="-3" cy="-6" rx="3" ry="1.5" fill="white"
                                    opacity=".35" />
                            </g>
                        </g>
                    </g>
                </g>
            </svg>
            <div class="wallet-balance-card card-3d rounded-[26px] bg-white p-5 text-dark shadow-xl">
                <p class="text-sm text-nav/65">{{ __('ui.total_balance') }}</p>
                <p data-balance-value data-fit-amount class="mt-1 text-3xl font-bold tracking-tight text-nav">
                    {{ $rp($totalBalance) }}</p>
                <div class="mt-4 grid grid-cols-2 gap-4 border-t border-dark/10 pt-3 text-sm">
                    <div class="min-w-0">
                        <p class="text-nav/60">{{ __('ui.income') }}</p>
                        <p data-balance-value data-fit-amount class="font-semibold text-emerald-700">
                            {{ $rp($income) }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-nav/60">{{ __('ui.expense') }}</p>
                        <p data-balance-value data-fit-amount class="font-semibold text-rose-600">{{ $rp($expense) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </x-slot:top>

    <div class="space-y-6">

        <section>
            <h2 class="mb-3 font-semibold">{{ __('ui.quick_access') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <x-menu-link href="{{ route('chat') }}" wire:navigate><x-icon name="chat"
                        class="size-5 text-nav" />{{ __('ui.chat') }}</x-menu-link>
                <x-menu-link href="{{ route('categories') }}" wire:navigate><x-icon name="category"
                        class="size-5 text-nav" />{{ __('ui.categories') }}</x-menu-link>
                <x-menu-link href="{{ route('profile', ['section' => 'appearance']) }}" wire:navigate><x-icon
                        name="setting"
                        class="size-5 shrink-0 text-nav" />{{ __('ui.appearance_settings') }}</x-menu-link>
                <x-menu-link href="{{ route('more') }}" wire:navigate><x-icon name="more"
                        class="size-5 text-nav" />{{ __('ui.more') }}</x-menu-link>
            </div>
        </section>

        @if (request()->cookie('finwise_maganghub_visibility') === '1')
        <section wire:key="maganghub-card-{{ $magangHubConnection?->id ?? 'unconnected' }}" wire:init="initializeMagangHubCalendar" data-maganghub-card>
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('ui.maganghub_title') }}</h2>
            </div>
            <div class="card-3d rounded-2xl p-4">
            @if ($magangHubConnection)
                @php($magangHubToday = today()->toDateString())
                @php($magangHubTodayState = $magangHubDailyLogStates[$magangHubToday] ?? null)
                @php($magangHubTodayIsHoliday = in_array($magangHubToday, $magangHubHolidayDates, true))
                @php($magangHubTodayIsOff = in_array(strtoupper(today()->englishDayOfWeek), $magangHubOffDays, true))
                @php($magangHubTodayStatus = $magangHubTodayIsHoliday ? ($magangHubHolidayNames[$magangHubToday] ?? __('ui.maganghub_legend_off')) : ($magangHubTodayIsOff ? __('ui.maganghub_legend_off') : match ($magangHubTodayState) {
                    'APPROVED', 'PRESENT' => __('ui.maganghub_state_approved'),
                    'LEAVE', 'SICK' => __('ui.maganghub_state_leave'),
                    'ABSENT' => __('ui.maganghub_state_absent'),
                    'REJECTED', 'DECLINED' => __('ui.maganghub_state_rejected'),
                    'NEEDS_ACTION', 'ACTION_REQUIRED' => __('ui.maganghub_state_action'),
                    'SUBMITTED', 'PENDING' => __('ui.maganghub_state_submitted'),
                    'EMPTY' => __('ui.maganghub_state_empty'),
                    default => __('ui.maganghub_summary_loading'),
                }))
                <div class="mb-3 flex items-center justify-between gap-3 py-1">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-nav/65">{{ __('ui.maganghub_today_summary') }}</p>
                        <p class="mt-0.5 truncate text-sm font-semibold text-nav">{{ $magangHubTodayStatus }}</p>
                        <p class="mt-1 truncate text-xs text-nav/70">{{ __('ui.maganghub_connected_account') }}: {{ $magangHubParticipantName ?? $magangHubConnection->participant_id }}</p>
                    </div>
                    <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" class="relative shrink-0">
                        <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-haspopup="menu" aria-label="{{ __('ui.maganghub_connection_options') }}" title="{{ __('ui.maganghub_connection_options') }}" class="grid size-9 place-items-center rounded-lg text-nav hover:bg-nav/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">
                            <x-icon name="more" class="size-5" />
                        </button>
                        <div x-cloak x-show="open" x-transition role="menu" class="absolute right-0 top-full z-20 mt-1 min-w-40 rounded-xl border border-nav/10 bg-light p-1 shadow-lg">
                            <button type="button" role="menuitem" x-on:click="open = false" wire:click="disconnectMagangHub" wire:confirm="{{ __('ui.maganghub_disconnect_confirm') }}" wire:loading.attr="disabled" class="w-full rounded-lg px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-nav">{{ __('ui.maganghub_disconnect') }}</button>
                        </div>
                    </div>
                </div>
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
                @if ($magangHubSelectedLogDate)
                    <section class="mt-3 rounded-xl border border-nav/10 bg-light p-3" aria-live="polite">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold">{{ __('ui.maganghub_daily_log_title', ['date' => \Carbon\CarbonImmutable::parse($magangHubSelectedLogDate)->locale(app()->getLocale())->translatedFormat('d M Y')]) }}</h3>
                            <button type="button" wire:click="clearMagangHubDailyLogs" aria-label="{{ __('ui.close') }}" class="grid size-8 place-items-center rounded-lg text-nav hover:bg-nav/10">×</button>
                        </div>
                        @if ($magangHubSelectedDateReason)
                            <p class="text-sm text-nav/70">{{ $magangHubSelectedDateReason }}</p>
                        @elseif (count($magangHubDailyLogs) === 0)
                            <p class="text-sm text-nav/70">{{ __('ui.maganghub_daily_log_empty') }}</p>
                        @else
                            <div class="space-y-3">
                                @foreach ($magangHubDailyLogs as $log)
                                    <dl class="space-y-2 rounded-lg bg-nav/5 p-3 text-xs">
                                        @foreach (['activity_log' => __('ui.maganghub_activity_log'), 'lesson_learned' => __('ui.maganghub_lesson_learned'), 'obstacles' => __('ui.maganghub_obstacles'), 'state' => __('ui.maganghub_state')] as $field => $label)
                                            @php($value = $log[$field] ?? null)
                                            @if (is_scalar($value) && filled($value))
                                                <div><dt class="font-semibold">{{ $label }}</dt><dd class="mt-0.5 whitespace-pre-line break-words text-nav/80">{{ $value }}</dd></div>
                                            @endif
                                        @endforeach
                                    </dl>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif
                    </div>
                </details>
            @else
                <form wire:submit="connectMagangHub" class="space-y-3">
                    <input type="text" id="maganghub-username" name="magangHubUsername" wire:model="magangHubUsername" autocomplete="username" required placeholder="{{ __('ui.maganghub_username') }}" class="w-full rounded-xl border border-nav/20 bg-light px-3 py-2 text-sm text-nav">
                    <input type="password" id="maganghub-password" name="magangHubPassword" wire:model="magangHubPassword" autocomplete="current-password" required placeholder="{{ __('ui.maganghub_password') }}" class="w-full rounded-xl border border-nav/20 bg-light px-3 py-2 text-sm text-nav">
                    @error('magangHubPassword')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
                    <button type="submit" wire:loading.attr="disabled" class="button-primary w-full">{{ __('ui.maganghub_connect') }}</button>
                </form>
            @endif
            </div>
        </section>
        @endif
        <livewire:account-manager />

        <section>
            <h2 class="mb-2 font-semibold">{{ __('ui.monthly_budget') }}</h2>
            @if ($monthlyBudget)
                <div class="card-3d dashboard-budget-card mb-4 rounded-2xl p-4">
                    <div class="flex justify-between gap-2 text-sm"><span>{{ __('ui.budget_total') }}</span><strong
                            data-balance-value data-fit-amount
                            class="max-w-[60%] text-right">{{ $rp($monthlyBudget) }}</strong></div>
                    <p data-fit-amount class="mt-1 text-xs">{{ __('ui.spent') }} <span data-balance-value>{{ $rp($expense) }}</span></p>
                    <p data-fit-amount class="mt-1 text-xs">{{ __('ui.remaining_budget') }}
                        <span data-balance-value>{{ $rp($monthlyBudget - $expense) }}</span>
                    </p>
                </div>
            @endif
            @forelse ($budgets as $budget)
                @php($spent = $budget->spent())
                @php($pct = $budget->amount > 0 ? min(100, round(($spent / $budget->amount) * 100)) : 0)
                <div class="mb-3">
                    <div class="flex justify-between text-sm">
                        <span>{{ $budget->category->name }}</span>
                        <span data-fit-amount class="max-w-[58%] text-right"><span
                                data-balance-value>{{ $rp($spent) }}</span> /
                            <span data-balance-value>{{ $rp($budget->amount) }}</span></span>
                    </div>
                    <div class="h-2 rounded bg-gray-200">
                        <div class="h-2 rounded {{ $pct >= 100 ? 'bg-red-500' : 'bg-emerald-500' }}"
                            style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-nav/60">{{ __('ui.no_budget') }}</p>
            @endforelse
        </section>

        <section>
            <div class="mb-2 flex justify-between">
                <h2 class="font-semibold">{{ __('ui.latest_transactions') }}</h2>
                <a href="{{ route('transactions') }}" wire:navigate
                    class="text-sm text-emerald-600">{{ __('ui.see_all') }}</a>
            </div>
            <ul class="card-3d divide-y divide-dark/10 rounded-2xl bg-white/70">
                @forelse ($recent as $t)
                    <li class="flex justify-between p-3 text-sm">
                        <div>
                            <p class="user-text-color-control font-medium">
                                {{ $t->category?->name ?? $t->type->label() }}</p>
                            <p class="text-gray-500"><x-date-label :date="$t->date" /> · {{ $t->account->name }}</p>
                        </div>
                        <p data-fit-amount
                            class="max-w-[48%] text-right {{ $t->type->value === 'income' ? 'text-emerald-600' : 'text-red-500' }}">
                            <span
                                data-balance-value>{{ $t->type->value === 'income' ? '+' : '-' }}{{ $rp($t->amount) }}</span>
                        </p>
                    </li>
                @empty
                    <li class="p-3 text-sm text-dark/60">{{ __('ui.no_transactions') }}</li>
                @endforelse
            </ul>
            <a href="{{ route('transactions') }}" wire:navigate aria-label="{{ __('ui.add_transaction') }}"
                class="btn mt-4 flex items-center justify-center gap-2"><x-icon name="plus"
                    class="size-4" />{{ __('ui.transactions') }}</a>
        </section>
    </div>
</x-screen>
