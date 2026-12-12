<?php

namespace Tests\Feature\Articles;

use App\Enums\ArticleStatus;
use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Tests\ApiTestCase;

class ArticleAccessTest extends ApiTestCase
{
    public function test_everyone_can_read_a_published_article(): void
    {
        $article = Article::factory()->published()->create();

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create())
            ->getJson("/api/v1/articles/{$article->id}")
            ->assertOk()
            ->assertJsonPath('data.title', $article->title)
            ->assertJsonPath('data.body', $article->body)
            ->assertJsonPath('data.author.id', $article->author_id)
            ->assertJsonPath('data.category.id', $article->category_id);
    }

    public function test_a_hidden_article_looks_exactly_like_a_missing_one(): void
    {
        $draft = Article::factory()->create();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Author)->create());

        $missing = $this->getJson('/api/v1/articles/999999')->assertNotFound()->json();

        $this->assertSame($missing, $this->getJson("/api/v1/articles/{$draft->id}")->assertNotFound()->json());
        $this->assertSame($missing, $this->patchJson("/api/v1/articles/{$draft->id}", ['title' => 'x'])->assertNotFound()->json());
        $this->assertSame($missing, $this->deleteJson("/api/v1/articles/{$draft->id}")->assertNotFound()->json());
        $this->assertSame($missing, $this->postJson("/api/v1/articles/{$draft->id}/submit")->assertNotFound()->json());
    }

    public function test_editors_can_read_every_draft(): void
    {
        $draft = Article::factory()->create();

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create())
            ->getJson("/api/v1/articles/{$draft->id}")
            ->assertOk();
    }

    public function test_a_user_without_a_role_has_no_access(): void
    {
        $article = Article::factory()->published()->create();
        $this->actingWithToken(User::factory()->create());

        $this->getJson('/api/v1/articles')->assertForbidden();
        $this->getJson("/api/v1/articles/{$article->id}")->assertForbidden();
        $this->getJson('/api/v1/categories')->assertForbidden();
    }

    public function test_a_new_article_is_a_draft_by_the_signed_in_user(): void
    {
        $author = User::factory()->withRole(DefaultRole::Author)->create();
        $someoneElse = User::factory()->create();

        $this->actingWithToken($author)
            ->postJson('/api/v1/articles', [
                'title' => 'Naming things',
                'body' => 'Hard.',
                'category_id' => Category::factory()->create()->id,
                // None of these are up to the client.
                'status' => 'published',
                'author_id' => $someoneElse->id,
                'published_at' => now()->toJSON(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.author.id', $author->id);
    }

    public function test_readers_cannot_write(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create())
            ->postJson('/api/v1/articles', [])
            ->assertForbidden();
    }

    public function test_authors_edit_and_delete_their_own_drafts(): void
    {
        $author = User::factory()->withRole(DefaultRole::Author)->create();
        $article = Article::factory()->for($author, 'author')->create(['body' => 'Keep me']);
        $this->actingWithToken($author);

        $this->patchJson("/api/v1/articles/{$article->id}", ['title' => 'Better title', 'status' => 'published'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Better title')
            ->assertJsonPath('data.body', 'Keep me')
            ->assertJsonPath('data.status', 'draft');
        $this->deleteJson("/api/v1/articles/{$article->id}")->assertNoContent();

        $this->assertModelMissing($article);
    }

    /**
     * @dataProvider lockedStatuses
     */
    public function test_authors_cannot_change_an_article_after_submitting_it(ArticleStatus $status): void
    {
        $author = User::factory()->withRole(DefaultRole::Author)->create();
        $article = Article::factory()->for($author, 'author')->create(['status' => $status]);
        $this->actingWithToken($author);

        $this->patchJson("/api/v1/articles/{$article->id}", ['title' => 'Sneaky'])->assertForbidden();
        $this->deleteJson("/api/v1/articles/{$article->id}")->assertForbidden();
    }

    public function lockedStatuses(): array
    {
        return [[ArticleStatus::InReview], [ArticleStatus::Published]];
    }

    public function test_editing_and_deleting_any_article_are_separate_permissions(): void
    {
        $article = Article::factory()->published()->create();

        $this->actingWithToken(User::factory()->withPermissions(Permission::ArticlesView, Permission::ArticlesUpdateAny)->create());
        $this->patchJson("/api/v1/articles/{$article->id}", ['title' => 'Fixed typo'])->assertOk();
        $this->deleteJson("/api/v1/articles/{$article->id}")->assertForbidden();

        $this->actingWithToken(User::factory()->withPermissions(Permission::ArticlesView, Permission::ArticlesDeleteAny)->create());
        $this->patchJson("/api/v1/articles/{$article->id}", ['title' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/v1/articles/{$article->id}")->assertNoContent();
    }

    public function test_the_input_is_validated(): void
    {
        $author = User::factory()->withRole(DefaultRole::Author)->create();
        $article = Article::factory()->for($author, 'author')->create();
        $this->actingWithToken($author);

        $this->postJson('/api/v1/articles', [])->assertJsonValidationErrors(['title', 'body', 'category_id']);
        $this->postJson('/api/v1/articles', ['title' => str_repeat('x', 256), 'body' => ['x'], 'category_id' => 999999])
            ->assertJsonValidationErrors(['title', 'body', 'category_id']);
        $this->patchJson("/api/v1/articles/{$article->id}", ['title' => ''])->assertJsonValidationErrors(['title']);
    }
}
