<?php

namespace App\Livewire;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Support\OfflineFinanceSnapshot;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        $now = now();

        $month = fn (TransactionType $type) => (int) Transaction::ofType($type)
            ->inMonth($now->year, $now->month)
            ->sum('amount');

        $accounts = Account::all();
        $offlineDataJson = json_encode(OfflineFinanceSnapshot::forCurrentUser(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

        return view('livewire.dashboard', [
            'totalBalance' => $accounts->sum->balance,
            'income' => $month(TransactionType::Income),
            'expense' => $month(TransactionType::Expense),
            'accounts' => $accounts,
            'offlineCategories' => Category::orderBy('name')->get(),
            'offlineDataJson' => $offlineDataJson,
            'recent' => Transaction::with(['category', 'account'])->latest('date')->latest('id')->limit(5)->get(),
            'budgets' => Budget::with('category')->where('month', $now->month)->where('year', $now->year)->get(),
            'monthlyBudget' => (int) DB::table('monthly_budget_limits')->where('user_id', auth()->id())->where('month', $now->month)->where('year', $now->year)->value('amount'),
            'allocatedBudget' => (int) Budget::where('month', $now->month)->where('year', $now->year)->sum('amount'),
        ]);
    }
}
