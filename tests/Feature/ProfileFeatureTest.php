<?php

use App\Livewire\Profile;
use App\Models\User;
use App\Notifications\PendingEmailChangeNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

it('keeps the old profile email until the new email is verified', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'old@example.com', 'email_verified_at' => now()]);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('name', 'Updated Name')
        ->set('email', 'new@example.com')
        ->call('updateProfile')
        ->assertSet('pendingEmailChange', 'new@example.com');

    expect($user->fresh()->email)->toBe('old@example.com')
        ->and($user->fresh()->name)->toBe('Updated Name');
    Notification::assertSentOnDemand(PendingEmailChangeNotification::class);
});

it('confirms a signed pending profile email change through the profile controller', function () {
    $user = User::factory()->create(['email' => 'old@example.com', 'email_verified_at' => null]);
    $token = 'profile-email-change-test-token';
    Cache::put('profile-email-change:'.$token, [
        'user_id' => $user->id,
        'email' => 'new@example.com',
    ], now()->addHour());
    $url = URL::temporarySignedRoute('profile.email-change.confirm', now()->addMinutes(10), ['token' => $token]);

    $this->actingAs($user)->get($url)->assertRedirect(route('profile'));

    expect($user->fresh()->email)->toBe('new@example.com')
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
});

it('builds the profile ID from registration time and same-second sequence', function () {
    $timestamp = Carbon::parse('2026-11-24 14:32:18');
    $first = User::factory()->create(['created_at' => $timestamp, 'updated_at' => $timestamp]);
    $second = User::factory()->create(['created_at' => $timestamp, 'updated_at' => $timestamp]);
    $third = User::factory()->create(['created_at' => $timestamp, 'updated_at' => $timestamp]);

    expect($first->profileId())->toBe('1832142411261')
        ->and($second->profileId())->toBe('1832142411262')
        ->and($third->profileId())->toBe('1832142411263');

    $this->actingAs($third);
    Livewire::test(Profile::class)
        ->assertSee('1832142411263')
        ->assertSee('aria-label="'.__('ui.profile_share_account').'"', false)
        ->assertDontSee('>'.__('ui.profile_share_account').'</button>', false)
        ->assertSee('button-icon bg-main', false)
        ->assertSee('hover:-translate-y-0.5', false)
        ->assertSee('focus-visible:outline-2', false)
        ->assertSee('M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', false)
        ->assertSee(e(__('ui.profile_share_text', ['name' => $third->name, 'id' => $third->profileId()])), false)
        ->assertSee('navigator.share', false)
        ->assertSee('text: message', false)
        ->assertSee('navigator.clipboard.writeText', false);
});

it('lets the user choose Indonesian, English, or Japanese for the current session', function () {
    $user = User::factory()->create();

    $this->actingAs($user);
    Livewire::test(Profile::class)
        ->set('language', 'ja')
        ->assertRedirect(route('profile'));

    expect(session('locale'))->toBe('ja');

    $this->withSession(['locale' => 'en'])
        ->get(route('dashboard'))
        ->assertOk();

    expect(app()->getLocale())->toBe('en');
});

it('shows the device zoom lock switch in appearance settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile'))
        ->assertOk()
        ->assertSee('data-profile-install', false)
        ->assertSee('data-install-help-ios', false)
        ->assertSee(__('ui.install_ios_steps'))
        ->assertSee(__('ui.install_browser_steps'))
        ->assertSee(__('ui.install_app'))
        ->assertSee('role="switch"', false)
        ->assertSee(__('ui.disable_zoom'))
        ->assertSee(__('ui.disable_zoom_hint'))
        ->assertSee('disableZoom: true', false);
});

it('keeps the MagangHub calendar hidden until enabled in profile settings', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee(__('ui.maganghub_dashboard_visibility'))
        ->assertSee('appearance.showMagangHubAttendance', false)
        ->assertSee('saveAppearance()', false);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('data-maganghub-card', false)
        ->assertSee('showMagangHubAttendance: false', false);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-maganghub-card', false)
        ->assertSee(__('ui.maganghub_title'));
});

it('provides the account username to password managers in the security form', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->assertSee('name="username" type="text" autocomplete="username"', false)
        ->assertSee('value="'.$user->email.'" aria-label="'.__('ui.email').'" tabindex="-1"', false);
});

it('serves a blurred fallback when a profile photo file is missing', function () {
    Storage::fake('public');

    $this->get(route('profile.photo.show', ['path' => 'profile-photos/missing.webp']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
        ->assertSee('feGaussianBlur', false)
        ->assertSee(__('ui.photo_unavailable'), false);
});

it('returns an app route for uploaded profile photos instead of a storage symlink URL', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $photo = new UploadedFile(
        base_path('tests/Fixtures/profile-photo-1024.webp'),
        'profile-photo.webp',
        'image/webp',
        UPLOAD_ERR_OK,
        true,
    );

    $response = $this->actingAs($user)->postJson(route('profile.photo'), ['photo' => $photo]);
    $path = $user->fresh()->profile_photo_path;

    $response->assertOk()
        ->assertJsonPath('url', route('profile.photo.show', ['path' => $path]));
    Storage::disk('public')->assertExists($path);

    $this->get(route('profile.photo.show', ['path' => $path]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');
});

it('groups appearance controls without removing any settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile'))
        ->assertOk()
        ->assertSee(__('ui.appearance_colors'))
        ->assertSee(__('ui.appearance_text'))
        ->assertSee(__('ui.appearance_controls'))
        ->assertSee(__('ui.appearance_mascot'))
        ->assertSee(__('ui.game_loader_sound'))
        ->assertSee(__('ui.game_loader_sound_hint'))
        ->assertSee(__('ui.game_loader_animated'))
        ->assertSee(__('ui.game_loader_animated_hint'))
        ->assertSee('x-show="appearance.gameLoaderAnimated"', false)
        ->assertSee(__('ui.game_loader_style'))
        ->assertSee(__('ui.game_loader_style_hint'))
        ->assertSee(__('ui.game_loader_style_1'))
        ->assertSee(__('ui.game_loader_style_2'))
        ->assertSee(__('ui.game_loader_style_3'))
        ->assertSee('class="cat-twitch"', false)
        ->assertSee('class="cat-ball-x"', false)
        ->assertSee('appearance.gameLoaderStyle =', false)
        ->assertSee('appearanceGroup: null', false)
        ->assertSee("appearanceGroup === 'colors'", false)
        ->assertSee("appearanceGroup === 'text'", false)
        ->assertSee("appearanceGroup === 'controls'", false)
        ->assertSee("appearanceGroup === 'mascot'", false)
        ->assertSee(__('ui.theme'))
        ->assertSee(__('ui.accent'))
        ->assertSee(__('ui.pattern'))
        ->assertSee(__('ui.text_color'))
        ->assertSee(__('ui.font'))
        ->assertSee(__('ui.font_size'))
        ->assertSee(__('ui.analysis_chart'))
        ->assertSee(__('ui.disable_zoom'))
        ->assertSee(__('ui.cat_color'))
        ->assertSee(__('ui.ball_color'))
        ->assertSee(__('ui.sparkle_style'))
        ->assertSee(__('ui.sparkle_count'))
        ->assertSee(__('ui.sparkle_color'))
        ->assertDontSee('gameLoaderEnabled', false)
        ->assertSee('gameLoaderSound: false', false)
        ->assertSee('gameLoaderAnimated: false', false)
        ->assertSee('appearance.gameLoaderAnimated.toString()', false)
        ->assertSee("gameLoaderStyle: '1'", false)
        ->assertSee('gameLoaderStyleVersion !== 2', false)
        ->assertSee('saved.gameLoaderStyle = defaults.gameLoaderStyle', false)
        ->assertSee('gameLoaderStyleVersion: 2', false)
        ->assertSee('appearance.gameLoaderSound.toString()', false);

    expect(implode('\n', array_map(static fn (string $file): string => file_get_contents($file), glob(resource_path('views/livewire/profile/partials/appearance-*.blade.php')) ?: [])))
        ->toContain('<x-game.loader-1 />')
        ->toContain('<x-game.loader-2 />')
        ->toContain('<x-game.loader-3 />');

    expect(file_get_contents(resource_path('views/livewire/finance/partials/dashboard-hero.blade.php')))
        ->toContain('<x-mascot.cat id="dashboard-cat"')
        ->and(file_get_contents(resource_path('views/livewire/profile/partials/appearance-settings.blade.php')))
        ->toContain('<x-mascot.cat id="profile-cat-preview"');
});

it('shows selectable click effects, particle counts, and colors in profile appearance settings', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('aria-label="'.__('ui.light').'"', false)
        ->assertSee('aria-label="'.__('ui.dark').'"', false)
        ->assertSee('aria-label="'.__('ui.pattern_none').'"', false)
        ->assertSee('data-sparkle-setting="type"', false)
        ->assertSee('data-screen-scroll', false)
        ->assertSee('data-screen-hero', false)
        ->assertSee('data-sparkle-value="heart"', false)
        ->assertSee('data-sparkle-value="flower"', false)
        ->assertSee('data-sparkle-setting="count"', false)
        ->assertSee('data-sparkle-value="16"', false)
        ->assertSee('data-sparkle-setting="color"', false)
        ->assertSee('data-sparkle-value="purple"', false)
        ->assertSee('Fuzzy Duck')
        ->assertSee('Rare Snake')
        ->assertSee('fuzzy-duck-40')
        ->assertSee('rare-snake-68')
        ->assertSee(asset('pattern/fuzzy-duck-40/style.css').'?v=3', false)
        ->assertSee(asset('pattern/rare-snake-68/style.css').'?v=3', false);
});

it('applies the selected text color to profile actions', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile'))
        ->assertOk()
        ->assertSee('profile-action-label user-text-color-control', false)
        ->assertSee(__('ui.edit_profile'))
        ->assertSee(__('ui.security'))
        ->assertSee(__('ui.help'))
        ->assertSee(__('ui.logout'));
});

it('links the saved profile photo through the image fallback route', function () {
    $user = User::factory()->create();
    $user->forceFill(['profile_photo_path' => 'profile-photos/'.$user->id.'/avatar.webp'])->save();

    $this->actingAs($user)
        ->get(route('profile'))
        ->assertOk()
        ->assertSee(route('profile.photo.show', ['path' => $user->profile_photo_path]), false)
        ->assertSee('alt="Foto profil"', false);
});

it('renders built-in analysis labels in the selected language', function () {
    $this->actingAs(User::factory()->create());

    $this->withSession(['locale' => 'id'])
        ->get(route('analysis'))
        ->assertOk()
        ->assertSee('Analisis')
        ->assertSee('Budget Bulan Ini');

    $this->withSession(['locale' => 'en'])
        ->get(route('analysis'))
        ->assertOk()
        ->assertSee('Analysis')
        ->assertSee('This Month’s Budget');

    $this->withSession(['locale' => 'ja'])
        ->get(route('analysis'))
        ->assertOk()
        ->assertSee('分析')
        ->assertSee('今月の予算');
});

it('starts the registration sequence again in a different second', function () {
    $timestamp = Carbon::parse('2026-11-24 14:32:18');
    User::factory()->create(['created_at' => $timestamp, 'updated_at' => $timestamp]);
    $later = User::factory()->create([
        'created_at' => $timestamp->copy()->addSecond(),
        'updated_at' => $timestamp->copy()->addSecond(),
    ]);

    expect($later->profileId())->toBe('1932142411261');
});
