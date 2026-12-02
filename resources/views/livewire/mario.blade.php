<div id="mario-game" class="game-mode-shell mario-viewport flex h-dvh flex-col overflow-hidden text-white" style="--mario-bg:url('{{ asset('games/super-mario/images/bg.webp') }}')" data-asset-base="{{ asset('games/super-mario') }}" data-menu-url="{{ route('more') }}" data-audio-on="{{ __('ui.mario_music_on') }}" data-audio-off="{{ __('ui.mario_music_off') }}" data-score-label="{{ __('ui.mario_score') }}" data-lives-prefix="{{ __('ui.mario_lives_prefix') }}">
    @if (! $gameStarted)
        <header class="mario-menu-header mx-auto flex w-full max-w-[430px] shrink-0 items-center justify-between gap-3 border-b border-white/10 px-4 py-3 font-poppins backdrop-blur-xl">
            @if ($screen === 'ranking')
                <button type="button" wire:click="goHome" aria-label="{{ __('ui.sudoku_back_home') }}" title="{{ __('ui.sudoku_back_home') }}" class="grid size-10 shrink-0 place-items-center rounded-full border border-white/20 text-white/80"><x-icon name="back" class="size-5" /></button>
            @else
                <a href="{{ route('more') }}" aria-label="{{ __('ui.sudoku_exit_app') }}" title="{{ __('ui.sudoku_exit_app') }}" class="grid size-10 shrink-0 place-items-center rounded-full border border-white/20 text-white/80"><x-icon name="logout" class="size-5" /></a>
            @endif
            <div class="flex min-w-0 items-center gap-2 font-semibold tracking-wide"><x-icon name="gamepad" class="size-5 shrink-0 text-mint" /><span class="truncate">{{ __('ui.mario_game') }}</span></div>
            <span class="size-10 shrink-0" aria-hidden="true"></span>
        </header>
            <main class="mx-auto min-h-0 w-full max-w-[430px] flex-1 space-y-4 overflow-y-auto px-4 pb-28">
                @if ($screen === 'home')
                <section class="game-panel overflow-hidden rounded-3xl p-5 sm:p-7">
                    <div class="mx-auto grid size-16 place-items-center overflow-hidden rounded-2xl bg-mint"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt="" class="size-full object-cover"></div>
                    <h1 class="mt-4 text-center text-2xl font-bold text-dark">{{ __('ui.mario_game') }}</h1>
                    <p class="mt-2 text-center text-sm text-dark/60">{{ __('ui.mario_subtitle') }}</p>
                    <button type="button" wire:click="startGame" class="btn mt-5 w-full">{{ __('ui.mario_start') }}</button>
                </section>
                @else
                <div class="grid grid-cols-2 gap-2 rounded-2xl bg-black/15 p-1">
                    <button type="button" wire:click="selectRanking('single')" aria-pressed="{{ $rankingType === 'single' ? 'true' : 'false' }}" class="rounded-xl px-3 py-2 text-xs font-semibold {{ $rankingType === 'single' ? 'bg-mint text-dark' : 'text-white/75' }}">{{ __('ui.mario_best_single') }}</button>
                    <button type="button" wire:click="selectRanking('cumulative')" aria-pressed="{{ $rankingType === 'cumulative' ? 'true' : 'false' }}" class="rounded-xl px-3 py-2 text-xs font-semibold {{ $rankingType === 'cumulative' ? 'bg-mint text-dark' : 'text-white/75' }}">{{ __('ui.mario_cumulative') }}</button>
                </div>
                @if ($rankingType === 'single')
                    @php
                        $rankingTitle = __('ui.mario_best_single');
                        $rankingPlayers = $singleGameLeaderboard;
                        $playerRank = $singleGamePlayerRank;
                        $scoreColumn = 'best_score';
                        $rankingKey = 'single';
                    @endphp
                @else
                    @php
                        $rankingTitle = __('ui.mario_cumulative');
                        $rankingPlayers = $cumulativeLeaderboard;
                        $playerRank = $cumulativePlayerRank;
                        $scoreColumn = 'total_score';
                        $rankingKey = 'cumulative';
                    @endphp
                @endif
                <section class="game-panel rounded-3xl p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h1 class="font-semibold text-dark">{{ $rankingTitle }}</h1>
                        @if ($playerRank !== false)
                            <span class="rounded-full bg-mint px-3 py-1 text-xs font-semibold text-dark">#{{ $playerRank + 1 }}</span>
                        @endif
                    </div>
                    @if ($rankingPlayers->isEmpty())
                        <p class="mt-3 text-sm text-dark/60">{{ __('ui.mario_ranking_empty') }}</p>
                    @else
                        <div class="mt-3 overflow-x-auto">
                            <table class="w-full min-w-[260px] border-collapse text-left text-xs">
                                <thead><tr class="border-b border-dark/10 text-dark/50"><th class="py-2 pr-2">{{ __('ui.sudoku_rank') }}</th><th class="py-2 pr-2">{{ __('ui.sudoku_player') }}</th>@if ($rankingType === 'cumulative')<th class="py-2 pr-2 text-right">{{ __('ui.mario_games_played') }}</th>@endif<th class="py-2 text-right">{{ __('ui.sudoku_points') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($rankingPlayers as $index => $player)
                                        <tr wire:key="mario-{{ $rankingKey }}-rank-{{ $player->user_id }}" class="border-b border-dark/5 {{ (int) $player->user_id === (int) $currentUserId ? 'bg-mint/60 font-semibold' : '' }}">
                                            <td class="py-2.5 pr-2">{{ $index + 1 }}</td><td class="max-w-32 truncate py-2.5 pr-2">{{ $player->name }}</td>@if ($rankingType === 'cumulative')<td class="py-2.5 pr-2 text-right tabular-nums">{{ number_format($player->games_played) }}</td>@endif<td class="py-2.5 text-right tabular-nums">{{ number_format($player->{$scoreColumn}) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
                @endif
            </main>
            <nav aria-label="{{ __('ui.mario_game') }}" class="game-bottom-nav fixed inset-x-0 bottom-0 z-40 mx-auto flex h-16 max-w-[430px] items-center justify-around gap-2 px-3">
                <button type="button" wire:click="goHome" aria-label="{{ __('ui.sudoku_home') }}" title="{{ __('ui.sudoku_home') }}" aria-current="{{ $screen === 'home' ? 'page' : 'false' }}" class="game-nav-item"><x-icon name="home" class="size-5" /></button>
                @if ($screen === 'home')
                    <button type="button" wire:click="showRanking" aria-label="{{ __('ui.mario_ranking') }}" title="{{ __('ui.mario_ranking') }}" class="game-nav-item"><x-icon name="trophy" class="size-5" /></button>
                @else
                    <span aria-label="{{ __('ui.mario_ranking') }}" title="{{ __('ui.mario_ranking') }}" aria-current="page" class="game-nav-item"><x-icon name="trophy" class="size-5" /></span>
                @endif
            </nav>
    @else
        <a href="{{ route('more') }}" aria-label="{{ __('ui.sudoku_back_home') }}" class="mario-back absolute z-[110] grid size-10 place-items-center rounded-full bg-black/60 text-white ring-1 ring-white/25">
            <x-icon name="back" class="size-5" />
        </a>
        <div wire:ignore class="absolute inset-0">
            <canvas aria-label="{{ __('ui.mario_game') }}"></canvas>
            <div id="container" aria-live="polite">
                <div id="score" aria-label="{{ __('ui.mario_score') }} 0">
                    <svg class="score-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 14.8 8.7 21 9.6l-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3z" /></svg>
                    <span id="score-value">0</span>
                </div>
                <div id="lives"><img src="{{ asset('games/super-mario/images/icon.png') }}" alt="" id="liveicon"><p id="nofl"></p></div>
            </div>
            <button id="audio" type="button" aria-label="{{ __('ui.mario_music_on') }}" title="{{ __('ui.mario_music_on') }}" aria-pressed="false">
                <svg id="audio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5z" /><path class="audio-waves" d="M15.5 8.5a5 5 0 0 1 0 7m3-10a9 9 0 0 1 0 13" /></svg>
            </button>

            <div id="mobile-controls" class="hide-on-desktop" aria-label="{{ __('ui.mario_mobile_controls') }}">
                <div class="direction-buttons"><button id="btn-left" type="button" aria-label="{{ __('ui.mario_left') }}"><span><</span></button><button id="btn-right" type="button" aria-label="{{ __('ui.mario_right') }}"><span>></span></button></div>
                <div class="jump-button"><button id="btn-jump" type="button">{{ __('ui.mario_jump') }}</button></div>
            </div>

            <div id="gameover" role="dialog" aria-modal="true">
                <p>{{ __('ui.mario_game_over') }}</p>
                <div class="final-score-container"><p id="final-score"></p></div>
                <p id="restart">{{ __('ui.mario_restart_hint') }}</p>
                <button id="retry-btn" type="button" onclick="location.reload()">{{ __('ui.mario_play_again') }}</button>
            </div>

            <div id="pause-menu" role="dialog" aria-modal="true">
                <div class="pause-content">
                    <h2>{{ __('ui.mario_paused') }}</h2>
                    <button id="resume-btn" type="button">{{ __('ui.mario_resume') }}</button>
                    <button id="restart-btn" type="button" onclick="location.reload()">{{ __('ui.mario_restart') }}</button>
                    <button id="main-menu-btn" type="button">{{ __('ui.mario_to_menu') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
