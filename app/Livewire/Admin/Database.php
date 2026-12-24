<?php

namespace App\Livewire\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Database extends Component
{
    use WithPagination;

    private const HIDDEN_TABLES = [
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations', 'password_reset_tokens', 'sessions',
    ];

    private const HIDDEN_COLUMN_PARTS = [
        'password', 'remember_token', 'secret', 'private_key', 'vapid', 'p256dh', 'auth_token', 'access_token', 'token', 'endpoint', 'public_key', 'sdp', 'candidate', 'payload', 'encrypted', 'body', 'questions', 'solution',
    ];

    private const HARD_DELETE_BLOCKED_TABLES = ['users', 'chat_messages', 'chat_connections', 'chat_groups'];

    #[Locked]
    public ?string $selectedTable = null;

    public string $tableSearch = '';

    public string $search = '';

    public string $sqlQuery = '';

    /** @var list<string> */
    public array $sqlColumns = [];

    /** @var list<array<string, mixed>> */
    public array $sqlRows = [];

    public ?string $sqlError = null;

    #[Locked]
    public ?string $sqlActionTable = null;

    #[Locked]
    public ?string $sqlActionKeyColumn = null;

    public bool $sqlResultsActive = false;

    #[Locked]
    public ?string $editingKey = null;

    #[Locked]
    public bool $creating = false;

    /** @var array<string, string|null> */
    public array $values = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
        abort_unless(DB::connection()->getDriverName() === 'sqlite', 404);
    }

    public function selectTable(string $table): void
    {
        $this->authorizeAdmin();
        $this->assertAllowedTable($table);
        $this->selectedTable = $table;
        $this->search = '';
        $this->cancelEdit();
        $this->resetPage('rowsPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('rowsPage');
    }

    public function runSqlQuery(): void
    {
        $this->authorizeAdmin();
        $this->sqlColumns = [];
        $this->sqlRows = [];
        $this->sqlError = null;
        $this->sqlActionTable = null;
        $this->sqlActionKeyColumn = null;
        $this->sqlResultsActive = false;

        $sql = trim($this->sqlQuery);
        if ($sql === '') {
            $this->sqlError = __('ui.admin_db_sql_empty');

            return;
        }

        $normalized = ltrim($sql);
        $firstKeyword = mb_strtolower((string) strtok($normalized, " \t\r\n"));
        if (! in_array($firstKeyword, ['select', 'with'], true)) {
            $this->sqlError = __('ui.admin_db_sql_readonly');

            return;
        }

        if (preg_match('/\b(insert|update|delete|replace|upsert|create|alter|drop|truncate|attach|detach|pragma|vacuum|reindex)\b/i', $normalized) === 1) {
            $this->sqlError = __('ui.admin_db_sql_readonly');

            return;
        }

        if (str_contains($normalized, ';') && preg_match('/;\\s*[^\\s;]/', $normalized) === 1) {
            $this->sqlError = __('ui.admin_db_sql_single');

            return;
        }

        try {
            $pdo = DB::connection()->getPdo();
            $pdo->exec('PRAGMA query_only = ON');
            $statement = $pdo->query(rtrim($normalized, ';'));
            if ($statement === false) {
                throw new \RuntimeException('SQL query did not return a statement.');
            }
            $resultColumns = [];
            for ($index = 0; $index < $statement->columnCount(); $index++) {
                $metadata = $statement->getColumnMeta($index);
                if (is_array($metadata)) {
                    $resultColumns[] = $metadata['name'];
                }
            }
            $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
            $this->sqlRows = [];
            foreach (array_slice($rows, 0, 100) as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $normalizedRow = [];
                foreach ($row as $column => $value) {
                    if (is_string($column)) {
                        $normalizedRow[$column] = $value;
                    }
                }
                $this->sqlRows[] = $normalizedRow;
            }
            $this->sqlColumns = array_keys($this->sqlRows[0] ?? []);
            if ($this->sqlColumns === []) {
                $this->sqlColumns = $resultColumns;
            }
            $this->sqlResultsActive = true;
            $this->detectSqlAction();
            if ($this->sqlActionTable !== null) {
                $this->selectedTable = $this->sqlActionTable;
            } else {
                $this->selectedTable = null;
                $this->cancelEdit();
            }
        } catch (\Throwable $exception) {
            $this->sqlError = $exception->getMessage();
        } finally {
            try {
                DB::connection()->getPdo()->exec('PRAGMA query_only = OFF');
            } catch (\Throwable) {
            }
        }
    }

    public function editSqlRow(string $key): void
    {
        $this->authorizeAdmin();
        $table = $this->sqlActionTable;
        abort_unless(is_string($table) && in_array($table, $this->tables(), true), 404);
        $this->selectedTable = $table;
        $this->search = '';
        $this->cancelEdit();
        $this->resetPage('rowsPage');
        $this->editRow($key);
    }

    private function detectSqlAction(): void
    {
        if (! preg_match('/\bFROM\s+(?:"([^"]+)"|\[([^\]]+)\]|`([^`]+)`|([A-Za-z_][A-Za-z0-9_]*))/i', $this->sqlQuery, $match)) {
            return;
        }

        $table = null;
        foreach (array_slice($match, 1) as $candidate) {
            if ($candidate !== '') {
                $table = $candidate;
                break;
            }
        }
        if (! in_array($table, $this->tables(), true)) {
            return;
        }

        $fromCount = preg_match_all('/\bFROM\s+/i', $this->sqlQuery);
        $joinCount = preg_match_all('/\bJOIN\s+/i', $this->sqlQuery);
        $fromClause = preg_replace('/\bWHERE\b.*$/is', '', (string) $this->sqlQuery);
        $hasMultipleCommaSources = preg_match('/\bFROM\b[^;]*,/i', (string) $fromClause) === 1;
        if ($fromCount !== 1 || $joinCount !== 0 || $hasMultipleCommaSources) {
            return;
        }

        $primaryKey = $this->primaryKey($table);
        if ($primaryKey === null || ! in_array($primaryKey, $this->sqlColumns, true)) {
            return;
        }

        $this->sqlActionTable = $table;
        $this->sqlActionKeyColumn = $primaryKey;
    }

    public function updatedTableSearch(): void
    {
        $tables = $this->filteredTables();
        if ($this->selectedTable !== null && ! in_array($this->selectedTable, $tables, true)) {
            $this->selectedTable = null;
            $this->cancelEdit();
        }
    }

    public function createRow(): void
    {
        $this->authorizeAdmin();
        $table = $this->requiredTable();
        abort_if($this->primaryKey($table) === null, 403);

        $this->creating = true;
        $this->editingKey = null;
        $this->values = $this->blankValues($table);
    }

    public function editRow(string $key): void
    {
        $this->authorizeAdmin();
        $table = $this->requiredTable();
        $primaryKey = $this->primaryKey($table);
        abort_if($primaryKey === null, 403);
        $row = DB::table($table)->where($primaryKey, $key)->first();
        abort_if($row === null, 404);

        $this->creating = false;
        $this->editingKey = $key;
        $this->values = [];
        foreach ($this->editableColumns($table) as $column) {
            $value = $row->{$column['name']} ?? null;
            $this->values[$column['name']] = is_scalar($value) ? (string) $value : null;
        }
    }

    public function saveRow(): void
    {
        $this->authorizeAdmin();
        $table = $this->requiredTable();
        $primaryKey = $this->primaryKey($table);
        abort_if($primaryKey === null || (! $this->creating && $this->editingKey === null), 403);

        $columns = $this->editableColumns($table);
        $rules = [];
        foreach ($columns as $column) {
            $name = $column['name'];
            $rules['values.'.$name] = $column['nullable'] ? ['nullable', 'string'] : ['required', 'string'];
        }
        $validated = $this->validate($rules);
        $payload = [];
        foreach ($columns as $column) {
            $name = $column['name'];
            $value = $validated['values'][$name] ?? null;
            if ($value === '' && $column['nullable']) {
                $value = null;
            }
            if ($value !== null && preg_match('/(int|real|numeric|decimal|float|double)/i', $column['type']) === 1 && ! is_numeric($value)) {
                throw ValidationException::withMessages(['values.'.$name => __('ui.admin_db_invalid_number')]);
            }
            $payload[$name] = $value;
        }

        try {
            if ($this->creating) {
                DB::table($table)->insert($payload);
                session()->flash('status', __('ui.admin_db_row_created'));
            } else {
                DB::table($table)->where($primaryKey, $this->editingKey)->update($payload);
                session()->flash('status', __('ui.admin_db_row_updated'));
            }
        } catch (QueryException) {
            throw ValidationException::withMessages(['values' => __('ui.admin_db_constraint_error')]);
        }

        $this->cancelEdit();
        $this->resetPage('rowsPage');
    }

    public function deleteRow(string $key): void
    {
        $this->authorizeAdmin();
        $table = $this->requiredTable();
        $primaryKey = $this->primaryKey($table);
        abort_if($primaryKey === null, 403);
        $softDelete = $this->canSoftDelete($table);
        abort_unless($softDelete || $this->canHardDelete($table), 403);

        try {
            if ($softDelete) {
                DB::table($table)->where($primaryKey, $key)->whereNull('deleted_at')->update(['deleted_at' => now()]);
            } else {
                DB::table($table)->where($primaryKey, $key)->delete();
            }
        } catch (QueryException) {
            throw ValidationException::withMessages(['database' => __('ui.admin_db_constraint_error')]);
        }

        $this->cancelEdit();
        $this->resetPage('rowsPage');
        session()->flash('status', $softDelete ? __('ui.admin_db_row_trashed') : __('ui.admin_db_row_deleted'));
    }

    public function restoreRow(string $key): void
    {
        $this->authorizeAdmin();
        $table = $this->requiredTable();
        $primaryKey = $this->primaryKey($table);
        abort_if($primaryKey === null || ! $this->canSoftDelete($table), 403);

        DB::table($table)->where($primaryKey, $key)->whereNotNull('deleted_at')->update(['deleted_at' => null]);
        $this->cancelEdit();
        $this->resetPage('rowsPage');
        session()->flash('status', __('ui.admin_db_row_restored'));
    }

    public function permanentlyDeleteRow(string $key): void
    {
        $this->authorizeAdmin();
        $table = $this->requiredTable();
        $primaryKey = $this->primaryKey($table);
        abort_if($primaryKey === null || ! $this->canPermanentlyDelete($table), 403);

        try {
            DB::table($table)->where($primaryKey, $key)->delete();
        } catch (QueryException) {
            throw ValidationException::withMessages(['database' => __('ui.admin_db_constraint_error')]);
        }

        $this->cancelEdit();
        $this->resetPage('rowsPage');
        session()->flash('status', __('ui.admin_db_row_deleted'));
    }

    public function cancelEdit(): void
    {
        $this->creating = false;
        $this->editingKey = null;
        $this->values = [];
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorizeAdmin();
        $tables = $this->tables();
        $filteredTables = $this->filteredTables();
        $columns = [];
        $visibleColumns = [];
        $rows = null;
        $displayValues = [];
        $accountIds = [];
        $primaryKey = null;
        $canSoftDelete = false;
        $canHardDelete = false;
        $canPermanentlyDelete = false;
        $schemaColumns = [];
        $schemaIndexes = [];
        $schemaForeignKeys = [];
        $migrationSummary = [
            'active' => count(glob(database_path('migrations/*.php')) ?: []),
            'archive' => count(glob(database_path('migrations-archive/*.php')) ?: []),
            'baseline' => count(glob(database_path('migrations-baseline/*.php')) ?: []),
        ];

        if ($this->selectedTable !== null && in_array($this->selectedTable, $tables, true)) {
            $table = $this->selectedTable;
            $columns = Schema::getColumns($table);
            $schemaColumns = array_values(array_filter(
                $columns,
                fn (array $column): bool => $this->isVisibleColumn($column['name']),
            ));
            $schemaIndexes = Schema::getIndexes($table);
            $schemaForeignKeys = Schema::getForeignKeys($table);
            $visibleColumns = array_values(array_filter($columns, fn (array $column): bool => $this->isVisibleColumn($column['name'])));
            if ($table === 'users') {
                $userIdColumn = collect($columns)->first(fn (array $column): bool => $column['name'] === 'id');
                if ($userIdColumn !== null) {
                    $visibleColumns = array_values(array_filter($visibleColumns, fn (array $column): bool => $column['name'] !== 'id'));
                    array_unshift($visibleColumns, $userIdColumn);
                }
            }
            $primaryKey = $this->primaryKey($table);
            $canSoftDelete = $this->canSoftDelete($table);
            $canHardDelete = $this->canHardDelete($table);
            $canPermanentlyDelete = $this->canPermanentlyDelete($table);
            $query = DB::table($table);
            $searchable = array_column(array_filter($columns, fn (array $column): bool => $this->isVisibleColumn($column['name'])), 'name');
            if (trim($this->search) !== '' && $searchable !== []) {
                $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
                $query->where(function ($query) use ($searchable, $term): void {
                    foreach ($searchable as $column) {
                        $query->orWhere($column, 'like', $term);
                    }
                });
            }
            if ($primaryKey !== null) {
                $query->orderBy($primaryKey);
            }
            $rows = $query->paginate(10, pageName: 'rowsPage');
            if ($table === 'users' && $rows->isNotEmpty()) {
                $accountSequences = DB::table('users as target')
                    ->join('users as same_second', function ($join): void {
                        $join->whereRaw("strftime('%Y-%m-%d %H:%M:%S', same_second.created_at) = strftime('%Y-%m-%d %H:%M:%S', target.created_at)")
                            ->whereColumn('same_second.id', '<=', 'target.id');
                    })
                    ->whereIn('target.id', $rows->getCollection()->pluck('id')->all())
                    ->groupBy('target.id')
                    ->selectRaw('target.id as user_id, COUNT(same_second.id) as sequence')
                    ->pluck('sequence', 'user_id');
                foreach ($rows as $userRow) {
                    if ($userRow->created_at === null) {
                        $accountIds[(int) $userRow->id] = 'N/A';

                        continue;
                    }
                    $sequence = (int) ($accountSequences[$userRow->id] ?? 0);
                    $accountIds[(int) $userRow->id] = $sequence > 0
                        ? CarbonImmutable::parse((string) $userRow->created_at, (string) config('app.timezone', 'UTC'))->format('siHdmy').$sequence
                        : 'N/A';
                }
            }
            foreach ($rows as $row) {
                $rowId = spl_object_id($row);
                foreach ($visibleColumns as $column) {
                    $name = $column['name'];
                    $displayValues[$rowId][$name] = $this->formatDisplayValue($column, $row->{$name} ?? null);
                }
            }
        }

        return view('livewire.admin.database', compact(
            'tables',
            'filteredTables',
            'columns',
            'visibleColumns',
            'rows',
            'displayValues',
            'accountIds',
            'primaryKey',
            'canSoftDelete',
            'canHardDelete',
            'canPermanentlyDelete',
            'schemaColumns',
            'schemaIndexes',
            'schemaForeignKeys',
            'migrationSummary',
        ));
    }

    /** @param array<string, mixed> $column */
    private function formatDisplayValue(array $column, mixed $value): string
    {
        if ($value === null) {
            return __('ui.admin_db_null');
        }

        if (! is_scalar($value)) {
            return '';
        }

        $text = (string) $value;
        $type = strtolower((string) ($column['type'] ?? ''));
        $name = strtolower((string) ($column['name'] ?? ''));
        $hasTime = str_contains($text, ':') || preg_match('/\b\d{2}:\d{2}\b/', $text) === 1;
        $isTimestamp = preg_match('/\b(datetime|timestamp)\b/', $type) === 1
            || (str_ends_with($name, '_at') && $hasTime);

        if ($isTimestamp) {
            try {
                return CarbonImmutable::parse($text, (string) config('app.timezone', 'UTC'))
                    ->setTimezone((string) config('app.display_timezone', config('app.timezone', 'UTC')))
                    ->format('Y-m-d H:i:s T');
            } catch (\Throwable) {
                // Keep malformed timestamp values visible for diagnosis.
            }
        }

        return Str::limit($text, 80);
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_values(collect(Schema::getTables())
            ->pluck('name')
            ->filter(fn (string $name): bool => ! in_array($name, self::HIDDEN_TABLES, true) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) === 1)
            ->sort()
            ->values()
            ->all());
    }

    /** @return list<string> */
    private function filteredTables(): array
    {
        $term = mb_strtolower(trim($this->tableSearch));
        $tables = $this->tables();

        if ($term === '') {
            return $tables;
        }

        return array_values(array_filter($tables, function (string $table) use ($term): bool {
            if (str_contains(mb_strtolower($table), $term)) {
                return true;
            }

            foreach (Schema::getColumns($table) as $column) {
                if (str_contains(mb_strtolower($column['name']), $term)) {
                    return true;
                }
            }

            foreach (Schema::getIndexes($table) as $index) {
                if (str_contains(mb_strtolower($index['name']), $term)) {
                    return true;
                }
                foreach ($index['columns'] as $column) {
                    if (str_contains(mb_strtolower((string) $column), $term)) {
                        return true;
                    }
                }
            }

            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                $foreignText = implode(' ', [
                    (string) $foreignKey['name'],
                    $foreignKey['foreign_table'],
                    implode(' ', $foreignKey['columns']),
                    implode(' ', $foreignKey['foreign_columns']),
                ]);
                if (str_contains(mb_strtolower($foreignText), $term)) {
                    return true;
                }
            }

            return false;
        }));
    }

    private function requiredTable(): string
    {
        $table = $this->selectedTable;
        abort_unless($table !== null, 404);
        $this->assertAllowedTable($table);

        return $table;
    }

    private function assertAllowedTable(string $table): void
    {
        abort_unless(in_array($table, $this->tables(), true), 404);
    }

    private function primaryKey(string $table): ?string
    {
        $primary = collect(Schema::getIndexes($table))->first(fn (array $index): bool => $index['primary']);
        $columns = $primary['columns'] ?? [];

        return count($columns) === 1 ? $columns[0] : null;
    }

    /** @return list<array<string, mixed>> */
    private function editableColumns(string $table): array
    {
        $primaryKey = $this->primaryKey($table);

        return array_values(array_filter(Schema::getColumns($table), fn (array $column): bool => $column['name'] !== $primaryKey
            && $column['name'] !== 'deleted_at'
            && ! $column['auto_increment']
            && $this->isVisibleColumn($column['name'])));
    }

    /** @return array<string, string|null> */
    private function blankValues(string $table): array
    {
        $values = [];
        foreach ($this->editableColumns($table) as $column) {
            $values[$column['name']] = $column['default'] === null ? null : (string) $column['default'];
        }

        return $values;
    }

    private function isVisibleColumn(string $name): bool
    {
        $normalized = strtolower($name);

        foreach (self::HIDDEN_COLUMN_PARTS as $part) {
            if (str_contains($normalized, $part)) {
                return false;
            }
        }

        return true;
    }

    private function canSoftDelete(string $table): bool
    {
        return $table !== 'categories' && Schema::hasColumn($table, 'deleted_at');
    }

    private function canHardDelete(string $table): bool
    {
        if (in_array($table, self::HARD_DELETE_BLOCKED_TABLES, true)
            || Schema::hasColumn($table, 'deleted_at')
            || $this->primaryKey($table) === null) {
            return false;
        }

        foreach (Schema::getTables() as $candidate) {
            $candidateName = $candidate['name'];
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $candidateName) !== 1) {
                continue;
            }

            foreach (Schema::getForeignKeys($candidateName) as $foreignKey) {
                if ($foreignKey['foreign_table'] === $table) {
                    return false;
                }
            }
        }

        return true;
    }

    private function canPermanentlyDelete(string $table): bool
    {
        if (in_array($table, self::HARD_DELETE_BLOCKED_TABLES, true) || $this->primaryKey($table) === null) {
            return false;
        }

        foreach (Schema::getTables() as $candidate) {
            $candidateName = $candidate['name'];
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $candidateName) !== 1) {
                continue;
            }

            foreach (Schema::getForeignKeys($candidateName) as $foreignKey) {
                if ($foreignKey['foreign_table'] === $table) {
                    return false;
                }
            }
        }

        return true;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::id() === 1, 403);
    }
}
