<?php

use App\Livewire\Admin\Users as AdminUsers;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('restricts user management to user id one', function () {
    $user = User::factory()->create(['id' => 2]);

    $this->actingAs($user)->get(route('admin.users'))->assertForbidden();
});

it('shows active users and ends all other database sessions before maintenance', function () {
    config(['session.driver' => 'database']);
    $admin = User::factory()->create(['id' => 1]);
    $activeUser = User::factory()->create(['name' => 'Sedang aktif']);
    $currentSessionId = session()->getId();
    DB::table('sessions')->insert([
        ['id' => $currentSessionId, 'user_id' => $admin->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => (string) str()->uuid(), 'user_id' => $activeUser->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => (string) str()->uuid(), 'user_id' => $activeUser->id, 'payload' => '', 'last_activity' => now()->subMinutes(10)->timestamp],
    ]);

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->assertSee(__('ui.admin_active_users'))
        ->assertSee('Sedang aktif')
        ->call('endOtherSessions')
        ->assertHasNoErrors()
        ->assertSee(__('ui.admin_sessions_ended', ['count' => 2]));

    expect(DB::table('sessions')->where('id', $currentSessionId)->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $activeUser->id)->exists())->toBeFalse();
});

it('lets user id one find and update user profiles', function () {
    $admin = User::factory()->create(['id' => 1, 'name' => 'Test User', 'email' => 'test@example.com']);
    $target = User::factory()->create(['name' => 'Rina', 'email' => 'rina@example.com', 'email_verified_at' => now()]);

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->assertDontSee('Test User')
        ->assertDontSee('test@example.com')
        ->set('search', 'rina@')
        ->assertSee('Rina')
        ->call('edit', $target->id)
        ->set('name', 'Rina Putri')
        ->set('email', 'rina.putri@example.com')
        ->call('save')
        ->assertHasNoErrors();

    expect($target->fresh()->name)->toBe('Rina Putri')
        ->and($target->fresh()->email)->toBe('rina.putri@example.com')
        ->and($target->fresh()->email_verified_at)->toBeNull();
});

it('validates new user data and allows email verification to be managed', function () {
    $admin = User::factory()->create(['id' => 1]);
    $target = User::factory()->create(['email_verified_at' => null]);

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->call('create')
        ->set('name', 'Another user')
        ->set('email', $target->email)
        ->set('password', 'password-123')
        ->set('passwordConfirmation', 'different-password')
        ->call('save')
        ->assertHasErrors(['email', 'password']);

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->call('toggleEmailVerification', $target->id)
        ->assertHasNoErrors();

    expect($target->fresh()->email_verified_at)->not->toBeNull();
});

it('lets user id one create users and set or reset their passwords', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->call('create')
        ->assertSee('data-password-toggle', false)
        ->set('name', 'Bima')
        ->set('email', 'bima@example.com')
        ->set('password', 'password-123')
        ->set('passwordConfirmation', 'password-123')
        ->call('save')
        ->assertHasNoErrors();

    $user = User::query()->where('email', 'bima@example.com')->firstOrFail();
    expect($user->name)->toBe('Bima')
        ->and(Hash::check('password-123', $user->password))->toBeTrue();

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->call('edit', $user->id)
        ->set('password', 'new-password-123')
        ->set('passwordConfirmation', 'new-password-123')
        ->call('save')
        ->assertHasNoErrors();

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

it('does not allow deleting user id one and deletes other users with their financial records', function () {
    $admin = User::factory()->create(['id' => 1]);
    $target = User::factory()->create();
    $account = Account::create(['name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0, 'user_id' => $target->id]);

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->call('delete', 1)
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(AdminUsers::class)
        ->call('delete', $target->id)
        ->assertHasNoErrors();

    expect(User::query()->whereKey($target->id)->exists())->toBeFalse()
        ->and(Account::query()->whereKey($account->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey(1)->exists())->toBeTrue();
});
