<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property AccountType $type
 * @property int $opening_balance
 * @property int $balance
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Account extends Model
{
    use BelongsToUser, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'opening_balance' => 'integer',
        ];
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Saldo dihitung dari transaksi, bukan disimpan, supaya tidak pernah out of sync. */
    public function getBalanceAttribute(): int
    {
        $sum = fn (string $type) => (int) $this->transactions()->where('type', $type)->sum('amount');

        $transferIn = (int) Transaction::where('to_account_id', $this->id)->sum('amount');

        return $sum('income')
            - $sum('expense')
            - $sum('transfer')
            + $transferIn;
    }
}
