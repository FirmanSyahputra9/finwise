<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AccountApiRequest;
use App\Http\Requests\Api\V1\AccountIndexApiRequest;
use App\Http\Resources\Api\V1\AccountResource;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AccountController extends Controller
{
    public function index(AccountIndexApiRequest $request): AnonymousResourceCollection
    {
        $accounts = Account::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->paginate($request->integer('per_page', 100));

        return AccountResource::collection($accounts);
    }

    public function store(AccountApiRequest $request): JsonResponse
    {
        $account = Account::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return (new AccountResource($account))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $account): AccountResource
    {
        return new AccountResource($this->ownedAccount($request->user()->id, $account));
    }

    public function update(AccountApiRequest $request, int $account): AccountResource
    {
        $model = $this->ownedAccount($request->user()->id, $account);
        $model->fill($request->validated())->save();

        return new AccountResource($model->refresh());
    }

    public function destroy(Request $request, int $account): Response
    {
        $model = $this->ownedAccount($request->user()->id, $account);
        $hasTransactions = Transaction::withTrashed()
            ->where('user_id', $request->user()->id)
            ->where(fn ($query) => $query->where('account_id', $model->id)->orWhere('to_account_id', $model->id))
            ->exists();

        abort_if($hasTransactions, 409, __('api.account_has_transactions'));
        $model->delete();

        return response()->noContent();
    }

    private function ownedAccount(int $userId, int $accountId): Account
    {
        return Account::query()->where('user_id', $userId)->findOrFail($accountId);
    }
}
