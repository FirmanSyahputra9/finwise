<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string|null $participant_id
 * @property Carbon|null $attendance_date
 */
class MagangHubConnection extends Model
{
    protected $table = 'maganghub_connections';

    protected $fillable = ['user_id', 'participant_id', 'access_token', 'token_type', 'attendance_date'];

    protected function casts(): array
    {
        return ['access_token' => 'encrypted', 'attendance_date' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
