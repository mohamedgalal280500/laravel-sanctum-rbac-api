<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        return new JsonResponse(['data' => array_map(fn (Permission $permission): array => [
            'name' => $permission->value,
            'description' => $permission->description(),
        ], Permission::cases())]);
    }
}
