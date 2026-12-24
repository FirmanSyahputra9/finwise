            <section class="card-3d space-y-4 rounded-2xl bg-white p-4">
                <nav class="flex items-center gap-2" aria-label="{{ __('ui.quiz_import_title') }}">
                    <button type="button" wire:click="toggleImportPanel('text')"
                        title="{{ __('ui.quiz_create_from_text') }}"
                        aria-label="{{ __('ui.quiz_create_from_text') }}"
                        aria-expanded="{{ $activeImportPanel === 'text' ? 'true' : 'false' }}"
                        class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'text' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon
                            name="language" class="size-5" /></button>
                    <button type="button" wire:click="toggleImportPanel('manual')"
                        title="{{ __('ui.quiz_create_manual') }}" aria-label="{{ __('ui.quiz_create_manual') }}"
                        aria-expanded="{{ $activeImportPanel === 'manual' ? 'true' : 'false' }}"
                        class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'manual' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon
                            name="edit" class="size-5" /></button>
                </nav>
                @if ($activeImportPanel === 'text')
                    <section class="card-3d rounded-2xl bg-white p-4">
                        <h2 class="text-sm font-semibold text-dark">{{ __('ui.quiz_create_from_text') }}</h2>
                        <p class="user-text-color-control mt-1 text-sm leading-relaxed text-dark/65">
                            {{ __('ui.quiz_create_from_text_hint') }}</p>
                        <button type="button" wire:click="startTextImport"
                            class="btn mt-3 w-full">{{ __('ui.quiz_paste_text_title') }}</button>
                    </section>
                @elseif ($activeImportPanel === 'manual')
                    <section class="card-3d rounded-2xl bg-white p-4">
                        <h2 class="text-sm font-semibold text-dark">{{ __('ui.quiz_create_manual') }}</h2>
                        <p class="user-text-color-control mt-1 text-sm leading-relaxed text-dark/65">
                            {{ __('ui.quiz_create_manual_hint') }}
                        </p>
                        <div class="mt-3 grid gap-2">
                            <button type="button" wire:click="newQuiz"
                                class="btn w-full">{{ __('ui.quiz_create_legacy_manual') }}</button>
                            <button type="button" wire:click="newCategorizedQuiz"
                                class="card-3d w-full rounded-xl bg-white px-4 py-3 text-sm font-semibold text-dark">{{ __('ui.quiz_create_categorized_manual') }}</button>
                        </div>
                    </section>
                @endif
            </section>

            <section class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    @if ($showingAllQuizzes)
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button" wire:click="showQuizLibrary" title="{{ __('ui.quiz_back') }}"
                                aria-label="{{ __('ui.quiz_back') }}"
                                class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon
                                    name="back" class="size-5" /></button>
                            <h2 class="font-semibold">{{ __('ui.quiz_all') }}</h2>
                        </div>
                    @else
                        <h2 class="font-semibold">{{ __('ui.quiz_my_quizzes') }}</h2>
                        <div class="flex gap-2">
                            <a href="{{ route('quiz.teams') }}" wire:navigate title="{{ __('ui.quiz_teams') }}"
                                aria-label="{{ __('ui.quiz_teams') }}"
                                class="grid size-10 shrink-0 place-items-center rounded-2xl card-3d bg-white text-dark"><x-icon
                                    name="team" data-quiz-action-icon="team" class="size-5" /></a>
                            <button type="button" wire:click="toggleImportPanel('room')"
                                title="{{ $unfinishedActiveRoomCount > 0 ? __('ui.quiz_room_unfinished_count', ['count' => $unfinishedActiveRoomCount]) : __('ui.quiz_room_join') }}"
                                aria-label="{{ $unfinishedActiveRoomCount > 0 ? __('ui.quiz_room_unfinished_count', ['count' => $unfinishedActiveRoomCount]) : __('ui.quiz_room_join') }}"
                                aria-expanded="{{ $activeImportPanel === 'room' ? 'true' : 'false' }}"
                                class="relative grid size-10 shrink-0 place-items-center rounded-2xl {{ $activeImportPanel === 'room' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon
                                    name="link" data-quiz-action-icon="room" class="size-5" />
                                @if ($unfinishedActiveRoomCount > 0)
                                    <span data-room-unfinished-count="{{ $unfinishedActiveRoomCount }}"
                                        class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ $unfinishedActiveRoomCount > 99 ? '99+' : $unfinishedActiveRoomCount }}</span>
                                @endif
                            </button>
                            <button type="button" wire:click="showGlobalRanking"
                                title="{{ __('ui.quiz_global_ranking') }}"
                                aria-label="{{ __('ui.quiz_global_ranking') }}"
                                class="grid size-10 shrink-0 place-items-center rounded-2xl card-3d bg-white text-dark"><x-icon
                                    name="trophy" class="size-5" /></button>
                        </div>
                    @endif
                </div>
                @if (!$showingAllQuizzes && $activeImportPanel === 'room')
                    <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h2 class="font-semibold">{{ __('ui.quiz_room_join') }}</h2>
                                <p class="text-xs text-dark/60">{{ __('ui.quiz_room_join_hint') }}</p>
                            </div><a href="{{ route('quiz.rooms') }}" wire:navigate
                                class="user-text-color-control button-secondary relative grid min-h-9 place-items-center rounded-lg px-3 text-xs">{{ __('ui.quiz_rooms_title') }}
                                @if ($unfinishedActiveRoomCount > 0)
                                    <span data-room-unfinished-count="{{ $unfinishedActiveRoomCount }}"
                                        aria-hidden="true"
                                        class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ $unfinishedActiveRoomCount > 99 ? '99+' : $unfinishedActiveRoomCount }}</span>
                                @endif
                            </a>
                        </div>
                        <form wire:submit="joinRoom" class="flex gap-2"><input id="quiz-room-token" name="roomInput"
                                wire:model="roomInput" autocomplete="off"
                                placeholder="{{ __('ui.quiz_room_token_placeholder') }}"
                                class="user-text-color-control min-w-0 flex-1 rounded-xl border border-dark/15 bg-white px-3 py-2 text-sm"><button
                                type="submit"
                                class="button-primary min-h-10 rounded-xl px-4 text-sm">{{ __('ui.quiz_room_join') }}</button>
                        </form>
                        @error('roomInput')
                            <p class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </section>
                @endif
                <label class="sr-only" for="quiz-search">{{ __('ui.quiz_search') }}</label>
                <input id="quiz-search" type="search" wire:model.live.debounce.300ms="quizSearch"
                    placeholder="{{ __('ui.quiz_search') }}"
                    class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-4 py-3 text-sm">
                @if ($showingAllQuizzes)
                    <label class="sr-only" for="quiz-creator-filter">{{ __('ui.quiz_creator_filter') }}</label>
                    <select id="quiz-creator-filter" wire:model.live="quizCreatorFilter"
                        class="w-full rounded-xl border border-dark/15 bg-white px-4 py-3 text-sm">
                        <option value="all">{{ __('ui.quiz_creator_all') }}</option>
                        <option value="mine">{{ __('ui.quiz_creator_mine') }}</option>
                        <option value="others">{{ __('ui.quiz_creator_others') }}</option>
                    </select>
                @endif
            </section>
            @if (trim($quizSearch) !== '')
                <section class="space-y-3">
                    <h2 class="font-semibold">{{ __('ui.quiz_search_results') }}</h2>
                    @forelse ($searchResults as $quiz)
                        @include('livewire.quiz.partials.card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-ui.empty-state>{{ __('ui.quiz_search_empty') }}</x-ui.empty-state>
                    @endforelse
                    @if ($searchResults->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $searchResults,
                            'pageName' => 'searchPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                        ])
                    @endif
                </section>
            @elseif ($showingAllQuizzes)
                <section class="space-y-3">
                    @forelse ($allQuizzes as $quiz)
                        @include('livewire.quiz.partials.card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-ui.empty-state>{{ __('ui.quiz_empty') }}</x-ui.empty-state>
                    @endforelse
                    @if ($allQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $allQuizzes,
                            'pageName' => 'allPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                        ])
                    @endif
                </section>
            @else
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ __('ui.quiz_your_quizzes') }}</h2>
                        <button type="button" wire:click="showMyQuizzes"
                            class="text-sm font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_view_all') }}</button>
                    </div>
                    @forelse ($ownQuizzes as $quiz)
                        @include('livewire.quiz.partials.card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-ui.empty-state>{{ __('ui.quiz_empty') }}</x-ui.empty-state>
                    @endforelse
                    @if ($ownQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $ownQuizzes,
                            'pageName' => 'ownPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                            'sticky' => true,
                        ])
                    @endif
                </section>
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ __('ui.quiz_popular') }}</h2>
                        <button type="button" wire:click="showAllQuizzes"
                            class="text-sm font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_view_all') }}</button>
                    </div>
                    @forelse ($popularQuizzes as $quiz)
                        @include('livewire.quiz.partials.card', [
                            'quiz' => $quiz,
                            'playerCount' => (int) $quiz->player_count,
                        ])
                    @empty
                        <x-ui.empty-state>{{ __('ui.quiz_popular_empty') }}</x-ui.empty-state>
                    @endforelse
                    @if ($popularQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $popularQuizzes,
                            'pageName' => 'popularPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                            'sticky' => true,
                            'nextPageAction' => 'nextPopularPage',
                        ])
                    @endif
                </section>
            @endif
