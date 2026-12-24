<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string|null $participant_id
 * @property string|null $participant_name
 * @property string $access_token
 * @property Carbon|null $internship_start_date
 * @property Carbon|null $internship_end_date
 * @property Carbon|null $attendance_date
 */
class MagangHubConnection extends Model
{
    protected $table = 'maganghub_connections';

    protected $fillable = [
        'user_id',
        'participant_id',
        'participant_name',
        'internship_start_date',
        'internship_end_date',
        'access_token',
        'token_type',
        'attendance_date',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'attendance_date' => 'date',
            'internship_start_date' => 'date',
            'internship_end_date' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
