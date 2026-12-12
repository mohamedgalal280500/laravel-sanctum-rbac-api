<?php

namespace App\Http\Requests\V1;

use App\Rules\IsList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTokenRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', new IsList],
            'abilities.*' => ['string', 'distinct', Rule::in($this->user()->allowedPermissions())],
            // "bail" matters: Laravel 9 runs out of memory when it measures a number like 1e999999999.
            'expires_in_days' => ['sometimes', 'bail', 'integer', 'between:1,365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'abilities.*.in' => 'You can only choose permissions that you have yourself.',
        ];
    }
}
