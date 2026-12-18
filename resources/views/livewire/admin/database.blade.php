<x-screen :title="__('ui.admin_db_title')" :subtitle="__('ui.admin_db_subtitle')" :exit-to-more="true">
    <div class="space-y-4">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-white px-4 py-3 text-sm text-dark">{{ session('status') }}</p>
        @endif

        @error('database')
            <p role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <section class="grid grid-cols-3 gap-2">
            <div class="rounded-2xl bg-white p-3 text-center"><p class="text-lg font-semibold">{{ $migrationSummary['active'] }}</p><p class="text-xs text-dark/60">{{ __('ui.admin_db_migrations_active') }}</p></div>
            <div class="rounded-2xl bg-white p-3 text-center"><p class="text-lg font-semibold">{{ $migrationSummary['archive'] }}</p><p class="text-xs text-dark/60">{{ __('ui.admin_db_migrations_archive') }}</p></div>
            <div class="rounded-2xl bg-white p-3 text-center"><p class="text-lg font-semibold">{{ $migrationSummary['baseline'] }}</p><p class="text-xs text-dark/60">{{ __('ui.admin_db_migrations_baseline') }}</p></div>
        </section>

        <details class="card-3d rounded-2xl bg-white p-4">
            <summary class="cursor-pointer list-none font-semibold [&::-webkit-details-marker]:hidden">{{ __('ui.admin_db_sql_console') }}</summary>
            <div class="mt-3 space-y-3">
                <label class="block">
                    <span class="sr-only">{{ __('ui.admin_db_sql_query') }}</span>
                    <textarea id="admin-db-sql-query" name="sqlQuery" wire:model="sqlQuery" rows="5" spellcheck="false" class="field w-full font-mono text-xs" placeholder="SELECT * FROM users LIMIT 10;"></textarea>
                </label>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs text-dark/60">{{ __('ui.admin_db_sql_readonly_hint') }}</p>
                    <button type="button" wire:click="runSqlQuery" wire:loading.attr="disabled" class="primary-button shrink-0 px-3 py-2 text-sm disabled:opacity-50">{{ __('ui.admin_db_sql_run') }}</button>
                </div>
                @if ($sqlError)
                    <p role="alert" class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700">{{ $sqlError }}</p>
                @endif
                @if ($sqlColumns !== [])
                    <p class="text-xs text-dark/60">{{ __('ui.admin_db_sql_limit', ['count' => count($sqlRows)]) }}</p>
                @endif
            </div>
        </details>

        <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-semibold">{{ __('ui.admin_db_tables') }} <span class="text-xs font-normal text-dark/50">({{ count($filteredTables) }}/{{ count($tables) }})</span></h2>
            </div>
            <label class="block">
                <span class="sr-only">{{ __('ui.admin_db_table_search') }}</span>
                <input id="admin-db-table-search" name="tableSearch" type="search" wire:model.live.debounce.250ms="tableSearch" class="field w-full" placeholder="{{ __('ui.admin_db_table_search') }}">
            </label>
            <div class="flex gap-2 overflow-x-auto pb-1">
                @forelse ($filteredTables as $table)
                    <button type="button" wire:click="selectTable('{{ $table }}')" @if ($selectedTable === $table) aria-current="true" @endif
                        class="shrink-0 rounded-xl px-3 py-2 text-sm {{ $selectedTable === $table ? 'bg-nav text-on-nav' : 'bg-light text-dark' }}">{{ $table }}</button>
                @empty
                    <p class="text-sm text-dark/60">{{ __('ui.admin_db_table_search_empty') }}</p>
                @endforelse
            </div>
        </section>

        @if ($selectedTable && ($rows || $sqlResultsActive))
            <section class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0"><h2 class="truncate font-semibold">{{ $selectedTable }}</h2><p class="text-xs text-dark/60">{{ __('ui.admin_db_row_count', ['count' => $sqlResultsActive ? count($sqlRows) : $rows->total()]) }}</p></div>
                    @if ($primaryKey)
                        <button type="button" wire:click="createRow" class="primary-button shrink-0 px-3 py-2 text-sm">{{ __('ui.admin_db_add_row') }}</button>
                    @endif
                </div>

                @unless ($sqlResultsActive)
                    <label class="block"><span class="sr-only">{{ __('ui.admin_db_search') }}</span><input id="admin-db-search" name="search" type="search" wire:model.live.debounce.250ms="search" class="field w-full" placeholder="{{ __('ui.admin_db_search') }}"></label>
                @endunless

                @if ($creating || $editingKey !== null)
                    <form wire:submit="saveRow" class="card-3d space-y-3 rounded-2xl bg-white p-4">
                        <h3 class="font-semibold">{{ $creating ? __('ui.admin_db_add_row') : __('ui.admin_db_edit_row') }}</h3>
                        @foreach ($columns as $column)
                            @if (array_key_exists($column['name'], $values))
                                <label class="block min-w-0 text-sm">{{ $column['name'] }} <span class="text-xs text-dark/50">{{ $column['type'] }}@if ($column['nullable']) · {{ __('ui.admin_db_nullable') }}@endif</span>
                                    @if (str_contains(strtolower($column['type']), 'text') || str_contains(strtolower($column['type']), 'json'))
                                        <textarea id="admin-db-value-{{ $column['name'] }}" name="values[{{ $column['name'] }}]" wire:model="values.{{ $column['name'] }}" rows="3" class="field mt-1 w-full font-mono text-xs"></textarea>
                                    @else
                                        <input id="admin-db-value-{{ $column['name'] }}" name="values[{{ $column['name'] }}]" wire:model="values.{{ $column['name'] }}" class="field mt-1 w-full">
                                    @endif
                                    @error('values.'.$column['name'])<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                                </label>
                            @endif
                        @endforeach
                        @error('values')<p role="alert" class="text-sm text-red-600">{{ $message }}</p>@enderror
                        <div class="flex gap-2"><button type="submit" wire:loading.attr="disabled" wire:target="saveRow" class="primary-button px-4 py-2 text-sm disabled:opacity-50">{{ __('ui.save') }}</button><button type="button" wire:click="cancelEdit" class="rounded-xl bg-light px-4 py-2 text-sm">{{ __('ui.cancel') }}</button></div>
                    </form>
                @endif

                <details class="card-3d rounded-2xl bg-white p-4">
                    <summary class="cursor-pointer list-none font-semibold [&::-webkit-details-marker]:hidden">{{ __('ui.admin_db_structure') }}</summary>
                    <div class="mt-3 space-y-3">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-xs">
                            <thead class="bg-light text-dark/70"><tr>
                                <th class="px-3 py-2">{{ __('ui.admin_db_column') }}</th>
                                <th class="px-3 py-2">{{ __('ui.admin_db_type') }}</th>
                                <th class="px-3 py-2">{{ __('ui.admin_db_default') }}</th>
                                <th class="px-3 py-2">{{ __('ui.admin_db_nullable') }}</th>
                                <th class="px-3 py-2">{{ __('ui.admin_db_key') }}</th>
                            </tr></thead>
                            <tbody class="divide-y divide-dark/5">
                                @foreach ($schemaColumns as $column)
                                    @php
                                        $indexesForColumn = collect($schemaIndexes)->filter(fn (array $index): bool => in_array($column['name'], $index['columns'] ?? [], true));
                                        $keys = $indexesForColumn->map(function (array $index): string {
                                            if ($index['primary'] ?? false) return 'PK';
                                            if ($index['unique'] ?? false) return 'UNI';
                                            return 'MUL';
                                        })->unique()->implode(',');
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2 font-mono font-semibold">{{ $column['name'] }}</td>
                                        <td class="px-3 py-2">{{ $column['type'] }}</td>
                                        <td class="max-w-40 truncate px-3 py-2">{{ $column['default'] === null ? __('ui.admin_db_null') : $column['default'] }}</td>
                                        <td class="px-3 py-2">{{ $column['nullable'] ? __('ui.admin_db_yes') : __('ui.admin_db_no') }}</td>
                                        <td class="px-3 py-2">{{ $keys ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($schemaIndexes !== [])
                        <div>
                            <h4 class="text-sm font-semibold">{{ __('ui.admin_db_indexes') }}</h4>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($schemaIndexes as $index)
                                    <span class="rounded-lg bg-light px-2 py-1 font-mono text-[11px]">{{ $index['name'] }} ({{ implode(', ', $index['columns'] ?? []) }}{{ ($index['unique'] ?? false) ? ', UNIQUE' : '' }})</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($schemaForeignKeys !== [])
                        <div>
                            <h4 class="text-sm font-semibold">{{ __('ui.admin_db_foreign_keys') }}</h4>
                            <div class="mt-2 space-y-1">
                                @foreach ($schemaForeignKeys as $foreignKey)
                                    <p class="rounded-lg bg-light px-2 py-1 font-mono text-[11px]">{{ implode(', ', $foreignKey['columns'] ?? []) }} → {{ $foreignKey['foreign_table'] }}.{{ implode(', ', $foreignKey['foreign_columns'] ?? []) }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    </div>
                </details>

                <div class="overflow-x-auto rounded-2xl bg-white">
                    <table class="w-full min-w-max text-left text-xs">
                        <thead class="sticky top-0 z-20 bg-light text-dark/70"><tr>
                            @if ($sqlResultsActive)
                                @foreach ($sqlColumns as $column)
                                    <th class="whitespace-nowrap px-3 py-2 font-semibold">{{ $column }}</th>
                                @endforeach
                                @if ($sqlActionKeyColumn)<th class="sticky right-0 z-30 bg-light px-3 py-2">{{ __('ui.admin_db_actions') }}</th>@endif
                            @else
                                @foreach ($visibleColumns as $column)
                                    <th class="whitespace-nowrap px-3 py-2 font-semibold {{ $selectedTable === 'users' && $column['name'] === 'id' ? 'sticky left-0 z-10 bg-light' : '' }}">{{ $selectedTable === 'users' && $column['name'] === 'id' ? 'ID' : $column['name'] }}</th>
                                    @if ($selectedTable === 'users' && $column['name'] === 'id')<th class="whitespace-nowrap px-3 py-2 font-semibold">{{ __('ui.admin_db_account_id') }}</th>@endif
                                @endforeach
                                @if ($primaryKey)<th class="sticky right-0 z-30 bg-light px-3 py-2">{{ __('ui.admin_db_actions') }}</th>@endif
                            @endif
                        </tr></thead>
                        <tbody class="divide-y divide-dark/5">
                            @if ($sqlResultsActive)
                                @forelse ($sqlRows as $row)
                                    <tr wire:key="db-row-{{ $selectedTable }}-sql-{{ $loop->index }}">
                                        @foreach ($sqlColumns as $column)
                                            <td class="max-w-48 truncate whitespace-nowrap px-3 py-2" title="{{ is_scalar($row[$column] ?? null) ? (string) $row[$column] : '' }}">{{ is_scalar($row[$column] ?? null) ? (string) $row[$column] : '' }}</td>
                                        @endforeach
                                        @if ($sqlActionKeyColumn)
                                            <td class="sticky right-0 whitespace-nowrap bg-white px-2 py-2">
                                                <button type="button" wire:click="editSqlRow(@js((string) ($row[$sqlActionKeyColumn] ?? '')))" aria-label="{{ __('ui.edit_profile') }}" title="{{ __('ui.edit_profile') }}" class="button-icon button-icon-neutral size-8 shrink-0 text-blue"><x-icon name="edit" class="size-4" /></button>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($sqlColumns) + 1 }}" class="px-3 py-6 text-center text-dark/60">{{ __('ui.admin_db_empty') }}</td></tr>
                                @endforelse
                            @else
                                @forelse ($rows as $row)
                                <tr wire:key="db-row-{{ $selectedTable }}-{{ $loop->index }}">
                                    @foreach ($visibleColumns as $column)
                                        @php($columnName = $column['name'])
                                        <td @if ($selectedTable === 'users' && $columnName === 'id') data-user-id="{{ $row->id }}" @endif class="max-w-48 truncate whitespace-nowrap px-3 py-2 {{ $selectedTable === 'users' && $columnName === 'id' ? 'sticky left-0 z-10 bg-white font-semibold' : '' }}" title="{{ $displayValues[spl_object_id($row)][$columnName] ?? '' }}">{{ $displayValues[spl_object_id($row)][$columnName] ?? '' }}</td>
                                        @if ($selectedTable === 'users' && $columnName === 'id')<td data-user-account-id="{{ $accountIds[(int) $row->id] ?? 'N/A' }}" class="whitespace-nowrap px-3 py-2"><p class="text-[13px] font-semibold text-ink">{{ __('ui.admin_db_account_id') }}: {{ $accountIds[(int) $row->id] ?? 'N/A' }}</p></td>@endif
                                    @endforeach
                                    @if ($primaryKey)
                                        <td class="sticky right-0 whitespace-nowrap bg-white px-2 py-2">
                                            <div class="flex flex-nowrap items-center gap-1">
                                                <button type="button" wire:click="editRow(@js((string) $row->{$primaryKey}))" aria-label="{{ __('ui.edit_profile') }}" title="{{ __('ui.edit_profile') }}" class="button-icon button-icon-neutral size-8 shrink-0 text-blue"><x-icon name="edit" class="size-4" /></button>
                                                @if ($canSoftDelete && ($row->deleted_at ?? null))
                                                    <button type="button" wire:click="restoreRow(@js((string) $row->{$primaryKey}))" aria-label="{{ __('ui.undo') }}" title="{{ __('ui.undo') }}" class="button-icon button-icon-primary size-8 shrink-0"><x-icon name="undo" class="size-4" /></button>
                                                    @if ($canPermanentlyDelete)
                                                        <button type="button" wire:click="permanentlyDeleteRow(@js((string) $row->{$primaryKey}))" data-confirm="{{ __('ui.permanent_delete_confirm') }}" aria-label="{{ __('ui.permanent_delete') }}" title="{{ __('ui.permanent_delete') }}" class="button-icon button-icon-danger size-8 shrink-0"><x-icon name="trash" class="size-4" /></button>
                                                    @endif
                                                @elseif (($canSoftDelete || $canHardDelete) && ! ($row->deleted_at ?? null))
                                                    <button type="button" wire:click="deleteRow(@js((string) $row->{$primaryKey}))" wire:loading.attr="disabled" wire:target="deleteRow" data-confirm="{{ $canSoftDelete ? __('ui.admin_db_delete_confirm') : __('ui.admin_db_hard_delete_confirm') }}" aria-label="{{ __('ui.delete') }}" title="{{ __('ui.delete') }}" class="button-icon button-icon-danger size-8 shrink-0 disabled:opacity-50"><x-icon name="trash" class="size-4" /></button>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($columns) + 1 }}" class="px-3 py-6 text-center text-dark/60">{{ __('ui.admin_db_empty') }}</td></tr>
                            @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>
                @if (! $primaryKey)<p class="text-xs text-dark/60">{{ __('ui.admin_db_no_primary_key') }}</p>@endif
                @unless ($sqlResultsActive)
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $rows,
                        'pageName' => 'rowsPage',
                        'itemsLabel' => __('ui.admin_db_pagination_rows'),
                        'sticky' => true,
                    ])
                @endunless
            </section>
        @else
            <p class="rounded-2xl bg-white p-5 text-center text-sm text-dark/65">{{ __('ui.admin_db_choose_table') }}</p>
        @endif
    </div>
</x-screen>
