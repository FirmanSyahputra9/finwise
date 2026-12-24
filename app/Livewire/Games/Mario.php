<?php

namespace App\Livewire\Games;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.game')]
class Mario extends Component
{
    public bool $gameStarted = false;

    public bool $scoreSaved = false;

    public string $screen = 'home';

    public string $rankingType = 'single';

    public function startGame(): void
    {
        abort_if($this->screen !== 'home', 403);
        $this->gameStarted = true;
        $this->scoreSaved = false;
        $this->dispatch('mario-game-started');
    }

    public function showRanking(): void
    {
        $this->screen = 'ranking';
        $this->rankingType = 'single';
    }

    public function selectRanking(string $type): void
    {
        abort_unless($this->screen === 'ranking' && in_array($type, ['single', 'cumulative'], true), 403);
        $this->rankingType = $type;
    }

    public function goHome(): void
    {
        $this->screen = 'home';
    }

    public function saveScore(int $score): void
    {
        abort_unless($this->gameStarted && ! $this->scoreSaved, 403);
        Validator::make(['score' => $score], ['score' => ['required', 'integer', 'min:0', 'max:1000000']])->validate();
        DB::table('mario_scores')->insert([
            'user_id' => Auth::id(),
            'score' => $score,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->scoreSaved = true;
    }

    public function render(): View
    {
        $players = DB::table('mario_scores')
            ->join('users', 'users.id', '=', 'mario_scores.user_id')
            ->select('users.id as user_id', 'users.name')
            ->selectRaw('SUM(mario_scores.score) as total_score')
            ->selectRaw('COUNT(*) as games_played')
            ->selectRaw('MAX(mario_scores.score) as best_score')
            ->groupBy('users.id', 'users.name');
        $cumulativeLeaderboard = (clone $players)->orderByDesc('total_score')->orderByDesc('best_score')->orderBy('users.name')->limit(50)->get();
        $singleGameLeaderboard = (clone $players)->orderByDesc('best_score')->orderByDesc('total_score')->orderBy('users.name')->limit(50)->get();
        $cumulativePlayerRank = $cumulativeLeaderboard->search(fn ($player) => (int) $player->user_id === (int) Auth::id());
        $singleGamePlayerRank = $singleGameLeaderboard->search(fn ($player) => (int) $player->user_id === (int) Auth::id());
        $currentUserId = Auth::id();

        return view('livewire.games.mario', compact('cumulativeLeaderboard', 'singleGameLeaderboard', 'cumulativePlayerRank', 'singleGamePlayerRank', 'currentUserId'));
    }
}
