<article wire:key="quiz-{{ $quiz->id }}" class="card-3d rounded-2xl bg-white p-4" data-quiz-card>
    <div class="min-h-10">
        <h3 data-quiz-card-title class="min-h-10 overflow-hidden text-balance font-semibold leading-5 line-clamp-2 {{ mb_strlen($quiz->title) > 50 ? 'text-[15px]' : 'text-base' }}">{{ $quiz->title }}</h3>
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
        <span class="shrink-0">· {{ __('ui.quiz_question_count', ['count' => $quiz->selectedQuestionCount()]) }}</span>
    </div>
    @if (filled($quiz->description))
        <div class="mt-3">
            <p data-quiz-card-description class="whitespace-pre-line text-sm leading-relaxed text-dark/70 line-clamp-1">{{ $quiz->description }}</p>
            <button type="button" data-quiz-card-toggle data-more-label="{{ __('ui.quiz_show_more') }}" data-less-label="{{ __('ui.quiz_show_less') }}" aria-expanded="false" title="{{ __('ui.quiz_show_more') }}" aria-label="{{ __('ui.quiz_show_more') }}" class="mt-1 grid size-8 place-items-center rounded-lg text-nav transition hover:bg-light"><x-icon name="chevron-down" class="size-4" data-quiz-card-expand-icon /><x-icon name="chevron-up" class="size-4 hidden" data-quiz-card-collapse-icon /></button>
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
            <button type="button" wire:click="showQuizHistory({{ $quiz->id }})" title="{{ __('ui.quiz_history') }}" aria-label="{{ __('ui.quiz_history') }}" class="user-text-color-control button-secondary min-h-10 rounded-xl px-2 text-[11px]">{{ __('ui.quiz_history') }}</button>
        </div>
        <div data-quiz-card-menu class="relative ml-auto">
                <button type="button" data-quiz-card-menu-toggle aria-haspopup="menu" aria-expanded="false" aria-label="{{ __('ui.more') }}" title="{{ __('ui.more') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="more" class="size-5" /></button>
                <div data-quiz-card-menu-panel hidden role="menu" class="absolute bottom-full right-0 z-20 mb-2 min-w-36 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-dark/10">
                    <a href="{{ route('quiz.rooms.create', $quiz->id) }}" wire:navigate role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-dark hover:bg-light"><x-icon name="users" class="size-4" />{{ __('ui.quiz_room_create') }}</a>
                    @if ((int) $quiz->user_id === (int) auth()->id())
                        <button type="button" wire:click="editQuiz({{ $quiz->id }})" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-dark hover:bg-light"><x-icon name="edit" class="size-4" />{{ __('ui.quiz_edit') }}</button>
                        <button type="button" wire:click="deleteQuiz({{ $quiz->id }})" wire:loading.attr="disabled" wire:target="deleteQuiz({{ $quiz->id }})" data-confirm="{{ __('ui.quiz_delete_confirm') }}" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50 disabled:opacity-50"><x-icon name="trash" class="size-4" />{{ __('ui.quiz_delete') }}</button>
                    @endif
                </div>
            </div>
    </div>
</article>
