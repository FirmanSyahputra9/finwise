<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMarioScoreApiRequest;
use App\Services\MarioScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarioController extends Controller
{
    public function storeScore(StoreMarioScoreApiRequest $request, MarioScoreService $scores): JsonResponse
    {
        $result = $scores->record($request->user(), (int) $request->validated('score'), $request->validated('session_id'));

        return response()->json(['data' => $result], $result['duplicate'] ? 200 : 201);
    }

    public function rankings(Request $request, MarioScoreService $scores): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['sometimes', 'string', 'in:single,cumulative'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $ranking = $scores->rankings($data['mode'] ?? 'single', (int) ($data['per_page'] ?? 20), (int) ($data['page'] ?? 1));

        return response()->json($ranking);
    }
}
