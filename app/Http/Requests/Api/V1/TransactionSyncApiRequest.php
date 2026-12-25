<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class TransactionSyncApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'transactions' => ['required', 'array', 'min:1', 'max:50'],
            'transactions.*' => ['required', 'array'],
        ];
    }
}
