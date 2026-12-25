<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\InviteChatGroupMemberApiRequest;
use App\Http\Requests\Api\V1\StoreChatGroupApiRequest;
use App\Services\ChatGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatGroupController extends Controller
{
    public function index(Request $request, ChatGroupService $groups): JsonResponse
    {
        return response()->json(['data' => $groups->list($request->user())]);
    }

    public function store(StoreChatGroupApiRequest $request, ChatGroupService $groups): JsonResponse
    {
        $group = $groups->create(
            $request->user(),
            $request->validated('name'),
            array_values(array_map('intval', $request->validated('invite_user_ids') ?? [])),
        );

        return response()->json(['data' => [
            'id' => $group->id,
            'name' => $group->name,
            'role' => 'admin',
        ]], 201);
    }

    public function invite(InviteChatGroupMemberApiRequest $request, int $group, ChatGroupService $groups): JsonResponse
    {
        $groups->invite($request->user(), $group, (int) $request->validated('user_id'));

        return response()->json(['data' => ['invited' => true]], 201);
    }

    public function removeMember(Request $request, int $group, int $user, ChatGroupService $groups): JsonResponse
    {
        abort_unless($groups->removeMember($request->user(), $group, $user), 422);

        return response()->json(['data' => ['removed' => true]]);
    }

    public function destroy(Request $request, int $group, ChatGroupService $groups): JsonResponse
    {
        $groups->delete($request->user(), $group);

        return response()->json(['data' => null]);
    }
}
