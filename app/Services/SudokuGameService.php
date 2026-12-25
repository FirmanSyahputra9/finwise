<?php

namespace App\Services;

use App\Models\SudokuGame;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SudokuGameService
{
    private const GRID_CONFIGS = [
        'easy' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 34],
        'medium' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 40],
        'hard' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 46],
        'expert' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 50],
    ];

    private const BASE_SCORES = ['easy' => 100, 'medium' => 250, 'hard' => 600, 'expert' => 800];

    public function __construct(private readonly SudokuPuzzleGenerator $generator) {}

    public function current(User $user): ?SudokuGame
    {
        return SudokuGame::query()->where('user_id', $user->id)->whereIn('status', ['playing', 'completed'])->latest('id')->first();
    }

    public function start(User $user, string $difficulty): SudokuGame
    {
        abort_unless(isset(self::GRID_CONFIGS[$difficulty]), 422);
        $configuration = self::GRID_CONFIGS[$difficulty];
        $generated = $this->generator->generate($configuration['size'], $configuration['box_rows'], $configuration['box_columns'], $configuration['blank_target']);

        return DB::transaction(function () use ($user, $difficulty, $configuration, $generated): SudokuGame {
            SudokuGame::query()->where('user_id', $user->id)->whereIn('status', ['playing', 'abandoned'])->delete();

            return SudokuGame::query()->create([
                'user_id' => $user->id,
                'difficulty' => $difficulty,
                'puzzle' => $generated['puzzle'],
                'solution' => $generated['solution'],
                'board' => $generated['puzzle'],
                'grid_size' => $configuration['size'],
                'box_rows' => $configuration['box_rows'],
                'box_columns' => $configuration['box_columns'],
                'status' => 'playing',
                'started_at' => now(),
                'active_since' => now(),
            ]);
        });
    }

    public function resume(User $user, int $gameId): ?SudokuGame
    {
        return DB::transaction(function () use ($user, $gameId): ?SudokuGame {
            $game = SudokuGame::query()->where('user_id', $user->id)->where('status', 'playing')->lockForUpdate()->find($gameId);
            if ($game && $game->active_since === null) {
                $game->active_since = now();
                $game->save();
            }

            return $game;
        });
    }

    public function pause(User $user, int $gameId): ?SudokuGame
    {
        return DB::transaction(function () use ($user, $gameId): ?SudokuGame {
            $game = SudokuGame::query()->where('user_id', $user->id)->where('status', 'playing')->lockForUpdate()->find($gameId);
            if (! $game || $game->active_since === null) {
                return $game;
            }

            $game->elapsed_seconds = (int) $game->elapsed_seconds + $this->activeSeconds($game);
            $game->active_since = null;
            $game->save();

            return $game;
        });
    }

    /** @return array{game: SudokuGame|null, result: 'missing'|'fixed'|'wrong'|'updated'|'completed'} */
    public function enterNumber(User $user, int $gameId, int $index, int $number): array
    {
        return DB::transaction(function () use ($user, $gameId, $index, $number): array {
            $game = $this->lockedPlayingGame($user, $gameId);
            if (! $game) {
                return ['game' => null, 'result' => 'missing'];
            }
            abort_unless($index >= 0 && $index < ((int) $game->grid_size ** 2), 422);
            abort_unless($number >= 1 && $number <= (int) $game->grid_size, 422);
            if (($game->puzzle[$index] ?? 0) !== 0) {
                return ['game' => $game, 'result' => 'fixed'];
            }

            if (($game->solution[$index] ?? 0) !== $number) {
                $game->mistakes = min(999, $game->mistakes + 1);
                $game->save();

                return ['game' => $game, 'result' => 'wrong'];
            }

            $board = $game->board;
            $board[$index] = $number;
            $game->board = $board;
            $result = 'updated';
            if (! in_array(0, $board, true) && $board === $game->solution) {
                $elapsedSeconds = (int) $game->elapsed_seconds + $this->activeSeconds($game);
                $game->status = 'completed';
                $game->elapsed_seconds = $elapsedSeconds;
                $game->active_since = null;
                $game->completed_at = now();
                $game->score = max(10, self::BASE_SCORES[$game->difficulty] + min(60, intdiv(max(0, 3600 - $elapsedSeconds), 60)) - ($game->mistakes * 10));
                $result = 'completed';
            }
            $game->save();

            return ['game' => $game, 'result' => $result];
        });
    }

    /** @return array{game: SudokuGame|null, result: 'missing'|'fixed'|'updated'} */
    public function clearCell(User $user, int $gameId, int $index): array
    {
        return DB::transaction(function () use ($user, $gameId, $index): array {
            $game = $this->lockedPlayingGame($user, $gameId);
            if (! $game) {
                return ['game' => null, 'result' => 'missing'];
            }
            abort_unless($index >= 0 && $index < ((int) $game->grid_size ** 2), 422);
            if (($game->puzzle[$index] ?? 0) !== 0) {
                return ['game' => $game, 'result' => 'fixed'];
            }

            $board = $game->board;
            $board[$index] = 0;
            $game->board = $board;
            $game->save();

            return ['game' => $game, 'result' => 'updated'];
        });
    }

    public function elapsedSeconds(SudokuGame $game): int
    {
        return (int) $game->elapsed_seconds + ($game->status === 'playing' ? $this->activeSeconds($game) : 0);
    }

    private function activeSeconds(SudokuGame $game): int
    {
        return $game->active_since ? (int) $game->active_since->diffInSeconds(now()) : 0;
    }

    private function lockedPlayingGame(User $user, int $gameId): ?SudokuGame
    {
        return SudokuGame::query()->where('user_id', $user->id)->where('status', 'playing')->lockForUpdate()->find($gameId);
    }
}
