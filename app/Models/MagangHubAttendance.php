<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $user_id @property string $date @property string $status @property string|null $approval_status */
class MagangHubAttendance extends Model
{
    protected $table = 'maganghub_attendances';

    protected $fillable = ['user_id', 'date', 'status', 'approval_status'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
