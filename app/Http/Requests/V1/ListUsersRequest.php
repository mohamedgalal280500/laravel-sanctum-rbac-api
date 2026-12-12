<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class ListUsersRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'max:100'],
            'role' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            // "bail" matters: Laravel 9 runs out of memory when it measures a number like 1e999999999.
            'per_page' => ['sometimes', 'bail', 'integer', 'between:1,100'],
        ];
    }
}
