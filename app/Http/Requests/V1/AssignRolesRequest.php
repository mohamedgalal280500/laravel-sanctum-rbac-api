<?php

namespace App\Http\Requests\V1;

use App\Rules\IsList;
use Illuminate\Foundation\Http\FormRequest;

class AssignRolesRequest extends FormRequest
{
    /**
     * An empty list is valid: it removes every role.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'roles' => ['present', new IsList],
            'roles.*' => ['string', 'distinct', 'exists:roles,name'],
        ];
    }
}
