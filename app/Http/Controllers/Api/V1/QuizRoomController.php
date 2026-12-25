<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Support\Chat\ChatContactNames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuizRoomController extends Controller
{
    public function destroy(Request $request, string $uuid): JsonResponse
    {
        QuizRoom::query()->where('creator_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail()->delete();

        return response()->json(['data' => null]);
    }

    public function store(Request $request, ?string $uuid = null): JsonResponse
    {
        $existing = $uuid === null ? null : QuizRoom::query()->where('creator_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
        $timestamp = 'date_format:Y-m-d\TH:i:sP,Y-m-d\TH:i:sp,Y-m-d\TH:i:s.vp,Y-m-d\TH:i:s.up';
        $data = $request->validate([
            'quiz_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:120'],
            'welcome_message' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'string', $timestamp],
            'ends_at' => ['required', 'string', $timestamp],
            'leaderboard_visibility' => ['required', 'string', Rule::in(QuizRoom::LEADERBOARD_VISIBILITIES)],
            'result_visibility' => ['required', 'string', Rule::in(QuizRoom::RESULT_VISIBILITIES)],
        ]);

        $data['starts_at'] = Carbon::parse($data['starts_at'])->utc()->startOfSecond();
        $data['ends_at'] = Carbon::parse($data['ends_at'])->utc()->startOfSecond();
        if ($data['ends_at']->lte($data['starts_at'])) {
            throw ValidationException::withMessages([
                'ends_at' => [__('validation.after', ['attribute' => 'ends_at', 'date' => 'starts_at'])],
            ]);
        }

        $quiz = Quiz::query()->select('id', 'title')->findOrFail((int) $data['quiz_id']);
        if ($existing) {
            abort_unless($quiz->id === $existing->quiz_id, 422);
            $existing->update($data + ['welcome_message' => null]);

            return response()->json(['data' => $this->details($existing)]);
        }
        $room = QuizRoom::query()->create($data + [
            'uuid' => (string) Str::uuid(),
            'creator_id' => $request->user()->id,
        ]);
        $room->setRelation('quiz', $quiz);

        return response()->json(['data' => $this->details($room)], 201);
    }

    public function join(Request $request): JsonResponse
    {
        $input = $request->validate(['invite' => ['required', 'string', 'max:255']]);
        $uuid = trim($input['invite']);
        if (filter_var($uuid, FILTER_VALIDATE_URL)) {
            $uuid = basename((string) parse_url($uuid, PHP_URL_PATH));
        }
        if (! Str::isUuid($uuid)) {
            throw ValidationException::withMessages([
                'invite' => [__('validation.uuid', ['attribute' => 'invite'])],
            ]);
        }

        $room = QuizRoom::query()->with('quiz:id,title')->where('uuid', $uuid)->firstOrFail();
        $membership = $room->memberships()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['joined_at' => now()],
        );

        return response()->json(['data' => $this->details($room) + [
            'joined_at' => $membership->joined_at->toISOString(),
        ]]);
    }

    /** @return array<string, mixed> */
    private function details(QuizRoom $room): array
    {
        return $this->summary($room) + [
            'welcome_message' => $room->welcome_message,
            'leaderboard_visibility' => $room->leaderboard_visibility,
            'result_visibility' => $room->result_visibility,
        ];
    }

    /** @return array<string, mixed> */
    private function summary(QuizRoom $room): array
    {
        return [
            'uuid' => $room->uuid,
            'name' => $room->name,
            'quiz_id' => $room->quiz_id,
            'quiz_title' => $room->quiz?->title,
            'starts_at' => $room->starts_at->toISOString(),
            'ends_at' => $room->ends_at->toISOString(),
            'status' => $room->status(),
        ];
    }

    private function accessible(Request $request, string $uuid): QuizRoom
    {
        $id = $request->user()->id;
        $room = QuizRoom::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless($room->creator_id === $id || $room->memberships()->where('user_id', $id)->exists(), 404);

        return $room;
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $room = $this->accessible($request, $uuid);
        $id = $request->user()->id;
        $attempt = $room->attempts()->where('user_id', $id)->orderBy('status')->latest('id')->first();

        return response()->json(['data' => $this->details($room) + [
            'is_creator' => $room->creator_id === $id,
            'is_member' => $room->memberships()->where('user_id', $id)->exists(),
            'member_count' => $room->memberships()->count(),
            'invite_url' => route('quiz.room.show', $uuid),
            'attempt_id' => $attempt?->id, 'attempt_status' => $attempt?->status,
        ]]);
    }

    public function members(Request $request, string $uuid): JsonResponse
    {
        $room = $this->accessible($request, $uuid);
        $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:1000000']]);
        $names = ChatContactNames::forOwner($request->user()->id);
        $rows = $room->members()->select('users.id', 'users.name')->addSelect([
            'finished' => QuizAttempt::query()->selectRaw('1')->whereColumn('quiz_attempts.user_id', 'users.id')
                ->where('quiz_room_id', $room->id)->where('status', 'completed')->limit(1),
        ])->orderBy('finished')->orderBy('users.name')->orderBy('users.id')->paginate(20);

        return response()->json(['data' => $rows->getCollection()->map(static fn (User $u): array => [
            'user_id' => $u->id, 'name' => $names->get($u->id) ?: $u->name, 'completed' => (bool) $u->getAttribute('finished'),
        ]), 'meta' => ['page' => $rows->currentPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'per_page' => 20]]);
    }

    public function results(Request $request, string $uuid, string $view, ?int $attempt = null): JsonResponse
    {
        $room = $this->accessible($request, $uuid);
        $id = $request->user()->id;
        $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:1000000']]);
        $query = $room->attempts()->where('status', 'completed');
        $completed = (clone $query)->where('user_id', $id)->exists();
        $ranking = $view === 'leaderboard';
        $visibility = $ranking ? $room->leaderboard_visibility : $room->result_visibility;
        $allowed = $room->creator_id === $id || $visibility === ($ranking ? 'all_joined' : 'all_members')
            || ($visibility === 'completed_only' && $completed);
        if (! $allowed) {
            abort_if($ranking, 403);
            $query->where('user_id', $id);
        }
        if ($attempt !== null) {
            abort_if($ranking, 404);
            $row = $query->whereKey($attempt)->firstOrFail();

            return response()->json(['data' => app(QuizAttemptService::class)->result($row->user, $attempt, $room->id)]);
        }
        if ($ranking) {
            $query->orderByDesc('score_points')->orderByDesc('score')->orderBy('duration_seconds')->oldest()->orderBy('user_id')->orderBy('id');
        } else {
            $query->latest()->latest('id');
        }
        $names = ChatContactNames::forOwner($id);
        $rows = $query->with('user:id,name')->paginate(20);

        return response()->json(['data' => $rows->getCollection()->map(static fn (QuizAttempt $row): array => [
            'attempt_id' => $row->id, 'user_id' => $row->user_id, 'name' => $names->get($row->user_id) ?: $row->user->name,
            'score' => $row->score, 'total_questions' => $row->total_questions, 'score_points' => $row->score_points,
            'max_score_points' => $row->max_score_points, 'duration_seconds' => $row->duration_seconds,
        ]), 'meta' => ['page' => $rows->currentPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'per_page' => 20]]);
    }

    public function reset(Request $request, string $uuid, int $user): JsonResponse
    {
        $room = QuizRoom::query()->where('creator_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
        DB::transaction(function () use ($room, $user): void {
            $room->memberships()->where('user_id', $user)->lockForUpdate()->firstOrFail();
            $query = $room->attempts()->where('user_id', $user);
            abort_unless((clone $query)->where('status', 'completed')->exists(), 404);
            $query->delete();
        });

        return response()->json(['data' => ['reset' => true]]);
    }

    public function play(Request $request, string $uuid, ?int $attempt = null, ?int $index = null): JsonResponse
    {
        $service = app(QuizAttemptService::class);
        $user = $request->user();

        return DB::transaction(function () use ($request, $uuid, $attempt, $index, $service, $user): JsonResponse {
            $room = QuizRoom::query()->where('uuid', $uuid)->firstOrFail();
            $room->memberships()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            abort_if($room->status() === 'upcoming', 403);
            abort_if($room->status() === 'ended', 410);
            $query = $room->attempts()->where('user_id', $user->id);
            abort_if((clone $query)->where('status', 'completed')->exists(), 409);
            $id = $room->id;
            if ($attempt === null) {
                $current = $query->where('status', 'in_progress')->latest('id')->first();
                $entry = $current ?? $service->startSolo($user, $room->quiz, $id)['attempt'];

                return response()->json(['data' => ['attempt_id' => $entry->id, 'total_questions' => $entry->total_questions, 'status' => $entry->status]], $current ? 200 : 201);
            }
            $query->whereKey($attempt)->where('status', 'in_progress')->lockForUpdate()->firstOrFail();
            if ($index !== null) {
                if ($request->isMethod('put')) {
                    $data = $request->validate(['check' => ['sometimes', 'boolean'], 'doubtful' => ['sometimes', 'boolean'], 'answer_ids' => ['present', 'array', 'max:20'], 'answer_ids.*' => ['required', 'string', 'distinct', 'max:100']]);
                    $result = $service->saveAnswer($user, $attempt, $index, array_values($data['answer_ids']), $id, $request->boolean('check'), $request->boolean('doubtful'));
                } else {
                    $result = $service->question($user, $attempt, $index, $id);
                }
            } else {
                $result = $request->routeIs('*.advance') ? $service->advanceCategory($user, $attempt, $id) : $service->completeSolo($user, $attempt, $id);
            }

            return response()->json(['data' => $result]);
        });
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'scope' => ['sometimes', 'string', 'in:created,joined'],
            'view' => ['sometimes', 'string', 'in:dashboard,all'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $userId = $request->user()->id;
        $joined = ($filters['scope'] ?? 'created') === 'joined';
        $rooms = QuizRoom::query()->with('quiz:id,title')->latest()->latest('id');
        if ($joined) {
            $rooms->where('creator_id', '!=', $userId)
                ->whereHas('memberships', fn ($query) => $query->where('user_id', $userId));
        } else {
            $rooms->where('creator_id', $userId);
        }

        if (($filters['view'] ?? 'dashboard') === 'dashboard') {
            $now = now();
            $rooms->where('ends_at', '>', $now);
            if ($joined) {
                $rooms->where('starts_at', '<=', $now)
                    ->whereDoesntHave('attempts', fn ($query) => $query->where('user_id', $userId)->where('status', 'completed'));
            }
        }

        $total = $rooms->count();
        $lastPage = max(1, (int) ceil($total / 10));
        $page = min((int) ($filters['page'] ?? 1), $lastPage);
        $items = $rooms->forPage($page, 10)->get();

        return response()->json([
            'data' => $items->map($this->summary(...)),
            'meta' => ['page' => $page, 'per_page' => 10, 'total' => $total, 'last_page' => $lastPage],
        ]);
    }
}
