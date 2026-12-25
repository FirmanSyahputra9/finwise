<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChatConnection;
use App\Models\Quiz as QuizModel;
use App\Models\QuizTeam;
use App\Models\QuizTeamSession;
use App\Models\User;
use App\Notifications\QuizTeamNotification;
use App\Services\QuizAttemptSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizTeamController extends Controller
{
    /** @return array<string,mixed> */
    private function card(QuizTeam $team, int $id): array
    {
        $leader = $team->leader_id === $id;
        $member = in_array($id, $team->member_ids, true);

        return ['id' => $team->id, 'name' => $team->name, 'quiz_id' => $team->quiz_id, 'leader_id' => $team->leader_id,
            'invited' => ! $member, 'members' => $member ? $team->members : [],
            'invitee_ids' => $leader ? $team->invitee_ids : [],
            'session_id' => $member ? $team->sessions->first()?->id : null,
            'status' => $team->sessions->first()->status ?? 'waiting'];
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:1000000', 'quiz_id' => 'sometimes|integer|min:1']);
        $id = $request->user()->id;
        $teams = QuizTeam::query()->with('sessions:id,team_id,status')
            ->where(fn ($q) => $q->whereJsonContains('member_ids', $id)->orWhereJsonContains('invitee_ids', $id))
            ->when($request->has('quiz_id'), fn ($q) => $q->where('quiz_id', $request->integer('quiz_id')))
            ->latest('id')->paginate(20);

        return response()->json(['data' => $teams->getCollection()->map(fn (QuizTeam $team): array => $this->card($team, $id)),
            'meta' => ['page' => $teams->currentPage(), 'per_page' => 20, 'total' => $teams->total(), 'last_page' => $teams->lastPage()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['quiz_id' => 'required|integer|min:1', 'name' => 'required|string|max:80',
            'invitee_ids' => 'sometimes|array|list|max:20', 'invitee_ids.*' => 'integer|min:1|distinct']);
        $actor = $request->user();
        $ids = array_map('intval', $data['invitee_ids'] ?? []);
        QuizModel::query()->findOrFail($data['quiz_id']);
        $team = DB::transaction(function () use ($actor, $data, $ids): QuizTeam {
            User::query()->whereIn('id', [$actor->id, ...$ids])->orderBy('id')->lockForUpdate()->get();
            $this->ensureNoActiveTeam($actor->id, 'team');
            foreach ($ids as $target) {
                abort_if($target === $actor->id, 422);
                $this->assertConnected($actor->id, $target, 'invitee_ids');
                $this->ensureNoActiveTeam($target, 'invitee_ids');
            }
            $team = QuizTeam::query()->create(['quiz_id' => (int) $data['quiz_id'], 'leader_id' => $actor->id,
                'name' => $data['name'], 'invitee_ids' => $ids, 'member_ids' => [$actor->id],
                'members' => [['id' => $actor->id, 'name' => $actor->name, 'joined_at' => now()->toIso8601String()]]]);
            foreach ($ids as $target) {
                $this->notify($actor, $team, $target, 'invited');
            }

            return $team;
        });

        return response()->json(['data' => $this->card($team, $actor->id)], 201);
    }

    private function notify(User $actor, QuizTeam $team, int $target, string $event): void
    {
        $recipient = User::query()->find($target);
        if (! $recipient) {
            return;
        }
        if ($event !== 'invited') {
            $recipient->unreadNotifications()->get()->filter(fn ($n): bool => ($n->data['type'] ?? null) === 'quiz_team_invitation'
                && (int) ($n->data['message_params']['team_id'] ?? 0) === $team->id)->each->markAsRead();
        }
        if ($actor->id !== $target && $event !== 'cancel') {
            $recipient->notify(new QuizTeamNotification($event, ['team' => $team->name, 'actor' => $actor->name, 'team_id' => $team->id]));
        }
    }

    public function change(Request $request, int $team, string $action): JsonResponse
    {
        $actor = $request->user();
        $id = $actor->id;
        $target = in_array($action, ['invite', 'cancel', 'remove'], true)
            ? (int) $request->validate(['user_id' => 'required|integer|min:1'])['user_id'] : $id;
        DB::transaction(function () use ($team, $actor, $action, $target, $id): void {
            User::query()->whereIn('id', [$id, $target])->orderBy('id')->lockForUpdate()->get();
            $row = QuizTeam::query()->lockForUpdate()->findOrFail($team);
            $leader = $row->leader_id;
            if (in_array($action, ['accept', 'decline'], true)) {
                abort_unless(in_array($id, $row->invitee_ids, true), 404);
            } elseif ($action === 'leave') {
                abort_unless(in_array($id, $row->member_ids, true) && $id !== $leader, 403);
            } else {
                abort_unless($leader === $id, 403);
            }
            abort_if($row->sessions()->exists() && $action !== 'decline', 409);
            $pending = $row->invitee_ids ?? [];
            $members = $row->members;
            if ($action === 'disband') {
                foreach (array_unique([...$row->member_ids, ...$pending]) as $user) {
                    $this->notify($actor, $row, $user, 'disbanded');
                }
                $row->delete();

                return;
            }
            if ($action === 'invite') {
                abort_if($target === $id || in_array($target, $pending, true) || count($pending) >= 20, 422);
                $this->assertConnected($id, $target, 'user_id');
                $this->ensureNoActiveTeam($target, 'user_id');
                $pending[] = $target;
                $this->notify($actor, $row, $target, 'invited');
            } elseif (in_array($action, ['accept', 'decline', 'cancel'], true)) {
                abort_unless(in_array($target, $pending, true), 404);
                $pending = array_values(array_diff($pending, [$target]));
                $this->notify($actor, $row, $target, 'cancel');
                if ($action === 'accept') {
                    $this->assertConnected($leader, $id, 'team');
                    $this->ensureNoActiveTeam($id, 'team');
                    $members[] = ['id' => $id, 'name' => $actor->name, 'joined_at' => now()->toIso8601String()];
                    foreach (QuizTeam::query()->whereKeyNot($team)->whereJsonContains('invitee_ids', $id)->lockForUpdate()->get() as $other) {
                        $other->update(['invitee_ids' => array_values(array_diff($other->invitee_ids, [$id]))]);
                        $this->notify($actor, $other, $id, 'cancel');
                    }
                    $this->notify($actor, $row, $leader, 'accepted');
                }
            } else {
                abort_if($target === $leader, 403);
                $member = collect($members)->firstWhere('id', $target);
                abort_unless($member !== null, 404);
                if ($action === 'leave') {
                    abort_if(now()->lt(Carbon::parse(data_get($member, 'joined_at', $row->created_at))->addMinute()), 409);
                    $this->notify($actor, $row, $leader, 'member_left');
                } else {
                    $this->notify($actor, $row, $target, 'removed');
                }
                $members = array_values(array_filter($members, fn (array $m): bool => $m['id'] !== $target));
            }
            $row->update(['members' => $members, 'member_ids' => array_column($members, 'id'), 'invitee_ids' => $pending]);
        }, 3);

        return response()->json(['data' => ['updated' => true]]);
    }

    public function ranking(int $quiz): JsonResponse
    {
        QuizModel::query()->findOrFail($quiz);

        return response()->json(['data' => $this->topSessionsForQuiz($quiz)->take(20)->map(static fn (QuizTeamSession $s): array => [
            'team_id' => $s->team_id, 'name' => $s->team->name, 'score' => $s->score,
        ])]);
    }

    public function start(Request $request, int $teamId): JsonResponse
    {
        $team = QuizTeam::query()->whereKey($teamId)->where('leader_id', $request->user()->id)->firstOrFail();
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

        return response()->json(['data' => ['session_id' => $session->id, 'status' => $session->status]]);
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

    public function abandon(Request $request, int $session): JsonResponse
    {
        $actor = $request->user();
        DB::transaction(function () use ($actor, $session): void {
            $teamId = QuizTeamSession::query()->whereKey($session)->value('team_id');
            $team = QuizTeam::query()->where('leader_id', $actor->id)->whereKey($teamId)->lockForUpdate()->firstOrFail();
            $game = $team->sessions()->whereKey($session)->where('status', 'active')->lockForUpdate()->firstOrFail();
            abort_if(now()->gte($game->started_at->copy()->addMinutes($game->duration_minutes)), 409);
            foreach (array_unique([...$team->member_ids, ...($team->invitee_ids ?? [])]) as $target) {
                $this->notify($actor, $team, $target, 'disbanded');
            }
            $team->delete();
        });

        return response()->json(['data' => ['disbanded' => true]]);
    }

    public function game(Request $request, int $session, ?string $action = null): JsonResponse
    {
        $id = $request->user()->id;
        $data = $action === null ? [] : $request->validate(['index' => 'required|integer|min:0',
            'answers' => [$action === 'advance' ? 'prohibited' : 'required', 'array', 'list', 'min:1', 'max:26'],
            'answers.*' => 'string|max:16|distinct']);

        return DB::transaction(function () use ($session, $id, $action, $data): JsonResponse {
            $game = QuizTeamSession::query()->lockForUpdate()->findOrFail($session);
            abort_unless(in_array($id, array_column($game->roster_snapshot, 'id'), true) && in_array($id, $game->team->member_ids, true), 403);
            $leader = $id === $game->team->leader_id;
            $deadline = $game->started_at->copy()->addMinutes($game->duration_minutes);
            if ($game->status === 'active' && now()->gte($deadline)) {
                $game->update(['status' => 'completed', 'finished_at' => now()]);
            } elseif ($action !== null) {
                abort_unless($game->status === 'active' && $game->question_index === (int) $data['index'], 409);
                abort_unless($leader === ($action !== 'selections'), 403);
                if ($action === 'advance') {
                    abort_if($game->final_answers === null, 409);
                    if ($game->question_index + 1 >= count($game->questions_snapshot)) {
                        $game->update(['status' => 'completed', 'finished_at' => now()]);
                    } else {
                        $game->update(['question_index' => $game->question_index + 1, 'final_answers' => null, 'answer_selections' => []]);
                    }
                } else {
                    abort_if($game->final_answers !== null, 409);
                    $question = $game->questions_snapshot[$game->question_index];
                    $answers = $data['answers'];
                    $key = $question['answers'] ?? [$question['answer'] ?? ''];
                    abort_if(array_diff($answers, array_keys($question['choices'])) !== [] || (count($key) === 1 && count($answers) !== 1), 422);
                    sort($answers);
                    sort($key);
                    if ($leader) {
                        $game->update(['final_answers' => $answers, 'score' => $game->score + (int) ($key === $answers)]);
                    } else {
                        $votes = $game->answer_selections ?? [];
                        $votes[$id] = $answers;
                        $game->update(['answer_selections' => $votes]);
                    }
                }
            }
            $q = $game->questions_snapshot[$game->question_index] ?? null;
            $out = ['session_id' => $session, 'status' => $game->status, 'index' => $game->question_index,
                'deadline_at' => $deadline->toISOString(), 'score' => $game->score, 'total' => count($game->questions_snapshot),
                'roster' => $game->roster_snapshot, 'leader_id' => $game->team->leader_id];
            if ($game->status === 'active' && $q) {
                $out['question'] = ['prompt' => $q['prompt'], 'choices' => $q['choices'], 'multiple' => count($q['answers'] ?? []) > 1];
                $links = app(QuizAttemptSnapshotService::class);
                $out['question']['images'] = $links->imageLinks($q['_images']['prompt'] ?? []);
                foreach ($q['_images']['choices'] ?? [] as $key => $ids) {
                    $out['question']['choice_images'][$key] = $links->imageLinks($ids);
                }
                $out['selections'] = $leader ? $game->answer_selections : ($game->answer_selections[$id] ?? []);
                $out['final_answers'] = $game->final_answers;
                if ($game->final_answers !== null) {
                    $out['correct_answers'] = $q['answers'] ?? [$q['answer'] ?? ''];
                    $out['explanation_images'] = $links->imageLinks($q['_images']['explanation'] ?? []);
                    $out['explanation'] = $q['explanation'] ?? '';
                }
            }

            return response()->json(['data' => $out]);
        });
    }
}
