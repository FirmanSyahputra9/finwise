<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Services\QuizCatalogService;
use App\Services\QuizRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizCatalogController extends Controller
{
    public function index(Request $request, QuizCatalogService $catalog): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'creator' => ['sometimes', 'string', 'in:all,mine,others'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return response()->json($catalog->list(
            $request->user(),
            $filters['q'] ?? null,
            $filters['creator'] ?? 'all',
            (int) ($filters['page'] ?? 1),
        ));
    }

    public function popular(Request $request, QuizCatalogService $catalog): JsonResponse
    {
        $filters = $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return response()->json($catalog->popular((int) ($filters['page'] ?? 1)));
    }

    public function show(int $quiz, QuizCatalogService $catalog): JsonResponse
    {
        $model = Quiz::query()->with('user:id,name')->findOrFail($quiz);

        return response()->json(['data' => $catalog->detail($model)]);
    }

    public function ranking(Request $request, int $quiz, QuizRankingService $rankings): JsonResponse
    {
        Quiz::query()->findOrFail($quiz);

        return response()->json($rankings->forQuiz($request->user(), $quiz));
    }

    public function globalRanking(Request $request, QuizRankingService $rankings): JsonResponse
    {
        return response()->json($rankings->global($request->user()));
    }
}
