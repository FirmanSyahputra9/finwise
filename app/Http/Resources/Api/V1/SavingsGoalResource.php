<?php

namespace App\Http\Resources\Api\V1;

use App\Models\SavingsGoal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SavingsGoal */
class SavingsGoalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'target_amount' => $this->target_amount,
            'saved_amount' => $this->saved_amount,
            'remaining_amount' => max(0, $this->target_amount - $this->saved_amount),
            'progress_percent' => min(100, (int) floor($this->saved_amount / $this->target_amount * 100)),
            'target_date' => $this->target_date?->toDateString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
