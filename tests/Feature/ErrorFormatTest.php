<?php

namespace Tests\Feature;

use App\Enums\DefaultRole;
use App\Models\Article;
use App\Models\User;
use Tests\ApiTestCase;

class ErrorFormatTest extends ApiTestCase
{
    public function test_errors_are_json_even_without_an_accept_header(): void
    {
        $this->get('/api/v1/auth/me')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        $this->get('/api/v1/nothing-here')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
        $this->post('/api/v1/auth/login')->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->delete('/api/v1/auth/login')->assertStatus(405)->assertHeader('Allow', 'POST')->assertJsonStructure(['message']);
    }

    public function test_a_refusal_is_short_even_in_debug_mode(): void
    {
        config(['app.debug' => true]);

        $this->actingWithToken(User::factory()->create())
            ->getJson('/api/v1/articles')
            ->assertForbidden()
            ->assertExactJson(['message' => 'This action is unauthorized.']);
    }

    public function test_an_id_must_be_a_number(): void
    {
        $article = Article::factory()->published()->create();

        // MySQL would otherwise read "1abc" as 1.
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create())
            ->getJson("/api/v1/articles/{$article->id}abc")
            ->assertNotFound();
    }

    /**
     * @dataProvider hugeNumbers
     */
    public function test_a_huge_number_is_refused_without_measuring_it(string $method, string $uri, array $input, string $field): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create())
            ->json($method, "/api/v1/{$uri}", $input)
            ->assertJsonValidationErrors($field);
    }

    public function hugeNumbers(): array
    {
        return [
            'articles' => ['GET', 'articles?per_page=1e999999999', [], 'per_page'],
            'users' => ['GET', 'users?per_page=1e999999999', [], 'per_page'],
            'tokens' => ['POST', 'auth/tokens', ['name' => 'x', 'abilities' => ['articles.view'], 'expires_in_days' => '1e999999999'], 'expires_in_days'],
        ];
    }

    public function test_an_object_is_not_accepted_as_a_list(): void
    {
        $user = User::factory()->create();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Admin)->create());

        $this->postJson('/api/v1/auth/tokens', ['name' => 'x', 'abilities' => ['key' => 'articles.view']])->assertJsonValidationErrors('abilities');
        $this->postJson('/api/v1/roles', ['name' => 'x', 'permissions' => ['key' => 'articles.view']])->assertJsonValidationErrors('permissions');
        $this->putJson("/api/v1/users/{$user->id}/roles", ['roles' => ['key' => 'reader']])->assertJsonValidationErrors('roles');
        $this->putJson("/api/v1/users/{$user->id}/roles", ['roles' => 'reader'])->assertJsonValidationErrors('roles');
    }
}
