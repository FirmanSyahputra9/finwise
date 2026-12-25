<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateProfileApiRequest;
use App\Http\Resources\ApiUserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => (new ApiUserResource($request->user()))->resolve($request)]);
    }

    public function update(UpdateProfileApiRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json(['data' => (new ApiUserResource($user->refresh()))->resolve($request)]);
    }
}
