<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\AccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => [$this->isMethod('patch') ? 'sometimes' : 'required', 'string', 'max:80'],
            'type' => [$this->isMethod('patch') ? 'sometimes' : 'required', Rule::enum(AccountType::class)],
        ];
    }
}
