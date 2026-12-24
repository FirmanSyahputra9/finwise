CREATE TABLE IF NOT EXISTS migrations(
  id integer primary key autoincrement not null,
  migration varchar not null,
  batch integer not null
);
CREATE TABLE IF NOT EXISTS users(
  id integer primary key autoincrement not null,
  name varchar not null,
  email varchar not null,
  email_verified_at datetime,
  password varchar not null,
  remember_token varchar,
  created_at datetime,
  updated_at datetime,
  profile_photo_path varchar
);
CREATE UNIQUE INDEX users_email_unique on users(email);
CREATE TABLE IF NOT EXISTS password_reset_tokens(
  email varchar not null,
  token varchar not null,
  created_at datetime,
  primary key(email)
);
CREATE TABLE IF NOT EXISTS sessions(
  id varchar not null,
  user_id integer,
  ip_address varchar,
  user_agent text,
  payload text not null,
  last_activity integer not null,
  primary key(id)
);
CREATE INDEX sessions_user_id_index on sessions(user_id);
CREATE INDEX sessions_last_activity_index on sessions(last_activity);
CREATE TABLE IF NOT EXISTS cache(
  key varchar not null,
  value text not null,
  expiration integer not null,
  primary key(key)
);
CREATE INDEX cache_expiration_index on cache(expiration);
CREATE TABLE IF NOT EXISTS cache_locks(
  key varchar not null,
  owner varchar not null,
  expiration integer not null,
  primary key(key)
);
CREATE INDEX cache_locks_expiration_index on cache_locks(expiration);
CREATE TABLE IF NOT EXISTS jobs(
  id integer primary key autoincrement not null,
  queue varchar not null,
  payload text not null,
  attempts integer not null,
  reserved_at integer,
  available_at integer not null,
  created_at integer not null
);
CREATE INDEX jobs_queue_index on jobs(queue);
CREATE TABLE IF NOT EXISTS job_batches(
  id varchar not null,
  name varchar not null,
  total_jobs integer not null,
  pending_jobs integer not null,
  failed_jobs integer not null,
  failed_job_ids text not null,
  options text,
  cancelled_at integer,
  created_at integer not null,
  finished_at integer,
  primary key(id)
);
CREATE TABLE IF NOT EXISTS failed_jobs(
  id integer primary key autoincrement not null,
  uuid varchar not null,
  connection varchar not null,
  queue varchar not null,
  payload text not null,
  exception text not null,
  failed_at datetime not null default CURRENT_TIMESTAMP
);
CREATE INDEX failed_jobs_connection_queue_failed_at_index on failed_jobs(
  connection,
  queue,
  failed_at
);
CREATE UNIQUE INDEX failed_jobs_uuid_unique on failed_jobs(uuid);
CREATE TABLE IF NOT EXISTS accounts(
  id integer primary key autoincrement not null,
  user_id integer not null,
  name varchar not null,
  type varchar not null default 'cash',
  opening_balance integer not null default '0',
  color varchar,
  created_at datetime,
  updated_at datetime,
  deleted_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE TABLE IF NOT EXISTS categories(
  id integer primary key autoincrement not null,
  user_id integer not null,
  name varchar not null,
  type varchar not null,
  icon varchar,
  color varchar,
  created_at datetime,
  updated_at datetime,
  deleted_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE TABLE IF NOT EXISTS transactions(
  id integer primary key autoincrement not null,
  user_id integer not null,
  account_id integer not null,
  to_account_id integer,
  category_id integer,
  type varchar not null,
  amount integer not null,
  date date not null,
  note varchar,
  created_at datetime,
  updated_at datetime,
  client_id varchar,
  deleted_at datetime,
  foreign key(user_id) references users(id) on delete cascade,
  foreign key(account_id) references accounts(id) on delete cascade,
  foreign key(to_account_id) references accounts(id) on delete cascade,
  foreign key(category_id) references categories(id) on delete set null
);
CREATE INDEX transactions_user_id_date_index on transactions(
  user_id,
  date
);
CREATE TABLE IF NOT EXISTS budgets(
  id integer primary key autoincrement not null,
  user_id integer not null,
  category_id integer not null,
  amount integer not null,
  month integer not null,
  year integer not null,
  created_at datetime,
  updated_at datetime,
  deleted_at datetime,
  foreign key(user_id) references users(id) on delete cascade,
  foreign key(category_id) references categories(id) on delete cascade
);
CREATE UNIQUE INDEX budgets_user_id_category_id_month_year_unique on budgets(
  user_id,
  category_id,
  month,
  year
);
CREATE TABLE IF NOT EXISTS notifications(
  id varchar not null,
  type varchar not null,
  notifiable_type varchar not null,
  notifiable_id integer not null,
  data text not null,
  read_at datetime,
  created_at datetime,
  updated_at datetime,
  deleted_at datetime,
  primary key(id)
);
CREATE INDEX notifications_notifiable_type_notifiable_id_index on notifications(
  notifiable_type,
  notifiable_id
);
CREATE UNIQUE INDEX transactions_user_id_client_id_unique on transactions(
  user_id,
  client_id
);
CREATE TABLE IF NOT EXISTS savings_goals(
  id integer primary key autoincrement not null,
  user_id integer not null,
  name varchar not null,
  target_amount integer not null,
  saved_amount integer not null default '0',
  target_date date,
  created_at datetime,
  updated_at datetime,
  deleted_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE TABLE IF NOT EXISTS monthly_budget_limits(
  id integer primary key autoincrement not null,
  user_id integer not null,
  month integer not null,
  year integer not null,
  amount integer not null,
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX monthly_budget_limits_user_id_month_year_unique on monthly_budget_limits(
  user_id,
  month,
  year
);
CREATE INDEX accounts_user_deleted_idx on accounts(
  user_id,
  deleted_at
);
CREATE INDEX categories_user_deleted_idx on categories(
  user_id,
  deleted_at
);
CREATE INDEX transactions_user_deleted_idx on transactions(
  user_id,
  deleted_at
);
CREATE INDEX budgets_user_deleted_idx on budgets(user_id, deleted_at);
CREATE INDEX savings_goals_user_deleted_idx on savings_goals(
  user_id,
  deleted_at
);
CREATE INDEX notifications_owner_deleted_idx on notifications(
  notifiable_type,
  notifiable_id,
  deleted_at
);
CREATE TABLE IF NOT EXISTS chat_connections(
  id integer primary key autoincrement not null,
  user_one_id integer not null,
  user_two_id integer not null,
  requested_by integer not null,
  status varchar not null default 'pending',
  created_at datetime,
  updated_at datetime,
  retention_days integer not null default '30',
  foreign key(user_one_id) references users(id) on delete cascade,
  foreign key(user_two_id) references users(id) on delete cascade,
  foreign key(requested_by) references users(id) on delete cascade
);
CREATE UNIQUE INDEX chat_connections_user_one_id_user_two_id_unique on chat_connections(
  user_one_id,
  user_two_id
);
CREATE TABLE IF NOT EXISTS chat_groups(
  id integer primary key autoincrement not null,
  name varchar not null,
  creator_id integer not null,
  created_at datetime,
  updated_at datetime,
  retention_days integer not null default '30',
  foreign key(creator_id) references users(id) on delete cascade
);
CREATE TABLE IF NOT EXISTS chat_group_members(
  chat_group_id integer not null,
  user_id integer not null,
  role varchar not null default 'member',
  created_at datetime,
  updated_at datetime,
  foreign key(chat_group_id) references chat_groups(id) on delete cascade,
  foreign key(user_id) references users(id) on delete cascade,
  primary key(chat_group_id, user_id)
);
CREATE TABLE IF NOT EXISTS chat_messages(
  id integer primary key autoincrement not null,
  connection_id integer,
  sender_id integer not null,
  body text not null,
  created_at datetime,
  updated_at datetime,
  group_id integer,
  foreign key(sender_id) references users(id) on delete cascade on update no action,
  foreign key(connection_id) references chat_connections(id) on delete cascade on update no action,
  foreign key(group_id) references chat_groups(id) on delete cascade
);
CREATE INDEX chat_messages_connection_id_id_index on chat_messages(
  connection_id,
  id
);
CREATE INDEX chat_messages_group_id_id_index on chat_messages(
  group_id,
  id
);
CREATE TABLE IF NOT EXISTS chat_read_positions(
  id integer primary key autoincrement not null,
  user_id integer not null,
  connection_id integer,
  group_id integer,
  last_read_message_id integer,
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade,
  foreign key(connection_id) references chat_connections(id) on delete cascade,
  foreign key(group_id) references chat_groups(id) on delete cascade
);
CREATE UNIQUE INDEX chat_read_positions_user_id_connection_id_unique on chat_read_positions(
  user_id,
  connection_id
);
CREATE UNIQUE INDEX chat_read_positions_user_id_group_id_unique on chat_read_positions(
  user_id,
  group_id
);
CREATE TABLE IF NOT EXISTS chat_calls(
  id integer primary key autoincrement not null,
  uuid varchar not null,
  connection_id integer not null,
  caller_id integer not null,
  callee_id integer not null,
  status varchar not null default 'ringing',
  caller_seen_at datetime,
  callee_seen_at datetime,
  created_at datetime,
  updated_at datetime,
  foreign key(connection_id) references chat_connections(id) on delete cascade,
  foreign key(caller_id) references users(id) on delete cascade,
  foreign key(callee_id) references users(id) on delete cascade
);
CREATE INDEX chat_calls_connection_id_status_index on chat_calls(
  connection_id,
  status
);
CREATE INDEX chat_calls_callee_id_status_index on chat_calls(
  callee_id,
  status
);
CREATE UNIQUE INDEX chat_calls_uuid_unique on chat_calls(uuid);
CREATE TABLE IF NOT EXISTS chat_call_signals(
  id integer primary key autoincrement not null,
  chat_call_id integer not null,
  sender_id integer not null,
  type varchar not null,
  payload text,
  created_at datetime,
  updated_at datetime,
  foreign key(chat_call_id) references chat_calls(id) on delete cascade,
  foreign key(sender_id) references users(id) on delete cascade
);
CREATE INDEX chat_call_signals_chat_call_id_id_index on chat_call_signals(
  chat_call_id,
  id
);
CREATE TABLE IF NOT EXISTS push_subscriptions(
  id integer primary key autoincrement not null,
  user_id integer not null,
  endpoint_hash varchar not null,
  endpoint text not null,
  public_key text not null,
  auth_token varchar not null,
  content_encoding varchar not null default 'aes128gcm',
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX push_subscriptions_endpoint_hash_unique on push_subscriptions(
  endpoint_hash
);
CREATE TABLE IF NOT EXISTS sudoku_games(
  id integer primary key autoincrement not null,
  user_id integer not null,
  difficulty varchar not null,
  puzzle text not null,
  solution text not null,
  board text not null,
  status varchar not null default 'playing',
  mistakes integer not null default '0',
  score integer not null default '0',
  elapsed_seconds integer not null default '0',
  started_at datetime not null,
  completed_at datetime,
  created_at datetime,
  updated_at datetime,
  grid_size integer not null default '9',
  box_rows integer not null default '3',
  box_columns integer not null default '3',
  active_since datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE INDEX sudoku_games_user_id_status_created_at_index on sudoku_games(
  user_id,
  status,
  created_at
);
CREATE INDEX sudoku_games_status_score_index on sudoku_games(
  status,
  score
);
CREATE TABLE IF NOT EXISTS mario_scores(
  id integer primary key autoincrement not null,
  user_id integer not null,
  score integer not null,
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE INDEX mario_scores_user_id_created_at_index on mario_scores(
  user_id,
  created_at
);
CREATE INDEX mario_scores_score_index on mario_scores(score);
CREATE TABLE IF NOT EXISTS quizzes(
  id integer primary key autoincrement not null,
  user_id integer not null,
  title varchar not null,
  questions text not null,
  created_at datetime,
  updated_at datetime,
  duration_minutes integer not null default '30',
  description text,
  settings text,
  categories text,
  question_bank text,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE INDEX quizzes_user_id_created_at_index on quizzes(
  user_id,
  created_at
);
CREATE INDEX quizzes_title_index on quizzes(title);
CREATE TABLE IF NOT EXISTS quiz_participants(
  quiz_id integer not null,
  user_id integer not null,
  created_at datetime not null default CURRENT_TIMESTAMP,
  foreign key(quiz_id) references quizzes(id) on delete cascade,
  foreign key(user_id) references users(id) on delete cascade,
  primary key(quiz_id, user_id)
);
CREATE TABLE IF NOT EXISTS quiz_teams(
  id integer primary key autoincrement not null,
  quiz_id integer not null,
  leader_id integer not null,
  name varchar not null,
  created_at datetime,
  updated_at datetime,
  member_ids text,
  members text,
  invitee_ids text,
  foreign key(quiz_id) references quizzes(id) on delete cascade,
  foreign key(leader_id) references users(id) on delete cascade
);
CREATE INDEX quiz_teams_quiz_id_leader_id_index on quiz_teams(
  quiz_id,
  leader_id
);
CREATE TABLE IF NOT EXISTS quiz_team_sessions(
  id integer primary key autoincrement not null,
  team_id integer not null,
  quiz_id integer not null,
  started_by integer not null,
  status varchar not null default 'active',
  question_index integer not null default '0',
  score integer not null default '0',
  duration_minutes integer not null,
  started_at datetime not null,
  finished_at datetime,
  roster_snapshot text not null,
  questions_snapshot text not null,
  roster_key varchar not null,
  final_answers text,
  created_at datetime,
  updated_at datetime,
  answer_selections text,
  foreign key(team_id) references quiz_teams(id) on delete cascade,
  foreign key(quiz_id) references quizzes(id) on delete cascade,
  foreign key(started_by) references users(id) on delete cascade
);
CREATE INDEX quiz_team_sessions_quiz_id_status_index on quiz_team_sessions(
  quiz_id,
  status
);
CREATE INDEX quiz_team_sessions_team_id_status_index on quiz_team_sessions(
  team_id,
  status
);
CREATE INDEX quiz_team_sessions_quiz_id_team_id_roster_key_status_score_index on quiz_team_sessions(
  quiz_id,
  team_id,
  roster_key,
  status,
  score
);
CREATE TABLE IF NOT EXISTS app_releases(
  id integer primary key autoincrement not null,
  version varchar not null,
  title varchar not null,
  new_features text,
  changed_features text,
  removed_features text,
  published_at datetime,
  created_by integer,
  created_at datetime,
  updated_at datetime,
  foreign key(created_by) references users(id) on delete set null
);
CREATE UNIQUE INDEX app_releases_version_unique on app_releases(version);
CREATE INDEX app_releases_published_at_index on app_releases(
  published_at
);
CREATE TABLE IF NOT EXISTS bloom_garden_saves(
  id integer primary key autoincrement not null,
  user_id integer not null,
  game_state text not null,
  profile text not null,
  nickname varchar not null,
  total_coins_earned integer not null default '0',
  season_coins_earned integer not null default '0',
  season_started_at integer not null default '0',
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX bloom_garden_saves_user_id_unique on bloom_garden_saves(
  user_id
);
CREATE INDEX bloom_garden_saves_total_coins_earned_user_id_index on bloom_garden_saves(
  total_coins_earned,
  user_id
);
CREATE INDEX bloom_garden_saves_season_coins_earned_user_id_index on bloom_garden_saves(
  season_coins_earned,
  user_id
);
CREATE TABLE IF NOT EXISTS bloom_game_settings(
  id integer primary key autoincrement not null,
  settings text not null,
  created_at datetime,
  updated_at datetime
);
CREATE TABLE IF NOT EXISTS quiz_rooms(
  id integer primary key autoincrement not null,
  uuid varchar not null,
  quiz_id integer not null,
  creator_id integer not null,
  name varchar not null,
  welcome_message text,
  starts_at datetime not null,
  ends_at datetime not null,
  leaderboard_visibility varchar not null default 'all_joined',
  result_visibility varchar not null default 'none',
  created_at datetime,
  updated_at datetime,
  foreign key(quiz_id) references quizzes(id) on delete cascade,
  foreign key(creator_id) references users(id) on delete cascade
);
CREATE INDEX quiz_rooms_creator_id_starts_at_ends_at_index on quiz_rooms(
  creator_id,
  starts_at,
  ends_at
);
CREATE INDEX quiz_rooms_quiz_id_starts_at_ends_at_index on quiz_rooms(
  quiz_id,
  starts_at,
  ends_at
);
CREATE UNIQUE INDEX quiz_rooms_uuid_unique on quiz_rooms(uuid);
CREATE TABLE IF NOT EXISTS quiz_room_members(
  id integer primary key autoincrement not null,
  quiz_room_id integer not null,
  user_id integer not null,
  joined_at datetime not null default CURRENT_TIMESTAMP,
  created_at datetime,
  updated_at datetime,
  foreign key(quiz_room_id) references quiz_rooms(id) on delete cascade,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX quiz_room_members_quiz_room_id_user_id_unique on quiz_room_members(
  quiz_room_id,
  user_id
);
CREATE INDEX quiz_room_members_user_id_joined_at_index on quiz_room_members(
  user_id,
  joined_at
);
CREATE TABLE IF NOT EXISTS quiz_attempts(
  id integer primary key autoincrement not null,
  quiz_id integer not null,
  user_id integer not null,
  score integer not null,
  total_questions integer not null,
  created_at datetime,
  updated_at datetime,
  status varchar not null default('completed'),
  score_points numeric,
  max_score_points numeric,
  result_snapshot text,
  quiz_room_id integer,
  duration_seconds integer,
  foreign key(user_id) references users(id) on delete cascade on update no action,
  foreign key(quiz_id) references quizzes(id) on delete cascade on update no action,
  foreign key(quiz_room_id) references quiz_rooms(id) on delete cascade
);
CREATE INDEX quiz_attempts_quiz_id_user_id_score_index on quiz_attempts(
  quiz_id,
  user_id,
  score
);
CREATE INDEX quiz_attempts_quiz_room_id_status_score_index on quiz_attempts(
  quiz_room_id,
  status,
  score
);
CREATE TABLE IF NOT EXISTS bloom_fantasy_saves(
  id integer primary key autoincrement not null,
  user_id integer not null,
  fantasy_state text not null,
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX bloom_fantasy_saves_user_id_unique on bloom_fantasy_saves(
  user_id
);
CREATE TABLE IF NOT EXISTS quiz_images(
  id varchar not null,
  quiz_id integer not null,
  path varchar not null,
  created_at datetime,
  updated_at datetime,
  foreign key(quiz_id) references quizzes(id) on delete cascade,
  primary key(id)
);
CREATE UNIQUE INDEX quiz_images_path_unique on quiz_images(path);
CREATE TABLE IF NOT EXISTS chat_contact_nicknames(
  id integer primary key autoincrement not null,
  owner_id integer not null,
  contact_id integer not null,
  nickname varchar not null,
  created_at datetime,
  updated_at datetime,
  foreign key(owner_id) references users(id) on delete cascade,
  foreign key(contact_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX chat_contact_nicknames_owner_id_contact_id_unique on chat_contact_nicknames(
  owner_id,
  contact_id
);
CREATE TABLE IF NOT EXISTS maganghub_connections(
  id integer primary key autoincrement not null,
  user_id integer not null,
  participant_id varchar,
  access_token text not null,
  token_type varchar not null default('Bearer'),
  attendance_date date,
  created_at datetime,
  updated_at datetime,
  participant_name varchar,
  internship_start_date date,
  internship_end_date date,
  foreign key(user_id) references users(id) on delete cascade on update no action
);
CREATE UNIQUE INDEX maganghub_connections_user_id_unique on maganghub_connections(
  user_id
);
CREATE TABLE IF NOT EXISTS maganghub_attendances(
  id integer primary key autoincrement not null,
  user_id integer not null,
  date date not null,
  status varchar not null,
  approval_status varchar,
  created_at datetime,
  updated_at datetime,
  foreign key(user_id) references users(id) on delete cascade
);
CREATE UNIQUE INDEX maganghub_attendances_user_id_date_unique on maganghub_attendances(
  user_id,
  date
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2026_11_23_084134_create_accounts_table',1);
INSERT INTO migrations VALUES(5,'2026_11_23_084135_create_categories_table',1);
INSERT INTO migrations VALUES(6,'2026_11_23_084136_create_transactions_table',1);
INSERT INTO migrations VALUES(7,'2026_11_23_084137_create_budgets_table',1);
INSERT INTO migrations VALUES(8,'2026_11_23_100000_repair_finance_tables',1);
INSERT INTO migrations VALUES(9,'2026_11_23_100001_add_finance_indexes',1);
INSERT INTO migrations VALUES(10,'2026_11_24_000000_create_notifications_table',1);
INSERT INTO migrations VALUES(11,'2026_11_24_000001_add_client_id_to_transactions_table',1);
INSERT INTO migrations VALUES(12,'2026_11_24_000002_create_savings_goals_table',1);
INSERT INTO migrations VALUES(13,'2026_11_24_000003_create_monthly_budget_limits_table',1);
INSERT INTO migrations VALUES(14,'2026_11_25_000000_add_soft_deletes_to_user_data',1);
INSERT INTO migrations VALUES(15,'2026_11_25_000001_add_profile_photo_path_to_users',1);
INSERT INTO migrations VALUES(16,'2026_11_25_000002_create_chat_tables',1);
INSERT INTO migrations VALUES(17,'2026_11_25_000003_remove_unused_chat_code_from_users',1);
INSERT INTO migrations VALUES(18,'2026_11_25_000004_encrypt_chat_message_bodies',1);
INSERT INTO migrations VALUES(19,'2026_11_25_000005_create_chat_groups',1);
INSERT INTO migrations VALUES(20,'2026_11_25_000006_add_chat_retention_days',2);
INSERT INTO migrations VALUES(21,'2026_11_25_000007_normalize_chat_retention_options',2);
INSERT INTO migrations VALUES(22,'2026_11_25_000008_create_chat_read_positions',2);
INSERT INTO migrations VALUES(23,'2026_11_26_000001_create_cat_sounds_table',3);
INSERT INTO migrations VALUES(24,'2026_11_26_000002_drop_cat_sounds_table',3);
INSERT INTO migrations VALUES(25,'2026_11_26_000003_create_chat_calls_tables',3);
INSERT INTO migrations VALUES(26,'2026_11_26_000000_create_push_subscriptions_table',4);
INSERT INTO migrations VALUES(27,'2026_11_27_000000_create_sudoku_games_table',4);
INSERT INTO migrations VALUES(28,'2026_11_27_000001_add_grid_dimensions_to_sudoku_games',4);
INSERT INTO migrations VALUES(29,'2026_12_01_000001_create_mario_scores_table',5);
INSERT INTO migrations VALUES(30,'2026_12_02_000000_create_quizzes_table',6);
INSERT INTO migrations VALUES(31,'2026_12_02_000001_create_quiz_attempts_table',6);
INSERT INTO migrations VALUES(32,'2026_12_02_000002_add_duration_minutes_to_quizzes_table',6);
INSERT INTO migrations VALUES(33,'2026_12_02_000003_add_description_to_quizzes_table',6);
INSERT INTO migrations VALUES(34,'2026_12_02_000004_add_quiz_title_index',6);
INSERT INTO migrations VALUES(35,'2026_12_02_000005_create_quiz_participants_table',6);
INSERT INTO migrations VALUES(36,'2026_12_02_000006_backfill_quiz_participants_from_attempts',6);
INSERT INTO migrations VALUES(37,'2026_12_03_000000_create_quiz_teams_table',7);
INSERT INTO migrations VALUES(38,'2026_12_03_000001_create_quiz_team_members_table',7);
INSERT INTO migrations VALUES(39,'2026_12_03_000002_create_quiz_team_sessions_table',7);
INSERT INTO migrations VALUES(40,'2026_12_03_000003_create_quiz_team_answers_table',7);
INSERT INTO migrations VALUES(41,'2026_12_03_000004_move_quiz_team_rosters_and_choices_to_json',7);
INSERT INTO migrations VALUES(42,'2026_12_04_000000_create_app_releases_table',8);
INSERT INTO migrations VALUES(43,'2026_12_04_000001_prune_abandoned_sudoku_games',8);
INSERT INTO migrations VALUES(44,'2026_12_04_000002_add_active_since_to_sudoku_games',8);
INSERT INTO migrations VALUES(45,'2026_12_05_000000_create_bloom_garden_saves_table',9);
INSERT INTO migrations VALUES(46,'2026_12_06_000000_create_bloom_game_settings_table',9);
INSERT INTO migrations VALUES(47,'2026_12_07_000000_add_categorized_attempt_data_to_quizzes',10);
INSERT INTO migrations VALUES(48,'2026_12_10_000000_create_quiz_rooms_tables',11);
INSERT INTO migrations VALUES(49,'2026_12_13_000000_create_bloom_fantasy_saves_table',12);
INSERT INTO migrations VALUES(50,'2026_12_16_000000_create_quiz_images_table',13);
INSERT INTO migrations VALUES(51,'2026_12_16_000001_create_chat_contact_nicknames_table',13);
INSERT INTO migrations VALUES(52,'2026_12_17_000001_create_maganghub_connections_table',14);
INSERT INTO migrations VALUES(53,'2026_12_18_000001_make_maganghub_participant_id_nullable',14);
INSERT INTO migrations VALUES(54,'2026_12_18_000002_create_maganghub_attendances_table',14);
INSERT INTO migrations VALUES(55,'2026_12_18_000001_create_users_table',15);
INSERT INTO migrations VALUES(56,'2026_12_18_000002_create_password_reset_tokens_table',15);
INSERT INTO migrations VALUES(57,'2026_12_18_000003_create_sessions_table',15);
INSERT INTO migrations VALUES(58,'2026_12_18_000004_create_cache_table',15);
INSERT INTO migrations VALUES(59,'2026_12_18_000005_create_cache_locks_table',15);
INSERT INTO migrations VALUES(60,'2026_12_18_000006_create_jobs_table',15);
INSERT INTO migrations VALUES(61,'2026_12_18_000007_create_job_batches_table',15);
INSERT INTO migrations VALUES(62,'2026_12_18_000008_create_failed_jobs_table',15);
INSERT INTO migrations VALUES(63,'2026_12_18_000009_create_accounts_table',15);
INSERT INTO migrations VALUES(64,'2026_12_18_000010_create_categories_table',15);
INSERT INTO migrations VALUES(65,'2026_12_18_000011_create_transactions_table',15);
INSERT INTO migrations VALUES(66,'2026_12_18_000012_create_budgets_table',15);
INSERT INTO migrations VALUES(67,'2026_12_18_000013_create_monthly_budget_limits_table',15);
INSERT INTO migrations VALUES(68,'2026_12_18_000014_create_savings_goals_table',15);
INSERT INTO migrations VALUES(69,'2026_12_18_000015_create_notifications_table',15);
INSERT INTO migrations VALUES(70,'2026_12_18_000016_create_push_subscriptions_table',15);
INSERT INTO migrations VALUES(71,'2026_12_18_000017_create_chat_connections_table',15);
INSERT INTO migrations VALUES(72,'2026_12_18_000018_create_chat_groups_table',15);
INSERT INTO migrations VALUES(73,'2026_12_18_000019_create_chat_group_members_table',15);
INSERT INTO migrations VALUES(74,'2026_12_18_000020_create_chat_messages_table',15);
INSERT INTO migrations VALUES(75,'2026_12_18_000021_create_chat_read_positions_table',15);
INSERT INTO migrations VALUES(76,'2026_12_18_000022_create_chat_calls_table',15);
INSERT INTO migrations VALUES(77,'2026_12_18_000023_create_chat_call_signals_table',15);
INSERT INTO migrations VALUES(78,'2026_12_18_000024_create_chat_contact_nicknames_table',15);
INSERT INTO migrations VALUES(79,'2026_12_18_000025_create_quizzes_table',15);
INSERT INTO migrations VALUES(80,'2026_12_18_000026_create_quiz_rooms_table',15);
INSERT INTO migrations VALUES(81,'2026_12_18_000027_create_quiz_attempts_table',15);
INSERT INTO migrations VALUES(82,'2026_12_18_000028_create_quiz_participants_table',15);
INSERT INTO migrations VALUES(83,'2026_12_18_000029_create_quiz_room_members_table',15);
INSERT INTO migrations VALUES(84,'2026_12_18_000030_create_quiz_teams_table',15);
INSERT INTO migrations VALUES(85,'2026_12_18_000031_create_quiz_team_sessions_table',15);
INSERT INTO migrations VALUES(86,'2026_12_18_000032_create_quiz_images_table',15);
INSERT INTO migrations VALUES(87,'2026_12_18_000033_create_app_releases_table',15);
INSERT INTO migrations VALUES(88,'2026_12_18_000034_create_sudoku_games_table',15);
INSERT INTO migrations VALUES(89,'2026_12_18_000035_create_mario_scores_table',15);
INSERT INTO migrations VALUES(90,'2026_12_18_000036_create_bloom_garden_saves_table',15);
INSERT INTO migrations VALUES(91,'2026_12_18_000037_create_bloom_fantasy_saves_table',15);
INSERT INTO migrations VALUES(92,'2026_12_18_000038_create_bloom_game_settings_table',15);
INSERT INTO migrations VALUES(93,'2026_12_18_000039_create_maganghub_connections_table',15);
INSERT INTO migrations VALUES(94,'2026_12_18_000040_create_maganghub_attendances_table',15);
INSERT INTO migrations VALUES(95,'2026_12_23_000041_add_profile_snapshot_to_maganghub_connections',15);
