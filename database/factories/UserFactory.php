<?php

namespace Database\Factories;

use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public const PASSWORD = 'password';

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function withRole(DefaultRole|string $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role instanceof DefaultRole ? $role->value : $role));
    }

    /**
     * Give the user a custom role with exactly these permissions.
     */
    public function withPermissions(Permission ...$permissions): static
    {
        return $this->afterCreating(function (User $user) use ($permissions): void {
            $role = Role::create(['name' => 'custom-'.fake()->unique()->numberBetween()]);
            $role->syncPermissions(array_column($permissions, 'value'));
            $user->assignRole($role);
        });
    }
}
