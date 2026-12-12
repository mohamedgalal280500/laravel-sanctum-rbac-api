<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

final class AssignRoles
{
    /**
     * @param  array<int, string>  $roleNames
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, User $subject, array $roleNames): User
    {
        $roles = Role::query()->with('permissions')->whereIn('name', $roleNames)->get();

        foreach ($roles as $role) {
            if (! $actor->canManage($role)) {
                throw new AuthorizationException("You cannot assign the {$role->name} role, because it has permissions that you do not have.");
            }
        }

        DB::transaction(fn () => $subject->syncRoles($roles));

        return $subject;
    }
}
