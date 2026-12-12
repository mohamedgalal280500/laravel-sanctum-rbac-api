<?php

namespace App\Http\Requests\V1;

use App\Enums\Permission;
use App\Rules\IsList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9-]*$/', Rule::unique('roles', 'name')],
            'permissions' => ['required', new IsList],
            'permissions.*' => ['string', 'distinct', Rule::in(Permission::values())],
        ];
    }
}
