<?php

use App\Livewire\Admin\AppReleases;
use App\Livewire\AppUpdates;
use App\Livewire\NotificationsMenu;
use App\Models\AppRelease;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('lets only admin id one publish multilingual release notes and notifies every user', function () {
    $admin = User::factory()->create(['id' => 1]);
    $user = User::factory()->create(['id' => 2]);

    Livewire::actingAs($user)->test(AppReleases::class)->assertForbidden();

    Livewire::actingAs($admin)
        ->test(AppReleases::class)
        ->call('create')
        ->set('version', '2.4.0')
        ->set('title', 'Pembaruan kuis')
        ->set('features.id.new', "Banner pembaruan\nCatatan rilis")
        ->set('features.en.new', 'Update banner')
        ->set('features.ja.changed', 'クイズを改善')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee(__('ui.app_release_published'));

    $release = AppRelease::query()->where('version', '2.4.0')->firstOrFail();
    expect($release->new_features['id'])->toBe(['Banner pembaruan', 'Catatan rilis'])
        ->and($release->new_features['en'])->toBe(['Update banner'])
        ->and($release->changed_features['ja'])->toBe(['クイズを改善'])
        ->and(DB::table('notifications')->where('notifiable_id', $admin->id)->whereJsonContains('data->release_id', $release->id)->exists())->toBeTrue()
        ->and(DB::table('notifications')->where('notifiable_id', $user->id)->whereJsonContains('data->release_id', $release->id)->exists())->toBeTrue();
});

it('shows localized release notes and opens them from a notification', function () {
    $user = User::factory()->create();
    $release = AppRelease::query()->create([
        'version' => '2.5.0',
        'title' => 'Pembaruan profil',
        'new_features' => ['id' => ['Foto baru'], 'en' => ['New photos'], 'ja' => ['新しい写真']],
        'changed_features' => ['id' => [], 'en' => [], 'ja' => []],
        'removed_features' => ['id' => ['Tema lama'], 'en' => ['Old theme'], 'ja' => ['旧テーマ']],
        'published_at' => now(),
    ]);
    $notification = $user->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => 'app_release',
        'data' => ['type' => 'app_release', 'title_key' => 'app_release_notification_title', 'message_key' => 'app_release_notification_message', 'message_params' => ['version' => $release->version], 'release_id' => $release->id],
    ]);

    app()->setLocale('en');
    Livewire::actingAs($user)
        ->test(AppUpdates::class)
        ->set('releaseId', $release->id)
        ->assertSee('New photos')
        ->assertSee('Old theme');

    Livewire::actingAs($user)
        ->test(NotificationsMenu::class)
        ->call('openAppRelease', $notification->id)
        ->assertRedirect(route('updates', ['release' => $release->id]));

    expect($notification->fresh()->read_at)->not->toBeNull();
});
