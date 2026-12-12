<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Users\AssignRoles;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AssignRolesRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;

class UserRoleController extends Controller
{
    public function update(AssignRolesRequest $request, User $user, AssignRoles $assignRoles): UserResource
    {
        return new UserResource($assignRoles->handle($request->user(), $user, $request->validated('roles')));
    }
}
