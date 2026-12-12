<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\UserFactory;
use Tests\ApiTestCase;

class RateLimitTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['api.rate_limit' => 4, 'api.login_rate_limit' => 2]);
    }

    public function test_every_user_has_their_own_limit(): void
    {
        $this->actingWithToken(User::factory()->create());

        for ($i = 3; $i >= 0; $i--) {
            $this->getJson('/api/v1/auth/me')->assertOk()->assertHeader('X-RateLimit-Remaining', $i);
        }

        $this->getJson('/api/v1/auth/me')->assertStatus(429)->assertHeader('Retry-After');
        $this->actingWithToken(User::factory()->create())->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_password_guesses_are_limited_per_account(): void
    {
        $user = User::factory()->create();
        $login = fn (string $email, string $password) => $this->postJson('/api/v1/auth/login', [
            'email' => $email, 'password' => $password, 'device_name' => 'Test',
        ]);

        $login($user->email, 'guess-1')->assertUnauthorized();
        $login($user->email, 'guess-2')->assertUnauthorized();
        // Writing the address differently does not help, and neither does finding the password now.
        $login(strtoupper($user->email), UserFactory::PASSWORD)->assertStatus(429);

        $login(User::factory()->create()->email, UserFactory::PASSWORD)->assertOk();

        $this->travel(61)->seconds();
        $login($user->email, UserFactory::PASSWORD)->assertOk();
    }

    public function test_guessing_the_current_password_with_a_stolen_token_is_limited_too(): void
    {
        $this->actingWithToken(User::factory()->create());

        $this->putJson('/api/v1/auth/password', ['current_password' => 'guess-1'])->assertUnprocessable();
        $this->putJson('/api/v1/auth/password', ['current_password' => 'guess-2'])->assertUnprocessable();
        $this->putJson('/api/v1/auth/password', ['current_password' => 'guess-3'])->assertStatus(429);
    }
}
