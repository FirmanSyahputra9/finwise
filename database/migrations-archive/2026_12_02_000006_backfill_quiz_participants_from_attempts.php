<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('quiz_participants')->insertUsing(
            ['quiz_id', 'user_id', 'created_at'],
            DB::table('quiz_attempts')
                ->select('quiz_id', 'user_id')
                ->selectRaw('MIN(created_at) as created_at')
                ->groupBy('quiz_id', 'user_id')
        );
    }

    public function down(): void
    {
        // Participation rows may also contain starts recorded after the backfill.
    }
};
