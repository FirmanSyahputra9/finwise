<?php

namespace App\Http\Controllers\Quiz;

use App\Models\QuizImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuizImageController
{
    public function __invoke(string $uuid): BinaryFileResponse
    {
        abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $uuid) === 1, 404);
        $image = QuizImage::query()->findOrFail($uuid);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($image->path), 404);

        $response = response()->file($disk->path($image->path));
        $response->headers->set('Content-Type', 'image/webp');
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
