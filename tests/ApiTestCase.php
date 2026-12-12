<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

/**
 * Sends real requests with real tokens, and checks every answer against docs/openapi.yaml.
 */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Sign in with a token. Without abilities it has full access, like one from a login.
     *
     * @param  array<int, string>  $abilities
     */
    protected function actingWithToken(User $user, array $abilities = ['*']): static
    {
        return $this->withToken($user->createToken('test', $abilities)->plainTextToken);
    }

    /**
     * Every request helper ends up here.
     *
     * {@inheritDoc}
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null): TestResponse
    {
        // Forget the user from the previous request, so that each one is authenticated by its own token.
        $this->app['auth']->forgetGuards();

        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);

        if ($this->app['request'] instanceof Request && $this->app['request']->is('api/*')) {
            OpenApiContract::assertMatches($this->app['request'], $response->baseResponse);
        }

        return $response;
    }
}
