<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Support\Quiz\CategorizedQuizSerializer;
use App\Support\Quiz\QuizImageStorage;
use App\Support\Quiz\QuizTextImporter;
use App\Support\Quiz\QuizTextParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class QuizEditorController extends Controller
{
    private function owned(Request $request, int $id): Quiz
    {
        return Quiz::query()->where('user_id', $request->user()->id)->findOrFail($id);
    }

    public function edit(Request $request, int $quiz): JsonResponse
    {
        $row = $this->owned($request, $quiz);
        $out = $row->only(['id', 'title', 'description', 'duration_minutes', 'settings', 'questions', 'question_bank']);
        if ($row->question_bank) {
            $out['text'] = CategorizedQuizSerializer::toText($row->title, $row->description ?? '', $row->duration_minutes, $row->settings ?? [], $row->question_bank);
        }

        return response()->json(['data' => $out]);
    }

    /** @return array<string,mixed> */
    private function parse(string $text): array
    {
        try {
            if (preg_match('/^\s*kategori\s*:/imu', $text) === 1) {
                return app(QuizTextParser::class)->parseCategorized($text);
            }
            if (preg_match('/^\s*pilihan\s+\d+\s*\./imu', $text) === 1) {
                return app(QuizTextParser::class)->parseCategorized(preg_replace('/^(?=\s*\d+\.\s)/m', "Kategori: Umum\n", $text, 1) ?? $text);
            }
            $parsed = app(QuizTextImporter::class)->parseQuizText($text);
            abort_if($parsed['questions'] === [], 422);

            return $parsed;
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['text' => $e->getMessage()]);
        }
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate(['text' => 'required|string|max:150000']);

        return response()->json(['data' => $this->parse($data['text'])]);
    }

    public function save(Request $request, ?int $quiz = null): JsonResponse
    {
        $model = $quiz === null ? new Quiz : $this->owned($request, $quiz);
        $request->validate(['text' => 'sometimes|required|string|max:150000', 'images' => 'sometimes|array|max:1000']);
        $input = $request->has('text') ? $this->parse($request->input('text')) : $request->only(['title', 'description', 'duration_minutes', 'question_number_navigation', 'questions']);
        $bank = $input['categories'] ?? null;
        $meta = null;
        $settings = null;
        if (is_array($bank)) {
            $input['questions'] = [];
            $settings = $input['settings'];
            $meta = [];
            foreach ($bank as $index => $category) {
                $metadata = $category;
                unset($metadata['questions']);
                $meta[] = $metadata;
                foreach ($category['questions'] as $q) {
                    $input['questions'][] = $q + ['category' => $category['name'], 'category_index' => $index];
                }
            }
        } else {
            if ($request->has('text')) {
                foreach (['title', 'description', 'duration_minutes'] as $field) {
                    if ($request->has($field)) {
                        $input[$field] = $request->input($field);
                    }
                }
                foreach ($input['questions'] as &$question) {
                    $question['choices'] = array_filter($question['choices'], static fn ($v) => trim((string) $v) !== '');
                }
                unset($question);
            }
        }
        $advanced = $bank !== null;
        Validator::make($input, [
            'title' => 'required|string|max:120', 'description' => 'nullable|string|max:1000', 'duration_minutes' => 'required|integer|between:1,180',
            'question_number_navigation' => 'sometimes|boolean', 'questions' => 'required|array|list|min:1|max:'.($advanced ? 1000 : 100),
            'questions.*.prompt' => 'required|string|max:'.($advanced ? 15000 : 3000),
            'questions.*.choices' => $advanced ? 'required|array|min:1' : 'required|array:A,B,C,D,E|min:1|max:5',
            'questions.*.choices.*' => 'required|string|max:'.($advanced ? 15000 : 500),
            'questions.*.answers' => 'required|array|list|min:1', 'questions.*.answers.*' => 'required|string',
            'questions.*.explanation' => 'nullable|string|max:'.($advanced ? 15000 : 2000),
        ])->validate();
        if (! $advanced && ($input['question_number_navigation'] ?? false)) {
            $settings = ['question_number_navigation' => true];
        }
        $questions = [];
        $positions = [];
        foreach ($input['questions'] as $i => $q) {
            if (array_diff($q['answers'], array_keys($q['choices'])) !== []) {
                throw ValidationException::withMessages(["questions.$i.answers" => __('ui.quiz_answer_required')]);
            }
            if (! $advanced) {
                $q = ['prompt' => $q['prompt'], 'choices' => $q['choices'], 'answers' => array_values(array_unique($q['answers'])), 'explanation' => $q['explanation'] ?? ''];
            }
            $refs = $request->input("images.$i", $q['_images'] ?? []);
            $q['_images'] = $this->images($model, $q, $refs);
            $questions[] = $q;
            if ($advanced) {
                $c = $q['category_index'];
                $j = $positions[$c] ?? 0;
                $bank[$c]['questions'][$j]['_images'] = $q['_images'];
                $positions[$c] = $j + 1;
            }
        }
        $model->fill(['user_id' => $request->user()->id, 'title' => trim($input['title']), 'description' => $input['description'] ?? null,
            'duration_minutes' => (int) $input['duration_minutes'], 'questions' => $questions, 'settings' => $settings, 'question_bank' => $bank, 'categories' => $meta])->save();

        return response()->json(['data' => ['id' => $model->id, 'title' => $model->title, 'questions_count' => count($questions)]], $quiz === null ? 201 : 200);
    }

    /** @param array<string,mixed> $question
     * @return array<string,mixed>
     */
    private function images(Quiz $model, array $question, mixed $refs): array
    {
        $out = [];
        $count = 0;
        $fields = ['prompt' => $question['prompt'], 'explanation' => $question['explanation'] ?? ''];
        foreach ($question['choices'] as $key => $text) {
            $fields['choices.'.$key] = $text;
        }
        foreach ($fields as $field => $text) {
            $tokens = substr_count(strtolower($text), '@gambar');
            if (! $tokens) {
                continue;
            }
            $count += $tokens;
            $ids = data_get($refs, $field);
            abort_unless($model->exists && $count <= 20 && is_array($ids) && array_is_list($ids) && count($ids) === $tokens, 422);
            foreach ($ids as $id) {
                abort_unless(is_string($id) && app(QuizImageStorage::class)->belongsToQuiz($id, $model->id), 422);
            }
            data_set($out, $field, $ids);
        }

        return $out;
    }

    public function upload(Request $request, int $quiz, QuizImageStorage $storage): JsonResponse
    {
        $model = $this->owned($request, $quiz);
        $data = $request->validate(['image' => 'required|file|mimetypes:image/webp|max:1536|dimensions:max_width=1024,max_height=1024']);
        $paths = [];
        try {
            $uuid = $storage->store($model, $data['image'], $paths);
        } catch (\Throwable $e) {
            $storage->deleteFiles($paths);
            if ($e instanceof \InvalidArgumentException) {
                abort(422);
            }
            throw $e;
        }

        return response()->json(['data' => ['uuid' => $uuid]], 201);
    }

    public function destroy(Request $request, int $quiz, QuizImageStorage $storage): JsonResponse
    {
        $model = $this->owned($request, $quiz);
        $paths = $model->images()->pluck('path')->all();
        $model->delete();
        $storage->deleteFiles($paths);

        return response()->json(['data' => null]);
    }
}
