<?php

namespace App\Http\Controllers\Profile;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ProfilePhotoController
{
    public function show(string $path): Response
    {
        abort_unless(preg_match('#^profile-photos/(?:[0-9]+/)?[A-Za-z0-9._-]+\.webp$#', $path) === 1, 404);

        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            return response()->file($disk->path($path), [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $label = htmlspecialchars(__('ui.photo_unavailable'), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $placeholder = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128"><defs><filter id="b"><feGaussianBlur stdDeviation="12"/></filter><linearGradient id="g" x2="1" y2="1"><stop stop-color="#b9ddf2"/><stop offset="1" stop-color="#b8eadb"/></linearGradient></defs><rect width="128" height="128" fill="url(#g)"/><g filter="url(#b)" opacity=".65" fill="#fff"><circle cx="64" cy="43" r="23"/><ellipse cx="64" cy="112" rx="44" ry="39"/></g><text x="64" y="68" text-anchor="middle" font-family="sans-serif" font-size="10" font-weight="700" fill="#fff" stroke="#48656a" stroke-width="2" paint-order="stroke">'.$label.'</text></svg>';

        return response($placeholder, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'file', 'max:1536'],
        ]);

        $photo = $validated['photo'];
        $image = @getimagesize($photo->getRealPath());
        if (! $image || $image['mime'] !== 'image/webp' || $image[0] !== 1024 || $image[1] !== 1024) {
            throw ValidationException::withMessages(['photo' => __('ui.photo_invalid')]);
        }

        $user = $request->user();
        $filename = Str::uuid().'.webp';
        $oldPath = $user->profile_photo_path;
        $path = 'profile-photos/'.$filename;
        $photo->storeAs('profile-photos', $filename, 'public');
        $user->update(['profile_photo_path' => $path]);

        if ($oldPath && (
            preg_match('#^profile-photos/[^/]+\.webp$#', $oldPath)
            || str_starts_with($oldPath, 'profile-photos/'.$user->id.'/')
        )) {
            Storage::disk('public')->delete($oldPath);
            $legacyFile = public_path($oldPath);
            if (is_file($legacyFile)) {
                @unlink($legacyFile);
            }
        }

        return response()->json([
            'message' => __('ui.photo_saved'),
            'url' => route('profile.photo.show', ['path' => $path]),
        ]);
    }
}
