<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $userId = $this->user()->id;
        $type = $this->input('type');

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $userId)->whereNull('deleted_at')],
            'to_account_id' => [
                Rule::requiredIf($type === TransactionType::Transfer->value),
                Rule::prohibitedIf($type !== TransactionType::Transfer->value),
                'nullable', 'integer', 'different:account_id',
                Rule::exists('accounts', 'id')->where('user_id', $userId)->whereNull('deleted_at'),
            ],
            'category_id' => [
                Rule::requiredIf($type !== TransactionType::Transfer->value),
                Rule::prohibitedIf($type === TransactionType::Transfer->value),
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId)->where('type', $type)->whereNull('deleted_at'),
            ],
            'amount' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
