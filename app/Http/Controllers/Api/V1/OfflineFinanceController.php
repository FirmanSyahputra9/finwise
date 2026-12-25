<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\OfflineFinanceSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfflineFinanceController extends Controller
{
    public function snapshot(Request $request): JsonResponse
    {
        return response()->json(['data' => OfflineFinanceSnapshot::forUser($request->user())]);
    }
}
