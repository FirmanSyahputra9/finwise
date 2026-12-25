<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Budget */
class BudgetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],
            'amount' => $this->amount,
            'spent' => $this->spent(),
            'month' => (int) $this->month,
            'year' => (int) $this->year,
        ];
    }
}
