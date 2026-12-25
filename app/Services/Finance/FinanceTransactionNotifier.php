<?php

namespace App\Services\Finance;

use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\FinanceActivityNotification;

class FinanceTransactionNotifier
{
    public function created(User $user, Transaction $transaction, ?Budget $budget, int $spentBefore): void
    {
        $this->notifyTransaction($user, $transaction, 'notification_saved', 'notification_recorded');
        $this->notifyBudgetThreshold($user, $transaction, $budget, $spentBefore);
    }

    public function syncedOffline(User $user, Transaction $transaction, ?Budget $budget, int $spentBefore): void
    {
        $this->notifyTransaction($user, $transaction, 'notification_offline_synced', 'notification_offline_recorded');
        $this->notifyBudgetThreshold($user, $transaction, $budget, $spentBefore);
    }

    private function notifyTransaction(User $user, Transaction $transaction, string $titleKey, string $messageKey): void
    {
        $type = $transaction->type->value;
        $amount = 'IDR '.number_format($transaction->amount, 0, ',', '.');

        $user->notify(new FinanceActivityNotification([
            'title_key' => $titleKey,
            'message_key' => $messageKey,
            'message_params' => ['type' => $type, 'amount' => $amount],
            'title' => __('ui.'.$titleKey),
            'message' => __('ui.'.$messageKey, ['type' => __('ui.'.$type), 'amount' => $amount]),
        ]));
    }

    private function notifyBudgetThreshold(User $user, Transaction $transaction, ?Budget $budget, int $spentBefore): void
    {
        if ($transaction->type !== TransactionType::Expense || ! $budget || $budget->amount <= 0) {
            return;
        }

        $spentAfter = $spentBefore + $transaction->amount;
        if ($spentBefore < $budget->amount && $spentAfter >= $budget->amount) {
            $titleKey = 'notification_budget_reached';
        } elseif ($spentBefore < $budget->amount * 0.8 && $spentAfter >= $budget->amount * 0.8) {
            $titleKey = 'notification_budget_low';
        } else {
            return;
        }

        $rp = fn (int $value): string => 'IDR '.number_format($value, 0, ',', '.');
        $params = [
            'category' => $budget->category->name,
            'spent' => $rp($spentAfter),
            'budget' => $rp($budget->amount),
        ];
        $user->notify(new FinanceActivityNotification([
            'title_key' => $titleKey,
            'message_key' => 'notification_budget_detail',
            'message_params' => $params,
            'title' => __('ui.'.$titleKey),
            'message' => __('ui.notification_budget_detail', $params),
        ]));
    }
}
