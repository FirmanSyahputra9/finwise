<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('returns the authenticated profile and updates only its name', function () {
    $user = User::factory()->create(['name' => 'Before']);

    $this->getJson('/api/v1/me/profile')->assertUnauthorized();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/me/profile')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Before')
        ->assertJsonPath('data.profile_photo_url', null);

    $this->patchJson('/api/v1/me/profile', ['name' => 'After'])
        ->assertOk()
        ->assertJsonPath('data.name', 'After');

    expect($user->fresh()->name)->toBe('After');
});

it('validates profile updates and uploads profile photos through the existing WebP rules', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->patchJson('/api/v1/me/profile', ['name' => str_repeat('a', 256)])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');

    $photo = new UploadedFile(
        base_path('tests/Fixtures/profile-photo-1024.webp'),
        'profile-photo.webp',
        'image/webp',
        UPLOAD_ERR_OK,
        true,
    );
    $response = $this->postJson('/api/v1/me/profile/photo', ['photo' => $photo]);
    $path = $user->fresh()->profile_photo_path;

    $response->assertOk()->assertJsonPath('url', route('profile.photo.show', ['path' => $path]));
    Storage::disk('public')->assertExists($path);
});
