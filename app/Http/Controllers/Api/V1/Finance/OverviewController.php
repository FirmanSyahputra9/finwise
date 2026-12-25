<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AnalysisApiRequest;
use App\Models\Budget;
use App\Models\Transaction;
use App\Support\OfflineFinanceSnapshot;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OverviewController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $snapshot = OfflineFinanceSnapshot::forUser($request->user());

        return response()->json(['data' => [
            'summary' => [
                ...$snapshot['summary'],
                'allocated_budget' => (int) Budget::query()->where('user_id', $request->user()->id)
                    ->where('month', now()->month)->where('year', now()->year)->sum('amount'),
            ],
            'accounts' => $snapshot['accounts'],
            'recent_transactions' => collect($snapshot['transactions'])->take(5)->values(),
            'budgets' => $snapshot['budgets'],
            'goals' => $snapshot['goals'],
        ]]);
    }

    public function analysis(AnalysisApiRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $period = $filters['period'] ?? 'daily';
        $incomeIds = array_map('intval', $filters['income_category_ids'] ?? []);
        $expenseIds = array_map('intval', $filters['expense_category_ids'] ?? []);
        $userId = $request->user()->id;
        $buckets = collect($this->buckets($period));
        if (isset($filters['date_from'],$filters['date_to'])) {
            $from = CarbonImmutable::parse($filters['date_from']);
            $to = CarbonImmutable::parse($filters['date_to']);
            $buckets = collect();
            while ($from->lte($to)) {
                if ($buckets->count() >= 100) {
                    throw ValidationException::withMessages(['date_to' => [__('validation.max.array', ['attribute' => 'period', 'max' => 100])]]);
                }
                $end = match ($period) {
                    'weekly' => $from->endOfWeek(),
                    'monthly' => $from->endOfMonth(),
                    'yearly' => $from->endOfYear(),
                    default => $from,
                };
                $buckets->push($this->bucket($from->toDateString(), $from, $end->min($to)));
                $from = $end->addDay()->startOfDay();
            }
        }

        $rows = $buckets->map(function (array $bucket) use ($incomeIds, $expenseIds, $userId): array {
            $sum = fn (TransactionType $type, array $categoryIds): int => (int) Transaction::query()
                ->where('user_id', $userId)->ofType($type)
                ->whereDate('date', '>=', $bucket['from'])->whereDate('date', '<=', $bucket['to'])
                ->when($categoryIds !== [], fn ($query) => $query->whereIn('category_id', $categoryIds))
                ->sum('amount');

            return [
                'label' => $bucket['label'],
                'from' => $bucket['from'],
                'to' => $bucket['to'],
                'income' => $sum(TransactionType::Income, $incomeIds),
                'expense' => $sum(TransactionType::Expense, $expenseIds),
            ];
        });

        $totalIncome = (int) $rows->sum('income');
        $totalExpense = (int) $rows->sum('expense');
        $averageMode = $filters['average_mode'] ?? 'all';
        $incomeCount = $averageMode === 'active' ? max(1, $rows->where('income', '>', 0)->count()) : max(1, $rows->count());
        $expenseCount = $averageMode === 'active' ? max(1, $rows->where('expense', '>', 0)->count()) : max(1, $rows->count());
        $now = isset($filters['date_to']) ? CarbonImmutable::parse($filters['date_to']) : now();
        $budgets = Budget::query()->with('category')->where('user_id', $userId)
            ->where('month', $now->month)->where('year', $now->year)->get()
            ->map(fn (Budget $budget): array => [
                'id' => $budget->id,
                'category' => ['id' => $budget->category->id, 'name' => $budget->category->name],
                'amount' => $budget->amount,
                'spent' => $budget->spent(),
            ])->values();

        return response()->json(['data' => [
            'period' => $period,
            'average_mode' => $averageMode,
            'rows' => $rows->values(),
            'totals' => ['income' => $totalIncome, 'expense' => $totalExpense],
            'averages' => ['income' => intdiv($totalIncome, $incomeCount), 'expense' => intdiv($totalExpense, $expenseCount)],
            'budgets' => $budgets,
            'monthly_budget' => (int) DB::table('monthly_budget_limits')->where('user_id', $userId)
                ->where('month', $now->month)->where('year', $now->year)->value('amount'),
        ]]);
    }

    /** @return list<array{label: string, from: string, to: string}> */
    private function buckets(string $period): array
    {
        $now = now();

        return match ($period) {
            'weekly' => array_map(fn (int $offset): array => $this->bucket(
                __('ui.weekly_short').' '.(4 - $offset),
                $now->copy()->subWeeks($offset)->startOfWeek(),
                $now->copy()->subWeeks($offset)->endOfWeek(),
            ), range(3, 0)),
            'monthly' => array_map(fn (int $offset): array => $this->bucket(
                $now->copy()->subMonthsNoOverflow($offset)->translatedFormat('M'),
                $now->copy()->subMonthsNoOverflow($offset)->startOfMonth(),
                $now->copy()->subMonthsNoOverflow($offset)->endOfMonth(),
            ), range(5, 0)),
            'yearly' => array_map(fn (int $offset): array => $this->bucket(
                (string) $now->copy()->subYears($offset)->year,
                $now->copy()->subYears($offset)->startOfYear(),
                $now->copy()->subYears($offset)->endOfYear(),
            ), range(4, 0)),
            default => array_map(fn (int $offset): array => $this->bucket(
                $now->copy()->subDays($offset)->translatedFormat('D'),
                $now->copy()->subDays($offset)->startOfDay(),
                $now->copy()->subDays($offset)->endOfDay(),
            ), range(6, 0)),
        };
    }

    /** @return array{label: string, from: string, to: string} */
    private function bucket(string $label, CarbonInterface $from, CarbonInterface $to): array
    {
        return ['label' => $label, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
    }
}
