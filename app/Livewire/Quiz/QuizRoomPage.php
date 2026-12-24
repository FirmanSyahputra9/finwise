<?php

namespace App\Livewire\Quiz;

use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Support\Chat\ChatContactNames;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class QuizRoomPage extends Component
{
    use WithPagination;

    public QuizRoom $room;

    public bool $showEndedDialog = false;

    #[Locked]
    public ?int $selectedAttemptId = null;

    public function mount(string $uuid): void
    {
        $this->room = QuizRoom::query()->with(['quiz.user', 'creator'])->where('uuid', $uuid)->firstOrFail();
        DB::table('quiz_room_members')->insertOrIgnore([
            'quiz_room_id' => $this->room->id,
            'user_id' => Auth::id(),
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function startQuiz(): mixed
    {
        $room = QuizRoom::query()->whereKey($this->room->id)->firstOrFail();
        abort_unless($room->members()->whereKey(Auth::id())->exists(), 403);
        abort_if(QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', Auth::id())->where('status', 'completed')->exists(), 409, __('ui.quiz_room_already_completed'));
        if ($room->status() === 'upcoming') {
            abort(403);
        }
        if ($room->status() === 'ended') {
            $this->showEndedDialog = true;

            return null;
        }

        return redirect()->route('quiz', ['room' => $room->uuid, 'start' => 1]);
    }

    public function resetMemberProgress(int $userId): void
    {
        $room = QuizRoom::query()->whereKey($this->room->id)->where('creator_id', Auth::id())->firstOrFail();

        DB::transaction(function () use ($room, $userId): void {
            $room->members()->whereKey($userId)->lockForUpdate()->firstOrFail();
            abort_unless(QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', $userId)->where('status', 'completed')->exists(), 404);
            QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', $userId)->delete();
        });

        if ($this->selectedAttemptId !== null && ! QuizAttempt::query()->whereKey($this->selectedAttemptId)->exists()) {
            $this->selectedAttemptId = null;
        }

        $this->resetPage('membersPage');
        $this->resetPage('leaderboardPage');
        $this->resetPage('resultsPage');
        session()->flash('status', __('ui.quiz_room_member_progress_reset'));
    }

    public function showAttemptResult(int $attemptId): void
    {
        $room = QuizRoom::query()->whereKey($this->room->id)->firstOrFail();
        $isCreator = (int) $room->creator_id === (int) Auth::id();
        $isMember = $room->members()->whereKey(Auth::id())->exists();
        abort_unless($isCreator || $isMember, 403);
        $attempt = QuizAttempt::query()->whereKey($attemptId)->where('quiz_room_id', $room->id)->where('status', 'completed')->firstOrFail();
        if ((int) $attempt->user_id !== (int) Auth::id() && ! $isCreator) {
            abort_unless($room->result_visibility !== 'none', 403);
            abort_unless($room->result_visibility !== 'completed_only' || QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', Auth::id())->where('status', 'completed')->exists(), 403);
        }
        $this->selectedAttemptId = $attempt->id;
    }

    public function closeAttemptResult(): void
    {
        $this->selectedAttemptId = null;
    }

    public function render(): View
    {
        $isCreator = (int) $this->room->creator_id === (int) Auth::id();
        $isMember = $this->room->members()->whereKey(Auth::id())->exists();
        $completed = QuizAttempt::query()->where('quiz_room_id', $this->room->id)->where('user_id', Auth::id())->where('status', 'completed')->exists();
        $myAttempts = QuizAttempt::query()->where('quiz_room_id', $this->room->id)->where('user_id', Auth::id())->where('status', 'completed')->orderByDesc('created_at')->orderByDesc('id')->get();
        $memberCount = $this->room->members()->count();
        $members = ($isMember || $isCreator)
            ? $this->room->members()
                ->addSelect(['completed_in_room' => QuizAttempt::query()
                    ->selectRaw('1')
                    ->whereColumn('quiz_attempts.user_id', 'users.id')
                    ->where('quiz_room_id', $this->room->id)
                    ->where('status', 'completed')
                    ->limit(1)])
                ->orderBy('completed_in_room')
                ->orderBy('users.name')
                ->orderBy('users.id')
                ->paginate(5, pageName: 'membersPage')
            : null;
        $canSeeLeaderboard = $isCreator || ($this->room->leaderboard_visibility === 'all_joined' && $isMember)
            || ($this->room->leaderboard_visibility === 'completed_only' && $isMember && $completed);
        $canSeeOtherResults = $isCreator || ($isMember && $this->room->result_visibility === 'all_members')
            || ($isMember && $completed && $this->room->result_visibility === 'completed_only');
        $visibleResults = $canSeeOtherResults
            ? QuizAttempt::query()->with('user')->where('quiz_room_id', $this->room->id)->where('status', 'completed')->orderByDesc('created_at')->orderByDesc('id')->paginate(10, pageName: 'resultsPage')
            : null;
        $leaderboard = null;
        if ($canSeeLeaderboard) {
            $leaderboard = QuizAttempt::query()->with('user')->where('quiz_room_id', $this->room->id)->where('status', 'completed')
                ->orderByDesc('score_points')->orderByDesc('score')->orderBy('duration_seconds')->orderBy('created_at')->orderBy('user_id')->orderBy('id')
                ->paginate(5, pageName: 'leaderboardPage');
        }
        $selectedAttempt = $this->selectedAttemptId === null ? null : QuizAttempt::query()->whereKey($this->selectedAttemptId)->where('quiz_room_id', $this->room->id)->where('status', 'completed')->firstOrFail();
        $contactNames = ChatContactNames::forOwner((int) Auth::id());
        $this->room->creator->setAttribute('display_name', $contactNames->get($this->room->creator_id) ?: $this->room->creator->name);
        foreach ([$members, $leaderboard, $visibleResults] as $people) {
            $people?->each(function ($row) use ($contactNames): void {
                $person = $row instanceof QuizAttempt ? $row->user : $row;
                $person->setAttribute('display_name', $contactNames->get($person->id) ?: $person->name);
            });
        }
        $selectedAttempt?->user->setAttribute('display_name', $contactNames->get($selectedAttempt->user_id) ?: $selectedAttempt->user->name);

        return view('livewire.quiz.room-page', compact('isCreator', 'isMember', 'completed', 'myAttempts', 'memberCount', 'members', 'canSeeLeaderboard', 'canSeeOtherResults', 'leaderboard', 'visibleResults', 'selectedAttempt'));
    }
}
