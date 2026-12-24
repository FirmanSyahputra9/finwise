<?php

namespace App\Livewire\Quiz;

use App\Models\QuizTeamSession;
use App\Models\User;
use App\Notifications\QuizTeamNotification;
use App\Support\Chat\ChatContactNames;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class QuizTeamGame extends Component
{
    #[Locked]
    public int $sessionId;

    #[Locked]
    public int $lastSeenQuestionIndex;

    #[Locked]
    public int $quizId;

    /** @var array<int, string> */
    public array $selectedAnswers = [];

    public string $selectedSingleAnswer = '';

    /** @var array<int, string> */
    public array $finalAnswers = [];

    public string $finalSingleAnswer = '';

    public function mount(int $session): void
    {
        $this->sessionId = $session;
        $room = QuizTeamSession::query()->with(['team', 'quiz'])->find($session);
        if (! $room) {
            $this->quizId = 0;
            $this->redirectRoute('quiz', navigate: true);

            return;
        }
        if (! $room->team) {
            $this->quizId = $room->quiz_id;
            $this->redirectRoute('quiz.teams.for', ['quiz' => $room->quiz_id], navigate: true);

            return;
        }

        $this->authorizeSessionMembership($room);
        $this->quizId = $room->quiz_id;
        $this->lastSeenQuestionIndex = $room->question_index;
        $this->selectedAnswers = (int) $room->team->leader_id === (int) Auth::id()
            ? []
            : ($room->answer_selections[(string) Auth::id()] ?? []);
        $this->selectedSingleAnswer = $this->selectedAnswers[0] ?? '';
        $this->finalAnswers = $room->final_answers ?? [];
        $this->finalSingleAnswer = $this->finalAnswers[0] ?? '';
        $this->pollRoom();
    }

    public function saveSelection(): void
    {
        $room = $this->authorizedSession();
        abort_unless((int) $room->team->leader_id !== (int) Auth::id(), 403);
        abort_unless($room->status === 'active' && $room->final_answers === null, 403);
        if ($this->expireIfNeeded($room)) {
            return;
        }

        $question = $room->questions_snapshot[$room->question_index] ?? abort(404);
        $correctAnswers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);
        $submittedAnswers = count($correctAnswers) > 1
            ? $this->selectedAnswers
            : ($this->selectedSingleAnswer !== '' ? [$this->selectedSingleAnswer] : []);
        $answers = $this->validatedAnswers($submittedAnswers, $question['choices'], 'selectedAnswers');
        DB::transaction(function () use ($room, $answers): void {
            $locked = QuizTeamSession::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'active' && $locked->question_index === $room->question_index && $locked->final_answers === null, 409);
            if ($this->hasExpired($locked)) {
                $locked->update(['status' => 'completed', 'finished_at' => now()]);

                return;
            }

            $selections = $locked->answer_selections ?? [];
            $selections[(string) Auth::id()] = $answers;
            $locked->update(['answer_selections' => $selections]);
        });
    }

    public function finalizeAnswer(): void
    {
        $room = $this->authorizedSession();
        abort_unless((int) $room->team->leader_id === (int) Auth::id(), 403);
        abort_unless($room->status === 'active' && $room->final_answers === null, 403);
        if ($this->expireIfNeeded($room)) {
            return;
        }

        $question = $room->questions_snapshot[$room->question_index] ?? abort(404);
        $correctAnswers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);
        $submittedAnswers = count($correctAnswers) > 1
            ? $this->finalAnswers
            : ($this->finalSingleAnswer !== '' ? [$this->finalSingleAnswer] : []);
        $answers = $this->validatedAnswers($submittedAnswers, $question['choices'], 'finalAnswers');

        DB::transaction(function () use ($room, $question, $answers): void {
            $locked = QuizTeamSession::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'active' && $locked->question_index === $room->question_index && $locked->final_answers === null, 409);
            if ($this->hasExpired($locked)) {
                $locked->update(['status' => 'completed', 'finished_at' => now()]);

                return;
            }

            $correctAnswers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);
            sort($correctAnswers);
            $selected = $answers;
            sort($selected);
            $selections = $locked->answer_selections ?? [];
            unset($selections[(string) $locked->team->leader_id]);
            $locked->update([
                'final_answers' => $answers,
                'score' => $locked->score + ($selected === $correctAnswers ? 1 : 0),
                'answer_selections' => $selections,
            ]);
        });
    }

    public function nextQuestion(): void
    {
        $room = $this->authorizedSession();
        abort_unless((int) $room->team->leader_id === (int) Auth::id(), 403);
        abort_unless($room->status === 'active' && $room->final_answers !== null, 403);

        DB::transaction(function () use ($room): void {
            $locked = QuizTeamSession::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'active' && $locked->question_index === $room->question_index && $locked->final_answers !== null, 409);
            if ($this->hasExpired($locked) || $locked->question_index + 1 >= count($locked->questions_snapshot)) {
                $locked->update(['status' => 'completed', 'finished_at' => now()]);

                return;
            }

            $locked->update(['question_index' => $locked->question_index + 1, 'final_answers' => null, 'answer_selections' => []]);
        });

        $this->selectedAnswers = [];
        $this->selectedSingleAnswer = '';
        $this->finalAnswers = [];
        $this->finalSingleAnswer = '';
        $this->lastSeenQuestionIndex = $this->authorizedSession()->question_index;
    }

    public function pollRoom(): mixed
    {
        $room = QuizTeamSession::query()->with('team')->find($this->sessionId);
        if (! $room || ! $room->team) {
            return redirect()->route('quiz.teams.for', $this->quizId);
        }
        $this->authorizeSessionMembership($room);
        if ($room->question_index !== $this->lastSeenQuestionIndex) {
            $this->selectedAnswers = [];
            $this->selectedSingleAnswer = '';
            $this->finalAnswers = [];
            $this->finalSingleAnswer = '';
            $this->lastSeenQuestionIndex = $room->question_index;
        }
        if ($room->status !== 'active' || ! $this->hasExpired($room)) {
            return null;
        }

        QuizTeamSession::query()->whereKey($room->id)->where('status', 'active')->update(['status' => 'completed', 'finished_at' => now()]);

        return null;
    }

    public function backToTeams(): mixed
    {
        $room = $this->authorizedSession();
        if ($room->status === 'active' && (int) $room->team->leader_id === (int) Auth::id()) {
            $quizId = $room->quiz_id;
            $team = $room->team;
            $recipientIds = array_merge($team->member_ids ?? [], $team->invitee_ids ?? []);
            foreach (array_unique(array_map('intval', $recipientIds)) as $recipientId) {
                if ($recipientId === (int) Auth::id()) {
                    continue;
                }
                $recipient = User::query()->find($recipientId);
                if (! $recipient) {
                    continue;
                }
                $recipient->notifications()->get()
                    ->filter(fn ($notification): bool => ($notification->data['type'] ?? null) === 'quiz_team_invitation'
                        && (int) ($notification->data['message_params']['team_id'] ?? 0) === (int) $team->id)
                    ->each->markAsRead();
                $recipient->notify(new QuizTeamNotification('disbanded', ['team' => $team->name, 'actor' => Auth::user()->name]));
            }
            $room->team->delete();

            return redirect()->route('quiz.teams.for', $quizId);
        }

        return redirect()->route('quiz.teams.for', $room->quiz_id);
    }

    /** @param array<int, string> $answers
     * @param  array<string, string>  $choices
     * @return array<int, string>
     */
    private function validatedAnswers(array $answers, array $choices, string $errorField): array
    {
        $answers = array_values(array_unique($answers));
        if ($answers === []) {
            throw ValidationException::withMessages([$errorField => __('ui.quiz_answer_required')]);
        }
        abort_unless(array_diff($answers, array_keys($choices)) === [], 422);
        sort($answers);

        return $answers;
    }

    private function authorizedSession(): QuizTeamSession
    {
        $room = QuizTeamSession::query()->with(['team', 'quiz'])->findOrFail($this->sessionId);
        $this->authorizeSessionMembership($room);

        return $room;
    }

    private function authorizeSessionMembership(QuizTeamSession $room): void
    {
        $userId = Auth::id();
        abort_if($userId === null, 403);
        $isMember = collect($room->roster_snapshot)->contains(fn (array $member): bool => (int) $member['id'] === $userId);
        abort_unless($isMember, 403);
        abort_unless(in_array($userId, array_map('intval', $room->team->member_ids ?? []), true), 403);
    }

    private function expireIfNeeded(QuizTeamSession $room): bool
    {
        if (! $this->hasExpired($room)) {
            return false;
        }

        QuizTeamSession::query()->whereKey($room->id)->where('status', 'active')->update(['status' => 'completed', 'finished_at' => now()]);

        return true;
    }

    private function hasExpired(QuizTeamSession $room): bool
    {
        return now()->greaterThanOrEqualTo($room->started_at->copy()->addMinutes($room->duration_minutes));
    }

    public function render(): View
    {
        $room = $this->authorizedSession();
        $rawQuestion = $room->questions_snapshot[$room->question_index] ?? null;
        abort_if($rawQuestion === null, 404);
        $isFinalized = $room->final_answers !== null;
        $questionAnswers = $rawQuestion['answers'] ?? (isset($rawQuestion['answer']) ? [$rawQuestion['answer']] : []);
        $multipleAnswers = count($questionAnswers) > 1;
        $correctAnswers = $isFinalized ? $questionAnswers : [];
        $imageReferences = data_get($rawQuestion, '_images', []);
        $imageReferences = is_array($imageReferences) ? $imageReferences : [];
        $promptImages = is_array($imageReferences['prompt'] ?? null) ? $imageReferences['prompt'] : [];
        $choiceImages = is_array($imageReferences['choices'] ?? null) ? $imageReferences['choices'] : [];
        $explanationImages = is_array($imageReferences['explanation'] ?? null) ? $imageReferences['explanation'] : [];
        $question = [
            'prompt' => $rawQuestion['prompt'],
            'prompt_images' => $promptImages,
            'choices' => $rawQuestion['choices'],
            'choice_images' => $choiceImages,
            'explanation' => $isFinalized ? ($rawQuestion['explanation'] ?? '') : '',
            'explanation_images' => $explanationImages,
        ];
        $selectedFinalAnswers = $room->final_answers ?? [];
        $selectedFinalAnswersSorted = $selectedFinalAnswers;
        $correctAnswersSorted = $correctAnswers;
        sort($selectedFinalAnswersSorted);
        sort($correctAnswersSorted);
        $finalAnswerCorrect = $isFinalized && $selectedFinalAnswersSorted === $correctAnswersSorted;
        $memberAnswers = collect($room->answer_selections ?? []);
        $contactNames = ChatContactNames::forOwner((int) Auth::id());
        $roster = collect($room->roster_snapshot)->map(function (array $member) use ($contactNames): array {
            $member['display_name'] = $contactNames->get((int) $member['id']) ?: $member['name'];

            return $member;
        });
        $memberSelections = $memberAnswers->mapWithKeys(fn (array $answers, int $userId): array => [
            (int) $userId => collect($question['choices'])->only($answers)
                ->map(fn (string $choice, string $letter): string => $letter.'. '.$choice)
                ->values()->join(', '),
        ]);
        $remainingSeconds = max(0, $room->started_at->copy()->addMinutes($room->duration_minutes)->getTimestamp() - now()->getTimestamp());
        $isLastQuestion = $room->question_index + 1 >= count($room->questions_snapshot);

        return view('livewire.quiz.team-game', compact(
            'room', 'question', 'correctAnswers', 'multipleAnswers', 'memberAnswers', 'memberSelections', 'remainingSeconds', 'isFinalized', 'finalAnswerCorrect', 'isLastQuestion', 'roster',
        ));
    }
}
