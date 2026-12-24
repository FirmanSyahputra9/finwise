<?php

use App\Livewire\Games\Sudoku;
use App\Models\User;
use App\Services\SudokuPuzzleGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('registers Sudoku under its established Livewire name', function () {
    expect(app('livewire.finder')->normalizeName(Sudoku::class))->toBe('sudoku');
});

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

it('shows the Sudoku exit button that opens More', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(Sudoku::class)
        ->assertSee('href="'.route('more').'"', false)
        ->assertSee('aria-label="'.__('ui.sudoku_exit_app').'"', false);
});

it('keeps Sudoku internal navigation while hiding the exit button outside its home screen', function () {
    Livewire::actingAs(User::factory()->create())->test(Sudoku::class)
        ->call('startGame', 'easy')
        ->assertSee('wire:click="goHome"', false)
        ->assertDontSee('wire:click="exitToMore"', false)
        ->assertDontSee('href="'.route('more').'"', false);
});

it('pauses Sudoku elapsed time when leaving and resumes from the saved duration', function () {
    $player = User::factory()->create();
    $now = now();
    $puzzle = array_fill(0, 81, 0);
    $solution = array_fill(0, 81, 1);
    $gameId = DB::table('sudoku_games')->insertGetId([
        'user_id' => $player->id,
        'difficulty' => 'easy',
        'puzzle' => json_encode($puzzle),
        'solution' => json_encode($solution),
        'board' => json_encode($puzzle),
        'status' => 'playing',
        'started_at' => $now,
        'active_since' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    Carbon::setTestNow($now->copy()->addSeconds(90));
    $game = Livewire::actingAs($player)->test(Sudoku::class)->call('resumeGame')->call('goHome');

    expect(DB::table('sudoku_games')->where('id', $gameId)->value('elapsed_seconds'))->toBe(90)
        ->and(DB::table('sudoku_games')->where('id', $gameId)->value('active_since'))->toBeNull();

    Carbon::setTestNow($now->copy()->addSeconds(1890));
    $game->call('resumeGame')
        ->assertSee('window.setInterval(() => this.elapsedSeconds++, 1000)', false)
        ->assertSee('sudoku-elapsed-'.$gameId.'-playing', false);
    Carbon::setTestNow($now->copy()->addSeconds(1925));
    $game->call('selectCell', 0)->assertSee('02:05');
    Carbon::setTestNow();
});

it('keeps completed scores but replaces a user’s old unfinished games when starting a new one', function () {
    $player = User::factory()->create();
    $otherPlayer = User::factory()->create();
    $puzzle = array_fill(0, 81, 0);
    $solution = array_fill(0, 81, 1);
    $insertGame = function (int $userId, string $status) use ($puzzle, $solution): int {
        return DB::table('sudoku_games')->insertGetId([
            'user_id' => $userId,
            'difficulty' => 'easy',
            'puzzle' => json_encode($puzzle),
            'solution' => json_encode($solution),
            'board' => json_encode($puzzle),
            'status' => $status,
            'score' => $status === 'completed' ? 100 : 0,
            'started_at' => now(),
            'completed_at' => $status === 'completed' ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    };
    $insertGame($player->id, 'playing');
    $insertGame($player->id, 'abandoned');
    $insertGame($player->id, 'completed');
    $otherAbandonedId = $insertGame($otherPlayer->id, 'abandoned');

    $generator = Mockery::mock(SudokuPuzzleGenerator::class);
    $generator->shouldReceive('generate')->once()->with(9, 3, 3, 34)->andReturn(['puzzle' => $puzzle, 'solution' => $solution]);
    app()->instance(SudokuPuzzleGenerator::class, $generator);

    Livewire::actingAs($player)
        ->test(Sudoku::class)
        ->call('startGame', 'easy')
        ->assertSet('screen', 'game');

    expect(DB::table('sudoku_games')->where('user_id', $player->id)->orderBy('id')->pluck('status')->all())
        ->toBe(['completed', 'playing'])
        ->and(DB::table('sudoku_games')->where('id', $otherAbandonedId)->exists())->toBeTrue();
});

it('does not resume abandoned Sudoku rows and keeps them scoped until the owner starts a new game', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $puzzle = array_fill(0, 81, 0);
    $solution = array_fill(0, 81, 1);
    $insertGame = function (int $userId, string $status) use ($puzzle, $solution): int {
        return DB::table('sudoku_games')->insertGetId([
            'user_id' => $userId,
            'difficulty' => 'easy',
            'puzzle' => json_encode($puzzle),
            'solution' => json_encode($solution),
            'board' => json_encode($puzzle),
            'status' => $status,
            'score' => $status === 'completed' ? 100 : 0,
            'started_at' => now(),
            'completed_at' => $status === 'completed' ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    };
    $abandonedId = $insertGame($user->id, 'abandoned');
    $completedId = $insertGame($user->id, 'completed');
    $otherAbandonedId = $insertGame($otherUser->id, 'abandoned');

    Livewire::actingAs($user)->test(Sudoku::class)
        ->assertSet('gameId', $completedId)
        ->assertSet('screen', 'home');

    expect(DB::table('sudoku_games')->where('id', $abandonedId)->exists())->toBeTrue()
        ->and(DB::table('sudoku_games')->where('id', $otherAbandonedId)->exists())->toBeTrue()
        ->and(DB::table('sudoku_games')->where('id', $completedId)->exists())->toBeTrue();
});
