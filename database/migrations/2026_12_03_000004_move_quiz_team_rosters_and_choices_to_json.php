<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_teams', function (Blueprint $table) {
            $table->json('member_ids')->nullable();
            $table->json('members')->nullable();
            $table->json('invitee_ids')->nullable();
        });
        Schema::table('quiz_team_sessions', function (Blueprint $table) {
            $table->json('answer_selections')->nullable();
        });

        foreach (DB::table('quiz_teams')->get() as $team) {
            $members = DB::table('quiz_team_members')
                ->join('users', 'users.id', '=', 'quiz_team_members.user_id')
                ->where('team_id', $team->id)
                ->where('status', 'accepted')
                ->orderBy('user_id')
                ->get(['quiz_team_members.user_id', 'users.name'])
                ->map(fn (object $member): array => ['id' => (int) $member->user_id, 'name' => (string) $member->name])
                ->all();
            $inviteeIds = DB::table('quiz_team_members')
                ->where('team_id', $team->id)
                ->where('status', 'invited')
                ->orderBy('user_id')
                ->pluck('user_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            DB::table('quiz_teams')->where('id', $team->id)->update([
                'member_ids' => json_encode(array_column($members, 'id'), JSON_THROW_ON_ERROR),
                'members' => json_encode($members, JSON_THROW_ON_ERROR),
                'invitee_ids' => json_encode($inviteeIds, JSON_THROW_ON_ERROR),
            ]);
        }

        foreach (DB::table('quiz_team_sessions')->get(['id', 'question_index']) as $session) {
            $selections = [];
            foreach (DB::table('quiz_team_answers')->where('session_id', $session->id)->get(['user_id', 'answers']) as $answer) {
                $selections[(string) $answer->user_id] = json_decode($answer->answers, true, flags: JSON_THROW_ON_ERROR);
            }
            DB::table('quiz_team_sessions')->where('id', $session->id)->update([
                'answer_selections' => json_encode($selections, JSON_THROW_ON_ERROR),
            ]);
        }

        Schema::dropIfExists('quiz_team_answers');
        Schema::dropIfExists('quiz_team_members');
    }

    public function down(): void
    {
        Schema::create('quiz_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('quiz_teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16)->default('invited');
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['team_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
        Schema::create('quiz_team_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('quiz_team_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_index');
            $table->json('answers');
            $table->timestamps();
            $table->unique(['session_id', 'user_id', 'question_index']);
            $table->index(['session_id', 'question_index']);
        });

        foreach (DB::table('quiz_teams')->get() as $team) {
            $members = json_decode((string) $team->members, true) ?: [];
            $inviteeIds = json_decode((string) $team->invitee_ids, true) ?: [];
            foreach ($members as $member) {
                DB::table('quiz_team_members')->insert([
                    'team_id' => $team->id,
                    'user_id' => $member['id'],
                    'invited_by' => $team->leader_id,
                    'status' => 'accepted',
                    'joined_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            foreach ($inviteeIds as $inviteeId) {
                DB::table('quiz_team_members')->insert([
                    'team_id' => $team->id,
                    'user_id' => $inviteeId,
                    'invited_by' => $team->leader_id,
                    'status' => 'invited',
                    'joined_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (DB::table('quiz_team_sessions')->get(['id', 'question_index', 'answer_selections']) as $session) {
            $selections = json_decode((string) $session->answer_selections, true) ?: [];
            foreach ($selections as $userId => $answers) {
                DB::table('quiz_team_answers')->insert([
                    'session_id' => $session->id,
                    'user_id' => (int) $userId,
                    'question_index' => $session->question_index,
                    'answers' => json_encode($answers, JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('quiz_team_sessions', fn (Blueprint $table) => $table->dropColumn('answer_selections'));
        Schema::table('quiz_teams', function (Blueprint $table) {
            $table->dropColumn(['member_ids', 'members', 'invitee_ids']);
        });
    }
};
