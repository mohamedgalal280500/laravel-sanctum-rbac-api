<?php

namespace Tests\Feature\Auth;

use App\Enums\DefaultRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Tests\ApiTestCase;

class TokenTest extends ApiTestCase
{
    public function test_a_limited_token_can_only_do_what_it_was_made_for(): void
    {
        $editor = User::factory()->withRole(DefaultRole::Editor)->create();
        $article = Article::factory()->inReview()->create();

        $token = $this->actingWithToken($editor)
            ->postJson('/api/v1/auth/tokens', ['name' => 'Export', 'abilities' => ['articles.view']])
            ->assertCreated()
            ->assertJsonPath('data.abilities', ['articles.view'])
            ->assertJsonPath('data.is_current', false)
            ->json('token');

        $this->withToken($token);
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.permissions', ['articles.view']);
        $this->getJson('/api/v1/articles')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/articles/{$article->id}")->assertNotFound();
        $this->postJson("/api/v1/articles/{$article->id}/publish")->assertNotFound();
        $this->postJson('/api/v1/categories', ['name' => 'Nope'])->assertForbidden();
    }

    public function test_an_ability_gives_nothing_that_the_roles_do_not_give(): void
    {
        // For example a token that was made before the user lost a role.
        $reader = User::factory()->withRole(DefaultRole::Reader)->create();

        $this->actingWithToken($reader, ['articles.create', 'users.view'])
            ->postJson('/api/v1/articles', ['title' => 'Nope', 'body' => 'Nope', 'category_id' => Category::factory()->create()->id])
            ->assertForbidden();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_a_limited_token_cannot_get_itself_more_access(): void
    {
        $admin = User::factory()->withRole(DefaultRole::Admin)->create();
        $this->actingWithToken($admin, ['articles.view', 'users.manage']);

        $this->getJson('/api/v1/auth/tokens')->assertForbidden();
        $this->postJson('/api/v1/auth/tokens', ['name' => 'More', 'abilities' => ['roles.manage']])->assertForbidden();
        $this->deleteJson("/api/v1/auth/tokens/{$admin->tokens()->value('id')}")->assertForbidden();
        $this->putJson('/api/v1/auth/password', [])->assertForbidden();
    }

    public function test_a_token_cannot_be_given_abilities_the_user_does_not_have(): void
    {
        $author = User::factory()->withRole(DefaultRole::Author)->create();
        $this->actingWithToken($author);

        foreach ([['articles.publish'], ['*'], ['made.up'], []] as $abilities) {
            $this->postJson('/api/v1/auth/tokens', ['name' => 'Test', 'abilities' => $abilities])->assertUnprocessable();
        }
    }

    public function test_the_lifetime_of_a_token_can_be_chosen(): void
    {
        $this->freezeSecond();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create());
        $input = ['name' => 'Short', 'abilities' => ['articles.view']];

        $this->postJson('/api/v1/auth/tokens', [...$input, 'expires_in_days' => 7])
            ->assertCreated()
            ->assertJsonPath('data.expires_at', now()->addDays(7)->toJSON());
        $this->postJson('/api/v1/auth/tokens', [...$input, 'expires_in_days' => 366])->assertJsonValidationErrors('expires_in_days');
    }

    public function test_users_see_and_revoke_only_their_own_tokens(): void
    {
        $user = User::factory()->create();
        $own = $user->createToken('script')->accessToken;
        $foreign = User::factory()->create()->createToken('private')->accessToken;
        $this->actingWithToken($user);

        $this->getJson('/api/v1/auth/tokens')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['test', 'script'])
            ->assertJsonPath('data.*.is_current', [true, false]);

        $this->deleteJson("/api/v1/auth/tokens/{$foreign->id}")->assertNotFound();
        $this->deleteJson("/api/v1/auth/tokens/{$own->id}")->assertNoContent();
        $this->deleteJson('/api/v1/auth/tokens/99999999999999999999')->assertNotFound();

        $this->assertModelExists($foreign);
        $this->assertModelMissing($own);
    }
}
