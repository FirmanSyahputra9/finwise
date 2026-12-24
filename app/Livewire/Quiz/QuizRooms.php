<?php

namespace App\Livewire\Quiz;

use App\Models\Quiz;
use App\Models\QuizRoom;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class QuizRooms extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $quizId = null;

    #[Locked]
    public ?int $roomId = null;

    public string $name = '';

    public string $welcomeMessage = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $leaderboardVisibility = 'all_joined';

    public string $resultVisibility = 'none';

    public string $inviteToken = '';

    public bool $showCreatedRoomsLayer = false;

    public bool $showJoinedRoomsLayer = false;

    public function openAllCreatedRooms(): void
    {
        $this->showJoinedRoomsLayer = false;
        $this->showCreatedRoomsLayer = true;
        $this->resetPage('allCreatedPage');
    }

    public function closeAllCreatedRooms(): void
    {
        $this->showCreatedRoomsLayer = false;
    }

    public function openAllJoinedRooms(): void
    {
        $this->showCreatedRoomsLayer = false;
        $this->showJoinedRoomsLayer = true;
        $this->resetPage('allJoinedPage');
    }

    public function closeAllJoinedRooms(): void
    {
        $this->showJoinedRoomsLayer = false;
    }

    public function mount(?int $quiz = null, ?string $room = null): void
    {
        $this->quizId = $quiz;
        if ($quiz !== null) {
            Quiz::query()->findOrFail($quiz);
            $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');
            $this->startsAt = now($timezone)->addHour()->startOfHour()->format('Y-m-d\TH:i');
            $this->endsAt = now($timezone)->addHours(2)->startOfHour()->format('Y-m-d\TH:i');
        }
        if ($room !== null) {
            $model = QuizRoom::query()->where('uuid', $room)->where('creator_id', Auth::id())->firstOrFail();
            $this->roomId = $model->id;
            $this->quizId = $model->quiz_id;
            $this->name = $model->name;
            $this->welcomeMessage = $model->welcome_message ?? '';
            $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');
            $this->startsAt = $model->starts_at->timezone($timezone)->format('Y-m-d\TH:i');
            $this->endsAt = $model->ends_at->timezone($timezone)->format('Y-m-d\TH:i');
            $this->leaderboardVisibility = $model->leaderboard_visibility;
            $this->resultVisibility = $model->result_visibility;
            $this->inviteToken = $model->uuid;
        }
    }

    public function saveRoom(): void
    {
        abort_unless($this->quizId !== null, 404);
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'welcomeMessage' => ['nullable', 'string', 'max:2000'],
            'startsAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'endsAt' => ['required', 'date_format:Y-m-d\TH:i', 'after:startsAt'],
            'leaderboardVisibility' => ['required', Rule::in(QuizRoom::LEADERBOARD_VISIBILITIES)],
            'resultVisibility' => ['required', Rule::in(QuizRoom::RESULT_VISIBILITIES)],
        ]);

        $quiz = Quiz::query()->findOrFail($this->quizId);
        $timezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $values = [
            'quiz_id' => $quiz->id,
            'creator_id' => Auth::id(),
            'name' => $this->name,
            'welcome_message' => $this->welcomeMessage ?: null,
            'starts_at' => Carbon::createFromFormat('Y-m-d\TH:i', $this->startsAt, $timezone)->utc(),
            'ends_at' => Carbon::createFromFormat('Y-m-d\TH:i', $this->endsAt, $timezone)->utc(),
            'leaderboard_visibility' => $this->leaderboardVisibility,
            'result_visibility' => $this->resultVisibility,
        ];
        if ($this->roomId !== null) {
            $room = QuizRoom::query()->whereKey($this->roomId)->where('creator_id', Auth::id())->firstOrFail();
            $room->update($values);
        } else {
            $room = QuizRoom::query()->create($values + ['uuid' => (string) Str::uuid()]);
            $this->roomId = $room->id;
            $this->inviteToken = $room->uuid;
        }
        session()->flash('status', __('ui.quiz_room_saved'));
    }

    public function deleteRoom(int $id): void
    {
        QuizRoom::query()->whereKey($id)->where('creator_id', Auth::id())->firstOrFail()->delete();
        $this->resetPage('createdPage');
        $this->resetPage('allCreatedPage');
        if ($this->roomId === $id) {
            $this->roomId = null;
            $this->inviteToken = '';
        }
    }

    public function render(): View
    {
        $createdRooms = QuizRoom::query()->with('quiz')->withCount('members')->where('creator_id', Auth::id())
            ->where('ends_at', '>', now())->orderByDesc('created_at')->orderByDesc('id')->paginate(10, pageName: 'createdPage');

        $joinedRooms = QuizRoom::query()->with(['quiz', 'creator'])
            ->whereHas('members', fn ($query) => $query->where('users.id', Auth::id()))
            ->where('creator_id', '!=', Auth::id())->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->whereDoesntHave('attempts', fn ($query) => $query->where('user_id', Auth::id())->where('status', 'completed'))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(10, pageName: 'joinedPage');

        $allCreatedRooms = $this->showCreatedRoomsLayer
            ? QuizRoom::query()->with('quiz')->withCount('members')->where('creator_id', Auth::id())
                ->orderByDesc('created_at')->orderByDesc('id')->paginate(10, pageName: 'allCreatedPage')
            : null;
        $allJoinedRooms = $this->showJoinedRoomsLayer
            ? QuizRoom::query()->with(['quiz', 'creator'])->whereHas('members', fn ($query) => $query->where('users.id', Auth::id()))
                ->where('creator_id', '!=', Auth::id())->orderByDesc('created_at')->orderByDesc('id')->paginate(10, pageName: 'allJoinedPage')
            : null;
        $selectedQuiz = $this->quizId ? Quiz::query()->find($this->quizId) : null;

        return view('livewire.quiz.rooms', compact('createdRooms', 'joinedRooms', 'allCreatedRooms', 'allJoinedRooms', 'selectedQuiz'));
    }
}
