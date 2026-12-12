<?php

namespace Tests\Feature\Articles;

use App\Enums\ArticleStatus;
use App\Enums\DefaultRole;
use App\Models\Article;
use App\Models\User;
use Tests\ApiTestCase;

class ArticleWorkflowTest extends ApiTestCase
{
    private User $author;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->withRole(DefaultRole::Author)->create();
        $this->editor = User::factory()->withRole(DefaultRole::Editor)->create();
    }

    public function test_an_article_goes_from_draft_to_published_and_back(): void
    {
        $this->freezeSecond();
        $url = '/api/v1/articles/'.Article::factory()->for($this->author, 'author')->create()->id;

        $this->actingWithToken($this->author)->postJson("{$url}/submit")->assertOk()->assertJsonPath('data.status', 'in_review');
        $this->actingWithToken($this->editor)->postJson("{$url}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.published_at', now()->toJSON());
        $this->postJson("{$url}/unpublish")
            ->assertOk()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null);
    }

    public function test_a_rejected_article_returns_to_its_author_with_a_note(): void
    {
        $url = '/api/v1/articles/'.Article::factory()->inReview()->for($this->author, 'author')->create()->id;

        $this->actingWithToken($this->editor)->postJson("{$url}/reject")->assertJsonValidationErrors('note');
        $this->postJson("{$url}/reject", ['note' => 'Please add an example.'])->assertOk()->assertJsonPath('data.status', 'draft');

        $this->actingWithToken($this->author)->getJson($url)->assertJsonPath('data.review_note', 'Please add an example.');
        // The note has done its job once the author submits again.
        $this->postJson("{$url}/submit")->assertOk()->assertJsonPath('data.review_note', null);
    }

    /**
     * @dataProvider wrongSteps
     */
    public function test_steps_cannot_be_skipped_or_repeated(string $step, ArticleStatus $status): void
    {
        $article = Article::factory()->for($this->author, 'author')->create(['status' => $status]);

        $this->actingWithToken($step === 'submit' ? $this->author : $this->editor)
            ->postJson("/api/v1/articles/{$article->id}/{$step}", ['note' => 'Test'])
            ->assertStatus(409);

        $this->assertSame($status, $article->refresh()->status);
    }

    public function wrongSteps(): array
    {
        return [
            'submit twice' => ['submit', ArticleStatus::InReview],
            'submit a published article' => ['submit', ArticleStatus::Published],
            'publish a draft' => ['publish', ArticleStatus::Draft],
            'publish twice' => ['publish', ArticleStatus::Published],
            'reject a draft' => ['reject', ArticleStatus::Draft],
            'reject a published article' => ['reject', ArticleStatus::Published],
            'unpublish a draft' => ['unpublish', ArticleStatus::Draft],
            'unpublish an article in review' => ['unpublish', ArticleStatus::InReview],
        ];
    }

    public function test_nobody_can_review_their_own_article(): void
    {
        foreach ([DefaultRole::Editor, DefaultRole::Admin] as $role) {
            $reviewer = User::factory()->withRole($role)->create();
            $article = Article::factory()->inReview()->for($reviewer, 'author')->create();

            $this->actingWithToken($reviewer)
                ->postJson("/api/v1/articles/{$article->id}/publish")
                ->assertForbidden()
                ->assertJsonPath('message', 'You cannot review your own article.');
        }
    }

    public function test_authors_cannot_review_at_all(): void
    {
        $own = Article::factory()->inReview()->for($this->author, 'author')->create();
        $published = Article::factory()->published()->create();
        $this->actingWithToken($this->author);

        $this->postJson("/api/v1/articles/{$own->id}/publish")->assertForbidden();
        $this->postJson("/api/v1/articles/{$published->id}/unpublish")->assertForbidden();
    }

    public function test_only_the_author_submits_an_article(): void
    {
        $article = Article::factory()->for($this->author, 'author')->create();

        $this->actingWithToken($this->editor)->postJson("/api/v1/articles/{$article->id}/submit")->assertForbidden();
    }
}
