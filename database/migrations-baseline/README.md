# Fresh-install baseline migrations

These migrations describe the consolidated application schema for new SQLite databases.

Run:

```powershell
php artisan migrate --path=database/migrations-baseline
```

`database/migrations/` remains the production rollout history and must not be replaced.
`database/migrations-archive/` is an audit/reference copy of that history.

