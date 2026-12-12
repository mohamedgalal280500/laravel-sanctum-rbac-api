<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;

/**
 * The signed-in user, with what the current token lets them do.
 */
class CurrentUserResource extends UserResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [...parent::toArray($request), 'permissions' => $this->allowedPermissions()];
    }
}
