<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;
use Tests\ApiTestCase;

class PasswordTest extends ApiTestCase
{
    private const NEW_PASSWORD = 'correct-horse-9';

    public function test_changing_the_password_signs_out_every_other_device(): void
    {
        $user = User::factory()->create();
        $other = $user->createToken('other device')->plainTextToken;

        $this->actingWithToken($user)->putJson('/api/v1/auth/password', $this->payload())->assertNoContent();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
        $this->getJson('/api/v1/auth/me')->assertOk();
        $this->withToken($other)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    /**
     * @dataProvider invalidPayloads
     */
    public function test_the_input_is_validated(array $changes, string $field): void
    {
        $user = User::factory()->create();

        $this->actingWithToken($user)
            ->putJson('/api/v1/auth/password', $this->payload($changes))
            ->assertJsonValidationErrors($field);

        $this->assertTrue(Hash::check(UserFactory::PASSWORD, $user->refresh()->password));
    }

    public function invalidPayloads(): array
    {
        return [
            'wrong current password' => [['current_password' => 'wrong'], 'current_password'],
            'too short' => [['password' => 'short1', 'password_confirmation' => 'short1'], 'password'],
            'no numbers' => [['password' => 'only-letters-here', 'password_confirmation' => 'only-letters-here'], 'password'],
            'not confirmed' => [['password_confirmation' => 'something-else-1'], 'password'],
        ];
    }

    private function payload(array $changes = []): array
    {
        return [
            'current_password' => UserFactory::PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
            ...$changes,
        ];
    }
}
