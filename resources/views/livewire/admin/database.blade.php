<x-layout.screen :title="__('ui.admin_db_title')" :subtitle="__('ui.admin_db_subtitle')" :exit-to-more="true">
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

        @if ($sqlResultsActive && $sqlActionTable === null)
            <section data-sql-results class="card-3d space-y-3 rounded-2xl bg-white p-4">
                <p class="text-xs text-dark/60">{{ __('ui.admin_db_sql_limit', ['count' => count($sqlRows)]) }}</p>
                @if ($sqlColumns !== [])
                    <div class="overflow-x-auto rounded-xl">
                        <table class="w-full min-w-max text-left text-xs">
                            <thead class="bg-light text-dark/70">
                                <tr>
                                    @foreach ($sqlColumns as $column)
                                        <th class="whitespace-nowrap px-3 py-2 font-semibold">{{ $column }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-dark/5">
                                @forelse ($sqlRows as $row)
                                    <tr wire:key="db-sql-result-{{ $loop->index }}">
                                        @foreach ($sqlColumns as $column)
                                            <td class="max-w-48 truncate whitespace-nowrap px-3 py-2">{{ is_scalar($row[$column] ?? null) ? (string) $row[$column] : '' }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ count($sqlColumns) }}" class="px-3 py-6 text-center text-dark/60">{{ __('ui.admin_db_empty') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif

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

        @include('livewire.admin.database.partials.selected-table')
</x-layout.screen>
