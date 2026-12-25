<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CategoryApiRequest;
use App\Http\Requests\Api\V1\CategoryIndexApiRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Support\DeletionRetention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(CategoryIndexApiRequest $request): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->where('user_id', $request->user()->id)
            ->when($request->validated('type'), fn ($query, string $type) => $query->where('type', $type))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 100));

        return CategoryResource::collection($categories);
    }

    public function store(CategoryApiRequest $request): JsonResponse
    {
        $category = Category::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $category): CategoryResource
    {
        return new CategoryResource($this->ownedCategory($request->user()->id, $category));
    }

    public function update(CategoryApiRequest $request, int $category): CategoryResource
    {
        $model = $this->ownedCategory($request->user()->id, $category);
        $model->fill($request->validated())->save();

        return new CategoryResource($model->refresh());
    }

    public function destroy(Request $request, int $category, DeletionRetention $retention): Response
    {
        $model = $this->ownedCategory($request->user()->id, $category);
        $retention->softDeleteCategory($model);

        return response()->noContent();
    }

    private function ownedCategory(int $userId, int $categoryId): Category
    {
        return Category::query()->where('user_id', $userId)->findOrFail($categoryId);
    }
}
