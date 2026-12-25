<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BudgetApiRequest;
use App\Http\Requests\Api\V1\MonthlyBudgetLimitApiRequest;
use App\Http\Resources\Api\V1\BudgetResource;
use App\Models\Budget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $budgets = $this->currentBudgets($request->user()->id)->with('category')->orderBy('category_id')->paginate(100);

        return BudgetResource::collection($budgets);
    }

    public function store(BudgetApiRequest $request): JsonResponse
    {
        $data = $request->validated();
        $userId = $request->user()->id;
        $period = $this->period();
        $limit = $this->findMonthlyLimit($userId, $period['month'], $period['year']);
        $this->ensureLimitExists($limit);

        $active = $this->currentBudgets($userId)->where('category_id', $data['category_id'])->first();
        if ($active) {
            throw ValidationException::withMessages(['category_id' => [__('api.category_budget_exists')]]);
        }

        $trashed = Budget::onlyTrashed()->where('user_id', $userId)
            ->where('category_id', $data['category_id'])
            ->where('month', $period['month'])->where('year', $period['year'])->first();
        $allocated = (int) $this->currentBudgets($userId)->sum('amount');
        $this->ensureAllocationWithinLimit($allocated + (int) $data['amount'], $limit);

        if ($trashed) {
            $trashed->restore();
            $trashed->update(['amount' => $data['amount']]);
            $budget = $trashed->refresh();
        } else {
            $budget = Budget::query()->create([
                'user_id' => $userId,
                'category_id' => $data['category_id'],
                'amount' => $data['amount'],
                ...$period,
            ]);
        }

        return (new BudgetResource($budget->load('category')))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $budget): BudgetResource
    {
        return new BudgetResource($this->ownedCurrentBudget($request->user()->id, $budget)->load('category'));
    }

    public function update(BudgetApiRequest $request, int $budget): BudgetResource
    {
        $userId = $request->user()->id;
        $model = $this->ownedCurrentBudget($userId, $budget);
        $data = $request->validated();
        $categoryId = (int) ($data['category_id'] ?? $model->category_id);
        $amount = (int) ($data['amount'] ?? $model->amount);
        $period = $this->period();
        $limit = $this->findMonthlyLimit($userId, $period['month'], $period['year']);
        $this->ensureLimitExists($limit);

        $duplicate = $this->currentBudgets($userId)->where('category_id', $categoryId)->whereKeyNot($model->id)->exists();
        $trashedDuplicate = Budget::onlyTrashed()->where('user_id', $userId)
            ->where('category_id', $categoryId)->where('month', $period['month'])->where('year', $period['year'])->exists();
        if ($duplicate || $trashedDuplicate) {
            throw ValidationException::withMessages(['category_id' => [__('api.category_budget_exists')]]);
        }

        $allocated = (int) $this->currentBudgets($userId)->whereKeyNot($model->id)->sum('amount');
        $this->ensureAllocationWithinLimit($allocated + $amount, $limit);
        $model->update(['category_id' => $categoryId, 'amount' => $amount]);

        return new BudgetResource($model->refresh()->load('category'));
    }

    public function destroy(Request $request, int $budget): Response
    {
        $this->ownedCurrentBudget($request->user()->id, $budget)->delete();

        return response()->noContent();
    }

    public function monthlyLimit(Request $request): JsonResponse
    {
        $period = $this->period();

        return response()->json(['data' => [
            'amount' => $this->findMonthlyLimit($request->user()->id, $period['month'], $period['year']) ?: null,
            ...$period,
        ]]);
    }

    public function saveMonthlyLimit(MonthlyBudgetLimitApiRequest $request): JsonResponse
    {
        $userId = $request->user()->id;
        $amount = (int) $request->validated('amount');
        $period = $this->period();
        $allocated = (int) $this->currentBudgets($userId)->sum('amount');
        $this->ensureAllocationWithinLimit($allocated, $amount);

        DB::table('monthly_budget_limits')->updateOrInsert(
            ['user_id' => $userId, ...$period],
            ['amount' => $amount, 'updated_at' => now(), 'created_at' => now()],
        );

        return response()->json(['data' => ['amount' => $amount, ...$period]]);
    }

    /** @return Builder<Budget> */
    private function currentBudgets(int $userId): Builder
    {
        $period = $this->period();

        return Budget::query()->where('user_id', $userId)
            ->where('month', $period['month'])->where('year', $period['year']);
    }

    private function ownedCurrentBudget(int $userId, int $budgetId): Budget
    {
        return $this->currentBudgets($userId)->findOrFail($budgetId);
    }

    /** @return array{month: int, year: int} */
    private function period(): array
    {
        return ['month' => now()->month, 'year' => now()->year];
    }

    private function findMonthlyLimit(int $userId, int $month, int $year): int
    {
        return (int) DB::table('monthly_budget_limits')->where('user_id', $userId)
            ->where('month', $month)->where('year', $year)->value('amount');
    }

    private function ensureLimitExists(int $limit): void
    {
        if ($limit < 1) {
            throw ValidationException::withMessages(['amount' => [__('api.monthly_budget_required')]]);
        }
    }

    private function ensureAllocationWithinLimit(int $allocated, int $limit): void
    {
        if ($allocated > $limit) {
            throw ValidationException::withMessages(['amount' => [__('api.allocation_exceeds_limit')]]);
        }
    }
}
