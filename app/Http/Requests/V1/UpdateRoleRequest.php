<?php

namespace App\Http\Requests\V1;

use App\Enums\Permission;
use App\Rules\IsList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * An empty permission list is valid: it keeps the role but removes its access.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9-]*$/', Rule::unique('roles', 'name')->ignore($this->route('role'))],
            'permissions' => ['sometimes', 'present', new IsList],
            'permissions.*' => ['string', 'distinct', Rule::in(Permission::values())],
        ];
    }
}
