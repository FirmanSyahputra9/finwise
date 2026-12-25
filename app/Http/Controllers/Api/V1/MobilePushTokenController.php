<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreMobilePushTokenRequest;
use App\Models\MobilePushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobilePushTokenController extends Controller
{
    public function store(StoreMobilePushTokenRequest $request): JsonResponse
    {
        $data = $request->validated();
        $token = $data['token'];
        MobilePushToken::query()->updateOrCreate(
            ['token_hash' => hash('sha256', $token)],
            ['user_id' => $request->user()->id, 'token' => $token, 'platform' => $data['platform']],
        );

        return response()->json(['data' => ['registered' => true]], 200);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'min:20', 'max:4096']]);
        $request->user()->mobilePushTokens()->where('token_hash', hash('sha256', $data['token']))->delete();

        return response()->json(['data' => ['registered' => false]]);
    }
}
