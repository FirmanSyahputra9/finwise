<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TransactionApiRequest;
use App\Http\Requests\Api\V1\TransactionIndexApiRequest;
use App\Http\Resources\Api\V1\TransactionResource;
use App\Models\Budget;
use App\Models\Transaction;
use App\Services\Finance\FinanceTransactionNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(TransactionIndexApiRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $transactions = $this->filtered($request)->paginate((int) ($filters['per_page'] ?? 15));

        return TransactionResource::collection($transactions);
    }

    /** @return Builder<Transaction> */
    private function filtered(TransactionIndexApiRequest $request): Builder
    {
        $filters = $request->validated();

        return Transaction::query()
            ->with(['account', 'toAccount', 'category'])
            ->where('user_id', $request->user()->id)
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['account_id'] ?? null, fn ($query, int $accountId) => $query->where(fn ($accounts) => $accounts
                ->where('account_id', $accountId)->orWhere('to_account_id', $accountId)))
            ->when($filters['category_id'] ?? null, fn ($query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('date', '<=', $date))
            ->when(trim((string) ($filters['search'] ?? '')) !== '', function ($query) use ($filters): void {
                $search = trim((string) $filters['search']);
                $query->where(fn ($matches) => $matches
                    ->where('note', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($account) => $account->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('toAccount', fn ($account) => $account->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%")));
            })
            ->latest('date')->latest('id');
    }

    public function export(TransactionIndexApiRequest $request): StreamedResponse
    {
        $query = $this->filtered($request);

        return response()->streamDownload(static function () use ($query): void {
            $file = fopen('php://output', 'wb');
            if ($file === false) {
                throw new \RuntimeException('CSV unavailable');
            }
            fputcsv($file, ['id', 'date', 'type', 'amount', 'account', 'to_account', 'category', 'note'], ',', '"', '');
            $safe = static fn (?string $text): string => preg_match('/^[\x00-\x20]*[=+@-]/', $text ?? '') ? "'".$text : ($text ?? '');
            foreach ($query->lazy(500) as $row) {
                fputcsv($file, [$row->id, $row->date->toDateString(), $row->type->value, (int) $row->amount,
                    $safe($row->account?->name), $safe($row->toAccount?->name), $safe($row->category?->name), $safe($row->note)], ',', '"', '');
            }
            fclose($file);
        }, 'transactions.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function store(TransactionApiRequest $request, FinanceTransactionNotifier $notifier): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $budget = null;
        $spentBefore = 0;

        if ($data['type'] === TransactionType::Expense->value) {
            $date = Carbon::createFromFormat('Y-m-d', $data['date']);
            $budget = Budget::query()->with('category')
                ->where('user_id', $user->id)
                ->where('category_id', $data['category_id'])
                ->where('month', $date->month)->where('year', $date->year)
                ->first();
            $spentBefore = $budget?->spent() ?? 0;
        }

        $transaction = Transaction::query()->create([
            ...$data,
            'user_id' => $user->id,
            'to_account_id' => $data['type'] === TransactionType::Transfer->value ? $data['to_account_id'] : null,
            'category_id' => $data['type'] === TransactionType::Transfer->value ? null : $data['category_id'],
        ]);
        $notifier->created($user, $transaction, $budget, $spentBefore);

        return (new TransactionResource($transaction->load(['account', 'toAccount', 'category'])))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $transaction): TransactionResource
    {
        return new TransactionResource($this->ownedTransaction($request->user()->id, $transaction)->load(['account', 'toAccount', 'category']));
    }

    public function update(TransactionApiRequest $request, int $transaction): TransactionResource
    {
        $model = $this->ownedTransaction($request->user()->id, $transaction);
        $data = $request->validated();
        $data['to_account_id'] = $data['type'] === TransactionType::Transfer->value ? $data['to_account_id'] : null;
        $data['category_id'] = $data['type'] === TransactionType::Transfer->value ? null : $data['category_id'];
        $model->fill($data)->save();

        return new TransactionResource($model->refresh()->load(['account', 'toAccount', 'category']));
    }

    public function destroy(Request $request, int $transaction): Response
    {
        $this->ownedTransaction($request->user()->id, $transaction)->delete();

        return response()->noContent();
    }

    private function ownedTransaction(int $userId, int $transactionId): Transaction
    {
        return Transaction::query()->where('user_id', $userId)->findOrFail($transactionId);
    }
}
