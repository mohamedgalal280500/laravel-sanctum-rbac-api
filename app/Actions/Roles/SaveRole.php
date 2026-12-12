<?php

namespace App\Actions\Roles;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

final class SaveRole
{
    /**
     * @param  array{name?: string, permissions?: array<int, string>}  $attributes
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, array $attributes, Role $role = new Role): Role
    {
        $permissions = $attributes['permissions'] ?? null;

        if ($permissions !== null && ! $actor->holdsAll($permissions)) {
            throw new AuthorizationException('You cannot grant permissions that you do not have.');
        }

        return DB::transaction(function () use ($attributes, $permissions, $role): Role {
            $role->name = $attributes['name'] ?? $role->name;
            $role->save();

            if ($permissions !== null) {
                $role->syncPermissions($permissions);
            }

            return $role->load('permissions');
        });
    }
}
