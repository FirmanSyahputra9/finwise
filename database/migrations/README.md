# Consolidated table migrations

The active migration directory contains one migration file per final application table.
Table indexes are included in the corresponding table migration.

The previous 54-file rollout history is retained in `database/migrations-archive/`.
The final SQLite fresh-install schema is also retained in `database/migrations-baseline/`.

Production databases that already contain this schema must not run these replacement migrations.
The migration names are new and production's existing `migrations` records do not describe this consolidated history.
Plan a dedicated cutover or fresh-install/restore procedure with the production operator before changing rollout behavior.

The consolidated table migrations guard `Schema::hasTable()` in `up()`, so an existing latest
SQLite database can migrate the new migration names without attempting duplicate `CREATE TABLE`.
This does not repair a mismatched/older table structure; verify it against the final schema first.

Do not use `migrate:rollback` on an existing production database for this consolidated batch:
the consolidated `down()` methods drop tables. Use forward-only add/modify migrations for later changes.
