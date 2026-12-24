<?php

namespace App\Livewire\Quiz;

use App\Models\ChatConnection;
use App\Models\Quiz as QuizModel;
use App\Models\QuizTeam;
use App\Models\QuizTeamSession;
use App\Models\User;
use App\Notifications\QuizTeamNotification;
use App\Support\Chat\ChatContactNames;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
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

    public function pollTeams(): mixed
    {
        $userId = Auth::id();
        $teamIds = QuizTeam::query()->whereNotNull('member_ids')->get(['id', 'member_ids'])
            ->filter(fn (QuizTeam $team): bool => in_array((int) $userId, array_map('intval', $team->member_ids ?? []), true))
            ->pluck('id');
        $session = QuizTeamSession::query()->whereIn('team_id', $teamIds)->where('status', 'active')->latest('id')->first();

        return $session ? redirect()->route('quiz.team-games.show', $session->id) : null;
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

        $team = DB::transaction(function () use ($userId, $inviteeIds, $validated): QuizTeam {
            $lockedUserIds = array_values(array_unique([$userId, ...$inviteeIds]));
            sort($lockedUserIds);
            User::query()->whereIn('id', $lockedUserIds)->orderBy('id')->lockForUpdate()->get();
            $this->ensureNoActiveTeam($userId, 'team');
            foreach ($inviteeIds as $inviteeId) {
                $this->assertConnected($userId, $inviteeId);
                $this->ensureNoActiveTeam($inviteeId, 'selectedInvitees');
            }

            return QuizTeam::query()->create([
                'quiz_id' => $this->quizId,
                'leader_id' => $userId,
                'name' => trim($validated['teamName']),
                'member_ids' => [$userId],
                'members' => [['id' => $userId, 'name' => $this->authenticatedUser()->name, 'joined_at' => now()->toIso8601String()]],
                'invitee_ids' => $inviteeIds,
            ]);
        });

        User::query()->whereIn('id', $inviteeIds)->get()->each(fn (User $invitee) => $invitee->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $this->authenticatedUser()->name, 'team_id' => (int) $team->id])));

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
        $invited = DB::transaction(function () use ($teamId, $inviteeId, $userId): bool {
            User::query()->whereKey($inviteeId)->lockForUpdate()->firstOrFail();
            $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', $userId)->lockForUpdate()->firstOrFail();
            if (QuizTeamSession::query()->where('team_id', $team->id)->exists()) {
                $this->addError('team', __('ui.quiz_team_roster_locked'));

                return false;
            }
            $this->assertConnected((int) $userId, $inviteeId, 'inviteUserIds.'.$teamId);
            $this->ensureNoActiveTeam($inviteeId, 'inviteUserIds.'.$teamId);

            if (in_array($inviteeId, array_merge($team->member_ids ?? [], $team->invitee_ids ?? []), true)) {
                throw ValidationException::withMessages(['inviteUserIds.'.$teamId => __('ui.quiz_team_member_exists')]);
            }
            $team->update(['invitee_ids' => [...($team->invitee_ids ?? []), $inviteeId]]);

            return true;
        });
        if (! $invited) {
            return;
        }

        $team->refresh();
        User::query()->findOrFail($inviteeId)->notify(new QuizTeamNotification('invited', ['team' => $team->name, 'actor' => $this->authenticatedUser()->name, 'team_id' => (int) $team->id]));

        unset($this->inviteUserIds[$teamId]);
        session()->flash('status', __('ui.quiz_team_invited'));
    }

    public function cancelInvitation(int $teamId, int $inviteeId): void
    {
        $this->resetValidation('team');
        $invitee = User::query()->findOrFail($inviteeId);
        $team = DB::transaction(function () use ($teamId, $inviteeId): ?QuizTeam {
            $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->lockForUpdate()->firstOrFail();
            if (QuizTeamSession::query()->where('team_id', $teamId)->exists()) {
                $this->addError('team', __('ui.quiz_team_roster_locked'));

                return null;
            }

            $inviteeIds = array_map('intval', $team->invitee_ids ?? []);
            abort_unless(in_array($inviteeId, $inviteeIds, true), 404);
            $team->update(['invitee_ids' => array_values(array_diff($inviteeIds, [$inviteeId]))]);

            return $team;
        });
        if (! $team) {
            return;
        }

        $invitee->notifications()->get()
            ->filter(fn ($notification): bool => ($notification->data['type'] ?? null) === 'quiz_team_invitation'
                && (int) ($notification->data['message_params']['team_id'] ?? 0) === $teamId)
            ->each->delete();
        session()->flash('status', __('ui.quiz_team_invite_canceled'));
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
                'members' => [...($team->members ?? []), ['id' => (int) $userId, 'name' => $user->name, 'joined_at' => now()->toIso8601String()]],
            ]);
            foreach (QuizTeam::query()->whereKeyNot($teamId)->whereNotNull('invitee_ids')->get(['id', 'invitee_ids']) as $otherTeam) {
                $otherInviteeIds = array_map('intval', $otherTeam->invitee_ids ?? []);
                if (in_array((int) $userId, $otherInviteeIds, true)) {
                    $otherTeam->update(['invitee_ids' => array_values(array_diff($otherInviteeIds, [(int) $userId]))]);
                }
            }

            return true;
        });
        if (! $accepted) {
            return;
        }
        $this->markTeamInvitationNotificationsRead();
        User::query()->findOrFail($team->leader_id)->notify(new QuizTeamNotification('accepted', ['team' => $team->name, 'actor' => $this->authenticatedUser()->name]));
        session()->flash('status', __('ui.quiz_team_joined', ['name' => $team->name]));
        $this->redirectRoute('quiz.teams.for', ['quiz' => $team->quiz_id], navigate: true);
    }

    public function declineInvitation(int $teamId): void
    {
        $team = QuizTeam::query()->findOrFail($teamId);
        abort_unless(in_array((int) Auth::id(), array_map('intval', $team->invitee_ids ?? []), true), 404);
        $team->update(['invitee_ids' => array_values(array_diff(array_map('intval', $team->invitee_ids ?? []), [(int) Auth::id()]))]);
        $this->markTeamInvitationNotificationsRead($teamId);
    }

    private function markTeamInvitationNotificationsRead(?int $teamId = null): void
    {
        $user = $this->authenticatedUser();

        $user->notifications()->get()
            ->filter(fn ($notification): bool => ($notification->data['type'] ?? null) === 'quiz_team_invitation'
                && ($teamId === null || (int) ($notification->data['message_params']['team_id'] ?? 0) === $teamId))
            ->each->markAsRead();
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
        User::query()->findOrFail($memberId)->notify(new QuizTeamNotification('removed', ['team' => $team->name, 'actor' => $this->authenticatedUser()->name]));
    }

    public function leaveTeam(int $teamId): void
    {
        $userId = (int) Auth::id();
        $team = DB::transaction(function () use ($teamId, $userId): QuizTeam {
            $team = QuizTeam::query()->whereKey($teamId)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($userId, array_map('intval', $team->member_ids ?? []), true), 404);
            abort_if((int) $team->leader_id === $userId, 403);

            if (QuizTeamSession::query()->where('team_id', $teamId)->exists()) {
                throw ValidationException::withMessages(['teamLeave' => __('ui.quiz_team_roster_locked')]);
            }

            $members = $team->members ?? [];
            $member = collect($members)->first(fn (array $row): bool => (int) $row['id'] === $userId);
            $joinedAt = Carbon::parse(data_get($member, 'joined_at', $team->created_at));
            $leaveAvailableAt = $joinedAt->copy()->addMinute();
            if (now()->lt($leaveAvailableAt)) {
                throw ValidationException::withMessages(['teamLeave' => __('ui.quiz_team_leave_wait', ['seconds' => $leaveAvailableAt->diffInSeconds(now())])]);
            }

            $team->update([
                'member_ids' => array_values(array_diff(array_map('intval', $team->member_ids ?? []), [$userId])),
                'members' => array_values(array_filter($members, fn (array $row): bool => (int) $row['id'] !== $userId)),
            ]);

            return $team;
        });

        User::query()->findOrFail($team->leader_id)->notify(new QuizTeamNotification('member_left', ['team' => $team->name, 'actor' => $this->authenticatedUser()->name]));
        session()->flash('status', __('ui.quiz_team_left'));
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
        $team = DB::transaction(function () use ($teamId): ?QuizTeam {
            $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', Auth::id())->lockForUpdate()->firstOrFail();
            if (QuizTeamSession::query()->where('team_id', $team->id)->exists()) {
                $this->addError('deleteTeam', __('ui.quiz_team_cannot_delete_played'));

                return null;
            }

            $teamSnapshot = $team->replicate();
            $teamSnapshot->id = $team->id;
            $team->delete();

            return $teamSnapshot;
        });

        if ($team) {
            $this->notifyTeamDisbanded($team, [...($team->member_ids ?? []), ...($team->invitee_ids ?? [])]);
            $this->cancelDeleteTeam();
            session()->flash('status', __('ui.quiz_team_deleted'));
        }
    }

    /** @param array<int, int|string> $recipientIds */
    private function notifyTeamDisbanded(QuizTeam $team, array $recipientIds): void
    {
        $actor = $this->authenticatedUser();
        foreach (array_unique(array_map('intval', $recipientIds)) as $recipientId) {
            if ($recipientId === (int) $actor->id) {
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
            $recipient->notify(new QuizTeamNotification('disbanded', ['team' => $team->name, 'actor' => $actor->name]));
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
        if ($this->activeTeamMemberIds($exceptTeamId)->contains($userId)) {
            throw ValidationException::withMessages([$errorField => __('ui.quiz_team_one_active_team')]);
        }
    }

    /** @return Collection<int, int> */
    private function activeTeamMemberIds(?int $exceptTeamId = null): Collection
    {
        return QuizTeam::query()->whereNotNull('member_ids')
            ->whereDoesntHave('sessions', fn ($query) => $query->where('status', 'completed'))
            ->when($exceptTeamId !== null, fn ($query) => $query->whereKeyNot($exceptTeamId))
            ->get(['id', 'member_ids'])
            ->flatMap(fn (QuizTeam $team): array => array_map('intval', $team->member_ids ?? []))
            ->unique()
            ->values();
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
        $contactNames = $userId === null ? collect() : ChatContactNames::forOwner((int) $userId);
        $quiz = $this->quizId ? QuizModel::query()->findOrFail($this->quizId) : null;
        $contacts = collect();
        if ($userId !== null) {
            $connectionRows = ChatConnection::query()->where('status', 'accepted')
                ->where(fn ($query) => $query->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
                ->get(['user_one_id', 'user_two_id']);
            $contactIds = $connectionRows->map(fn (ChatConnection $connection): int => (int) ((int) $connection->user_one_id === (int) $userId ? $connection->user_two_id : $connection->user_one_id))->unique()->values();
            $contacts = User::query()->whereIn('id', $contactIds)->orderBy('name')->get();
            $contacts->each(fn (User $contact) => $contact->setAttribute('display_name', $contactNames->get($contact->id) ?: $contact->name));
        }
        $activeTeamMemberIds = $this->activeTeamMemberIds();
        $inviteableContacts = $contacts->reject(fn (User $contact): bool => $activeTeamMemberIds->contains((int) $contact->id))->values();

        $pendingInvitations = QuizTeam::query()->with(['quiz', 'leader'])->get()->filter(fn (QuizTeam $team): bool => in_array((int) $userId, array_map('intval', $team->invitee_ids ?? []), true) && (! $this->quizId || (int) $team->quiz_id === $this->quizId))->map(fn (QuizTeam $team): object => (object) ['id' => $team->id, 'team_id' => $team->id, 'team' => $team]);
        $pendingInvitations->each(fn (object $invitation) => $invitation->team->leader->setAttribute('display_name', $contactNames->get($invitation->team->leader_id) ?: $invitation->team->leader->name));

        $teams = QuizTeam::query()->with(['quiz', 'leader'])
            ->when($this->quizId, fn ($query) => $query->where('quiz_id', $this->quizId))
            ->with(['sessions' => fn ($query) => $query->whereIn('status', ['active', 'completed'])->latest()])
            ->latest()->get()->filter(fn (QuizTeam $team): bool => in_array((int) $userId, array_map('intval', $team->member_ids ?? []), true));

        $teams->each(function (QuizTeam $team) use ($contactNames): void {
            $team->leader->setAttribute('display_name', $contactNames->get($team->leader_id) ?: $team->leader->name);
            $team->members = collect($team->members ?? [])->map(function (array $member) use ($contactNames): array {
                $member['display_name'] = $contactNames->get((int) $member['id']) ?: $member['name'];

                return $member;
            })->all();
        });

        $availableContactsByTeam = [];
        foreach ($teams as $team) {
            $availableContactsByTeam[(int) $team->id] = $inviteableContacts->reject(fn (User $contact): bool => in_array((int) $contact->id, array_merge(array_map('intval', $team->member_ids ?? []), array_map('intval', $team->invitee_ids ?? [])), true))->values();
        }
        $availableContactsByTeam = collect($availableContactsByTeam);

        $leaveRemainingSecondsByTeam = $teams->mapWithKeys(function (QuizTeam $team) use ($userId): array {
            if ((int) $team->leader_id === (int) $userId || $team->sessions->isNotEmpty()) {
                return [$team->id => null];
            }
            $member = collect($team->members ?? [])->first(fn (array $row): bool => (int) $row['id'] === (int) $userId);
            $joinedAt = Carbon::parse(data_get($member, 'joined_at', $team->created_at));

            return [$team->id => max(0, (int) $joinedAt->copy()->addMinute()->timestamp - (int) now()->timestamp)];
        });

        $topTeamScores = $this->quizId ? $this->topSessionsForQuiz($this->quizId) : collect();
        $topTeamScores->each(function (QuizTeamSession $session) use ($contactNames): void {
            $session->roster_snapshot = collect($session->roster_snapshot)->map(function (array $member) use ($contactNames): array {
                $member['display_name'] = $contactNames->get((int) $member['id']) ?: $member['name'];

                return $member;
            })->all();
        });

        return view('livewire.quiz.teams', compact('quiz', 'contacts', 'inviteableContacts', 'pendingInvitations', 'teams', 'availableContactsByTeam', 'leaveRemainingSecondsByTeam', 'topTeamScores'));
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
