<?php

use App\Livewire\Sudoku;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('switches between the best single game and cumulative Sudoku rankings', function () {
    $player = User::factory()->create(['name' => 'Pemain Sudoku']);
    $otherPlayer = User::factory()->create(['name' => 'Pemain Lain']);
    $completedAt = now();
    $game = fn (int $userId, int $score) => [
        'user_id' => $userId,
        'difficulty' => 'easy',
        'puzzle' => json_encode(array_fill(0, 81, 0)),
        'solution' => json_encode(array_fill(0, 81, 1)),
        'board' => json_encode(array_fill(0, 81, 1)),
        'status' => 'completed',
        'score' => $score,
        'started_at' => $completedAt,
        'completed_at' => $completedAt,
        'created_at' => $completedAt,
        'updated_at' => $completedAt,
    ];
    DB::table('sudoku_games')->insert([
        $game($player->id, 400),
        $game($player->id, 300),
        $game($otherPlayer->id, 600),
    ]);

    $ranking = Livewire::actingAs($player)
        ->test(Sudoku::class)
        ->call('showRanking')
        ->assertSet('rankingType', 'single')
        ->assertSee('wire:click="goHome"', false)
        ->assertSee(__('ui.sudoku_best_score'))
        ->assertSee(__('ui.sudoku_total_score'))
        ->assertSeeInOrder(['Pemain Lain', 'Pemain Sudoku'])
        ->assertSee('600')
        ->assertSee('400');

    $ranking->call('selectRanking', 'cumulative')
        ->assertSet('rankingType', 'cumulative')
        ->assertSeeInOrder(['Pemain Sudoku', 'Pemain Lain'])
        ->assertSee('700')
        ->assertSee('600');

    $ranking->call('showRanking')->assertSet('rankingType', 'single');
});

it('rejects invalid Sudoku ranking modes', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Sudoku::class)
        ->call('showRanking')
        ->call('selectRanking', 'invalid')
        ->assertForbidden();
});
