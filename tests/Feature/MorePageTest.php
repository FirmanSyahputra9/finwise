<?php

use App\Livewire\More;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('shows the custom quiz icon on the more page', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(More::class)
        ->assertSee('viewBox="0 0 240 240"', false)
        ->assertSee('fill="#534AB7"', false)
        ->assertSee('data-game-icon="bloom"', false)
        ->assertSee('data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">'.e(__('ui.bloom_game')).'</span>', false)
        ->assertSee('data-fit-amount data-game-title data-fit-min-size="10" class="block min-w-0 flex-1 whitespace-nowrap">'.e(__('ui.mario_game')).'</span>', false);
});

it('shows the unfinished active room count on the quiz shortcut', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $quiz = Quiz::query()->create([
        'user_id' => $creator->id,
        'title' => 'Room quiz',
        'questions' => [['prompt' => 'Question', 'choices' => ['A' => 'Answer'], 'answer' => 'A']],
    ]);
    $room = QuizRoom::query()->create([
        'uuid' => (string) Str::uuid(),
        'quiz_id' => $quiz->id,
        'creator_id' => $creator->id,
        'name' => 'Study room',
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
        'leaderboard_visibility' => 'all_joined',
        'result_visibility' => 'none',
    ]);
    $room->members()->attach($member->id, ['joined_at' => now()]);

    Livewire::actingAs($member)->test(More::class)
        ->assertSeeHtml('data-room-unfinished-count="1"');

    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'quiz_room_id' => $room->id,
        'user_id' => $member->id,
        'score' => 1,
        'total_questions' => 1,
        'status' => 'completed',
    ]);

    Livewire::actingAs($member)->test(More::class)
        ->assertDontSeeHtml('data-room-unfinished-count=');
});

it('shows a localized exit to More on feature pages opened from More', function () {
    $this->actingAs(User::factory()->create());

    foreach (['categories', 'quiz', 'chat', 'updates'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertSee('href="'.route('more').'"', false)
            ->assertSee('aria-label="'.__('ui.sudoku_exit_app').'"', false)
            ->assertSeeInOrder(['aria-label="'.__('ui.sudoku_exit_app').'"', '<h1']);
    }
});
