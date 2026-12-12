<?php

namespace App\Policies;

use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAllowedTo(Permission::RolesView);
    }

    public function view(User $user, Role $role): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isAllowedTo(Permission::RolesManage);
    }

    public function update(User $user, Role $role): Response
    {
        return match (true) {
            ! $user->isAllowedTo(Permission::RolesManage) => Response::deny(),
            $role->name === DefaultRole::Admin->value => Response::deny('The admin role cannot be changed.'),
            ! $user->canManage($role) => Response::deny('This role has permissions that you do not have.'),
            default => Response::allow(),
        };
    }

    public function delete(User $user, Role $role): Response
    {
        return $this->update($user, $role);
    }
}
