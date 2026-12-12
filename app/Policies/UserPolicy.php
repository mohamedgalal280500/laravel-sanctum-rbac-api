<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAllowedTo(Permission::UsersView);
    }

    public function view(User $user, User $subject): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isAllowedTo(Permission::UsersManage);
    }

    public function update(User $user, User $subject): Response
    {
        return $this->changeAccount($user, $subject, Permission::UsersManage);
    }

    public function assignRoles(User $user, User $subject): Response
    {
        return $this->changeAccount($user, $subject, Permission::RolesAssign);
    }

    /**
     * Leaving your own account out also means the last administrator
     * can never demote or deactivate themselves by accident.
     */
    private function changeAccount(User $user, User $subject, Permission $permission): Response
    {
        return match (true) {
            ! $user->isAllowedTo($permission) => Response::deny(),
            $user->is($subject) => Response::deny('You cannot change your own account here.'),
            ! $user->canManage($subject) => Response::deny('This user has permissions that you do not have.'),
            default => Response::allow(),
        };
    }
}
