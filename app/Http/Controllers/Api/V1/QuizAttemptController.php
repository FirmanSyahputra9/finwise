<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Services\QuizAttemptService;
use App\Services\QuizAttemptSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizAttemptController extends Controller
{
    public function history(Request $request, int $quiz, QuizAttemptService $attempts): JsonResponse
    {
        $filters = $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return response()->json($attempts->history($request->user(), $quiz, (int) ($filters['page'] ?? 1)));
    }

    public function store(Request $request, int $quiz, QuizAttemptService $attempts, QuizAttemptSnapshotService $snapshots): JsonResponse
    {
        $model = Quiz::query()->findOrFail($quiz);
        $started = $attempts->startSolo($request->user(), $model);
        $attempt = $started['attempt'];
        $questions = $started['snapshot']['questions'];

        return response()->json(['data' => [
            'attempt_id' => (int) $attempt->id,
            'quiz_id' => (int) $attempt->quiz_id,
            'status' => $attempt->status,
            'started_at' => $attempt->created_at?->toISOString(),
            'duration_minutes' => (int) $model->duration_minutes,
            'total_questions' => (int) $attempt->total_questions,
            'question' => $snapshots->publicQuestion($questions[0], 0),
        ]], 201);
    }

    public function question(Request $request, int $attempt, int $index, QuizAttemptService $attempts): JsonResponse
    {
        return response()->json(['data' => $attempts->question($request->user(), $attempt, $index)]);
    }

    public function saveAnswer(Request $request, int $attempt, int $index, QuizAttemptService $attempts): JsonResponse
    {
        $data = $request->validate([
            'check' => ['sometimes', 'boolean'], 'doubtful' => ['sometimes', 'boolean'], 'answer_ids' => ['present', 'array', 'max:20'],
            'answer_ids.*' => ['required', 'string', 'max:100', 'distinct'],
        ]);

        return response()->json(['data' => $attempts->saveAnswer($request->user(), $attempt, $index, array_values($data['answer_ids']), null, $request->boolean('check'), $request->boolean('doubtful'))]);
    }

    public function advanceCategory(Request $request, int $attempt, QuizAttemptService $attempts): JsonResponse
    {
        return response()->json(['data' => $attempts->advanceCategory($request->user(), $attempt)]);
    }

    public function result(Request $request, int $attempt, QuizAttemptService $attempts): JsonResponse
    {
        return response()->json(['data' => $attempts->result($request->user(), $attempt)]);
    }

    public function complete(Request $request, int $attempt, QuizAttemptService $attempts): JsonResponse
    {
        return response()->json(['data' => $attempts->completeSolo($request->user(), $attempt)]);
    }
}
