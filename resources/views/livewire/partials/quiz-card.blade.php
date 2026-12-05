<article wire:key="quiz-{{ $quiz->id }}" class="card-3d rounded-2xl bg-white p-4"
    x-data="{ titleExpanded: false, descriptionExpanded: false, compact: @js(mb_strlen($quiz->title) > 50), moreLabel: @js(__('ui.quiz_show_more')), lessLabel: @js(__('ui.quiz_show_less')) }">
    <div class="min-h-10">
        <h3 x-ref="title" class="min-h-10 overflow-hidden text-balance font-semibold leading-5"
            x-bind:class="[titleExpanded ? 'line-clamp-none' : 'line-clamp-2', compact ? 'text-[15px]' : 'text-base']">{{ $quiz->title }}</h3>
    </div>
    <div class="mt-2 flex min-w-0 items-center gap-2 text-xs text-nav/65">
        <span class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky font-semibold text-on-sky">
            @if ($quiz->user?->profile_photo_path)
                <img src="{{ route('profile.photo.show', ['path' => $quiz->user->profile_photo_path]) }}" alt="" class="h-full w-full object-cover">
            @else
                {{ mb_strtoupper(mb_substr($quiz->user?->name ?? '?', 0, 1)) }}
            @endif
        </span>
        <span class="min-w-0 truncate">{{ __('ui.quiz_created_by', ['name' => $quiz->user?->name ?? __('ui.quiz_unknown_author')]) }}</span>
        <span class="shrink-0">· {{ __('ui.quiz_question_count', ['count' => count($quiz->questions)]) }}</span>
    </div>
    @if (filled($quiz->description))
        <div class="mt-3">
            <p class="whitespace-pre-line text-sm leading-relaxed text-dark/70" x-bind:class="descriptionExpanded ? '' : 'line-clamp-1'">{{ $quiz->description }}</p>
            <button type="button" x-on:click="descriptionExpanded = !descriptionExpanded; titleExpanded = descriptionExpanded" x-bind:title="descriptionExpanded ? lessLabel : moreLabel" x-bind:aria-label="descriptionExpanded ? lessLabel : moreLabel" class="mt-1 grid size-8 place-items-center rounded-lg text-nav transition hover:bg-light"><x-icon name="chevron-down" class="size-4" x-cloak x-show="!descriptionExpanded" /><x-icon name="chevron-up" class="size-4" x-cloak x-show="descriptionExpanded" /></button>
        </div>
    @endif
    @if ($playerCount !== null)
        <p class="mt-2 text-xs text-nav/65">{{ __('ui.quiz_unique_players', ['count' => $playerCount]) }}</p>
    @endif
    <div class="mt-4 flex items-center gap-2 border-t border-dark/5 pt-3">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="startQuiz({{ $quiz->id }})" title="{{ __('ui.quiz_start') }}" aria-label="{{ __('ui.quiz_start') }}" class="button-primary grid size-10 place-items-center rounded-xl shadow-sm transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-contrast-focus"><x-icon name="play" class="size-[18px]" /></button>
            <button type="button" wire:click="showQuizRanking({{ $quiz->id }})" title="{{ __('ui.quiz_ranking') }}" aria-label="{{ __('ui.quiz_ranking') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="trophy" class="size-4" /></button>
            <button type="button" wire:click="openQuizTeams({{ $quiz->id }})" title="{{ $activeTeam ? __('ui.quiz_team_already_active') : __('ui.quiz_teams') }}" aria-label="{{ $activeTeam ? __('ui.quiz_team_already_active') : __('ui.quiz_teams') }}" class="grid size-10 place-items-center rounded-xl {{ $activeTeam ? 'cursor-pointer bg-light/60 text-dark/40' : 'bg-light text-dark hover:bg-dark/10' }} transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="users" class="size-4" /></button>
        </div>
        @if ((int) $quiz->user_id === (int) auth()->id())
            <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" class="relative ml-auto">
                <button type="button" x-on:click="open = !open" aria-haspopup="menu" x-bind:aria-expanded="open.toString()" aria-label="{{ __('ui.more') }}" title="{{ __('ui.more') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="more" class="size-5" /></button>
                <div x-show="open" x-cloak role="menu" class="absolute bottom-full right-0 z-20 mb-2 min-w-36 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-dark/10">
                    <button type="button" x-on:click="open = false" wire:click="editQuiz({{ $quiz->id }})" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-dark hover:bg-light"><x-icon name="edit" class="size-4" />{{ __('ui.quiz_edit') }}</button>
                    <button type="button" x-on:click="open = false" wire:click="deleteQuiz({{ $quiz->id }})" wire:loading.attr="disabled" wire:target="deleteQuiz({{ $quiz->id }})" data-confirm="{{ __('ui.quiz_delete_confirm') }}" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50 disabled:opacity-50"><x-icon name="trash" class="size-4" />{{ __('ui.quiz_delete') }}</button>
                </div>
            </div>
        @endif
    </div>
</article>
