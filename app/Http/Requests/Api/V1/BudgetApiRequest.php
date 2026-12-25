<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'category_id' => [
                $this->isMethod('patch') ? 'sometimes' : 'required',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id)->where('type', 'expense')->whereNull('deleted_at'),
            ],
            'amount' => [$this->isMethod('patch') ? 'sometimes' : 'required', 'integer', 'min:1', 'max:9999999999999'],
        ];
    }
}
