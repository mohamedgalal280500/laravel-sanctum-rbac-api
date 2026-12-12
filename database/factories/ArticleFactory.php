<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'author_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraphs(2, true),
            'status' => ArticleStatus::Draft,
        ];
    }

    public function inReview(): static
    {
        return $this->state(['status' => ArticleStatus::InReview]);
    }

    public function published(): static
    {
        return $this->state(['status' => ArticleStatus::Published, 'published_at' => now()]);
    }
}
