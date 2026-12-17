<x-screen :title="$room->name" :subtitle="__('ui.quiz_room_page_subtitle')">
    <div class="space-y-5">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}
            </p>
        @endif
        <section class="card-3d space-y-4 rounded-2xl bg-white p-5">
            <div class="grid grid-cols-2 items-center gap-3">
                <p class="text-xs text-dark/60">{{ __('ui.quiz_room_quiz') }}</p>
                <span
                    class="justify-self-end rounded-full bg-light px-3 py-1 text-xs font-medium">{{ __('ui.quiz_room_status_' . $room->status()) }}</span>
            </div>
            <h2 class="w-full break-words font-semibold">{{ $room->quiz->title }}</h2>
            <p class="user-text-color-control flex items-center gap-2 text-sm text-dark/65">
                <span
                    class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                    @if ($room->creator->profile_photo_path)
                        <img src="{{ route('profile.photo.show', ['path' => $room->creator->profile_photo_path]) }}"
                            alt=""
                            class="h-full w-full object-cover">@else{{ $room->creator->initials() }}
                    @endif
                </span>
                <span class="min-w-0"><span class="block truncate">{{ __('ui.quiz_created_by', ['name' => $room->creator->display_name ?? $room->creator->name]) }}</span>@if (($room->creator->display_name ?? $room->creator->name) !== $room->creator->name)<span class="block truncate text-[10px] text-dark/50">{{ $room->creator->name }}</span>@endif</span>
            </p>
            @if ($room->welcome_message)
                <p class="user-text-color-control whitespace-pre-line rounded-xl bg-light/60 p-3 text-sm">
                    {{ $room->welcome_message }}</p>
            @endif
            @php($roomStartsAt = $room->starts_at->timezone(config('app.display_timezone', 'Asia/Jakarta')))
            @php($roomEndsAt = $room->ends_at->timezone(config('app.display_timezone', 'Asia/Jakarta')))
            @php($roomStartsDate = $roomStartsAt->locale(app()->getLocale())->translatedFormat('H:i d M Y'))
            @php($roomEndsDate = $roomEndsAt->locale(app()->getLocale())->translatedFormat('H:i d M Y'))
            @php($roomStartsRelative = $roomStartsAt->isFuture() ? __('ui.quiz_room_future_time', ['time' => $roomStartsAt->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) : $roomStartsAt->diffForHumans())
            @php($roomEndsRelative = $roomEndsAt->isFuture() ? __('ui.quiz_room_future_time', ['time' => $roomEndsAt->diffForHumans(now(), \Carbon\CarbonInterface::DIFF_ABSOLUTE)]) : $roomEndsAt->diffForHumans())
            @php($roomCountdownTarget = $roomStartsAt->isFuture() ? $roomStartsAt : ($roomEndsAt->isFuture() ? $roomEndsAt : null))
            @php($roomCountdownPhase = $roomStartsAt->isFuture() ? __('ui.quiz_room_starts_in') : ($roomEndsAt->isFuture() ? __('ui.quiz_room_ends_in') : __('ui.quiz_room_status_ended')))
            @php($roomCountdownSeconds = $roomCountdownTarget ? max(0, (int) now()->diffInSeconds($roomCountdownTarget)) : 0)
            @php($roomCountdownText = sprintf('%02d:%02d:%02d', intdiv($roomCountdownSeconds, 3600), intdiv($roomCountdownSeconds % 3600, 60), $roomCountdownSeconds % 60))
            <dl class="grid gap-2 rounded-xl border border-dark/10 p-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-dark/60">{{ __('ui.quiz_room_start') }}</dt>
                    <dd class="font-medium">
                        <time datetime="{{ $roomStartsAt->toIso8601String() }}"
                            title="{{ $roomStartsDate }}">
                            <span class="block">{{ $roomStartsRelative }}</span>
                            <span class="mt-0.5 block text-xs font-normal text-dark/60">{{ $roomStartsDate }}</span>
                        </time>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-dark/60">{{ __('ui.quiz_room_end') }}</dt>
                    <dd class="font-medium">
                        <time datetime="{{ $roomEndsAt->toIso8601String() }}"
                            title="{{ $roomEndsDate }}">
                            <span class="block">{{ $roomEndsRelative }}</span>
                            <span class="mt-0.5 block text-xs font-normal text-dark/60">{{ $roomEndsDate }}</span>
                        </time>
                    </dd>
                </div>
            </dl>
            <div data-quiz-room-countdown aria-live="off"
                x-data="{
                    startsAt: {{ $roomStartsAt->timestamp }},
                    endsAt: {{ $roomEndsAt->timestamp }},
                    now: Math.floor(Date.now() / 1000),
                    intervalId: null,
                    init() { this.intervalId = window.setInterval(() => { this.now = Math.floor(Date.now() / 1000) }, 1000) },
                    destroy() { window.clearInterval(this.intervalId) },
                    get targetAt() { return this.now < this.startsAt ? this.startsAt : (this.now < this.endsAt ? this.endsAt : null) },
                    get phaseLabel() { return this.now < this.startsAt ? @js(__('ui.quiz_room_starts_in')) : (this.now < this.endsAt ? @js(__('ui.quiz_room_ends_in')) : @js(__('ui.quiz_room_status_ended'))) },
                    get remainingSeconds() { return this.targetAt === null ? 0 : Math.max(0, this.targetAt - this.now) },
                    formatRemaining(total) { return `${String(Math.floor(total / 3600)).padStart(2, '0')}:${String(Math.floor(total % 3600 / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}` }
                }"
                class="flex items-center justify-between gap-3 rounded-xl bg-light/60 px-3 py-2 text-sm">
                <span class="text-dark/70" x-text="phaseLabel">{{ $roomCountdownPhase }}</span>
                <span class="font-semibold tabular-nums" x-show="targetAt !== null"
                    x-text="formatRemaining(remainingSeconds)">{{ $roomCountdownText }}</span>
            </div>
            <p class="text-sm text-dark/70">{{ __('ui.quiz_room_member_count', ['count' => $memberCount]) }}</p>
            <div class="flex flex-wrap gap-2">
                @if ($isMember && $room->status() === 'upcoming')
                    <p class="w-full rounded-xl bg-light/60 p-3 text-sm">{{ __('ui.quiz_room_not_started') }}</p>
                @endif
                @if ($isMember && !$completed && $room->status() === 'active')
                    <button type="button" wire:click="startQuiz"
                        class="button-primary min-h-11 rounded-xl px-4">{{ __('ui.quiz_room_start_quiz') }}</button>
                @endif
                @if ($isMember && !$completed && $room->status() === 'ended')
                    <button type="button" wire:click="startQuiz"
                        class="button-secondary min-h-11 rounded-xl px-4">{{ __('ui.quiz_room_start_quiz') }}</button>
                @endif
                @if ($isCreator)
                    <a href="{{ route('quiz.room.manage', $room->uuid) }}" wire:navigate
                        class="user-text-color-control button-secondary grid min-h-11 place-items-center rounded-xl px-4">{{ __('ui.quiz_room_manage') }}</a>
                @endif
                {{-- <a href="{{ route('quiz') }}" wire:navigate
                    class="user-text-color-control button-secondary inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4"><x-icon
                        name="back" class="size-4" />{{ __('ui.quiz_room_quiz_home') }}</a> --}}
                <a href="{{ route('quiz.rooms') }}" wire:navigate
                    class="user-text-color-control button-secondary grid min-h-11 place-items-center rounded-xl px-4">{{ __('ui.quiz_rooms_title') }}</a>
            </div>
        </section>

        @if ($myAttempts->isNotEmpty())
            <section class="card-3d space-y-2 rounded-2xl bg-white p-5">
                <h2 class="font-semibold">{{ __('ui.quiz_room_my_result') }}</h2>
                @foreach ($myAttempts as $attempt)
                    <button type="button" wire:key="my-room-result-{{ $attempt->id }}"
                        wire:click="showAttemptResult({{ $attempt->id }})"
                        class="flex w-full justify-between rounded-xl border border-dark/10 p-3 text-sm"><span class="user-text-color-control">{{ __('ui.quiz_room_status_completed') }}</span><span
                            class="tabular-nums">{{ $attempt->score_points ?? $attempt->score }} /
                            {{ $attempt->max_score_points ?? $attempt->total_questions }}</span></button>
                @endforeach
            </section>
        @endif

        @if (($isMember || $isCreator) && $members)
            <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
                <h2 class="font-semibold">{{ __('ui.quiz_room_members') }}</h2>
                <div class="space-y-2">
                    @foreach ($members as $member)
                        <div wire:key="room-member-{{ $member->id }}"
                            class="flex items-center justify-between gap-3 rounded-xl border border-dark/10 px-3 py-2">
                            <span class="flex min-w-0 items-center gap-2 text-sm"><span
                                    class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                                    @if ($member->profile_photo_path)
                                        <img src="{{ route('profile.photo.show', ['path' => $member->profile_photo_path]) }}"
                                            alt=""
                                            class="h-full w-full object-cover">@else{{ $member->initials() }}
                                    @endif
                                </span>
                                <span class="min-w-0"><span class="user-text-color-control block truncate">{{ $member->display_name ?? $member->name }}</span>@if (($member->display_name ?? $member->name) !== $member->name)<span class="block truncate text-[10px] text-dark/50">{{ $member->name }}</span>@endif</span></span>

                            <div class="ml-auto flex shrink-0 items-center gap-1">
                                @if ($member->completed_in_room && $isCreator)
                                    <div x-data="{ resetOptionsOpen: false }" x-on:click.outside="resetOptionsOpen = false"
                                        x-on:keydown.escape.window="resetOptionsOpen = false" class="relative">
                                        <button type="button" x-on:click="resetOptionsOpen = ! resetOptionsOpen"
                                            x-bind:aria-expanded="resetOptionsOpen.toString()" aria-haspopup="menu"
                                            data-room-member-completed="{{ $member->id }}"
                                            class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav">{{ __('ui.quiz_room_status_completed') }}</button>
                                        <div x-show="resetOptionsOpen" x-cloak role="menu"
                                            class="absolute right-0 top-full z-20 mt-2 min-w-36 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-dark/10">
                                            <button type="button" wire:click="resetMemberProgress({{ $member->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="resetMemberProgress({{ $member->id }})"
                                                data-confirm="{{ __('ui.quiz_room_reset_member_confirm', ['name' => $member->name]) }}"
                                                role="menuitem" x-on:click="resetOptionsOpen = false"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50 disabled:opacity-50"><x-icon
                                                    name="refresh"
                                                    class="size-4" />{{ __('ui.quiz_room_reset_member') }}</button>
                                        </div>
                                    </div>
                                @elseif ($member->completed_in_room)
                                    <span data-room-member-completed="{{ $member->id }}"
                                        class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-800">{{ __('ui.quiz_room_status_completed') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @if ($members->hasPages())
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $members,
                        'pageName' => 'membersPage',
                        'itemsLabel' => __('ui.quiz_pagination_items_participants'),
                        'sticky' => true,
                    ])
                @endif
            </section>
        @endif

        @if ($canSeeLeaderboard)
            <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
                <h2 class="font-semibold">{{ __('ui.quiz_room_leaderboard') }}</h2>
                @forelse ($leaderboard as $index => $attempt)
                    @php($canOpenAttemptResult = $isCreator || (int) $attempt->user_id === (int) auth()->id() || $canSeeOtherResults)
                    @if ($canOpenAttemptResult)
                        <button type="button" wire:key="room-rank-{{ $attempt->id }}"
                            wire:click="showAttemptResult({{ $attempt->id }})"
                            class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left text-sm">
                        @else
                            <div wire:key="room-rank-{{ $attempt->id }}"
                                class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left text-sm">
                    @endif
                    <span class="flex min-w-0 items-center gap-2"><span
                            class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                            @if ($attempt->user->profile_photo_path)
                                <img src="{{ route('profile.photo.show', ['path' => $attempt->user->profile_photo_path]) }}"
                                    alt=""
                                    class="h-full w-full object-cover">@else{{ $attempt->user->initials() }}
                            @endif
                        </span>
                        <span class="truncate">#{{ (int) $leaderboard->firstItem() + $index }} ·
                            {{ $attempt->user->display_name ?? $attempt->user->name }}@if (($attempt->user->display_name ?? $attempt->user->name) !== $attempt->user->name)<span class="block truncate text-[10px] text-dark/50">{{ $attempt->user->name }}</span>@endif</span></span><span
                        class="shrink-0 text-right tabular-nums">{{ $attempt->score_points ?? $attempt->score }} /
                        {{ $attempt->max_score_points ?? $attempt->total_questions }}<span
                            class="block text-xs text-dark/60">
                            {{-- {{ __('ui.quiz_room_status_completed') }} · --}}
                            {{ $attempt->duration_seconds !== null ? __('ui.quiz_result_time_format', ['minutes' => intdiv($attempt->duration_seconds, 60), 'seconds' => $attempt->duration_seconds % 60]) : '—' }}</span></span>
                    @if ($canOpenAttemptResult)
                        </button>
                    @else
    </div>
    @endif
@empty<p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_room_leaderboard_empty') }}</p>
    @endforelse
    @if ($leaderboard->hasPages())
        @include('livewire.partials.quiz-pagination', [
            'paginator' => $leaderboard,
            'pageName' => 'leaderboardPage',
            'itemsLabel' => __('ui.quiz_pagination_items_leaderboard'),
            'sticky' => true,
        ])
    @endif
    </section>
    @endif
    @if ($visibleResults?->isNotEmpty())
        <section class="card-3d space-y-2 rounded-2xl bg-white p-5">
            <h2 class="font-semibold">{{ __('ui.quiz_room_results_access') }}</h2>
            @foreach ($visibleResults as $attempt)
                <button type="button" wire:key="room-result-{{ $attempt->id }}"
                    wire:click="showAttemptResult({{ $attempt->id }})"
                    class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left text-sm"><span
                        class="flex min-w-0 items-center gap-2"><span
                            class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                            @if ($attempt->user->profile_photo_path)
                                <img src="{{ route('profile.photo.show', ['path' => $attempt->user->profile_photo_path]) }}"
                                    alt=""
                                    class="h-full w-full object-cover">@else{{ $attempt->user->initials() }}
                            @endif
                        </span>
                        <span class="min-w-0"><span class="block truncate">{{ $attempt->user->display_name ?? $attempt->user->name }}</span>@if (($attempt->user->display_name ?? $attempt->user->name) !== $attempt->user->name)<span class="block truncate text-[10px] text-dark/50">{{ $attempt->user->name }}</span>@endif</span></span><span
                        class="shrink-0 tabular-nums">{{ $attempt->score_points ?? $attempt->score }} /
                        {{ $attempt->max_score_points ?? $attempt->total_questions }}</span></button>
                @endforeach @if ($visibleResults->hasPages())
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $visibleResults,
                        'pageName' => 'resultsPage',
                        'itemsLabel' => __('ui.quiz_pagination_items_results'),
                    ])
                @endif
        </section>
    @endif
    </div>

    @if ($showEndedDialog)
        <div class="fixed inset-0 z-[90] grid place-items-center bg-dark/50 p-4"
            wire:click="$set('showEndedDialog', false)">
            <section role="dialog" aria-modal="true" class="w-full max-w-sm space-y-4 rounded-2xl bg-white p-5"
                wire:click.stop>
                <h2 class="font-semibold">{{ __('ui.quiz_room_ended') }}</h2>
                <p class="text-sm text-dark/70">{{ __('ui.quiz_room_ended_message') }}</p><button type="button"
                    wire:click="$set('showEndedDialog', false)"
                    class="button-primary min-h-10 rounded-xl px-4">{{ __('ui.quiz_back') }}</button>
            </section>
        </div>
    @endif
    @if ($selectedAttempt)
        <div class="fixed inset-0 z-[90] grid place-items-center bg-dark/50 p-4" wire:click="closeAttemptResult">
            <section role="dialog" aria-modal="true"
                class="max-h-[85dvh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-5"
                wire:click.stop>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="flex min-w-0 items-center gap-2 font-semibold"><span
                            class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                            @if ($selectedAttempt->user->profile_photo_path)
                                <img src="{{ route('profile.photo.show', ['path' => $selectedAttempt->user->profile_photo_path]) }}"
                                    alt=""
                                    class="h-full w-full object-cover">@else{{ $selectedAttempt->user->initials() }}
                            @endif
                        </span>
                        <span class="truncate">{{ __('ui.quiz_room_my_result') }} ·
                            {{ $selectedAttempt->user->display_name ?? $selectedAttempt->user->name }}</span>@if (($selectedAttempt->user->display_name ?? $selectedAttempt->user->name) !== $selectedAttempt->user->name)<span class="block text-xs text-dark/50">{{ $selectedAttempt->user->name }}</span>@endif
                    </h2><button type="button" wire:click="closeAttemptResult"
                        class="user-text-color-control button-secondary rounded-lg px-3 py-2">{{ __('ui.quiz_back') }}</button>
                </div>
                <p class="rounded-xl bg-light/60 p-3 text-center text-lg font-bold">
                    {{ $selectedAttempt->score_points ?? $selectedAttempt->score }} /
                    {{ $selectedAttempt->max_score_points ?? $selectedAttempt->total_questions }}</p>
                @foreach ($selectedAttempt->result_snapshot['questions'] ?? [] as $index => $question)
                    @php($resultChoices = collect($question['choices'] ?? []))
                    @php($selectedResultLabels = $resultChoices->whereIn('id', array_map('strval', $question['selected_answers'] ?? []))->pluck('label')->all())
                    @php($correctResultLabels = $resultChoices->whereIn('id', array_map('strval', $question['correct_answers'] ?? []))->pluck('label')->all())
                    <article class="space-y-2 rounded-xl border border-dark/10 p-3">
                        <h3 class="text-sm font-semibold">
                            {{ __('ui.quiz_progress', ['current' => $index + 1, 'total' => count($selectedAttempt->result_snapshot['questions'])]) }}
                        </h3>
                        <p class="whitespace-pre-wrap text-sm">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $question['prompt'], null, $question['images']['prompt'] ?? []) }}</p>
                        <ul class="space-y-1 text-sm">
                            @foreach ($resultChoices as $choice)
                                <li class="whitespace-pre-wrap">{{ $choice['label'] }}. {{ \App\Support\Quiz\QuizTextFormatter::render((string) $choice['text'], null, $question['images']['choices'][$choice['id']] ?? []) }}</li>
                            @endforeach
                        </ul>
                        <p class="text-xs text-dark/65">{{ __('ui.quiz_your_answer') }}:
                            {{ implode(', ', $selectedResultLabels) ?: '—' }}</p>
                        @if (isset($question['correct_answers']))
                            <p class="user-text-color-control text-xs text-dark/65">{{ __('ui.quiz_correct_answer') }}:
                                {{ implode(', ', $correctResultLabels) }}</p>
                        @endif
                        @if (filled($question['explanation'] ?? null))
                            <p class="whitespace-pre-wrap rounded-lg bg-light/60 p-2 text-sm">{{ \App\Support\Quiz\QuizTextFormatter::render(str_ireplace('@jawaban', implode(', ', $correctResultLabels), (string) $question['explanation']), null, $question['images']['explanation'] ?? []) }}</p>
                        @endif
                    </article>
                @endforeach
            </section>
        </div>
    @endif
</x-screen>
