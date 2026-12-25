<?php

namespace App\Support\Quiz;

use App\Models\Quiz;
use App\Models\QuizImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QuizImageStorage
{
    /** @param array<int, string> $createdPaths */
    public function store(Quiz $quiz, UploadedFile $upload, array &$createdPaths): string
    {
        $realPath = $upload->getRealPath();
        $image = @getimagesize($realPath);
        if (
            ! $upload->isValid()
            || $upload->getSize() > 1536 * 1024
            || $upload->getMimeType() !== 'image/webp'
            || ! is_array($image)
            || $image['mime'] !== 'image/webp'
            || $image[0] < 1
            || $image[1] < 1
            || $image[0] > 1024
            || $image[1] > 1024
        ) {
            throw new \InvalidArgumentException('Invalid quiz image upload.');
        }

        $uuid = (string) Str::uuid();
        $path = 'quiz-images/'.$uuid.'.webp';
        if (! $upload->storeAs('quiz-images', $uuid.'.webp', 'local')) {
            throw new \RuntimeException('Quiz image storage failed.');
        }
        $createdPaths[] = $path;
        QuizImage::query()->create(['id' => $uuid, 'quiz_id' => $quiz->id, 'path' => $path]);

        return $uuid;
    }

    public function belongsToQuiz(string $uuid, int $quizId): bool
    {
        return QuizImage::query()->whereKey($uuid)->where('quiz_id', $quizId)->exists();
    }

    /** @param array<int, string> $paths */
    public function deleteFiles(array $paths): void
    {
        Storage::disk('local')->delete($paths);
    }
}
