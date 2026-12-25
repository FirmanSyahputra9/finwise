<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EnterSudokuNumberApiRequest;
use App\Http\Requests\Api\V1\StartSudokuApiRequest;
use App\Http\Resources\ApiSudokuGameResource;
use App\Services\SudokuGameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SudokuController extends Controller
{
    public function current(Request $request, SudokuGameService $games): JsonResponse
    {
        $game = $games->current($request->user());

        return response()->json(['data' => $game ? (new ApiSudokuGameResource($game))->resolve($request) : null]);
    }

    public function start(StartSudokuApiRequest $request, SudokuGameService $games): JsonResponse
    {
        $game = $games->start($request->user(), $request->validated('difficulty'));

        return response()->json(['data' => (new ApiSudokuGameResource($game))->resolve($request)], 201);
    }

    public function enterNumber(EnterSudokuNumberApiRequest $request, int $game, int $index, SudokuGameService $games): JsonResponse
    {
        $result = $games->enterNumber($request->user(), $game, $index, (int) $request->validated('number'));
        abort_unless($result['game'] !== null, 404);

        return response()->json(['data' => [
            'result' => $result['result'],
            'game' => (new ApiSudokuGameResource($result['game']))->resolve($request),
        ]]);
    }

    public function clear(Request $request, int $game, int $index, SudokuGameService $games): JsonResponse
    {
        $result = $games->clearCell($request->user(), $game, $index);
        abort_unless($result['game'] !== null, 404);

        return response()->json(['data' => [
            'result' => $result['result'],
            'game' => (new ApiSudokuGameResource($result['game']))->resolve($request),
        ]]);
    }

    public function resume(Request $request, int $game, SudokuGameService $games): JsonResponse
    {
        $current = $games->resume($request->user(), $game);
        abort_unless($current !== null, 404);

        return response()->json(['data' => (new ApiSudokuGameResource($current))->resolve($request)]);
    }

    public function pause(Request $request, int $game, SudokuGameService $games): JsonResponse
    {
        $current = $games->pause($request->user(), $game);
        abort_unless($current !== null, 404);

        return response()->json(['data' => (new ApiSudokuGameResource($current))->resolve($request)]);
    }
}
