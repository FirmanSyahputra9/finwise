<x-screen :title="__('ui.admin_db_title')" :subtitle="__('ui.admin_db_subtitle')" :exit-to-more="true">
    <div class="space-y-4">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-white px-4 py-3 text-sm text-dark">{{ session('status') }}</p>
        @endif

        @error('database')
            <p role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
            <h2 class="font-semibold">{{ __('ui.admin_db_tables') }} <span class="text-xs font-normal text-dark/50">({{ count($tables) }})</span></h2>
            <div class="flex gap-2 overflow-x-auto pb-1">
                @foreach ($tables as $table)
                    <button type="button" wire:click="selectTable('{{ $table }}')" @if ($selectedTable === $table) aria-current="true" @endif
                        class="shrink-0 rounded-xl px-3 py-2 text-sm {{ $selectedTable === $table ? 'bg-nav text-on-nav' : 'bg-light text-dark' }}">{{ $table }}</button>
                @endforeach
            </div>
        </section>

        @if ($selectedTable && $rows)
            <section class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0"><h2 class="truncate font-semibold">{{ $selectedTable }}</h2><p class="text-xs text-dark/60">{{ __('ui.admin_db_row_count', ['count' => $rows->total()]) }}</p></div>
                    @if ($primaryKey)
                        <button type="button" wire:click="createRow" class="primary-button shrink-0 px-3 py-2 text-sm">{{ __('ui.admin_db_add_row') }}</button>
                    @endif
                </div>

                <label class="block"><span class="sr-only">{{ __('ui.admin_db_search') }}</span><input id="admin-db-search" name="search" type="search" wire:model.live.debounce.250ms="search" class="field w-full" placeholder="{{ __('ui.admin_db_search') }}"></label>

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

                <div class="overflow-x-auto rounded-2xl bg-white">
                    <table class="w-full min-w-max text-left text-xs">
                        <thead class="bg-light text-dark/70"><tr>
                            @foreach ($visibleColumns as $column)
                                <th class="whitespace-nowrap px-3 py-2 font-semibold {{ $selectedTable === 'users' && $column['name'] === 'id' ? 'sticky left-0 z-10 bg-light' : '' }}">{{ $selectedTable === 'users' && $column['name'] === 'id' ? 'ID' : $column['name'] }}</th>
                                @if ($selectedTable === 'users' && $column['name'] === 'id')<th class="whitespace-nowrap px-3 py-2 font-semibold">{{ __('ui.admin_db_account_id') }}</th>@endif
                            @endforeach
                            @if ($primaryKey)<th class="sticky right-0 bg-light px-3 py-2">{{ __('ui.admin_db_actions') }}</th>@endif
                        </tr></thead>
                        <tbody class="divide-y divide-dark/5">
                            @forelse ($rows as $row)
                                <tr wire:key="db-row-{{ $selectedTable }}-{{ $loop->index }}">
                                    @foreach ($visibleColumns as $column)
                                        @php($columnName = $column['name'])
                                        <td @if ($selectedTable === 'users' && $columnName === 'id') data-user-id="{{ $row->id }}" @endif class="max-w-48 truncate whitespace-nowrap px-3 py-2 {{ $selectedTable === 'users' && $columnName === 'id' ? 'sticky left-0 z-10 bg-white font-semibold' : '' }}" title="{{ $displayValues[spl_object_id($row)][$columnName] ?? '' }}">{{ $displayValues[spl_object_id($row)][$columnName] ?? '' }}</td>
                                        @if ($selectedTable === 'users' && $columnName === 'id')<td data-user-account-id="{{ $accountIds[(int) $row->id] ?? 'N/A' }}" class="whitespace-nowrap px-3 py-2"><p class="text-[13px] font-semibold text-ink">{{ __('ui.admin_db_account_id') }}: {{ $accountIds[(int) $row->id] ?? 'N/A' }}</p></td>@endif
                                    @endforeach
                                    @if ($primaryKey)
                                        <td class="sticky right-0 whitespace-nowrap bg-white px-2 py-2">
                                            @if (! $canSoftDelete || ! ($row->deleted_at ?? null))
                                                <button type="button" wire:click="editRow(@js((string) $row->{$primaryKey}))" class="rounded-lg px-2 py-1 text-nav">{{ __('ui.edit_profile') }}</button>
                                            @endif
                                            @if (($canSoftDelete || $canHardDelete) && ! ($row->deleted_at ?? null))
                                                <button type="button" wire:click="deleteRow(@js((string) $row->{$primaryKey}))" wire:loading.attr="disabled" wire:target="deleteRow" data-confirm="{{ $canSoftDelete ? __('ui.admin_db_delete_confirm') : __('ui.admin_db_hard_delete_confirm') }}" class="rounded-lg px-2 py-1 text-red-600 disabled:opacity-50">{{ __('ui.delete') }}</button>
                                            @elseif ($canSoftDelete)
                                                <span class="px-2 text-xs text-dark/50">{{ __('ui.admin_db_trashed') }}</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($columns) + 1 }}" class="px-3 py-6 text-center text-dark/60">{{ __('ui.admin_db_empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (! $primaryKey)<p class="text-xs text-dark/60">{{ __('ui.admin_db_no_primary_key') }}</p>@endif
                <div>{{ $rows->links() }}</div>
            </section>
        @else
            <p class="rounded-2xl bg-white p-5 text-center text-sm text-dark/65">{{ __('ui.admin_db_choose_table') }}</p>
        @endif
    </div>
</x-screen>
