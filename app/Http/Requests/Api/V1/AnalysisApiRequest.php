<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalysisApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'period' => ['sometimes', Rule::in(['daily', 'weekly', 'monthly', 'yearly'])],
            'date_from' => ['required_with:date_to', 'date_format:Y-m-d'],
            'date_to' => ['required_with:date_from', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'average_mode' => ['sometimes', Rule::in(['all', 'active'])],
            'income_category_ids' => ['sometimes', 'array', 'max:100'],
            'income_category_ids.*' => ['integer', Rule::exists('categories', 'id')->where('user_id', $userId)->where('type', 'income')->whereNull('deleted_at')],
            'expense_category_ids' => ['sometimes', 'array', 'max:100'],
            'expense_category_ids.*' => ['integer', Rule::exists('categories', 'id')->where('user_id', $userId)->where('type', 'expense')->whereNull('deleted_at')],
        ];
    }
}
