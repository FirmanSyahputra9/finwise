<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('The consolidated fresh-install baseline currently targets SQLite.');
        }

        DB::unprepared(<<<'SQL'
CREATE TABLE "users" ("id" integer primary key autoincrement not null, "name" varchar not null, "email" varchar not null, "email_verified_at" datetime, "password" varchar not null, "remember_token" varchar, "created_at" datetime, "updated_at" datetime, "profile_photo_path" varchar);
CREATE UNIQUE INDEX "users_email_unique" on "users" ("email");

CREATE TABLE "password_reset_tokens" ("email" varchar not null, "token" varchar not null, "created_at" datetime, primary key ("email"));
CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"));
CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity");
CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id");

CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"));
CREATE INDEX "cache_expiration_index" on "cache" ("expiration");
CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"));
CREATE INDEX "cache_locks_expiration_index" on "cache_locks" ("expiration");

CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null);
CREATE INDEX "jobs_queue_index" on "jobs" ("queue");
CREATE TABLE "job_batches" ("id" varchar not null, "name" varchar not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text, "cancelled_at" integer, "created_at" integer not null, "finished_at" integer, primary key ("id"));
CREATE TABLE "failed_jobs" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection" varchar not null, "queue" varchar not null, "payload" text not null, "exception" text not null, "failed_at" datetime not null default CURRENT_TIMESTAMP);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs" ("uuid");
CREATE INDEX "failed_jobs_connection_queue_failed_at_index" on "failed_jobs" ("connection", "queue", "failed_at");

CREATE TABLE "accounts" ("id" integer primary key autoincrement not null, "user_id" integer not null, "name" varchar not null, "type" varchar not null default 'cash', "opening_balance" integer not null default '0', "color" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE INDEX "accounts_user_deleted_idx" on "accounts" ("user_id", "deleted_at");

CREATE TABLE "categories" ("id" integer primary key autoincrement not null, "user_id" integer not null, "name" varchar not null, "type" varchar not null, "icon" varchar, "color" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE INDEX "categories_user_deleted_idx" on "categories" ("user_id", "deleted_at");

CREATE TABLE "transactions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "account_id" integer not null, "to_account_id" integer, "category_id" integer, "type" varchar not null, "amount" integer not null, "date" date not null, "note" varchar, "created_at" datetime, "updated_at" datetime, "client_id" varchar, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("account_id") references "accounts"("id") on delete cascade, foreign key("to_account_id") references "accounts"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete set null);
CREATE INDEX "transactions_user_deleted_idx" on "transactions" ("user_id", "deleted_at");
CREATE UNIQUE INDEX "transactions_user_id_client_id_unique" on "transactions" ("user_id", "client_id");
CREATE INDEX "transactions_user_id_date_index" on "transactions" ("user_id", "date");

CREATE TABLE "budgets" ("id" integer primary key autoincrement not null, "user_id" integer not null, "category_id" integer not null, "amount" integer not null, "month" integer not null, "year" integer not null, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("category_id") references "categories"("id") on delete cascade);
CREATE INDEX "budgets_user_deleted_idx" on "budgets" ("user_id", "deleted_at");
CREATE UNIQUE INDEX "budgets_user_id_category_id_month_year_unique" on "budgets" ("user_id", "category_id", "month", "year");

CREATE TABLE "monthly_budget_limits" ("id" integer primary key autoincrement not null, "user_id" integer not null, "month" integer not null, "year" integer not null, "amount" integer not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "monthly_budget_limits_user_id_month_year_unique" on "monthly_budget_limits" ("user_id", "month", "year");

CREATE TABLE "savings_goals" ("id" integer primary key autoincrement not null, "user_id" integer not null, "name" varchar not null, "target_amount" integer not null, "saved_amount" integer not null default '0', "target_date" date, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE INDEX "savings_goals_user_deleted_idx" on "savings_goals" ("user_id", "deleted_at");

CREATE TABLE "notifications" ("id" varchar not null, "type" varchar not null, "notifiable_type" varchar not null, "notifiable_id" integer not null, "data" text not null, "read_at" datetime, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, primary key ("id"));
CREATE INDEX "notifications_notifiable_type_notifiable_id_index" on "notifications" ("notifiable_type", "notifiable_id");
CREATE INDEX "notifications_owner_deleted_idx" on "notifications" ("notifiable_type", "notifiable_id", "deleted_at");

CREATE TABLE "push_subscriptions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "endpoint_hash" varchar not null, "endpoint" text not null, "public_key" text not null, "auth_token" varchar not null, "content_encoding" varchar not null default 'aes128gcm', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "push_subscriptions_endpoint_hash_unique" on "push_subscriptions" ("endpoint_hash");

CREATE TABLE "chat_connections" ("id" integer primary key autoincrement not null, "user_one_id" integer not null, "user_two_id" integer not null, "requested_by" integer not null, "status" varchar not null default 'pending', "created_at" datetime, "updated_at" datetime, "retention_days" integer not null default '30', foreign key("user_one_id") references "users"("id") on delete cascade, foreign key("user_two_id") references "users"("id") on delete cascade, foreign key("requested_by") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "chat_connections_user_one_id_user_two_id_unique" on "chat_connections" ("user_one_id", "user_two_id");

CREATE TABLE "chat_groups" ("id" integer primary key autoincrement not null, "name" varchar not null, "creator_id" integer not null, "created_at" datetime, "updated_at" datetime, "retention_days" integer not null default '30', foreign key("creator_id") references "users"("id") on delete cascade);
CREATE TABLE "chat_group_members" ("chat_group_id" integer not null, "user_id" integer not null, "role" varchar not null default 'member', "created_at" datetime, "updated_at" datetime, foreign key("chat_group_id") references "chat_groups"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, primary key ("chat_group_id", "user_id"));

CREATE TABLE "chat_messages" ("id" integer primary key autoincrement not null, "connection_id" integer, "sender_id" integer not null, "body" text not null, "created_at" datetime, "updated_at" datetime, "group_id" integer, foreign key("sender_id") references "users"("id") on delete cascade on update no action, foreign key("connection_id") references "chat_connections"("id") on delete cascade on update no action, foreign key("group_id") references "chat_groups"("id") on delete cascade);
CREATE INDEX "chat_messages_connection_id_id_index" on "chat_messages" ("connection_id", "id");
CREATE INDEX "chat_messages_group_id_id_index" on "chat_messages" ("group_id", "id");

CREATE TABLE "chat_read_positions" ("id" integer primary key autoincrement not null, "user_id" integer not null, "connection_id" integer, "group_id" integer, "last_read_message_id" integer, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("connection_id") references "chat_connections"("id") on delete cascade, foreign key("group_id") references "chat_groups"("id") on delete cascade);
CREATE UNIQUE INDEX "chat_read_positions_user_id_connection_id_unique" on "chat_read_positions" ("user_id", "connection_id");
CREATE UNIQUE INDEX "chat_read_positions_user_id_group_id_unique" on "chat_read_positions" ("user_id", "group_id");

CREATE TABLE "chat_calls" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection_id" integer not null, "caller_id" integer not null, "callee_id" integer not null, "status" varchar not null default 'ringing', "caller_seen_at" datetime, "callee_seen_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("connection_id") references "chat_connections"("id") on delete cascade, foreign key("caller_id") references "users"("id") on delete cascade, foreign key("callee_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "chat_calls_uuid_unique" on "chat_calls" ("uuid");
CREATE INDEX "chat_calls_callee_id_status_index" on "chat_calls" ("callee_id", "status");
CREATE INDEX "chat_calls_connection_id_status_index" on "chat_calls" ("connection_id", "status");

CREATE TABLE "chat_call_signals" ("id" integer primary key autoincrement not null, "chat_call_id" integer not null, "sender_id" integer not null, "type" varchar not null, "payload" text, "created_at" datetime, "updated_at" datetime, foreign key("chat_call_id") references "chat_calls"("id") on delete cascade, foreign key("sender_id") references "users"("id") on delete cascade);
CREATE INDEX "chat_call_signals_chat_call_id_id_index" on "chat_call_signals" ("chat_call_id", "id");

CREATE TABLE "chat_contact_nicknames" ("id" integer primary key autoincrement not null, "owner_id" integer not null, "contact_id" integer not null, "nickname" varchar not null, "created_at" datetime, "updated_at" datetime, foreign key("owner_id") references "users"("id") on delete cascade, foreign key("contact_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "chat_contact_nicknames_owner_id_contact_id_unique" on "chat_contact_nicknames" ("owner_id", "contact_id");

CREATE TABLE "quizzes" ("id" integer primary key autoincrement not null, "user_id" integer not null, "title" varchar not null, "questions" text not null, "created_at" datetime, "updated_at" datetime, "duration_minutes" integer not null default '30', "description" text, "settings" text, "categories" text, "question_bank" text, foreign key("user_id") references "users"("id") on delete cascade);
CREATE INDEX "quizzes_title_index" on "quizzes" ("title");
CREATE INDEX "quizzes_user_id_created_at_index" on "quizzes" ("user_id", "created_at");

CREATE TABLE "quiz_rooms" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "quiz_id" integer not null, "creator_id" integer not null, "name" varchar not null, "welcome_message" text, "starts_at" datetime not null, "ends_at" datetime not null, "leaderboard_visibility" varchar not null default 'all_joined', "result_visibility" varchar not null default 'none', "created_at" datetime, "updated_at" datetime, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("creator_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "quiz_rooms_uuid_unique" on "quiz_rooms" ("uuid");
CREATE INDEX "quiz_rooms_creator_id_starts_at_ends_at_index" on "quiz_rooms" ("creator_id", "starts_at", "ends_at");
CREATE INDEX "quiz_rooms_quiz_id_starts_at_ends_at_index" on "quiz_rooms" ("quiz_id", "starts_at", "ends_at");

CREATE TABLE "quiz_attempts" ("id" integer primary key autoincrement not null, "quiz_id" integer not null, "user_id" integer not null, "score" integer not null, "total_questions" integer not null, "created_at" datetime, "updated_at" datetime, "status" varchar not null default ('completed'), "score_points" numeric, "max_score_points" numeric, "result_snapshot" text, "quiz_room_id" integer, "duration_seconds" integer, foreign key("user_id") references "users"("id") on delete cascade on update no action, foreign key("quiz_id") references "quizzes"("id") on delete cascade on update no action, foreign key("quiz_room_id") references "quiz_rooms"("id") on delete cascade);
CREATE INDEX "quiz_attempts_quiz_id_user_id_score_index" on "quiz_attempts" ("quiz_id", "user_id", "score");
CREATE INDEX "quiz_attempts_quiz_room_id_status_score_index" on "quiz_attempts" ("quiz_room_id", "status", "score");

CREATE TABLE "quiz_participants" ("quiz_id" integer not null, "user_id" integer not null, "created_at" datetime not null default CURRENT_TIMESTAMP, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade, primary key ("quiz_id", "user_id"));
CREATE TABLE "quiz_room_members" ("id" integer primary key autoincrement not null, "quiz_room_id" integer not null, "user_id" integer not null, "joined_at" datetime not null default CURRENT_TIMESTAMP, "created_at" datetime, "updated_at" datetime, foreign key("quiz_room_id") references "quiz_rooms"("id") on delete cascade, foreign key("user_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "quiz_room_members_quiz_room_id_user_id_unique" on "quiz_room_members" ("quiz_room_id", "user_id");
CREATE INDEX "quiz_room_members_user_id_joined_at_index" on "quiz_room_members" ("user_id", "joined_at");

CREATE TABLE "quiz_teams" ("id" integer primary key autoincrement not null, "quiz_id" integer not null, "leader_id" integer not null, "name" varchar not null, "created_at" datetime, "updated_at" datetime, "member_ids" text, "members" text, "invitee_ids" text, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("leader_id") references "users"("id") on delete cascade);
CREATE INDEX "quiz_teams_quiz_id_leader_id_index" on "quiz_teams" ("quiz_id", "leader_id");

CREATE TABLE "quiz_team_sessions" ("id" integer primary key autoincrement not null, "team_id" integer not null, "quiz_id" integer not null, "started_by" integer not null, "status" varchar not null default 'active', "question_index" integer not null default '0', "score" integer not null default '0', "duration_minutes" integer not null, "started_at" datetime not null, "finished_at" datetime, "roster_snapshot" text not null, "questions_snapshot" text not null, "roster_key" varchar not null, "final_answers" text, "created_at" datetime, "updated_at" datetime, "answer_selections" text, foreign key("team_id") references "quiz_teams"("id") on delete cascade, foreign key("quiz_id") references "quizzes"("id") on delete cascade, foreign key("started_by") references "users"("id") on delete cascade);
CREATE INDEX "quiz_team_sessions_quiz_id_status_index" on "quiz_team_sessions" ("quiz_id", "status");
CREATE INDEX "quiz_team_sessions_team_id_status_index" on "quiz_team_sessions" ("team_id", "status");
CREATE INDEX "quiz_team_sessions_quiz_id_team_id_roster_key_status_score_index" on "quiz_team_sessions" ("quiz_id", "team_id", "roster_key", "status", "score");

CREATE TABLE "quiz_images" ("id" varchar not null, "quiz_id" integer not null, "path" varchar not null, "created_at" datetime, "updated_at" datetime, foreign key("quiz_id") references "quizzes"("id") on delete cascade, primary key ("id"));
CREATE UNIQUE INDEX "quiz_images_path_unique" on "quiz_images" ("path");

CREATE TABLE "app_releases" ("id" integer primary key autoincrement not null, "version" varchar not null, "title" varchar not null, "new_features" text, "changed_features" text, "removed_features" text, "published_at" datetime, "created_by" integer, "created_at" datetime, "updated_at" datetime, foreign key("created_by") references "users"("id") on delete set null);
CREATE UNIQUE INDEX "app_releases_version_unique" on "app_releases" ("version");
CREATE INDEX "app_releases_published_at_index" on "app_releases" ("published_at");

CREATE TABLE "sudoku_games" ("id" integer primary key autoincrement not null, "user_id" integer not null, "difficulty" varchar not null, "puzzle" text not null, "solution" text not null, "board" text not null, "status" varchar not null default 'playing', "mistakes" integer not null default '0', "score" integer not null default '0', "elapsed_seconds" integer not null default '0', "started_at" datetime not null, "completed_at" datetime, "created_at" datetime, "updated_at" datetime, "grid_size" integer not null default '9', "box_rows" integer not null default '3', "box_columns" integer not null default '3', "active_since" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE INDEX "sudoku_games_status_score_index" on "sudoku_games" ("status", "score");
CREATE INDEX "sudoku_games_user_id_status_created_at_index" on "sudoku_games" ("user_id", "status", "created_at");

CREATE TABLE "mario_scores" ("id" integer primary key autoincrement not null, "user_id" integer not null, "score" integer not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE INDEX "mario_scores_score_index" on "mario_scores" ("score");
CREATE INDEX "mario_scores_user_id_created_at_index" on "mario_scores" ("user_id", "created_at");

CREATE TABLE "bloom_garden_saves" ("id" integer primary key autoincrement not null, "user_id" integer not null, "game_state" text not null, "profile" text not null, "nickname" varchar not null, "total_coins_earned" integer not null default '0', "season_coins_earned" integer not null default '0', "season_started_at" integer not null default '0', "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "bloom_garden_saves_user_id_unique" on "bloom_garden_saves" ("user_id");
CREATE INDEX "bloom_garden_saves_season_coins_earned_user_id_index" on "bloom_garden_saves" ("season_coins_earned", "user_id");
CREATE INDEX "bloom_garden_saves_total_coins_earned_user_id_index" on "bloom_garden_saves" ("total_coins_earned", "user_id");

CREATE TABLE "bloom_fantasy_saves" ("id" integer primary key autoincrement not null, "user_id" integer not null, "fantasy_state" text not null, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "bloom_fantasy_saves_user_id_unique" on "bloom_fantasy_saves" ("user_id");
CREATE TABLE "bloom_game_settings" ("id" integer primary key autoincrement not null, "settings" text not null, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "maganghub_connections" ("id" integer primary key autoincrement not null, "user_id" integer not null, "participant_id" varchar, "access_token" text not null, "token_type" varchar not null default ('Bearer'), "attendance_date" date, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade on update no action);
CREATE UNIQUE INDEX "maganghub_connections_user_id_unique" on "maganghub_connections" ("user_id");
CREATE TABLE "maganghub_attendances" ("id" integer primary key autoincrement not null, "user_id" integer not null, "date" date not null, "status" varchar not null, "approval_status" varchar, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade);
CREATE UNIQUE INDEX "maganghub_attendances_user_id_date_unique" on "maganghub_attendances" ("user_id", "date");
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach ([
            'maganghub_attendances', 'maganghub_connections', 'bloom_game_settings', 'bloom_fantasy_saves', 'bloom_garden_saves',
            'mario_scores', 'sudoku_games', 'app_releases', 'quiz_images', 'quiz_team_sessions', 'quiz_teams',
            'quiz_room_members', 'quiz_participants', 'quiz_attempts', 'quiz_rooms', 'quizzes', 'chat_contact_nicknames',
            'chat_call_signals', 'chat_calls', 'chat_read_positions', 'chat_messages',
            'chat_group_members', 'chat_groups', 'chat_connections', 'push_subscriptions', 'notifications',
            'savings_goals', 'monthly_budget_limits', 'budgets', 'transactions', 'categories', 'accounts',
            'failed_jobs', 'job_batches', 'jobs', 'cache_locks', 'cache', 'sessions', 'password_reset_tokens', 'users',
        ] as $table) {
            DB::statement('DROP TABLE IF EXISTS "'.$table.'"');
        }
    }
};
