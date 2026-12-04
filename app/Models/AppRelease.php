<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $version
 * @property string $title
 * @property array<string, list<string>>|null $new_features
 * @property array<string, list<string>>|null $changed_features
 * @property array<string, list<string>>|null $removed_features
 * @property Carbon|null $published_at
 */
class AppRelease extends Model
{
    protected $fillable = ['version', 'title', 'new_features', 'changed_features', 'removed_features', 'published_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'new_features' => 'array',
            'changed_features' => 'array',
            'removed_features' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
