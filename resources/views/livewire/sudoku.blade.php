<div class="game-mode-shell text-white {{ in_array($screen, ['game', 'tutorial'], true) ? 'h-dvh overflow-hidden' : 'min-h-dvh pb-24' }}">
    <div wire:loading.flex wire:target="startGame" class="fixed inset-0 z-[100] flex-col items-center justify-center bg-[#071c22]/95 text-center" role="status" aria-live="polite">
        <span class="app-spinner size-10 border-white/30 border-t-white"></span>
        <p class="mt-4 text-sm font-medium">{{ __('ui.sudoku_loading') }}</p>
    </div>

    <header class="mx-auto flex max-w-[430px] items-center justify-between gap-3 px-4 py-3">
        @if ($screen === 'tutorial')
            <span class="w-10"></span>
        @elseif (in_array($screen, ['game', 'ranking', 'help'], true))
            <button type="button" wire:click="goHome" aria-label="{{ __('ui.sudoku_back_home') }}" title="{{ __('ui.sudoku_back_home') }}" class="grid size-10 place-items-center rounded-full border border-white/20 text-white/80"><x-icon name="back" class="size-5" /></button>
        @else
            <a href="{{ route('more') }}" aria-label="{{ __('ui.sudoku_exit_app') }}" title="{{ __('ui.sudoku_exit_app') }}" class="grid size-10 place-items-center rounded-full border border-white/20 text-white/80"><x-icon name="logout" class="size-5" /></a>
        @endif
        <div class="flex items-center gap-2 font-semibold tracking-wide"><x-icon name="sudoku" class="size-5 text-mint" />{{ __('ui.sudoku_title') }}</div>
        @if ($screen === 'home')
            <button type="button" wire:click="showHelp" aria-label="{{ __('ui.sudoku_help') }}" title="{{ __('ui.sudoku_help') }}" class="grid size-10 place-items-center rounded-full border border-white/20 text-white/80"><x-icon name="help" class="size-5" /></button>
        @else
            <span class="w-10"></span>
        @endif
    </header>

    <main class="mx-auto max-w-[430px] px-4 {{ in_array($screen, ['game', 'tutorial'], true) ? 'overflow-hidden pb-4' : 'space-y-4 pb-28' }}">
        @if ($screen === 'home')
            <section class="game-panel overflow-hidden rounded-3xl p-5 sm:p-7">
                <div class="mx-auto grid size-16 place-items-center rounded-2xl bg-mint text-dark"><x-icon name="sudoku" class="size-8" /></div>
                <h1 class="mt-4 text-center text-2xl font-bold text-dark">{{ __('ui.sudoku_title') }}</h1>
                <p class="mt-2 text-center text-sm text-dark/60">{{ __('ui.sudoku_subtitle') }}</p>
                <button type="button" wire:click="showDifficulty" class="btn mt-5 w-full">{{ __('ui.sudoku_start') }}</button>
                @if ($game?->status === 'playing')
                    <button type="button" wire:click="resumeGame" class="sudoku-resume-button mt-2 w-full rounded-full px-4 py-3 text-sm font-semibold shadow-md transition">{{ __('ui.sudoku_resume') }} · {{ __('ui.sudoku_'.$game->difficulty) }}</button>
                @elseif ($game?->status === 'completed')
                    <p class="mt-3 text-center text-xs text-dark/60">{{ __('ui.sudoku_your_score') }}: <strong class="text-dark">{{ number_format($game->score) }}</strong></p>
                @endif
            </section>

        @elseif ($screen === 'ranking')
            <div class="grid grid-cols-2 gap-2 rounded-2xl bg-black/15 p-1" role="group" aria-label="{{ __('ui.sudoku_ranking') }}">
                <button type="button" wire:click="selectRanking('single')" aria-pressed="{{ $rankingType === 'single' ? 'true' : 'false' }}" class="rounded-xl px-3 py-2 text-xs font-semibold {{ $rankingType === 'single' ? 'bg-mint text-dark' : 'text-white/75' }}">{{ __('ui.sudoku_best_score') }}</button>
                <button type="button" wire:click="selectRanking('cumulative')" aria-pressed="{{ $rankingType === 'cumulative' ? 'true' : 'false' }}" class="rounded-xl px-3 py-2 text-xs font-semibold {{ $rankingType === 'cumulative' ? 'bg-mint text-dark' : 'text-white/75' }}">{{ __('ui.sudoku_total_score') }}</button>
            </div>
            <section class="game-panel rounded-3xl p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <h1 class="font-semibold text-dark">{{ __('ui.sudoku_ranking') }}</h1>
                    @if ($playerRank !== false)
                        <span class="rounded-full bg-mint px-3 py-1 text-xs font-semibold text-dark">#{{ $playerRank + 1 }}</span>
                    @endif
                </div>
                @if ($leaderboard->isEmpty())
                    <p class="mt-3 text-sm text-dark/60">{{ __('ui.sudoku_no_players') }}</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[260px] border-collapse text-left text-xs">
                            <thead><tr class="border-b border-dark/10 text-dark/50"><th class="py-2 pr-2">{{ __('ui.sudoku_rank') }}</th><th class="py-2 pr-2">{{ __('ui.sudoku_player') }}</th>@if ($rankingType === 'cumulative')<th class="py-2 pr-2 text-right">{{ __('ui.sudoku_games_played') }}</th>@endif<th class="py-2 text-right">{{ __('ui.sudoku_points') }}</th></tr></thead>
                            <tbody>
                                @foreach ($leaderboard as $index => $player)
                                    <tr wire:key="sudoku-{{ $rankingType }}-rank-{{ $player->user_id }}" class="border-b border-dark/5 {{ (int) $player->user_id === (int) $currentUserId ? 'bg-mint/60 font-semibold' : '' }}">
                                        <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                        <td class="max-w-32 truncate py-2.5 pr-2">{{ $player->name }} @if ((int) $player->user_id === (int) $currentUserId)<span class="text-[10px] text-dark/50">({{ __('ui.sudoku_you') }})</span>@endif</td>
                                        @if ($rankingType === 'cumulative')<td class="py-2.5 pr-2 text-right tabular-nums">{{ number_format($player->games_played) }}</td>@endif
                                        <td class="py-2.5 text-right tabular-nums">{{ number_format($player->{$scoreColumn}) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif ($screen === 'help')
            <section class="game-panel rounded-3xl p-4 sm:p-5">
                <h1 class="font-semibold text-dark">{{ __('ui.sudoku_score_rules') }}</h1>
                <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                    @foreach ($difficultyOptions as $difficulty => $option)
                        <div class="rounded-xl bg-light p-3 text-dark"><strong>{{ __('ui.sudoku_'.$difficulty) }} · {{ $option['base_score'] }}</strong><span class="mt-1 block text-dark/60">{{ __('ui.sudoku_blank_target', ['count' => $option['blank_target']]) }}</span></div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs leading-relaxed text-dark/70">{{ __('ui.sudoku_score_rules_detail') }}</p>
            </section>

            <section class="game-panel rounded-3xl p-4 sm:p-5">
                <h2 class="font-semibold text-dark">{{ __('ui.sudoku_how_to_play') }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-dark/70">{{ __('ui.sudoku_tutorial_rule') }}</p>
                <button type="button" wire:click="startTutorial" class="btn mt-4 w-full">{{ __('ui.sudoku_tutorial_start') }}</button>
            </section>
        @elseif ($screen === 'tutorial')
            @php
                $selectedRow = $tutorialSelectedCell === null ? null : intdiv($tutorialSelectedCell, 9);
                $selectedColumn = $tutorialSelectedCell === null ? null : $tutorialSelectedCell % 9;
            @endphp
            <section class="game-panel rounded-3xl p-3 sm:p-4">
                <div class="flex items-center justify-between gap-3">
                    <h1 class="font-semibold text-dark">{{ __('ui.sudoku_tutorial_title') }}</h1>
                    <span class="rounded-full bg-mint px-3 py-1 text-xs font-semibold text-dark">{{ __('ui.sudoku_tutorial_round', ['round' => $tutorialRound]) }}</span>
                </div>
                <div role="status" aria-live="polite" class="relative z-20 mt-2 rounded-2xl border border-dark/10 bg-white p-3 shadow-lg">
                    @if ($tutorialStep === 1)
                        <p class="text-sm font-semibold text-dark">{{ __('ui.sudoku_tutorial_select_hint') }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-dark/70">{{ __('ui.sudoku_tutorial_select_reason') }}</p>
                    @elseif ($tutorialStep === 2)
                        <p class="text-sm font-semibold text-dark">{{ __('ui.sudoku_tutorial_answer_hint') }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-dark/70">{{ __('ui.sudoku_tutorial_answer_reason') }}</p>
                        @if ($tutorialWrong)
                            <p class="mt-2 rounded-lg bg-rose-50 px-2 py-1.5 text-xs font-semibold text-rose-700">{{ __('ui.sudoku_tutorial_wrong') }}</p>
                        @endif
                    @elseif ($tutorialStep === 3 && $tutorialSelectedCell !== null)
                        @php $tutorialAnswer = $tutorialAnswers[$tutorialSelectedCell]; @endphp
                        <p class="text-sm font-semibold text-emerald-800">{{ __('ui.sudoku_tutorial_correct', ['number' => $tutorialAnswer]) }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-dark/70">{{ __('ui.sudoku_tutorial_correct_reason', ['number' => $tutorialAnswer]) }}</p>
                    @else
                        <p class="text-sm font-semibold text-dark">{{ __('ui.sudoku_tutorial_complete_title') }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-dark/70">{{ __('ui.sudoku_tutorial_complete_reason') }}</p>
                    @endif
                </div>

                <div role="group" aria-label="{{ __('ui.sudoku_board') }}" style="width: min(100%, calc(100dvh - 400px)); grid-template-columns: repeat(9, minmax(0, 1fr));" class="mx-auto mt-2 grid aspect-square overflow-hidden rounded-xl border-2 border-dark bg-dark">
                    @foreach ($tutorialBoard as $index => $value)
                        @php
                            $row = intdiv($index, 9);
                            $column = $index % 9;
                            $isTutorialEmpty = in_array($index, [8, 17, 26], true);
                            $canSelect = $tutorialStep === 1 && $isTutorialEmpty && $value === 0;
                            $isSelected = $tutorialSelectedCell === $index;
                            $focusLine = $tutorialStep === 3 && $selectedRow !== null && ($row === $selectedRow || $column === $selectedColumn);
                            $cellBorder = ($column + 1) % 3 === 0 && $column < 8 ? 'sudoku-set-right' : ($column < 8 ? 'sudoku-cell-right' : '');
                            $rowBorder = ($row + 1) % 3 === 0 && $row < 8 ? 'sudoku-set-bottom' : ($row < 8 ? 'sudoku-cell-bottom' : '');
                            $cellTone = $isSelected ? 'z-10 bg-mint text-dark ring-4 ring-inset ring-nav' : ($focusLine ? 'bg-cyan-100 text-dark' : ($canSelect ? 'z-10 bg-white text-dark ring-4 ring-inset ring-amber-400' : ($value === 0 ? 'bg-white text-dark' : 'bg-light text-dark')));
                        @endphp
                        <button type="button" wire:key="tutorial-cell-{{ $index }}" wire:click="tutorialSelectCell({{ $index }})" aria-label="{{ __('ui.sudoku_cell_label', ['row' => $row + 1, 'column' => $column + 1, 'value' => $value ?: __('ui.sudoku_cell_empty')]) }}" @disabled(! $canSelect) style="font-size: .8rem;" class="sudoku-cell {{ $cellBorder }} {{ $rowBorder }} {{ $cellTone }} grid min-h-0 min-w-0 place-items-center font-semibold disabled:cursor-default">{{ $value ?: '' }}</button>
                    @endforeach
                </div>

                @if ($tutorialStep === 2)
                    <div class="mx-auto mt-2 grid max-w-[330px] grid-cols-3 gap-2" role="group" aria-label="{{ __('ui.sudoku_tutorial_choices') }}">
                        @foreach ($tutorialChoices as $choice)
                            <button type="button" wire:key="tutorial-choice-{{ $choice }}" wire:click="tutorialEnterNumber({{ $choice }})" class="grid h-11 place-items-center rounded-xl bg-light text-lg font-bold text-dark hover:bg-mint">{{ $choice }}</button>
                        @endforeach
                    </div>
                @elseif ($tutorialStep === 3)
                    <button type="button" wire:click="continueTutorial" class="btn mx-auto mt-2 block w-full max-w-[330px] py-2">{{ __('ui.sudoku_tutorial_next') }}</button>
                @elseif ($tutorialStep === 4)
                    <button type="button" wire:click="finishTutorial" class="btn mx-auto mt-2 block w-full max-w-[330px] py-2">{{ __('ui.sudoku_tutorial_done') }}</button>
                @endif

                @if ($tutorialStep < 4)
                    <button type="button" wire:click="finishTutorial" class="mx-auto mt-2 block px-3 py-1 text-xs font-medium text-dark/55">{{ __('ui.sudoku_tutorial_skip') }}</button>
                @endif
            </section>
        @elseif ($screen === 'difficulty')
            <section class="game-panel rounded-3xl p-4 sm:p-5">
                <button type="button" wire:click="goHome" aria-label="{{ __('ui.sudoku_back_home') }}" title="{{ __('ui.sudoku_back_home') }}" class="mb-4 grid size-10 place-items-center rounded-full border border-dark/15 text-nav"><x-icon name="back" class="size-5" /></button>
                <h1 class="text-lg font-bold text-dark">{{ __('ui.sudoku_choose_difficulty') }}</h1>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach ($difficultyOptions as $difficulty => $option)
                        <button type="button" wire:click="startGame('{{ $difficulty }}')" @if($game?->status === 'playing') data-confirm="{{ __('ui.sudoku_new_game_confirm') }}" @endif class="rounded-2xl bg-light px-3 py-4 text-left transition hover:bg-mint">
                            <span class="block font-semibold text-dark">{{ __('ui.sudoku_'.$difficulty) }}</span>
                            <span class="mt-1 block text-xs text-dark/60">{{ __('ui.sudoku_blank_target', ['count' => $option['blank_target']]) }} · {{ $option['base_score'] }} {{ __('ui.sudoku_points') }}</span>
                        </button>
                    @endforeach
                </div>
            </section>
        @elseif ($screen === 'game' && $game)
            <section class="game-panel rounded-3xl p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h1 class="font-semibold text-dark">{{ __('ui.sudoku_'.$game->difficulty) }}</h1>
                        <p class="text-xs text-dark/60">{{ __('ui.sudoku_mistakes') }}: {{ $game->mistakes }} · {{ __('ui.sudoku_elapsed') }}:
                            <span wire:key="sudoku-elapsed-{{ $game->id }}-{{ $game->status }}" x-data="{ elapsedSeconds: {{ $elapsedSeconds }}, timer: null, active: @js($game->status === 'playing' && $screen === 'game'), init() { if (this.active) this.timer = window.setInterval(() => this.elapsedSeconds++, 1000) }, destroy() { if (this.timer) window.clearInterval(this.timer) }, format() { return String(Math.floor(this.elapsedSeconds / 60)).padStart(2, '0') + ':' + String(this.elapsedSeconds % 60).padStart(2, '0') } }" x-text="format()">{{ sprintf('%02d:%02d', intdiv($elapsedSeconds, 60), $elapsedSeconds % 60) }}</span>
                        </p>
                    </div>
                    @if ($game->status === 'completed')
                        <div class="text-right"><p class="text-xs text-dark/60">{{ __('ui.sudoku_your_score') }}</p><p class="text-xl font-bold text-dark">{{ number_format($game->score) }}</p></div>
                    @endif
                </div>

                @if ($notice !== '')
                    <p role="status" aria-live="polite" class="mt-3 rounded-xl {{ $game->status === 'completed' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }} px-3 py-2 text-sm">{{ $notice }}</p>
                @endif

                <p class="mt-3 text-xs text-dark/60">{{ __('ui.sudoku_select_cell') }}</p>
                @php
                    $selectedValue = $selectedCell === null ? 0 : (int) ($game->board[$selectedCell] ?? 0);
                @endphp
                <div role="group" aria-label="{{ __('ui.sudoku_board') }}" style="width: min(100%, calc(100dvh - 360px)); grid-template-columns: repeat({{ $game->grid_size }}, minmax(0, 1fr));" class="sudoku-board mx-auto mt-3 grid aspect-square overflow-hidden rounded-xl border-2 border-dark bg-dark">
                    @foreach ($game->board as $index => $value)
                        @php
                            $size = (int) $game->grid_size;
                            $row = intdiv($index, $size);
                            $column = $index % $size;
                            $fixed = $game->puzzle[$index] !== 0;
                            $focusLine = $selectedCell !== null
                                && ($row === intdiv($selectedCell, $size) || $column === $selectedCell % $size);
                            $sameValue = $selectedValue !== 0 && (int) $value === $selectedValue;
                            $cellBorder = ($column + 1) % $game->box_columns === 0 && $column < $size - 1
                                ? 'sudoku-set-right'
                                : ($column < $size - 1 ? 'sudoku-cell-right' : '');
                            $rowBorder = ($row + 1) % $game->box_rows === 0 && $row < $size - 1
                                ? 'sudoku-set-bottom'
                                : ($row < $size - 1 ? 'sudoku-cell-bottom' : '');
                            $cellState = $selectedCell === $index
                                ? 'bg-mint ring-2 ring-inset ring-nav'
                                : ($sameValue ? 'sudoku-cell-same-value' : ($focusLine ? 'sudoku-cell-focus-line' : ($fixed ? 'bg-light text-dark' : 'bg-white text-blue')));
                            $cellFontSize = $size >= 16 ? '0.7rem' : ($size >= 12 ? '0.875rem' : '1.125rem');
                        @endphp
                        <button type="button" wire:key="sudoku-cell-{{ $index }}" wire:click="selectCell({{ $index }})" aria-label="{{ __('ui.sudoku_cell_label', ['row' => $row + 1, 'column' => $column + 1, 'value' => $value ? $symbols[$value] : __('ui.sudoku_cell_empty')]) }}" aria-pressed="{{ $selectedCell === $index ? 'true' : 'false' }}" @disabled($game->status !== 'playing') style="font-size: {{ $cellFontSize }};" class="sudoku-cell {{ $cellBorder }} {{ $rowBorder }} {{ $cellState }} grid min-h-0 min-w-0 place-items-center font-semibold disabled:cursor-default">{{ $symbols[$value] }}</button>
                    @endforeach
                </div>

                @if ($game->status === 'playing')
                    <div class="mt-3" role="group" aria-label="{{ __('ui.sudoku_enter_number') }}">
                        <div style="grid-template-columns: repeat({{ min($game->grid_size, 9) }}, minmax(0, 1fr));" class="grid gap-1.5">
                            @foreach (range(1, $game->grid_size) as $number)
                                <button type="button" wire:click="enterNumber({{ $number }})" @disabled(in_array($number, $disabledNumbers, true)) class="grid aspect-square place-items-center rounded-lg bg-light text-sm font-semibold text-dark hover:bg-mint disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-light">{{ $symbols[$number] }}</button>
                            @endforeach
                        </div>
                        <button type="button" wire:click="clearCell" class="btn-soft mt-2 w-full py-2 text-sm">{{ __('ui.sudoku_erase') }}</button>
                    </div>
                @endif
            </section>
        @endif
    </main>

    @unless (in_array($screen, ['game', 'tutorial'], true))
        <nav aria-label="{{ __('ui.sudoku_title') }}" class="game-bottom-nav fixed inset-x-0 bottom-0 z-40 mx-auto flex h-16 max-w-[430px] items-center justify-around gap-2 px-3">
            <button type="button" wire:click="goHome" aria-label="{{ __('ui.sudoku_home') }}" title="{{ __('ui.sudoku_home') }}" aria-current="{{ $screen === 'home' ? 'page' : 'false' }}" class="game-nav-item"><x-icon name="home" class="size-5" /></button>
            @if ($screen === 'home')
                <button type="button" wire:click="showRanking" aria-label="{{ __('ui.sudoku_ranking') }}" title="{{ __('ui.sudoku_ranking') }}" class="game-nav-item"><x-icon name="trophy" class="size-5" /></button>
            @elseif ($screen === 'ranking')
                <span aria-label="{{ __('ui.sudoku_ranking') }}" title="{{ __('ui.sudoku_ranking') }}" aria-current="page" class="game-nav-item"><x-icon name="trophy" class="size-5" /></span>
            @elseif ($screen === 'help')
                <span aria-label="{{ __('ui.sudoku_help') }}" title="{{ __('ui.sudoku_help') }}" aria-current="page" class="game-nav-item"><x-icon name="help" class="size-5" /></span>
            @else
                <button type="button" wire:click="showDifficulty" aria-label="{{ __('ui.sudoku_choose_difficulty') }}" title="{{ __('ui.sudoku_choose_difficulty') }}" aria-current="{{ $screen === 'difficulty' ? 'page' : 'false' }}" class="game-nav-item"><x-icon name="levels" class="size-5" /></button>
            @endif
        </nav>
    @endunless
</div>
