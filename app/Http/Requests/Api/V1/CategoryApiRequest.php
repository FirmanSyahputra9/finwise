<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => [$this->isMethod('patch') ? 'sometimes' : 'required', 'string', 'max:40'],
            'type' => $this->isMethod('post')
                ? ['required', Rule::in([TransactionType::Income->value, TransactionType::Expense->value])]
                : ['prohibited'],
        ];
    }
}
