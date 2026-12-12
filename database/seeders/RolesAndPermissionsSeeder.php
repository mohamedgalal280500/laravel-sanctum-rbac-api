<?php

namespace Database\Seeders;

use App\Enums\DefaultRole;
use App\Enums\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Safe to run on every deployment. It adds missing permissions and roles and keeps the admin
 * role complete, but leaves roles that were changed through the API alone.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(PermissionRegistrar $registrar): void
    {
        $registrar->forgetCachedPermissions();

        foreach (Permission::values() as $permission) {
            PermissionModel::findOrCreate($permission);
        }

        foreach (DefaultRole::cases() as $default) {
            $role = Role::findOrCreate($default->value);

            if ($role->wasRecentlyCreated || $default === DefaultRole::Admin) {
                $role->syncPermissions(array_column($default->permissions(), 'value'));
            }
        }
    }
}
