<?php

namespace Tests\Feature;

use App\Enums\DefaultRole;
use App\Enums\Permission;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_installation_gets_every_role_with_its_permissions(): void
    {
        foreach (DefaultRole::cases() as $role) {
            $this->assertEqualsCanonicalizing(
                array_column($role->permissions(), 'value'),
                Role::findByName($role->value)->permissions->pluck('name')->all(),
            );
        }
    }

    public function test_running_it_again_keeps_changed_roles_and_completes_the_admin_role(): void
    {
        Role::findByName('reader')->syncPermissions([]);
        Role::findByName('admin')->syncPermissions([Permission::ArticlesView->value]);

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertCount(0, Role::findByName('reader')->permissions);
        $this->assertCount(count(Permission::cases()), Role::findByName('admin')->permissions);
        $this->assertDatabaseCount('roles', count(DefaultRole::cases()));
        $this->assertDatabaseCount('permissions', count(Permission::cases()));
    }
}
