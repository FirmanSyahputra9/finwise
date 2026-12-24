<?php

namespace App\Livewire\Games;

use App\Models\SudokuGame as SudokuGameModel;
use App\Services\SudokuPuzzleGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.game')]
class Sudoku extends Component
{
    public string $screen = 'home';

    public string $rankingType = 'single';

    public ?int $gameId = null;

    public ?int $selectedCell = null;

    public string $notice = '';

    public int $tutorialStep = 1;

    public int $tutorialRound = 1;

    public ?int $tutorialSelectedCell = null;

    /** @var array<int, int> */
    public array $tutorialAnswers = [];

    /** @var list<int> */
    public array $tutorialChoices = [];

    public bool $tutorialWrong = false;

    private const TUTORIAL_EMPTY_CELLS = [8, 17, 26];

    private const TUTORIAL_SOLUTION = [5, 3, 4, 6, 7, 8, 9, 1, 2, 6, 7, 2, 1, 9, 5, 3, 4, 8, 1, 9, 8, 3, 4, 2, 5, 6, 7, 8, 5, 9, 7, 6, 1, 4, 2, 3, 4, 2, 6, 8, 5, 3, 7, 9, 1, 7, 1, 3, 9, 2, 4, 8, 5, 6, 9, 6, 1, 5, 3, 7, 2, 8, 4, 2, 8, 7, 4, 1, 9, 6, 3, 5, 3, 4, 5, 2, 8, 6, 1, 7, 9];

    private const GRID_CONFIGS = [
        'easy' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 34],
        'medium' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 40],
        'hard' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 46],
        'expert' => ['size' => 9, 'box_rows' => 3, 'box_columns' => 3, 'blank_target' => 50],
    ];

    private const BASE_SCORES = [
        'easy' => 100,
        'medium' => 250,
        'hard' => 600,
        'expert' => 800,
    ];

    public function mount(): void
    {
        $this->gameId = SudokuGameModel::query()
            ->where('user_id', Auth::id())
            ->whereIn('status', ['playing', 'completed'])
            ->latest('id')
            ->value('id');
    }

    public function startGame(string $difficulty): void
    {
        abort_unless(isset(self::GRID_CONFIGS[$difficulty]), 422);
        $configuration = self::GRID_CONFIGS[$difficulty];
        $generated = app(SudokuPuzzleGenerator::class)->generate(
            $configuration['size'],
            $configuration['box_rows'],
            $configuration['box_columns'],
            $configuration['blank_target'],
        );

        $game = DB::transaction(function () use ($difficulty, $configuration, $generated) {
            SudokuGameModel::query()
                ->where('user_id', Auth::id())
                ->whereIn('status', ['playing', 'abandoned'])
                ->delete();

            return SudokuGameModel::query()->create([
                'user_id' => Auth::id(),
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

        $this->gameId = $game->id;
        $this->selectedCell = null;
        $this->notice = '';
        $this->screen = 'game';
    }

    public function showDifficulty(): void
    {
        $this->screen = 'difficulty';
        $this->notice = '';
    }

    public function showRanking(): void
    {
        $this->screen = 'ranking';
        $this->rankingType = 'single';
        $this->notice = '';
    }

    public function selectRanking(string $type): void
    {
        abort_unless($this->screen === 'ranking' && in_array($type, ['single', 'cumulative'], true), 403);
        $this->rankingType = $type;
    }

    public function showHelp(): void
    {
        $this->screen = 'help';
        $this->notice = '';
    }

    public function startTutorial(): void
    {
        $this->tutorialStep = 1;
        $this->tutorialRound = 1;
        $this->tutorialSelectedCell = null;
        $this->tutorialAnswers = [];
        $this->tutorialChoices = [];
        $this->tutorialWrong = false;
        $this->screen = 'tutorial';
    }

    public function tutorialSelectCell(int $index): void
    {
        if ($this->screen !== 'tutorial' || $this->tutorialStep !== 1 || ! in_array($index, self::TUTORIAL_EMPTY_CELLS, true) || isset($this->tutorialAnswers[$index])) {
            return;
        }

        $this->tutorialSelectedCell = $index;
        $answer = self::TUTORIAL_SOLUTION[$index];
        $this->tutorialChoices = [$answer, ($answer % 9) + 1, (($answer + 3) % 9) + 1];
        shuffle($this->tutorialChoices);
        $this->tutorialWrong = false;
        $this->tutorialStep = 2;
    }

    public function tutorialEnterNumber(int $number): void
    {
        if ($this->screen !== 'tutorial' || $this->tutorialStep !== 2 || ! in_array($number, $this->tutorialChoices, true) || $this->tutorialSelectedCell === null) {
            return;
        }

        if ($number !== self::TUTORIAL_SOLUTION[$this->tutorialSelectedCell]) {
            $this->tutorialWrong = true;

            return;
        }

        $this->tutorialAnswers[$this->tutorialSelectedCell] = $number;
        $this->tutorialWrong = false;
        $this->tutorialStep = 3;
    }

    public function continueTutorial(): void
    {
        if ($this->screen !== 'tutorial' || $this->tutorialStep !== 3) {
            return;
        }

        if ($this->tutorialRound === count(self::TUTORIAL_EMPTY_CELLS)) {
            $this->tutorialStep = 4;

            return;
        }

        $this->tutorialRound++;
        $this->tutorialSelectedCell = null;
        $this->tutorialChoices = [];
        $this->tutorialStep = 1;
    }

    public function finishTutorial(): void
    {
        $this->screen = 'help';
        $this->tutorialSelectedCell = null;
    }

    public function goHome(): void
    {
        $this->pauseGameTimer();
        $this->screen = 'home';
        $this->selectedCell = null;
        $this->notice = '';
    }

    public function exitToMore(): void
    {
        $this->pauseGameTimer();
        $this->redirectRoute('more', navigate: true);
    }

    public function resumeGame(): void
    {
        $game = $this->currentGame();
        if ($game?->status === 'playing') {
            if ($game->active_since === null) {
                $game->active_since = now();
                $game->save();
            }
            $this->screen = 'game';
            $this->notice = '';
        }
    }

    public function selectCell(int $index): void
    {
        $game = $this->currentGame();
        if (! $game || $game->status !== 'playing') {
            return;
        }
        abort_unless($index >= 0 && $index < ((int) $game->grid_size ** 2), 422);

        $this->selectedCell = $index;
        $this->notice = '';
    }

    public function enterNumber(int $number): void
    {
        abort_unless($number >= 1 && $number <= 20, 422);
        if ($this->selectedCell === null || $this->selectedCell < 0 || $this->selectedCell >= 400) {
            return;
        }

        DB::transaction(function () use ($number) {
            $game = $this->lockedPlayingGame();
            if (! $game) {
                return;
            }

            $index = $this->selectedCell;
            abort_unless($number <= (int) $game->grid_size, 422);
            if ($index < 0 || $index >= ((int) $game->grid_size ** 2)) {
                return;
            }
            if (($game->puzzle[$index] ?? 0) !== 0) {
                $this->notice = __('ui.sudoku_fixed_cell');

                return;
            }

            if (($game->solution[$index] ?? 0) !== $number) {
                $game->mistakes = min(999, $game->mistakes + 1);
                $game->save();
                $this->notice = __('ui.sudoku_wrong_number');

                return;
            }

            $board = $game->board;
            $board[$index] = $number;
            $game->board = $board;
            $this->notice = '';

            if (! in_array(0, $board, true) && $board === $game->solution) {
                $elapsedSeconds = (int) $game->elapsed_seconds + $this->activeGameSeconds($game);
                $baseScore = self::BASE_SCORES[$game->difficulty];
                $timeBonus = min(60, intdiv(max(0, 3600 - $elapsedSeconds), 60));
                $game->status = 'completed';
                $game->elapsed_seconds = $elapsedSeconds;
                $game->active_since = null;
                $game->completed_at = now();
                $game->score = max(10, $baseScore + $timeBonus - ($game->mistakes * 10));
                $this->notice = __('ui.sudoku_completed');
            }

            $game->save();
        });
    }

    public function clearCell(): void
    {
        if ($this->selectedCell === null || $this->selectedCell < 0 || $this->selectedCell >= 400) {
            return;
        }

        DB::transaction(function () {
            $game = $this->lockedPlayingGame();
            if (! $game) {
                return;
            }
            if ($this->selectedCell >= ((int) $game->grid_size ** 2)) {
                return;
            }

            if (($game->puzzle[$this->selectedCell] ?? 0) !== 0) {
                $this->notice = __('ui.sudoku_fixed_cell');

                return;
            }

            $board = $game->board;
            $board[$this->selectedCell] = 0;
            $game->board = $board;
            $game->save();
            $this->notice = '';
        });
    }

    private function currentGame(): ?SudokuGameModel
    {
        if (! $this->gameId) {
            return null;
        }

        return SudokuGameModel::query()->where('user_id', Auth::id())->find($this->gameId);
    }

    private function activeGameSeconds(SudokuGameModel $game): int
    {
        return $game->active_since ? (int) $game->active_since->diffInSeconds(now()) : 0;
    }

    private function pauseGameTimer(): void
    {
        $game = $this->currentGame();
        if ($game?->status !== 'playing' || $game->active_since === null) {
            return;
        }

        $game->elapsed_seconds = (int) $game->elapsed_seconds + $this->activeGameSeconds($game);
        $game->active_since = null;
        $game->save();
    }

    private function lockedPlayingGame(): ?SudokuGameModel
    {
        if (! $this->gameId) {
            return null;
        }

        return SudokuGameModel::query()
            ->where('user_id', Auth::id())
            ->where('status', 'playing')
            ->lockForUpdate()
            ->find($this->gameId);
    }

    public function render(): View
    {
        if (! in_array($this->screen, ['home', 'difficulty', 'game', 'ranking', 'help', 'tutorial'], true)) {
            $this->screen = 'home';
        }

        $game = $this->currentGame();
        if ($game && $game->status === 'abandoned') {
            $game = null;
        }
        if ($this->screen === 'game' && ! $game) {
            $this->screen = 'home';
        }

        $elapsedSeconds = (int) ($game->elapsed_seconds ?? 0)
            + ($game?->status === 'playing' ? $this->activeGameSeconds($game) : 0);
        $symbols = [];
        $disabledNumbers = [];
        $difficultyOptions = [];
        foreach (self::GRID_CONFIGS as $difficulty => $configuration) {
            $baseScore = self::BASE_SCORES[$difficulty];
            $difficultyOptions[$difficulty] = $configuration + ['base_score' => $baseScore];
        }
        if ($game) {
            $symbols[0] = '';
            for ($number = 1; $number <= (int) $game->grid_size; $number++) {
                $symbols[$number] = $number <= 9 ? (string) $number : chr(min(255, 55 + $number));
            }

            if ($game->status === 'playing' && in_array($game->difficulty, ['easy', 'medium'], true)) {
                $placedNumbers = array_count_values(array_filter($game->board, fn (int $value) => $value > 0));
                for ($number = 1; $number <= (int) $game->grid_size; $number++) {
                    if (($placedNumbers[$number] ?? 0) >= (int) $game->grid_size) {
                        $disabledNumbers[] = $number;
                    }
                }
            }
        }

        $leaderboard = collect();
        $playerRank = false;
        $scoreColumn = $this->rankingType === 'single' ? 'best_score' : 'total_score';
        if ($this->screen === 'ranking') {
            $players = DB::table('sudoku_games')
                ->join('users', 'users.id', '=', 'sudoku_games.user_id')
                ->where('sudoku_games.status', 'completed')
                ->select('users.id as user_id', 'users.name')
                ->selectRaw('SUM(sudoku_games.score) as total_score')
                ->selectRaw('COUNT(*) as games_played')
                ->selectRaw('MAX(sudoku_games.score) as best_score')
                ->groupBy('users.id', 'users.name');
            $tieBreakColumn = $this->rankingType === 'single' ? 'total_score' : 'best_score';
            $leaderboard = $players
                ->orderByDesc($scoreColumn)
                ->orderByDesc($tieBreakColumn)
                ->orderBy('users.name')
                ->get();
            $playerRank = $leaderboard->search(fn ($player) => (int) $player->user_id === (int) Auth::id());
        }
        $currentUserId = Auth::id();
        $tutorialBoard = self::TUTORIAL_SOLUTION;
        foreach (self::TUTORIAL_EMPTY_CELLS as $index) {
            $tutorialBoard[$index] = $this->tutorialAnswers[$index] ?? 0;
        }

        return view('livewire.games.sudoku', compact('game', 'elapsedSeconds', 'leaderboard', 'playerRank', 'scoreColumn', 'currentUserId', 'difficultyOptions', 'symbols', 'disabledNumbers', 'tutorialBoard'));
    }
}
