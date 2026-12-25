<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RespondChatConnectionApiRequest;
use App\Http\Requests\Api\V1\StoreChatConnectionApiRequest;
use App\Services\ChatConnectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatConnectionController extends Controller
{
    public function index(Request $request, ChatConnectionService $connections): JsonResponse
    {
        $filters = $request->validate(['status' => ['sometimes', 'string', 'in:pending,accepted']]);

        return response()->json(['data' => $connections->list($request->user(), $filters['status'] ?? null)]);
    }

    public function store(StoreChatConnectionApiRequest $request, ChatConnectionService $connections): JsonResponse
    {
        $result = $connections->requestByProfileId($request->user(), $request->validated('profile_id'));

        return response()->json(['data' => [
            'id' => $result['connection']->id,
            'status' => $result['connection']->status,
            'direction' => $result['connection']->requested_by === $request->user()->id ? 'outgoing' : 'incoming',
        ]], $result['created'] ? 201 : 200);
    }

    public function respond(RespondChatConnectionApiRequest $request, int $connection, ChatConnectionService $connections): JsonResponse
    {
        $accepted = $request->boolean('accept');
        $result = $connections->respond($request->user(), $connection, $accepted);

        return response()->json(['data' => [
            'id' => $result->id,
            'status' => $accepted ? 'accepted' : 'declined',
        ]]);
    }

    public function updateNickname(Request $request, int $connection, ChatConnectionService $connections): JsonResponse
    {
        $data = $request->validate(['nickname' => ['required', 'string', 'min:1', 'max:50']]);

        return response()->json(['data' => [
            'nickname' => $connections->setNickname($request->user(), $connection, $data['nickname']),
        ]]);
    }

    public function destroyNickname(Request $request, int $connection, ChatConnectionService $connections): JsonResponse
    {
        $connections->clearNickname($request->user(), $connection);

        return response()->json(status: 204);
    }
}
