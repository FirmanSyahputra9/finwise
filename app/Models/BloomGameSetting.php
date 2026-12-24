<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property array<string, mixed>|null $settings */
class BloomGameSetting extends Model
{
    protected $fillable = ['settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    /** @return array<string, mixed> */
    public static function current(): array
    {
        return static::query()->find(1)->settings ?? [];
    }

    /** @param array<string, mixed> $settings */
    public static function store(array $settings): void
    {
        static::query()->updateOrCreate(['id' => 1], ['settings' => $settings]);
    }
}
