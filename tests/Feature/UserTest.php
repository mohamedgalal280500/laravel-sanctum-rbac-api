<?php

namespace Tests\Feature;

use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Models\User;
use Tests\ApiTestCase;

class UserTest extends ApiTestCase
{
    public function test_an_administrator_creates_a_user_and_gives_them_a_role(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $id = $this->postJson('/api/v1/users', ['name' => 'Noor', 'email' => 'noor@example.com', 'password' => 'correct-horse-9'])
            ->assertCreated()
            ->assertJsonPath('data.roles', [])
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $this->putJson("/api/v1/users/{$id}/roles", ['roles' => ['author', 'reader']])
            ->assertOk()
            ->assertJsonPath('data.roles', ['author', 'reader']);
        $this->putJson("/api/v1/users/{$id}/roles", ['roles' => ['reader']])->assertJsonPath('data.roles', ['reader']);

        $token = $this->postJson('/api/v1/auth/login', ['email' => 'noor@example.com', 'password' => 'correct-horse-9', 'device_name' => 'Test'])
            ->assertOk()
            ->json('data.token');
        $this->withToken($token)->getJson('/api/v1/articles')->assertOk();
    }

    public function test_the_list_can_be_searched_and_filtered(): void
    {
        $admin = User::factory()->withRole(DefaultRole::Admin)->create(['name' => 'Zoe']);
        User::factory()->withRole(DefaultRole::Author)->create(['name' => 'Anna Berg']);
        User::factory()->withRole(DefaultRole::Author)->inactive()->create(['name' => 'Annika Holm']);
        User::factory()->withRole(DefaultRole::Reader)->create(['name' => 'Anna Reader']);
        $this->actingWithToken($admin);

        $this->getJson('/api/v1/users')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/users?q=ann&role=author')->assertJsonPath('data.*.name', ['Anna Berg', 'Annika Holm']);
        $this->getJson('/api/v1/users?role=author&is_active=1')->assertJsonPath('data.*.name', ['Anna Berg']);
        $this->getJson('/api/v1/users?is_active=0')->assertJsonPath('data.*.name', ['Annika Holm']);
        $this->getJson('/api/v1/users?per_page=0')->assertJsonValidationErrors('per_page');
    }

    public function test_users_without_the_permission_see_nobody(): void
    {
        $other = User::factory()->create();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create());

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->getJson("/api/v1/users/{$other->id}")->assertForbidden();
        $this->postJson('/api/v1/users', [])->assertForbidden();
        $this->patchJson("/api/v1/users/{$other->id}", ['name' => 'Nope'])->assertForbidden();
        $this->putJson("/api/v1/users/{$other->id}/roles", ['roles' => []])->assertForbidden();
    }

    public function test_deactivating_a_user_signs_them_out_at_once(): void
    {
        $user = User::factory()->withRole(DefaultRole::Reader)->create();
        $token = $user->createToken('laptop')->plainTextToken;

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create())
            ->patchJson("/api/v1/users/{$user->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->withToken($token)->getJson('/api/v1/articles')->assertUnauthorized();
    }

    public function test_a_password_reset_signs_the_user_out_but_a_new_name_does_not(): void
    {
        $user = User::factory()->create();
        $user->createToken('laptop');
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $this->patchJson("/api/v1/users/{$user->id}", ['name' => 'New name'])->assertOk()->assertJsonPath('data.name', 'New name');
        $this->assertSame(1, $user->tokens()->count());

        $this->patchJson("/api/v1/users/{$user->id}", ['password' => 'correct-horse-9'])->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_managers_cannot_touch_someone_with_more_access(): void
    {
        $admin = User::factory()->withRole(DefaultRole::Admin)->create();
        $manager = User::factory()->withPermissions(Permission::UsersView, Permission::UsersManage, Permission::RolesAssign)->create();
        $this->actingWithToken($manager);

        // Otherwise a manager could take over the administrator's account.
        $this->patchJson("/api/v1/users/{$admin->id}", ['password' => 'correct-horse-9'])->assertForbidden();
        $this->putJson("/api/v1/users/{$admin->id}/roles", ['roles' => []])->assertForbidden();
        $this->assertTrue($admin->refresh()->hasRole('admin'));
    }

    public function test_managers_cannot_assign_a_role_that_is_stronger_than_they_are(): void
    {
        $newcomer = User::factory()->create();
        $manager = User::factory()->withPermissions(Permission::ArticlesView, Permission::RolesAssign)->create();
        $this->actingWithToken($manager);

        $this->putJson("/api/v1/users/{$newcomer->id}/roles", ['roles' => ['reader', 'admin']])->assertForbidden();
        $this->assertCount(0, $newcomer->refresh()->roles);

        $this->putJson("/api/v1/users/{$newcomer->id}/roles", ['roles' => ['reader']])->assertOk();
    }

    public function test_a_limited_token_does_not_carry_the_full_weight_of_its_owner(): void
    {
        $newcomer = User::factory()->create();

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create(), ['roles.assign'])
            ->putJson("/api/v1/users/{$newcomer->id}/roles", ['roles' => ['admin']])
            ->assertForbidden();
    }

    public function test_nobody_can_change_their_own_account_or_roles(): void
    {
        $admin = User::factory()->withRole(DefaultRole::Admin)->create();
        $this->actingWithToken($admin);

        $this->patchJson("/api/v1/users/{$admin->id}", ['is_active' => false])->assertForbidden();
        $this->putJson("/api/v1/users/{$admin->id}/roles", ['roles' => []])->assertForbidden();
    }

    public function test_the_input_is_validated(): void
    {
        $user = User::factory()->create(['email' => 'taken@example.com']);
        $other = User::factory()->create();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $this->postJson('/api/v1/users', ['name' => '', 'email' => 'taken@example.com', 'password' => 'short'])
            ->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->patchJson("/api/v1/users/{$other->id}", ['email' => 'taken@example.com'])->assertJsonValidationErrors('email');
        $this->patchJson("/api/v1/users/{$user->id}", ['email' => 'taken@example.com'])->assertOk();
        $this->putJson("/api/v1/users/{$user->id}/roles", ['roles' => ['made-up']])->assertJsonValidationErrors('roles.0');
        $this->putJson("/api/v1/users/{$user->id}/roles", [])->assertJsonValidationErrors('roles');
    }
}
