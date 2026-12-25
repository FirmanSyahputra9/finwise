<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TrashIndexApiRequest;
use App\Support\DeletionRetention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

class TrashController extends Controller
{
    public function index(TrashIndexApiRequest $request, DeletionRetention $retention): JsonResponse
    {
        $items = $retention->recentlyDeleted($request->user());
        $perPage = $request->integer('per_page', 100);
        $page = max(1, $request->integer('page', 1));
        $paginated = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values()->map(fn (array $item): array => [
                'type' => $item['type'],
                'id' => $item['id'],
                'label' => $item['label'],
                'deleted_at' => $item['deletedAt']?->toISOString(),
            ]),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'links' => ['next' => $paginated->nextPageUrl(), 'previous' => $paginated->previousPageUrl()],
            ],
        ]);
    }

    public function restore(Request $request, string $type, string $id, DeletionRetention $retention): JsonResponse
    {
        $model = $retention->restore($type, $id, $request->user());

        return response()->json(['data' => ['type' => $type, 'id' => $model->getKey()]]);
    }

    public function destroy(Request $request, string $type, string $id, DeletionRetention $retention): Response
    {
        $retention->permanentlyDelete($type, $id, $request->user());

        return response()->noContent();
    }

    public function empty(Request $request, DeletionRetention $retention): Response
    {
        $retention->permanentlyDeleteAll($request->user());

        return response()->noContent();
    }
}
