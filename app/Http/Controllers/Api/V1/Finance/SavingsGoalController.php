<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SavingsGoalApiRequest;
use App\Http\Requests\Api\V1\SavingsGoalContributionApiRequest;
use App\Http\Requests\Api\V1\SavingsGoalIndexApiRequest;
use App\Http\Resources\Api\V1\SavingsGoalResource;
use App\Models\SavingsGoal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SavingsGoalController extends Controller
{
    public function index(SavingsGoalIndexApiRequest $request): AnonymousResourceCollection
    {
        $goals = SavingsGoal::query()->where('user_id', $request->user()->id)
            ->orderByRaw('target_date IS NULL')->orderBy('target_date')->latest('id')
            ->paginate($request->integer('per_page', 100));

        return SavingsGoalResource::collection($goals);
    }

    public function store(SavingsGoalApiRequest $request): JsonResponse
    {
        $goal = SavingsGoal::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'saved_amount' => 0,
        ]);

        return (new SavingsGoalResource($goal))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $savingsGoal): SavingsGoalResource
    {
        return new SavingsGoalResource($this->ownedGoal($request->user()->id, $savingsGoal));
    }

    public function update(SavingsGoalApiRequest $request, int $savingsGoal): SavingsGoalResource
    {
        $goal = $this->ownedGoal($request->user()->id, $savingsGoal);
        $goal->update($request->validated());

        return new SavingsGoalResource($goal->refresh());
    }

    public function contribute(SavingsGoalContributionApiRequest $request, int $savingsGoal): SavingsGoalResource
    {
        $goal = $this->ownedGoal($request->user()->id, $savingsGoal);
        $goal->increment('saved_amount', (int) $request->validated('amount'));

        return new SavingsGoalResource($goal->refresh());
    }

    public function destroy(Request $request, int $savingsGoal): Response
    {
        $this->ownedGoal($request->user()->id, $savingsGoal)->delete();

        return response()->noContent();
    }

    private function ownedGoal(int $userId, int $goalId): SavingsGoal
    {
        return SavingsGoal::query()->where('user_id', $userId)->findOrFail($goalId);
    }
}
