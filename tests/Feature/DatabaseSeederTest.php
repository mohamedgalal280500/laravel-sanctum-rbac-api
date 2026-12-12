<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_data_is_complete_and_plausible(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'editor', 'author', 'reader'] as $role) {
            $this->assertTrue(User::query()->where('email', "{$role}@example.com")->sole()->hasRole($role));
        }

        $published = Article::query()->whereNotNull('published_at')->get();

        $this->assertNotEmpty($published);
        $this->assertTrue($published->every(fn (Article $article): bool => $article->published_at->gt($article->created_at)));
        $this->assertTrue($published->every(fn (Article $article): bool => $article->published_at->isPast()));
    }
}
