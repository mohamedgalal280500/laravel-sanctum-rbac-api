<?php

namespace Tests\Feature;

use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\ApiTestCase;

class RoleTest extends ApiTestCase
{
    public function test_a_role_can_be_created_changed_and_deleted(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $id = $this->postJson('/api/v1/roles', ['name' => 'proofreader', 'permissions' => ['articles.view', 'articles.update-any']])
            ->assertCreated()
            ->assertJsonPath('data.permissions', ['articles.update-any', 'articles.view'])
            ->json('data.id');

        $this->patchJson("/api/v1/roles/{$id}", ['name' => 'copy-editor'])
            ->assertOk()
            ->assertJsonPath('data.name', 'copy-editor')
            ->assertJsonCount(2, 'data.permissions');
        $this->patchJson("/api/v1/roles/{$id}", ['permissions' => []])->assertOk()->assertJsonPath('data.permissions', []);
        $this->deleteJson("/api/v1/roles/{$id}")->assertNoContent();
        $this->getJson("/api/v1/roles/{$id}")->assertNotFound();
    }

    public function test_a_changed_role_applies_to_the_next_request(): void
    {
        $reader = User::factory()->withRole(DefaultRole::Reader)->create();
        $role = Role::findByName('reader');

        $this->actingWithToken($reader)->getJson('/api/v1/articles')->assertOk();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create())
            ->patchJson("/api/v1/roles/{$role->id}", ['permissions' => []])
            ->assertOk();

        $this->actingWithToken($reader)->getJson('/api/v1/articles')->assertForbidden();
    }

    public function test_roles_and_permissions_can_be_listed(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $this->getJson('/api/v1/roles')->assertOk()->assertJsonPath('data.*.name', ['admin', 'author', 'editor', 'reader']);
        $this->getJson('/api/v1/permissions')->assertOk()->assertJsonPath('data.*.name', Permission::values());
    }

    public function test_editors_cannot_see_or_manage_roles(): void
    {
        $role = Role::findByName('reader');
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create());

        $this->getJson('/api/v1/roles')->assertForbidden();
        $this->getJson('/api/v1/permissions')->assertForbidden();
        $this->postJson('/api/v1/roles', [])->assertForbidden();
        $this->patchJson("/api/v1/roles/{$role->id}", [])->assertForbidden();
        $this->deleteJson("/api/v1/roles/{$role->id}")->assertForbidden();
    }

    public function test_the_admin_role_is_fixed(): void
    {
        $role = Role::findByName('admin');
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $this->patchJson("/api/v1/roles/{$role->id}", ['permissions' => []])->assertForbidden();
        $this->deleteJson("/api/v1/roles/{$role->id}")->assertForbidden();
    }

    public function test_nobody_can_build_a_role_with_permissions_they_lack(): void
    {
        $user = User::factory()->withPermissions(Permission::RolesManage, Permission::ArticlesView)->create();
        $ownRole = $user->roles->first();
        $editorRole = Role::findByName('editor');
        $this->actingWithToken($user);

        $this->postJson('/api/v1/roles', ['name' => 'sneaky', 'permissions' => ['articles.view', 'users.manage']])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'sneaky']);

        $this->patchJson("/api/v1/roles/{$ownRole->id}", ['permissions' => Permission::values()])->assertForbidden();
        $this->assertCount(2, $ownRole->refresh()->permissions);

        // Nor weaken a role that is stronger than their own.
        $this->patchJson("/api/v1/roles/{$editorRole->id}", ['permissions' => ['articles.view']])->assertForbidden();
        $this->deleteJson("/api/v1/roles/{$editorRole->id}")->assertForbidden();
    }

    public function test_a_role_in_use_cannot_be_deleted(): void
    {
        $role = Role::findByName('reader');
        User::factory()->withRole(DefaultRole::Reader)->create();

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create())
            ->deleteJson("/api/v1/roles/{$role->id}")
            ->assertStatus(409);

        $this->assertModelExists($role);
    }

    public function test_the_input_is_validated(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $this->postJson('/api/v1/roles', [])->assertJsonValidationErrors(['name', 'permissions']);
        $this->postJson('/api/v1/roles', ['name' => 'Not Valid', 'permissions' => ['made.up']])->assertJsonValidationErrors(['name', 'permissions.0']);
        $this->postJson('/api/v1/roles', ['name' => 'editor', 'permissions' => ['articles.view']])->assertJsonValidationErrors('name');
    }
}
