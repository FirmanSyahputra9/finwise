<?php

use App\Livewire\Mario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('lists the Mario game in More and opens it inside the game layout', function () {
    $this->actingAs(User::factory()->create());

    $marioPage = $this->get(route('mario'))
        ->assertOk()
        ->assertSee('app-shell relative mx-auto min-h-dvh max-w-[430px] bg-main shadow-xl', false)
        ->assertSee('game-loading-screen', false)
        ->assertSee('data-game-launch="false"', false)
        ->assertSee("dataset.gameLaunch !== 'true'", false)
        ->assertSee('class="game-loader"', false)
        ->assertSee('data-game-loader-variant="1"', false)
        ->assertSee('data-game-loader-variant="2"', false)
        ->assertSee('data-game-loader-variant="3"', false)
        ->assertSee("gameLoaderStyle: ['1', '2', '3']", false)
        ->assertSee('animation: ph1 3s ease infinite', false)
        ->assertDontSee('game-loader-spinner', false)
        ->assertSee('games/audio/game-loader-sound.mp4', false)
        ->assertSee('data-src=', false)
        ->assertSee('gameLoaderSound === true', false)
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
        ->assertSee('launchGame($event)', false)
        ->assertSee("searchParams.set('game_launch', '1')", false)
        ->assertSee(__('ui.mario_game'));

    Livewire::test(Mario::class)
        ->call('startGame')
        ->assertSet('gameStarted', true)
        ->assertSee('<canvas', false)
        ->assertSee('id="score-value"', false)
        ->assertSee('id="audio-icon"', false)
        ->assertDispatched('mario-game-started');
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
