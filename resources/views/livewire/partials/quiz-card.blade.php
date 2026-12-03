<article wire:key="quiz-{{ $quiz->id }}" class="card-3d rounded-2xl bg-white p-4">
    <h3 class="font-semibold">{{ $quiz->title }}</h3>
    <div class="mt-2 flex min-w-0 items-center gap-2 text-xs text-nav/65">
        <span class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky font-semibold text-white">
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
        <div class="mt-3" x-data="{ expanded: false, moreLabel: @js(__('ui.quiz_show_more')), lessLabel: @js(__('ui.quiz_show_less')) }">
            <p class="whitespace-pre-line text-sm leading-relaxed text-dark/70" :class="expanded ? '' : 'line-clamp-1'">{{ $quiz->description }}</p>
            <button type="button" x-on:click="expanded = !expanded" x-bind:title="expanded ? lessLabel : moreLabel" x-bind:aria-label="expanded ? lessLabel : moreLabel" class="mt-1 grid size-8 place-items-center rounded-lg text-nav transition hover:bg-light"><x-icon name="chevron-down" class="size-4" x-cloak x-show="!expanded" /><x-icon name="chevron-up" class="size-4" x-cloak x-show="expanded" /></button>
        </div>
    @endif
    @if ($playerCount !== null)
        <p class="mt-2 text-xs text-nav/65">{{ __('ui.quiz_unique_players', ['count' => $playerCount]) }}</p>
    @endif
    <div class="mt-4 flex items-center gap-2 border-t border-dark/5 pt-3">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="startQuiz({{ $quiz->id }})" title="{{ __('ui.quiz_start') }}" aria-label="{{ __('ui.quiz_start') }}" class="grid size-10 place-items-center rounded-xl bg-main text-ink shadow-sm transition hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="play" class="size-[18px]" /></button>
            <button type="button" wire:click="showQuizRanking({{ $quiz->id }})" title="{{ __('ui.quiz_ranking') }}" aria-label="{{ __('ui.quiz_ranking') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="trophy" class="size-4" /></button>
            <a href="{{ route('quiz.teams.for', $quiz->id) }}" wire:navigate title="{{ __('ui.quiz_teams') }}" aria-label="{{ __('ui.quiz_teams') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="users" class="size-4" /></a>
        </div>
        @if ((int) $quiz->user_id === (int) auth()->id())
            <span aria-hidden="true" class="ml-auto h-6 w-px bg-dark/10"></span>
            <div class="flex items-center gap-2">
                <button type="button" wire:click="editQuiz({{ $quiz->id }})" title="{{ __('ui.quiz_edit') }}" aria-label="{{ __('ui.quiz_edit') }}" class="grid size-10 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="edit" class="size-4" /></button>
                <button type="button" wire:click="deleteQuiz({{ $quiz->id }})" wire:loading.attr="disabled" wire:target="deleteQuiz({{ $quiz->id }})" data-confirm="{{ __('ui.quiz_delete_confirm') }}" title="{{ __('ui.quiz_delete') }}" aria-label="{{ __('ui.quiz_delete') }}" class="grid size-10 place-items-center rounded-xl bg-red-50 text-red-700 transition hover:bg-red-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600 disabled:opacity-50"><x-icon name="trash" class="size-4" /></button>
            </div>
        @endif
    </div>
</article>
