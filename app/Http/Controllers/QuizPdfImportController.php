<?php

namespace App\Http\Controllers;

use App\Support\QuizPdfImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class QuizPdfImportController extends Controller
{
    private const MAX_FILE_SIZE = 15 * 1024 * 1024;

    private const CHUNK_SIZE = 512 * 1024;

    private const MAX_CHUNKS = 30;

    public function uploadChunk(Request $request): JsonResponse
    {
        if ($this->requestExceedsPostLimit($request)) {
            return response()->json(['message' => __('ui.quiz_pdf_server_limit')], 413);
        }

        $incomingChunk = $request->file('chunk');
        if ($incomingChunk instanceof UploadedFile && in_array($incomingChunk->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return response()->json(['message' => __('ui.quiz_pdf_server_limit')], 413);
        }

        $validated = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'index' => ['required', 'integer', 'min:0', 'max:'.(self::MAX_CHUNKS - 1)],
            'total' => ['required', 'integer', 'min:1', 'max:'.self::MAX_CHUNKS],
            'chunk' => ['required', 'file', 'max:'.(self::CHUNK_SIZE / 1024)],
        ]);

        $uploadId = $validated['upload_id'];
        $index = (int) $validated['index'];
        $total = (int) $validated['total'];
        if ($index >= $total) {
            return response()->json(['message' => __('ui.quiz_pdf_invalid')], 422);
        }

        $disk = Storage::disk('local');
        $directory = $this->uploadDirectory($request, $uploadId);
        $filePath = $directory.'/upload.pdf';
        $stateKey = $this->stateKey($uploadId);

        try {
            if ($index === 0) {
                $this->pruneExpiredUploads($request);
                $disk->deleteDirectory($directory);
                $disk->makeDirectory($directory);

                if (file_put_contents($disk->path($filePath), '', LOCK_EX) === false) {
                    return response()->json(['message' => __('ui.quiz_pdf_failed')], 500);
                }

                $request->session()->put($stateKey, ['total' => $total, 'next_index' => 0, 'size' => 0]);
            }

            $state = $request->session()->get($stateKey);
            if (! is_array($state) || $state['total'] !== $total || $state['next_index'] !== $index) {
                return response()->json(['message' => __('ui.quiz_pdf_upload_order')], 409);
            }

            /** @var UploadedFile $chunk */
            $chunk = $validated['chunk'];
            $chunkSize = $chunk->getSize();
            if (! is_int($chunkSize) || $chunkSize < 1 || $chunkSize > self::CHUNK_SIZE || $state['size'] + $chunkSize > self::MAX_FILE_SIZE) {
                $disk->deleteDirectory($directory);
                $request->session()->forget($stateKey);

                return response()->json(['message' => __('ui.quiz_pdf_limit')], 413);
            }

            $temporaryPath = $chunk->getRealPath();
            $contents = is_string($temporaryPath) ? file_get_contents($temporaryPath) : false;
            if (! is_string($contents)) {
                return response()->json(['message' => __('ui.quiz_pdf_failed')], 500);
            }

            $written = file_put_contents($disk->path($filePath), $contents, FILE_APPEND | LOCK_EX);
            if ($written !== strlen($contents)) {
                $disk->deleteDirectory($directory);
                $request->session()->forget($stateKey);

                return response()->json(['message' => __('ui.quiz_pdf_failed')], 500);
            }

            $state['next_index']++;
            $state['size'] += $chunkSize;
            $request->session()->put($stateKey, $state);

            return response()->json(['next_index' => $state['next_index'], 'total' => $total]);
        } catch (Throwable) {
            $disk->deleteDirectory($directory);
            $request->session()->forget($stateKey);

            return response()->json(['message' => __('ui.quiz_pdf_failed')], 500);
        }
    }

    public function complete(Request $request, QuizPdfImporter $importer): JsonResponse
    {
        $validated = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'total' => ['required', 'integer', 'min:1', 'max:'.self::MAX_CHUNKS],
            'filename' => ['required', 'string', 'max:255'],
        ]);

        $uploadId = $validated['upload_id'];
        $directory = $this->uploadDirectory($request, $uploadId);
        $stateKey = $this->stateKey($uploadId);
        $disk = Storage::disk('local');
        $filePath = $directory.'/upload.pdf';
        $state = $request->session()->get($stateKey);

        if (! is_array($state) || $state['total'] !== (int) $validated['total'] || $state['next_index'] !== $state['total'] || ! $disk->exists($filePath)) {
            return response()->json(['message' => __('ui.quiz_pdf_upload_order')], 409);
        }

        $keepForSelection = false;
        try {
            $size = $disk->size($filePath);
            $signature = file_get_contents($disk->path($filePath), false, null, 0, 1024);
            if ($size < 1 || $size > self::MAX_FILE_SIZE || $state['size'] !== $size) {
                return response()->json(['message' => __('ui.quiz_pdf_limit')], 413);
            }
            if (! is_string($signature) || ! str_contains($signature, '%PDF-')) {
                throw new RuntimeException('invalid_pdf');
            }

            $pageCount = $importer->pageCount($disk->path($filePath));
            if ($pageCount < 1) {
                throw new RuntimeException('invalid_pdf');
            }

            $title = mb_substr(pathinfo(basename($validated['filename']), PATHINFO_FILENAME), 0, 120);
            $request->session()->put($this->previewKey($uploadId), ['page_count' => $pageCount]);
            $request->session()->put('quizPdfDraft', [
                'title' => $title,
                'upload_id' => $uploadId,
                'page_count' => $pageCount,
            ]);
            $keepForSelection = true;

            return response()->json(['redirect' => route('quiz')]);
        } catch (RuntimeException $exception) {
            $message = match ($exception->getMessage()) {
                'no_text' => __('ui.quiz_pdf_no_text'),
                'page_limit' => __('ui.quiz_pdf_page_limit'),
                'invalid_pdf' => __('ui.quiz_pdf_invalid'),
                default => __('ui.quiz_pdf_failed'),
            };

            return response()->json(['message' => $message], 422);
        } catch (Throwable) {
            return response()->json(['message' => __('ui.quiz_pdf_failed')], 422);
        } finally {
            $request->session()->forget($stateKey);
            if (! $keepForSelection && ! $disk->deleteDirectory($directory)) {
                Log::warning('Temporary quiz PDF could not be deleted.', ['path' => $filePath]);
            }
        }
    }

    public function preview(Request $request, string $uploadId): BinaryFileResponse
    {
        $previewState = $request->session()->get($this->previewKey($uploadId));
        abort_unless(is_array($previewState) && is_int($previewState['page_count'] ?? null), 404);

        $filePath = Storage::disk('local')->path($this->uploadDirectory($request, $uploadId).'/upload.pdf');
        abort_unless(is_file($filePath) && is_readable($filePath), 404);

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="quiz-preview.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $validated = $request->validate(['upload_id' => ['required', 'uuid']]);
        $uploadId = $validated['upload_id'];
        $directory = $this->uploadDirectory($request, $uploadId);

        Storage::disk('local')->deleteDirectory($directory);
        $request->session()->forget($this->stateKey($uploadId));
        $request->session()->forget($this->previewKey($uploadId));
        if (($request->session()->get('quizPdfDraft')['upload_id'] ?? null) === $uploadId) {
            $request->session()->forget('quizPdfDraft');
        }

        return response()->json(['cancelled' => true]);
    }

    private function requestExceedsPostLimit(Request $request): bool
    {
        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
        $limit = trim((string) ini_get('post_max_size'));
        if ($contentLength === 0 || $limit === '' || $limit === '0') {
            return false;
        }

        $unit = strtolower(substr($limit, -1));
        $size = (int) $limit;
        $limitBytes = match ($unit) {
            'g' => $size * 1024 * 1024 * 1024,
            'm' => $size * 1024 * 1024,
            'k' => $size * 1024,
            default => $size,
        };

        return $contentLength > $limitBytes;
    }

    private function uploadDirectory(Request $request, string $uploadId): string
    {
        return 'quiz-imports/'.$request->user()->getAuthIdentifier().'/'.$uploadId;
    }

    private function stateKey(string $uploadId): string
    {
        return 'quiz-pdf-upload:'.$uploadId;
    }

    private function previewKey(string $uploadId): string
    {
        return 'quiz-pdf-preview:'.$uploadId;
    }

    private function pruneExpiredUploads(Request $request): void
    {
        $disk = Storage::disk('local');
        $base = 'quiz-imports/'.$request->user()->getAuthIdentifier();
        $expiredBefore = now()->subHours(2)->timestamp;

        foreach ($disk->directories($base) as $directory) {
            $filePath = $directory.'/upload.pdf';
            if (! $disk->exists($filePath) || $disk->lastModified($filePath) < $expiredBefore) {
                $disk->deleteDirectory($directory);
            }
        }
    }
}
