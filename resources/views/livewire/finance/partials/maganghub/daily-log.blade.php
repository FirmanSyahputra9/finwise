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
