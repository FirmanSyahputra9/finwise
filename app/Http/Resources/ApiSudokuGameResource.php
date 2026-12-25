<?php

namespace App\Http\Resources;

use App\Models\SudokuGame;
use App\Services\SudokuGameService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SudokuGame */
class ApiSudokuGameResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'difficulty' => $this->difficulty,
            'puzzle' => $this->puzzle,
            'board' => $this->board,
            'status' => $this->status,
            'mistakes' => $this->mistakes,
            'score' => $this->score,
            'elapsed_seconds' => app(SudokuGameService::class)->elapsedSeconds($this->resource),
            'started_at' => $this->started_at->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}
