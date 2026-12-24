<?php

use App\Livewire\Admin\Database as AdminDatabase;
use App\Livewire\More;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

it('restricts the database manager to user id one', function () {
    $user = User::factory()->create(['id' => 2]);

    $this->actingAs($user)->get(route('admin.database'))->assertForbidden();
});

it('runs only read-only SQL console statements', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->set('sqlQuery', 'DELETE FROM users')
        ->call('runSqlQuery')
        ->assertSet('sqlError', __('ui.admin_db_sql_readonly'))
        ->set('sqlQuery', 'SELECT id, email FROM users LIMIT 5')
        ->call('runSqlQuery')
        ->assertSet('sqlError', null)
        ->assertSet('sqlColumns', ['id', 'email']);
});

it('renders SQL results that do not map to a browsable table', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->set('sqlQuery', "SELECT 'db-result' AS result")
        ->call('runSqlQuery')
        ->assertSet('sqlResultsActive', true)
        ->assertSet('sqlActionTable', null)
        ->assertSet('sqlRows', [['result' => 'db-result']])
        ->assertSeeHtml('data-sql-results')
        ->assertSee('db-result');
});

it('offers SQL console rows edit actions for direct single-table queries', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->set('sqlQuery', 'SELECT id, email FROM users LIMIT 5')
        ->call('runSqlQuery')
        ->assertSet('sqlActionTable', 'users')
        ->assertSet('sqlActionKeyColumn', 'id')
        ->assertSeeHtml('wire:click="editSqlRow')
        ->call('editSqlRow', (string) $admin->id)
        ->assertSet('selectedTable', 'users')
        ->assertSet('editingKey', (string) $admin->id);
});

it('does not offer SQL row edit actions for comma-separated table sources', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->set('sqlQuery', 'SELECT * FROM users, categories')
        ->call('runSqlQuery')
        ->assertSet('sqlActionTable', null)
        ->assertSet('sqlActionKeyColumn', null);
});

it('lists SQLite tables and does not reveal credentials', function () {
    $admin = User::factory()->create(['id' => 1]);
    $otherUser = User::factory()->create(['id' => 2]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->assertSee('accounts')
        ->assertSee('users')
        ->assertDontSee('migrations')
        ->call('selectTable', 'users')
        ->assertSee(__('ui.admin_db_migrations_active'))
        ->assertSee(__('ui.admin_db_structure'))
        ->assertSee('ID')
        ->assertSee(__('ui.admin_db_account_id').': '.$admin->profileId())
        ->assertSeeHtml('data-user-account-id="'.$admin->profileId().'"')
        ->assertSeeHtml('data-user-account-id="'.$otherUser->profileId().'"')
        ->assertSeeHtml('data-user-id="1"')
        ->assertSeeHtml('data-user-id="2"')
        ->assertSee($otherUser->email)
        ->assertSee($admin->email)
        ->assertDontSeeHtml('wire:click="deleteRow(')
        ->assertDontSee('password')
        ->assertDontSee($admin->password);
});

it('links the database manager from the management section for the administrator', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(More::class)
        ->assertSee(route('admin.database'))
        ->assertSee(__('ui.admin_db_title'));
});

it('browses and manages rows by their primary key', function () {
    Schema::create('admin_db_test_rows', function (Blueprint $table): void {
        $table->id();
        $table->string('label');
        $table->integer('amount');
        $table->text('notes')->nullable();
    });
    DB::table('admin_db_test_rows')->insert(['label' => 'Saldo', 'amount' => 1200, 'notes' => 'Awal']);
    $admin = User::factory()->create(['id' => 1]);

    $component = Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'admin_db_test_rows')
        ->assertDontSeeHtml('data-user-account-id=')
        ->assertSee('Saldo')
        ->call('editRow', '1')
        ->set('values.label', 'Saldo baru')
        ->set('values.amount', '2500')
        ->set('values.notes', 'Diperbarui')
        ->call('saveRow')
        ->assertHasNoErrors();

    expect(DB::table('admin_db_test_rows')->where('id', 1)->value('label'))->toBe('Saldo baru')
        ->and(DB::table('admin_db_test_rows')->where('id', 1)->value('amount'))->toBe(2500);

    $component->call('createRow')
        ->set('values.label', 'Baris kedua')
        ->set('values.amount', '500')
        ->set('values.notes', null)
        ->call('saveRow')
        ->assertHasNoErrors();

    expect(DB::table('admin_db_test_rows')->count())->toBe(2);
});

it('renders datetime columns in the configured display timezone but leaves dates unchanged', function () {
    config(['app.timezone' => 'UTC', 'app.display_timezone' => 'Asia/Jakarta']);
    Schema::create('admin_db_timestamp_rows', function (Blueprint $table): void {
        $table->id();
        $table->dateTime('created_at');
        $table->date('business_date');
    });
    DB::table('admin_db_timestamp_rows')->insert([
        'created_at' => '2026-12-05 00:00:00',
        'business_date' => '2026-12-05',
    ]);
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'admin_db_timestamp_rows')
        ->assertSee('2026-12-05 07:00:00 WIB')
        ->assertSee('2026-12-05');
});

it('rejects numeric values that do not match the SQLite column type', function () {
    Schema::create('admin_db_test_rows', function (Blueprint $table): void {
        $table->id();
        $table->integer('amount');
    });
    DB::table('admin_db_test_rows')->insert(['amount' => 10]);
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'admin_db_test_rows')
        ->call('editRow', '1')
        ->set('values.amount', 'bukan angka')
        ->call('saveRow')
        ->assertHasErrors(['values.amount']);

    expect(DB::table('admin_db_test_rows')->where('id', 1)->value('amount'))->toBe(10);
});

it('moves supported rows to soft delete instead of deleting them permanently', function () {
    Schema::create('admin_db_test_rows', function (Blueprint $table): void {
        $table->id();
        $table->string('label');
        $table->softDeletes();
    });
    DB::table('admin_db_test_rows')->insert(['label' => 'Arsip']);
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'admin_db_test_rows')
        ->call('deleteRow', '1')
        ->assertHasNoErrors()
        ->assertSee(__('ui.admin_db_row_trashed'));

    expect(DB::table('admin_db_test_rows')->where('id', 1)->value('deleted_at'))->not->toBeNull()
        ->and(DB::table('admin_db_test_rows')->count())->toBe(1);
});

it('can edit, restore, and permanently delete trashed rows', function () {
    Schema::create('admin_db_test_rows', function (Blueprint $table): void {
        $table->id();
        $table->string('label');
        $table->softDeletes();
    });
    DB::table('admin_db_test_rows')->insert(['label' => 'Arsip', 'deleted_at' => now()]);
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'admin_db_test_rows')
        ->call('editRow', '1')
        ->assertSet('editingKey', '1')
        ->set('values.label', 'Arsip diperbarui')
        ->call('saveRow')
        ->assertHasNoErrors()
        ->call('restoreRow', '1')
        ->assertSee(__('ui.admin_db_row_restored'));

    expect(DB::table('admin_db_test_rows')->where('id', 1)->value('deleted_at'))->toBeNull()
        ->and(DB::table('admin_db_test_rows')->where('id', 1)->value('label'))->toBe('Arsip diperbarui');

    DB::table('admin_db_test_rows')->where('id', 1)->update(['deleted_at' => now()]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'admin_db_test_rows')
        ->call('permanentlyDeleteRow', '1')
        ->assertSee(__('ui.admin_db_row_deleted'));

    expect(DB::table('admin_db_test_rows')->where('id', 1)->exists())->toBeFalse();
});

it('can permanently delete a standalone Sudoku game row', function () {
    $admin = User::factory()->create(['id' => 1]);
    $gameId = DB::table('sudoku_games')->insertGetId([
        'user_id' => $admin->id,
        'difficulty' => 'easy',
        'puzzle' => json_encode(array_fill(0, 9, array_fill(0, 9, 0))),
        'solution' => json_encode(array_fill(0, 9, array_fill(0, 9, 1))),
        'board' => json_encode(array_fill(0, 9, array_fill(0, 9, 0))),
        'status' => 'playing',
        'mistakes' => 0,
        'score' => 0,
        'elapsed_seconds' => 0,
        'started_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(AdminDatabase::class)
        ->call('selectTable', 'sudoku_games')
        ->assertSee(__('ui.admin_db_hard_delete_confirm'))
        ->call('deleteRow', (string) $gameId)
        ->assertHasNoErrors()
        ->assertSee(__('ui.admin_db_row_deleted'));

    expect(DB::table('sudoku_games')->where('id', $gameId)->exists())->toBeFalse();
});
