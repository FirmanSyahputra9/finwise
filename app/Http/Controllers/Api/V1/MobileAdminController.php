<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileAdminController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        abort_unless($request->user()->id === 1, 403);
        $request->validate(['page' => 'sometimes|integer|min:1|max:1000000', 'search' => 'sometimes|string|max:100']);
        $rows = User::query()->select(['id', 'name', 'email', 'email_verified_at', 'created_at'])
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->input('search').'%'))
            ->orderBy('id')->paginate(20);

        return response()->json(['data' => $rows->getCollection()->map(static fn (User $u): array => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'verified' => $u->email_verified_at !== null, 'created_at' => $u->created_at?->toISOString(),
        ]), 'meta' => ['page' => $rows->currentPage(), 'total' => $rows->total(), 'per_page' => 20, 'last_page' => $rows->lastPage()]]);
    }

    public function bloom(Request $request): JsonResponse
    {
        abort_unless($request->user()->id === 1, 403);

        return response()->json(['data' => ['settings' => BloomGameSetting::current(), 'saves' => BloomGardenSave::query()->count()]]);
    }
}
