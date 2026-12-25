<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreMarioScoreApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:0', 'max:1000000'],
            'session_id' => ['required', 'uuid'],
        ];
    }
}
