<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SudokuGame extends Model
{
    protected $fillable = [
        'user_id', 'difficulty', 'puzzle', 'solution', 'board', 'status',
        'mistakes', 'score', 'elapsed_seconds', 'started_at', 'completed_at',
        'grid_size', 'box_rows', 'box_columns', 'active_since',
    ];

    protected function casts(): array
    {
        return [
            'puzzle' => 'array',
            'solution' => 'array',
            'board' => 'array',
            'started_at' => 'datetime',
            'active_since' => 'datetime',
            'completed_at' => 'datetime',
            'grid_size' => 'integer',
            'box_rows' => 'integer',
            'box_columns' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
