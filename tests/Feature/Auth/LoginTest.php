<?php

namespace Tests\Feature\Auth;

use App\Enums\DefaultRole;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Testing\TestResponse;
use Tests\ApiTestCase;

class LoginTest extends ApiTestCase
{
    public function test_a_login_returns_a_working_token_that_expires(): void
    {
        $this->freezeSecond();
        $user = User::factory()->withRole(DefaultRole::Author)->create();

        $response = $this->login($user->email)
            ->assertOk()
            ->assertJsonPath('data.expires_at', now()->addDays(config('api.token_days'))->toJSON());

        $this->withToken($response->json('data.token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.roles', ['author'])
            ->assertJsonPath('data.permissions', ['articles.view', 'articles.create']);
    }

    public function test_a_token_stops_working_when_it_expires(): void
    {
        $token = $this->login(User::factory()->create()->email)->json('data.token');

        $this->travel(config('api.token_days'))->days();
        $this->travel(1)->minutes();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_a_wrong_password_and_an_unknown_email_get_the_same_answer(): void
    {
        $user = User::factory()->create();

        $wrongPassword = $this->login($user->email, 'not-the-password')->assertUnauthorized();
        $unknownEmail = $this->login('nobody@example.com')->assertUnauthorized();

        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_deactivated_user_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->login($user->email)->assertForbidden();
        // Only someone who knows the password learns that the account is deactivated.
        $this->login($user->email, 'not-the-password')->assertUnauthorized();
    }

    public function test_the_input_is_validated(): void
    {
        $this->postJson('/api/v1/auth/login')->assertJsonValidationErrors(['email', 'password', 'device_name']);
        $this->postJson('/api/v1/auth/login', ['email' => ['a'], 'password' => ['b'], 'device_name' => ['c']])
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);
    }

    public function test_logging_out_only_revokes_the_token_that_was_used(): void
    {
        $user = User::factory()->create();
        $laptop = $this->login($user->email)->json('data.token');
        $phone = $this->login($user->email)->json('data.token');

        $this->withToken($laptop)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->withToken($laptop)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->withToken($phone)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_every_endpoint_except_login_needs_a_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/articles')->assertUnauthorized();
        $this->withToken('1|made-up')->getJson('/api/v1/articles')->assertUnauthorized();

        $open = collect($this->app['router']->getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/'))
            ->reject(fn ($route): bool => in_array('auth', $route->gatherMiddleware(), true))
            ->map(fn ($route): string => $route->getName());

        $this->assertSame(['api.v1.auth.login'], $open->values()->all());
    }

    private function login(string $email, string $password = UserFactory::PASSWORD): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password, 'device_name' => 'Test']);
    }
}
