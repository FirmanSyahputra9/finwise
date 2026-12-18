# Consolidated table migrations

The active migration directory contains one migration file per final application table.
Table indexes are included in the corresponding table migration.

The previous 54-file rollout history is retained in `database/migrations-archive/`.
The final SQLite fresh-install schema is also retained in `database/migrations-baseline/`.

Production databases that already contain this schema must not run these replacement migrations.
The migration names are new and production's existing `migrations` records do not describe this consolidated history.
Plan a dedicated cutover or fresh-install/restore procedure with the production operator before changing rollout behavior.
