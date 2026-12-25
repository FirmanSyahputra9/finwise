<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TransactionSyncApiRequest;
use App\Models\Budget;
use App\Models\Transaction;
use App\Services\Finance\FinanceTransactionNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TransactionSyncController extends Controller
{
    public function __invoke(TransactionSyncApiRequest $request, FinanceTransactionNotifier $notifier): JsonResponse
    {
        $user = $request->user();
        $synced = [];
        $failed = [];

        foreach ($request->validated('transactions') as $item) {
            $validator = Validator::make($item, $this->rules($user->id, $item));
            if ($validator->fails()) {
                $failed[] = [
                    'client_id' => is_string($item['client_id'] ?? null) ? $item['client_id'] : null,
                    'code' => 'validation_failed',
                    'errors' => $validator->errors()->toArray(),
                ];

                continue;
            }

            $data = $validator->validated();
            $existing = Transaction::withTrashed()->where('user_id', $user->id)
                ->where('client_id', $data['client_id'])->first();
            if ($existing) {
                $synced[] = $data['client_id'];

                continue;
            }

            $budget = null;
            $spentBefore = 0;
            if ($data['type'] === TransactionType::Expense->value) {
                $date = Carbon::createFromFormat('Y-m-d', $data['date']);
                $budget = Budget::query()->with('category')->where('user_id', $user->id)
                    ->where('category_id', $data['category_id'])
                    ->where('month', $date->month)->where('year', $date->year)->first();
                $spentBefore = $budget?->spent() ?? 0;
            }

            $transaction = Transaction::query()->firstOrCreate(
                ['user_id' => $user->id, 'client_id' => $data['client_id']],
                [
                    'type' => $data['type'],
                    'amount' => $data['amount'],
                    'date' => $data['date'],
                    'account_id' => $data['account_id'],
                    'to_account_id' => $data['type'] === TransactionType::Transfer->value ? $data['to_account_id'] : null,
                    'category_id' => $data['type'] === TransactionType::Transfer->value ? null : $data['category_id'],
                    'note' => $data['note'] ?? null,
                ],
            );

            if ($transaction->wasRecentlyCreated) {
                $notifier->syncedOffline($user, $transaction, $budget, $spentBefore);
            }

            $synced[] = $data['client_id'];
        }

        return response()->json(['data' => ['synced' => $synced, 'failed' => $failed]]);
    }

    /** @param array<string, mixed> $item
     * @return array<string, list<mixed>>
     */
    private function rules(int $userId, array $item): array
    {
        $type = $item['type'] ?? null;

        return [
            'client_id' => ['required', 'uuid'],
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'date' => ['required', 'date_format:Y-m-d'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->whereNull('deleted_at')],
            'to_account_id' => [
                Rule::requiredIf($type === TransactionType::Transfer->value),
                Rule::prohibitedIf($type !== TransactionType::Transfer->value),
                'nullable', 'integer', 'different:account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId)->whereNull('deleted_at'),
            ],
            'category_id' => [
                Rule::requiredIf($type !== TransactionType::Transfer->value),
                Rule::prohibitedIf($type === TransactionType::Transfer->value),
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId)->where('type', $type)->whereNull('deleted_at'),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
