<?php

namespace App\Livewire;

use App\Models\ChatConnection;
use App\Models\Quiz as QuizModel;
use App\Models\QuizTeam;
use App\Models\QuizTeamSession;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class QuizTeams extends Component
{
    #[Locked]
    public ?int $quizId = null;

    public string $teamName = '';

    public bool $showCreateTeamForm = false;

    /** @var array<int, int|string> */
    public array $selectedInvitees = [];

    /** @var array<int, int|string> */
    public array $inviteUserIds = [];

    #[Locked]
    public ?int $expandedTeamSessionId = null;

    #[Locked]
    public ?int $pendingDeleteTeamId = null;

    #[Locked]
    public string $pendingDeleteTeamName = '';

    public function mount(?int $quiz = null): void
    {
        $this->quizId = $quiz;
        if ($quiz !== null) {
            QuizModel::query()->findOrFail($quiz);
        }
    }

    public function toggleCreateTeamForm(): void
    {
        $this->showCreateTeamForm = ! $this->showCreateTeamForm;
    }

    public function createTeam(): void
    {
        abort_unless($this->quizId !== null, 404);
        $userId = Auth::id();
        abort_if($userId === null, 403);
        $userId = (int) $userId;

        $validated = $this->validate([
            'teamName' => ['required', 'string', 'max:80'],
            'selectedInvitees' => ['array', 'max:20'],
            'selectedInvitees.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);

        $inviteeIds = array_map(static fn (int|string $inviteeId): int => (int) $inviteeId, $validated['selectedInvitees']);
        if (in_array($userId, $inviteeIds, true)) {
            throw ValidationException::withMessages(['selectedInvitees' => __('ui.quiz_team_invite_self')]);
        }
        foreach ($inviteeIds as $inviteeId) {
            $this->assertConnected($userId, $inviteeId);
            $this->ensureNoActiveTeam($inviteeId, 'selectedInvitees');
        }

        DB::transaction(function () use ($userId, $inviteeIds, $validated): void {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $this->ensureNoActiveTeam($userId, 'team');
            $team = QuizTeam::query()->create([
                'quiz_id' => $this->quizId,
                'leader_id' => $userId,
                'name' => trim($validated['teamName']),
                'member_ids' => [$userId],
                'members' => [['id' => $userId, 'name' => Auth::user()->name]],
                'invitee_ids' => $inviteeIds,
            ]);
        });

        $this->reset('teamName', 'selectedInvitees');
        $this->showCreateTeamForm = false;
        session()->flash('status', __('ui.quiz_team_created'));
    }

    public function inviteMember(int $teamId): void
    {
        $this->resetValidation('team');
        $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->firstOrFail();
        if (QuizTeamSession::query()->where('team_id', $team->id)->exists()) {
            $this->addError('team', __('ui.quiz_team_roster_locked'));

            return;
        }
        $userId = Auth::id();
        abort_if($userId === null, 403);
        $inviteeId = filter_var($this->inviteUserIds[$teamId] ?? null, FILTER_VALIDATE_INT);
        if ($inviteeId === false) {
            throw ValidationException::withMessages(['inviteUserIds.'.$teamId => __('ui.quiz_team_choose_member')]);
        }
        abort_if($inviteeId === (int) $userId, 422);
        $this->assertConnected((int) $userId, $inviteeId, 'inviteUserIds.'.$teamId);
        $this->ensureNoActiveTeam($inviteeId, 'inviteUserIds.'.$teamId);

        if (in_array($inviteeId, array_merge($team->member_ids ?? [], $team->invitee_ids ?? []), true)) {
            throw ValidationException::withMessages(['inviteUserIds.'.$teamId => __('ui.quiz_team_member_exists')]);
        }
        $team->update(['invitee_ids' => [...($team->invitee_ids ?? []), $inviteeId]]);

        unset($this->inviteUserIds[$teamId]);
        session()->flash('status', __('ui.quiz_team_invited'));
    }

    public function acceptInvitation(int $teamId): void
    {
        $this->resetValidation('teamInvitation');
        $userId = Auth::id();
        abort_if($userId === null, 403);
        $team = QuizTeam::query()->findOrFail($teamId);
        abort_unless(in_array((int) $userId, array_map('intval', $team->invitee_ids ?? []), true), 404);
        if (QuizTeamSession::query()->where('team_id', $teamId)->exists()) {
            $this->addError('teamInvitation', __('ui.quiz_team_roster_locked'));

            return;
        }
        $this->assertConnected((int) $team->leader_id, (int) $userId, 'teamInvitation');
        $accepted = DB::transaction(function () use ($teamId, $userId): bool {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $team = QuizTeam::query()->whereKey($teamId)->lockForUpdate()->firstOrFail();
            abort_unless(in_array((int) $userId, array_map('intval', $team->invitee_ids ?? []), true), 404);
            if (QuizTeamSession::query()->where('team_id', $teamId)->exists()) {
                $this->addError('teamInvitation', __('ui.quiz_team_roster_locked'));

                return false;
            }
            $this->ensureNoActiveTeam((int) $userId, 'teamInvitation', $teamId);
            $user = User::query()->findOrFail($userId);
            $team->update([
                'invitee_ids' => array_values(array_diff(array_map('intval', $team->invitee_ids ?? []), [(int) $userId])),
                'member_ids' => [...array_map('intval', $team->member_ids ?? []), (int) $userId],
                'members' => [...($team->members ?? []), ['id' => (int) $userId, 'name' => $user->name]],
            ]);

            return true;
        });
        if (! $accepted) {
            return;
        }
        session()->flash('status', __('ui.quiz_team_joined', ['name' => $team->name]));
    }

    public function declineInvitation(int $teamId): void
    {
        $team = QuizTeam::query()->findOrFail($teamId);
        abort_unless(in_array((int) Auth::id(), array_map('intval', $team->invitee_ids ?? []), true), 404);
        $team->update(['invitee_ids' => array_values(array_diff(array_map('intval', $team->invitee_ids ?? []), [(int) Auth::id()]))]);
    }

    public function removeMember(int $teamId, int $memberId): void
    {
        $this->resetValidation('team');
        $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->firstOrFail();
        abort_if($memberId === (int) $team->leader_id, 403);
        if (QuizTeamSession::query()->where('team_id', $team->id)->exists()) {
            $this->addError('team', __('ui.quiz_team_roster_locked'));

            return;
        }
        $team->update(['member_ids' => array_values(array_diff(array_map('intval', $team->member_ids ?? []), [$memberId])), 'members' => array_values(array_filter($team->members ?? [], fn (array $member): bool => (int) $member['id'] !== $memberId))]);
    }

    public function requestDeleteTeam(int $teamId): void
    {
        $this->resetValidation(['team', 'deleteTeam']);
        $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->firstOrFail();
        if (QuizTeamSession::query()->where('team_id', $team->id)->exists()) {
            $this->addError('team', __('ui.quiz_team_cannot_delete_played'));

            return;
        }

        $this->pendingDeleteTeamId = (int) $team->id;
        $this->pendingDeleteTeamName = $team->name;
    }

    public function cancelDeleteTeam(): void
    {
        $this->pendingDeleteTeamId = null;
        $this->pendingDeleteTeamName = '';
        $this->resetValidation('deleteTeam');
    }

    public function deleteTeam(): void
    {
        $teamId = $this->pendingDeleteTeamId;
        abort_if($teamId === null, 404);
        $deleted = DB::transaction(function () use ($teamId): bool {
            $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->lockForUpdate()->firstOrFail();
            if (QuizTeamSession::query()->where('team_id', $team->id)->exists()) {
                $this->addError('deleteTeam', __('ui.quiz_team_cannot_delete_played'));

                return false;
            }

            $team->delete();

            return true;
        });

        if ($deleted) {
            $this->cancelDeleteTeam();
            session()->flash('status', __('ui.quiz_team_deleted'));
        }
    }

    public function startSession(int $teamId): mixed
    {
        $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->firstOrFail();
        $session = DB::transaction(function () use ($team): QuizTeamSession {
            $team = QuizTeam::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();
            $existing = QuizTeamSession::query()->where('team_id', $team->id)->where('status', 'active')->first();
            if ($existing) {
                if (now()->greaterThanOrEqualTo($existing->started_at->copy()->addMinutes($existing->duration_minutes))) {
                    $existing->update(['status' => 'completed', 'finished_at' => now()]);
                }

                return $existing;
            }

            if (QuizTeamSession::query()->where('team_id', $team->id)->where('status', 'completed')->exists()) {
                throw ValidationException::withMessages(['team' => __('ui.quiz_team_already_played')]);
            }

            $roster = $team->members ?? [];
            if (count($roster) < 2) {
                throw ValidationException::withMessages(['team' => __('ui.quiz_team_need_members')]);
            }

            $memberIds = array_column($roster, 'id');
            $quiz = QuizModel::query()->findOrFail($team->quiz_id);
            $startedAt = now();
            $session = QuizTeamSession::query()->create([
                'team_id' => $team->id,
                'quiz_id' => $quiz->id,
                'started_by' => Auth::id(),
                'status' => 'active',
                'question_index' => 0,
                'score' => 0,
                'duration_minutes' => $quiz->duration_minutes,
                'started_at' => $startedAt,
                'roster_snapshot' => $roster,
                'questions_snapshot' => $quiz->questions,
                'roster_key' => hash('sha256', implode(',', $memberIds)),
            ]);

            foreach ($memberIds as $memberId) {
                DB::table('quiz_participants')->insertOrIgnore([
                    'quiz_id' => $quiz->id,
                    'user_id' => $memberId,
                    'created_at' => $startedAt,
                ]);
            }

            return $session;
        });

        return redirect()->route('quiz.team-games.show', $session->id);
    }

    public function joinSession(int $teamId): mixed
    {
        $team = QuizTeam::query()->whereKey($teamId)->firstOrFail();
        abort_unless(in_array((int) Auth::id(), array_map('intval', $team->member_ids ?? []), true), 404);
        $session = QuizTeamSession::query()->where('team_id', $team->id)
            ->whereIn('status', ['active', 'completed'])->latest()->firstOrFail();
        abort_unless(collect($session->roster_snapshot)->contains(fn (array $row): bool => (int) $row['id'] === (int) Auth::id()), 403);

        return redirect()->route('quiz.team-games.show', $session->id);
    }

    public function toggleTeamRoster(int $sessionId): void
    {
        $session = QuizTeamSession::query()->whereKey($sessionId)->where('quiz_id', $this->quizId)->where('status', 'completed')->firstOrFail();
        $topSessionIds = $this->topSessionsForQuiz((int) $session->quiz_id)->pluck('id')->all();
        abort_unless(in_array($session->id, $topSessionIds, true), 404);
        $this->expandedTeamSessionId = $this->expandedTeamSessionId === $session->id ? null : $session->id;
    }

    private function assertConnected(int $userOneId, int $userTwoId, string $errorField = 'selectedInvitees'): void
    {
        $connected = ChatConnection::query()->where('status', 'accepted')
            ->where(function ($query) use ($userOneId, $userTwoId): void {
                $query->where(function ($pair) use ($userOneId, $userTwoId): void {
                    $pair->where('user_one_id', $userOneId)->where('user_two_id', $userTwoId);
                })->orWhere(function ($pair) use ($userOneId, $userTwoId): void {
                    $pair->where('user_one_id', $userTwoId)->where('user_two_id', $userOneId);
                });
            })->exists();

        if (! $connected) {
            throw ValidationException::withMessages([$errorField => __('ui.quiz_team_connection_required')]);
        }
    }

    private function ensureNoActiveTeam(int $userId, string $errorField, ?int $exceptTeamId = null): void
    {
        $isMember = QuizTeam::query()->whereNotNull('member_ids')
            ->whereDoesntHave('sessions', fn ($query) => $query->where('status', 'completed'))
            ->get(['id', 'member_ids'])
            ->contains(fn (QuizTeam $team): bool => ($exceptTeamId === null || (int) $team->id !== $exceptTeamId)
                && in_array($userId, array_map('intval', $team->member_ids ?? []), true));

        if ($isMember) {
            throw ValidationException::withMessages([$errorField => __('ui.quiz_team_one_active_team')]);
        }
    }

    /** @return Collection<int, QuizTeamSession> */
    private function topSessionsForQuiz(int $quizId): Collection
    {
        $best = [];
        foreach (QuizTeamSession::query()->with('team')->where('quiz_id', $quizId)->where('status', 'completed')->orderByDesc('score')->orderBy('id')->get() as $session) {
            $key = $session->team_id.':'.$session->roster_key;
            $best[$key] ??= $session;
        }

        return collect(array_values($best))->sort(fn (QuizTeamSession $left, QuizTeamSession $right): int => ($right->score <=> $left->score) ?: ($left->id <=> $right->id))->values();
    }

    public function render(): View
    {
        $userId = Auth::id();
        $quiz = $this->quizId ? QuizModel::query()->findOrFail($this->quizId) : null;
        $contacts = collect();
        if ($userId !== null) {
            $connectionRows = ChatConnection::query()->where('status', 'accepted')
                ->where(fn ($query) => $query->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
                ->get(['user_one_id', 'user_two_id']);
            $contactIds = $connectionRows->map(fn (ChatConnection $connection): int => (int) ((int) $connection->user_one_id === (int) $userId ? $connection->user_two_id : $connection->user_one_id))->unique()->values();
            $contacts = User::query()->whereIn('id', $contactIds)->orderBy('name')->get();
        }

        $pendingInvitations = QuizTeam::query()->with(['quiz', 'leader'])->get()->filter(fn (QuizTeam $team): bool => in_array((int) $userId, array_map('intval', $team->invitee_ids ?? []), true) && (! $this->quizId || (int) $team->quiz_id === $this->quizId))->map(fn (QuizTeam $team): object => (object) ['id' => $team->id, 'team_id' => $team->id, 'team' => $team]);

        $teams = QuizTeam::query()->with(['quiz', 'leader'])
            ->when($this->quizId, fn ($query) => $query->where('quiz_id', $this->quizId))
            ->with(['sessions' => fn ($query) => $query->whereIn('status', ['active', 'completed'])->latest()])
            ->latest()->get()->filter(fn (QuizTeam $team): bool => in_array((int) $userId, array_map('intval', $team->member_ids ?? []), true));

        $availableContactsByTeam = $teams->mapWithKeys(fn (QuizTeam $team): array => [
            $team->id => $contacts->reject(fn (User $contact): bool => in_array((int) $contact->id, array_merge(array_map('intval', $team->member_ids ?? []), array_map('intval', $team->invitee_ids ?? [])), true))->values(),
        ]);

        $topTeamScores = $this->quizId ? $this->topSessionsForQuiz($this->quizId) : collect();

        return view('livewire.quiz-teams', compact('quiz', 'contacts', 'pendingInvitations', 'teams', 'availableContactsByTeam', 'topTeamScores'));
    }
}
