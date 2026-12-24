<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Otomatis isi user_id saat create dan batasi query ke data milik user login.
 *
 * @mixin Model
 */
trait BelongsToUser
{
    protected static function bootBelongsToUser(): void
    {
        forward_static_call([static::class, 'addGlobalScope'], 'owner', function (Builder $query) {
            if (Auth::check()) {
                $query->where($query->getModel()->getTable().'.user_id', Auth::id());
            }
        });

        forward_static_call([static::class, 'creating'], function (Model $model) {
            if (! $model->getAttribute('user_id') && Auth::check()) {
                $model->setAttribute('user_id', Auth::id());
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
