<?php

use App\Livewire\AppUpdates;
use App\Livewire\NotificationsMenu;
use App\Models\AppRelease;
use App\Models\User;
use App\Support\ReleaseLogRepository;
use Livewire\Livewire;

it('loads versioned release notes from the active locale log', function () {
    $releases = app(ReleaseLogRepository::class)->all();

    expect($releases)->not->toBeEmpty()
        ->and($releases[0]['version'])->toBe('1.0.6.0')
        ->and($releases[0]['title'])->toBe('Peningkatan Kuis, Chat, dan Bloom')
        ->and($releases[0]['new'])->toHaveCount(7)
        ->and($releases[0]['changed'])->toHaveCount(6)
        ->and(collect($releases)->contains(fn (array $release): bool => $release['removed'] !== []))->toBeTrue();

    Livewire::actingAs(User::factory()->create())
        ->test(AppUpdates::class)
        ->assertSee('1.0.1')
        ->assertSee('1.0.0')
        ->assertSee('Rilis Stabil finWise')
        ->call('showRelease', '1.0.1')
        ->assertSee('Pilihan Loader Game')
        ->assertSee('ikon tampil sendiri di tengah')
        ->call('showRelease', '1.0.0')
        ->assertSee('Diperbarui sejak beta')
        ->assertSee('Tidak ada fitur yang dihapus');
});

it('shows release notes in the selected language', function () {
    $repository = app(ReleaseLogRepository::class);

    app()->setLocale('en');
    $englishReleases = $repository->all();
    expect($englishReleases)->not->toBeEmpty()
        ->and($englishReleases[0]['title'])->toBe('Quiz, Chat, and Bloom Improvements')
        ->and($englishReleases[0]['new'][0])->toContain('private nickname');

    app()->setLocale('ja');
    $japaneseReleases = $repository->all();
    expect($japaneseReleases)->not->toBeEmpty()
        ->and($japaneseReleases[0]['title'])->toBe('クイズ、チャット、Bloomの改善')
        ->and($japaneseReleases[0]['title'])->not->toBe($englishReleases[0]['title']);

    app()->setLocale('fr');
    expect($repository->all()[0]['title'])->toBe('Peningkatan Kuis, Chat, dan Bloom');

    app()->setLocale('id');
});

it('rejects release versions that are absent from the release log', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(AppUpdates::class)
        ->call('showRelease', '9.9.9')
        ->assertNotFound();
});

it('opens a logged release from an existing release notification', function () {
    $user = User::factory()->create();
    $release = AppRelease::query()->create([
        'version' => '1.0.0',
        'title' => 'Rilis Stabil finWise',
        'published_at' => now(),
    ]);
    $notification = $user->notifications()->create([
        'id' => (string) str()->uuid(),
        'type' => 'app_release',
        'data' => [
            'type' => 'app_release',
            'title_key' => 'app_release_notification_title',
            'message_key' => 'app_release_notification_message',
            'message_params' => ['version' => $release->version],
            'release_id' => $release->id,
        ],
    ]);

    Livewire::actingAs($user)
        ->test(NotificationsMenu::class)
        ->call('openAppRelease', $notification->id)
        ->assertRedirect(route('updates', ['release' => '1.0.0']));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('opens the latest release log notification from the global menu', function () {
    $user = User::factory()->create();
    $latestVersion = app(ReleaseLogRepository::class)->all()[0]['version'];
    $this->actingAs($user);
    Livewire::test(NotificationsMenu::class);
    $notification = $user->notifications()->where('data->type', 'app_release')->firstOrFail();

    Livewire::test(NotificationsMenu::class)
        ->call('openAppRelease', $notification->id)
        ->assertRedirect(route('updates', ['release' => $latestVersion]));

    expect($notification->fresh()->read_at)->not->toBeNull();
});
