<?php

namespace App\Providers;

use App\Livewire\Finance\Analysis;
use App\Livewire\Finance\Categories;
use App\Livewire\Finance\Dashboard;
use App\Livewire\Finance\SavingsGoals;
use App\Livewire\Games\BloomGame;
use App\Livewire\Games\Mario;
use App\Livewire\Games\Sudoku;
use App\Livewire\Quiz\Quiz as QuizPage;
use App\Livewire\Quiz\QuizRoomPage;
use App\Livewire\Quiz\QuizRooms;
use App\Livewire\Quiz\QuizTeamGame;
use App\Livewire\Quiz\QuizTeams;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Livewire::component('analysis', Analysis::class);
        Livewire::component('categories', Categories::class);
        Livewire::component('dashboard', Dashboard::class);
        Livewire::component('savings-goals', SavingsGoals::class);
        Livewire::component('quiz', QuizPage::class);
        Livewire::component('quiz-room-page', QuizRoomPage::class);
        Livewire::component('quiz-rooms', QuizRooms::class);
        Livewire::component('quiz-team-game', QuizTeamGame::class);
        Livewire::component('quiz-teams', QuizTeams::class);
        Livewire::component('mario', Mario::class);
        Livewire::component('sudoku', Sudoku::class);
        Livewire::component('bloom-game', BloomGame::class);

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
