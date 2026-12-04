<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActiveUsers
{
    public const ONLINE_WINDOW_MINUTES = 5;

    /** @return Collection<int, int> */
    public static function ids(): Collection
    {
        if (! self::usesDatabaseSessions()) {
            return collect();
        }

        return DB::table(config('session.table', 'sessions'))
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes(self::ONLINE_WINDOW_MINUTES)->timestamp)
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id);
    }

    public static function usesDatabaseSessions(): bool
    {
        $table = (string) config('session.table', 'sessions');

        return config('session.driver') === 'database'
            && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table) === 1
            && Schema::hasTable($table);
    }

    public static function endOtherSessions(string $currentSessionId): int
    {
        abort_unless(self::usesDatabaseSessions(), 422);

        return DB::table(config('session.table', 'sessions'))
            ->whereNotNull('user_id')
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }
}
