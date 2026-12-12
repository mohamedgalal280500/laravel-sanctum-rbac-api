<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Roles\SaveRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreRoleRequest;
use App\Http\Requests\V1\UpdateRoleRequest;
use App\Http\Resources\V1\RoleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Role::class);
    }

    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection(Role::query()->with('permissions')->orderBy('name')->get());
    }

    public function store(StoreRoleRequest $request, SaveRole $saveRole): JsonResponse
    {
        return (new RoleResource($saveRole->handle($request->user(), $request->validated())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Role $role): RoleResource
    {
        return new RoleResource($role);
    }

    public function update(UpdateRoleRequest $request, Role $role, SaveRole $saveRole): RoleResource
    {
        return new RoleResource($saveRole->handle($request->user(), $request->validated(), $role));
    }

    public function destroy(Role $role): Response
    {
        abort_if($role->users()->exists(), Response::HTTP_CONFLICT, 'This role is still assigned to users. Remove it from them first.');

        $role->delete();

        return response()->noContent();
    }
}
