<?php

namespace Tests\Feature\Articles;

use App\Enums\DefaultRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\ApiTestCase;

class ArticleListTest extends ApiTestCase
{
    public function test_the_list_holds_published_articles_and_your_own(): void
    {
        $author = User::factory()->withRole(DefaultRole::Author)->create();
        Article::factory()->for($author, 'author')->create(['title' => 'My draft']);
        Article::factory()->published()->create(['title' => 'Public']);
        Article::factory()->create(['title' => 'Hidden draft']);
        Article::factory()->inReview()->create(['title' => 'Hidden review']);

        $this->actingWithToken($author)
            ->getJson('/api/v1/articles?sort=title')
            ->assertOk()
            ->assertJsonPath('data.*.title', ['My draft', 'Public'])
            ->assertJsonMissingPath('data.0.body');

        // A filter must not open a way around that.
        $this->getJson('/api/v1/articles?status=in_review')->assertOk()->assertJsonCount(0, 'data');

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create())
            ->getJson('/api/v1/articles')
            ->assertJsonCount(4, 'data');
    }

    public function test_filters_can_be_combined(): void
    {
        $category = Category::factory()->create(['slug' => 'security']);
        $author = User::factory()->create();
        Article::factory()->published()->for($category)->for($author, 'author')->create(['title' => 'Using the VPN']);
        Article::factory()->published()->for($category)->create(['title' => 'VPN for contractors']);
        Article::factory()->published()->for($author, 'author')->create(['title' => 'VPN history']);
        Article::factory()->for($category)->for($author, 'author')->create(['title' => 'VPN draft']);

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create())
            ->getJson("/api/v1/articles?q=vpn&status=published&category=security&author={$author->id}")
            ->assertOk()
            ->assertJsonPath('data.*.title', ['Using the VPN']);
    }

    public function test_wildcards_in_a_search_are_taken_literally(): void
    {
        Article::factory()->published()->create(['title' => 'Save 50% on travel']);
        Article::factory()->published()->create(['title' => 'Save 500 euros']);

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create())
            ->getJson('/api/v1/articles?q='.urlencode('50%'))
            ->assertJsonPath('data.*.title', ['Save 50% on travel']);
    }

    public function test_the_list_can_be_sorted_and_paged(): void
    {
        foreach (['B', 'C', 'A'] as $index => $title) {
            Article::factory()->published()->create(['title' => $title, 'created_at' => now()->addMinutes($index)]);
        }

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create());

        $this->getJson('/api/v1/articles')->assertJsonPath('data.*.title', ['A', 'C', 'B']);
        $this->getJson('/api/v1/articles?sort=-title')->assertJsonPath('data.*.title', ['C', 'B', 'A']);

        $page = $this->getJson('/api/v1/articles?sort=title&per_page=2')
            ->assertJsonPath('data.*.title', ['A', 'B'])
            ->assertJsonPath('meta.total', 3);

        // The link keeps the other parameters.
        $this->getJson($page->json('links.next'))->assertJsonPath('data.*.title', ['C']);
    }

    public function test_invalid_parameters_are_refused(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create())
            ->getJson('/api/v1/articles?status=secret&sort=password&per_page=1000&author=me')
            ->assertJsonValidationErrors(['status', 'sort', 'per_page', 'author']);
    }

    public function test_a_longer_list_does_not_need_more_queries(): void
    {
        // Sanctum writes last_used_at when the second changes, which would be one query more.
        $this->freezeSecond();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create());
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/articles')->assertOk();

            return count(DB::getQueryLog());
        };

        Article::factory()->published()->count(2)->create();
        $count();
        $few = $count();
        Article::factory()->published()->count(10)->create();

        $this->assertSame($few, $count());
    }
}
