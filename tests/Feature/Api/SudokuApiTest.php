<?php

use App\Models\SudokuGame;
use App\Models\User;
use App\Services\SudokuPuzzleGenerator;

function apiSudokuSolution(): array
{
    $solution = [];
    for ($row = 0; $row < 9; $row++) {
        for ($column = 0; $column < 9; $column++) {
            $solution[] = (($row * 3 + intdiv($row, 3) + $column) % 9) + 1;
        }
    }

    return $solution;
}

function apiSudokuGame(User $user, array $puzzle, array $board, array $solution, string $status = 'playing'): SudokuGame
{
    return SudokuGame::query()->create([
        'user_id' => $user->id,
        'difficulty' => 'easy',
        'puzzle' => $puzzle,
        'board' => $board,
        'solution' => $solution,
        'grid_size' => 9,
        'box_rows' => 3,
        'box_columns' => 3,
        'status' => $status,
        'mistakes' => 0,
        'score' => 0,
        'elapsed_seconds' => 0,
        'started_at' => now(),
        'active_since' => now(),
    ]);
}

it('returns a server-owned Sudoku game without exposing its solution', function () {
    $user = User::factory()->create();
    $solution = apiSudokuSolution();
    $puzzle = array_fill(0, 81, 0);
    $game = apiSudokuGame($user, $puzzle, $puzzle, $solution);

    $this->getJson('/api/v1/games/sudoku/current')->assertUnauthorized();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/games/sudoku/current')
        ->assertOk()
        ->assertJsonPath('data.id', $game->id)
        ->assertJsonPath('data.status', 'playing')
        ->assertJsonMissingPath('data.solution');
});

it('starts a selected difficulty and replaces only that owner playing game', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    apiSudokuGame($user, array_fill(0, 81, 0), array_fill(0, 81, 0), apiSudokuSolution());
    $otherGame = apiSudokuGame($other, array_fill(0, 81, 0), array_fill(0, 81, 0), apiSudokuSolution());
    $generator = Mockery::mock(SudokuPuzzleGenerator::class);
    $generator->shouldReceive('generate')->once()->with(9, 3, 3, 40)->andReturn([
        'puzzle' => array_fill(0, 81, 0),
        'solution' => apiSudokuSolution(),
    ]);
    app()->instance(SudokuPuzzleGenerator::class, $generator);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/games/sudoku', ['difficulty' => 'medium'])
        ->assertCreated()
        ->assertJsonPath('data.difficulty', 'medium')
        ->assertJsonMissingPath('data.solution');

    expect(SudokuGame::query()->where('user_id', $user->id)->where('status', 'playing')->count())->toBe(1)
        ->and($otherGame->fresh()->status)->toBe('playing');
});

it('validates Sudoku moves, tracks mistakes, protects fixed cells, and completes for score', function () {
    $user = User::factory()->create();
    $solution = apiSudokuSolution();
    $puzzle = array_fill(0, 81, 0);
    $puzzle[0] = $solution[0];
    $board = $puzzle;
    $game = apiSudokuGame($user, $puzzle, $board, $solution);

    $this->actingAs($user, 'sanctum')
        ->putJson('/api/v1/games/sudoku/'.$game->id.'/cells/0', ['number' => $solution[0]])
        ->assertOk()
        ->assertJsonPath('data.result', 'fixed');
    $this->putJson('/api/v1/games/sudoku/'.$game->id.'/cells/1', ['number' => 9])
        ->assertOk()
        ->assertJsonPath('data.result', 'wrong');
    $this->putJson('/api/v1/games/sudoku/'.$game->id.'/cells/1', ['number' => $solution[1]])
        ->assertOk()
        ->assertJsonPath('data.game.mistakes', 1);
    $this->putJson('/api/v1/games/sudoku/'.$game->id.'/cells/81', ['number' => 1])
        ->assertUnprocessable();

    $almostComplete = $solution;
    $almostComplete[80] = 0;
    $endGame = apiSudokuGame($user, $almostComplete, $almostComplete, $solution);
    $this->putJson('/api/v1/games/sudoku/'.$endGame->id.'/cells/80', ['number' => $solution[80]])
        ->assertOk()
        ->assertJsonPath('data.result', 'completed')
        ->assertJsonPath('data.game.status', 'completed')
        ->assertJsonMissingPath('data.game.solution');
    expect($endGame->fresh()->score)->toBeGreaterThan(0);
});

it('restricts Sudoku control to the owner and supports pause, resume, and clear', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $solution = apiSudokuSolution();
    $puzzle = array_fill(0, 81, 0);
    $game = apiSudokuGame($owner, $puzzle, $puzzle, $solution);

    $this->actingAs($other, 'sanctum')
        ->putJson('/api/v1/games/sudoku/'.$game->id.'/cells/1', ['number' => $solution[1]])
        ->assertNotFound();

    $this->actingAs($owner, 'sanctum')
        ->postJson('/api/v1/games/sudoku/'.$game->id.'/pause')
        ->assertOk()
        ->assertJsonPath('data.status', 'playing');
    expect($game->fresh()->active_since)->toBeNull();
    $this->postJson('/api/v1/games/sudoku/'.$game->id.'/resume')->assertOk();
    $this->putJson('/api/v1/games/sudoku/'.$game->id.'/cells/1', ['number' => $solution[1]])->assertOk();
    $this->deleteJson('/api/v1/games/sudoku/'.$game->id.'/cells/1')
        ->assertOk()
        ->assertJsonPath('data.game.board.1', 0);
});
