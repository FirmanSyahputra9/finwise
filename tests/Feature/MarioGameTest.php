<?php

use App\Livewire\Games\Mario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('registers Mario under its established Livewire name', function () {
    expect(app('livewire.finder')->normalizeName(Mario::class))->toBe('mario');
});

it('lists the Mario game in More and opens it inside the game layout', function () {
    $this->actingAs(User::factory()->create());

    $marioPage = $this->get(route('mario'))
        ->assertOk()
        ->assertSee('app-shell relative mx-auto min-h-dvh max-w-[430px] bg-main shadow-xl', false)
        ->assertSee('game-loading-screen', false)
        ->assertSee('data-game-launch="false"', false)
        ->assertSee("dataset.gameLaunch !== 'true'", false)
        ->assertSee('class="game-loader-1-progress"', false)
        ->assertSee('data-game-loader-variant="1"', false)
        ->assertSee('data-game-loader-variant="2"', false)
        ->assertSee('data-game-loader-variant="3"', false)
        ->assertSee("gameLoaderStyle: ['1', '2', '3']", false)
        ->assertDontSee('game-loader-spinner', false)
        ->assertSee('games/audio/game-loader-sound.mp4', false)
        ->assertSee('games/audio/game-loader-sound-2.mp4', false)
        ->assertSee('games/audio/game-loader-sound-3.mp4', false)
        ->assertSee('audioSources[loaderStyle]', false)
        ->assertSee('data-src-classic=', false)
        ->assertSee('data-src-orbit=', false)
        ->assertSee('data-src-progress=', false)
        ->assertSee('gameLoaderSound === true', false)
        ->assertSee('gameLoaderAnimated: false', false)
        ->assertSee('appearance.gameLoaderAnimated !== true', false)
        ->assertSee("window.addEventListener('load', hideImmediately", false)
        ->assertSee('game-loader-classic-hold', false)
        ->assertSee('updateProgress()', false)
        ->assertSee('window.requestAnimationFrame(updateProgress)', false)
        ->assertDontSee('gameLoaderEnabled', false)
        ->assertSee("audio.addEventListener('ended'", false)
        ->assertSee('wire:id="', false)
        ->assertSee('livewire.js', false)
        ->assertSee('data-update-uri=', false)
        ->assertSee('wire:click="startGame"', false)
        ->assertSee('game-mode-shell mario-viewport flex h-dvh flex-col overflow-hidden text-white', false)
        ->assertSee('mario-menu-header', false)
        ->assertDontSee('<iframe', false)
        ->assertSee(__('ui.sudoku_exit_app'))
        ->assertSee('game-bottom-nav', false);

    expect(substr_count($marioPage->getContent(), '<main'))->toBe(1);

    $this->get(route('more'))
        ->assertOk()
        ->assertDontSee('class="game-loader"', false)
        ->assertSee(route('mario'))
        ->assertSee('data-game-icon="mario"', false)
        ->assertSee('data-game-icon="sudoku"', false)
        ->assertSee('game-launch-icon-tile', false)
        ->assertSee('game-launch-icon-tile', false)
        ->assertSee('launchGame($event)', false)
        ->assertSee("gameLoaderStyle || '1'", false)
        ->assertSee("this.launchCard.phase = 'exit'", false)
        ->assertSee("launchCard && launchCard.phase === 'exit'", false)
        ->assertSee('}, 2000);', false)
        ->assertSee('launch-game-icon-exit', false)
        ->assertDontSee('launch-orbit-target', false)
        ->assertDontSee('launch-progress-target', false)
        ->assertSee("searchParams.set('game_launch', '1')", false)
        ->assertSee("searchParams.set('game_icon', link.dataset.gameIcon)", false)
        ->assertSee("searchParams.set('game_loader_style', loaderStyle)", false)
        ->assertSee(__('ui.mario_game'));

    expect(file_get_contents(resource_path('css/games/shell.css')))
        ->toContain('width: 96px; height: 96px')
        ->toContain('.launch-game-icon-exit { animation: launch-game-icon-exit .22s ease-in forwards; }')
        ->toContain('.game-loading-screen:not([data-loader-synced="true"]) .game-loader-variant')
        ->toContain('html[data-game-loader-animated="false"] .game-loading-launch-icon { animation: none; }')
        ->toContain('display: none !important')
        ->toContain('animation-iteration-count: 1 !important; animation-fill-mode: forwards !important;')
        ->toContain('.game-loader-classic-hold .game-loader-variant[data-game-loader-variant="3"] .record')
        ->toContain('.game-loader-progress-complete .game-loader-1-bar')
        ->toContain('game-loading-progress-icon-arrive 650ms')
        ->toContain('--game-loading-icon-target-top: calc(50% - 68px)')
        ->toContain('z-index: var(--z-index-game-loading-icon); visibility: visible; opacity: 1; width: 48px; height: 48px;')
        ->toContain('.launch-game-overlay { background: var(--app-shell-background); }')
        ->toContain('.game-launch-icon-tile { border-radius: 14px; background: var(--color-mint); }')
        ->toContain('.game-launch-icon-tile, .game-loading-launch-icon img { width: 100%; height: 100%; }')
        ->toContain('.game-launch-icon-tile, .game-loading-screen { overflow: hidden; }')
        ->toContain('.game-panel, .game-launch-icon-tile, .launch-game-overlay,')
        ->toContain('game-loading-launch-icon-arrive')
        ->toContain('html[data-game-loader-style="2"] .game-loading-launch-icon { animation: game-loading-orbit-icon-arrive')
        ->toContain('html[data-game-loader-style="3"] .game-loading-launch-icon { display: none !important; }')
        ->toContain('html[data-game-loader-animated="false"][data-game-loader-style="1"] .game-loading-launch-icon { top: var(--game-loading-icon-target-top);')
        ->toContain('@keyframes game-loading-orbit-icon-arrive')
        ->not->toContain('launch-game-icon-flight-active');

    $this->get(route('mario', ['game_launch' => '1', 'game_icon' => 'mario', 'game_loader_style' => '3']))
        ->assertOk()
        ->assertSee('class="game-loading-launch-icon"', false)
        ->assertSee('data-game-loader-variant="3"', false)
        ->assertSee("const cycleDurationMs = { '1': 3200, '2': 1200, '3': 3000 }", false)
        ->assertSee('Math.floor(3000 / cycleDurationMs) * cycleDurationMs', false)
        ->assertSee('hideWhenReady()', false)
        ->assertDontSee('window.setTimeout(hide, 12000)', false)
        ->assertSee("searchParams.delete('game_icon')", false);

    $this->get(route('mario', ['game_launch' => '1', 'game_icon' => 'mario', 'game_loader_style' => '1']))
        ->assertOk()
        ->assertSee('class="game-loading-launch-icon"', false)
        ->assertSee('data-game-loader-variant="1"', false)
        ->assertSee('data-src-progress=', false);

    $this->get(route('mario', ['game_launch' => '1', 'game_icon' => 'unknown']))
        ->assertOk()
        ->assertSee('game-launch-icon-tile grid place-items-center', false)
        ->assertSee('M6 12h4m-2-2v4m6-2h.01M18 11h.01M5 7h14', false);

    expect(file_get_contents(resource_path('views/components/game/loader-2.blade.php')))
        ->toContain('var(--color-main)')
        ->and(file_get_contents(resource_path('views/components/game/loader-1.blade.php')))
        ->toContain('game-loader-1-bar')
        ->toContain('animation: game-loader-1-outline 3.2s ease forwards')
        ->not->toContain('infinite')
        ->and(file_get_contents(resource_path('views/components/game/loader-3.blade.php')))
        ->toContain('var(--color-main)');

    expect(file_get_contents(resource_path('views/components/game/loader-2.blade.php')))
        ->toContain('var(--color-main)')
        ->and(file_get_contents(resource_path('views/components/game/loader-1.blade.php')))
        ->toContain('game-loader-1-progress')
        ->and(file_get_contents(resource_path('views/components/game/loader-3.blade.php')))
        ->toContain('var(--color-main)');

    Livewire::test(Mario::class)
        ->call('startGame')
        ->assertSet('gameStarted', true)
        ->assertDontSee('href="'.route('more').'"', false)
        ->assertSee('<canvas', false)
        ->assertSee('id="score-value"', false)
        ->assertSee('id="audio-icon"', false)
        ->assertDispatched('mario-game-started');
});

it('supports WASD as aliases for Mario movement and jump keys', function () {
    $source = file_get_contents(resource_path('js/features/games/mario-game.js'));

    expect($source)
        ->toContain("e.code === 'KeyW'")
        ->toContain("e.code === 'KeyA'")
        ->toContain("e.code === 'KeyD'")
        ->toContain("e.key === 'ArrowUp'")
        ->toContain("e.key === 'ArrowLeft'")
        ->toContain("e.key === 'ArrowRight'");
});

it('records completed scores and displays the Mario leaderboard', function () {
    $player = User::factory()->create(['name' => 'Pemain Mario']);

    $component = Livewire::actingAs($player)
        ->test(Mario::class)
        ->call('startGame')
        ->call('saveScore', 350)
        ->assertSet('scoreSaved', true);

    $component->call('saveScore', 900)->assertForbidden();

    $this->assertDatabaseHas('mario_scores', ['user_id' => $player->id, 'score' => 350]);

    $otherPlayer = User::factory()->create(['name' => 'Pemain Lain']);
    DB::table('mario_scores')->insert([
        ['user_id' => $player->id, 'score' => 400, 'created_at' => now(), 'updated_at' => now()],
        ['user_id' => $otherPlayer->id, 'score' => 600, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $ranking = Livewire::actingAs($player)
        ->test(Mario::class)
        ->call('showRanking')
        ->assertSee(__('ui.mario_best_single'))
        ->assertSee(__('ui.mario_cumulative'))
        ->assertSee('wire:click="goHome"', false)
        ->assertSet('rankingType', 'single')
        ->assertSeeInOrder(['Pemain Lain', 'Pemain Mario'])
        ->assertSee('600');

    $ranking->call('selectRanking', 'cumulative')
        ->assertSet('rankingType', 'cumulative')
        ->assertSeeInOrder(['Pemain Mario', 'Pemain Lain'])
        ->assertSee('750');
});

it('requires authentication to open the Mario game', function () {
    $this->get(route('mario'))->assertRedirect(route('login'));
});
