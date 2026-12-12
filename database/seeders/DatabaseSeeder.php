<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Enums\DefaultRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data: the internal knowledge base of a small software company.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Category, author, status, title, body, review note.
     */
    private const ARTICLES = [
        ['onboarding', 'author', 'published', 'Your first week', 'Day one is for accounts and introductions. By Friday you should have shipped one small change with help from your buddy.'],
        ['onboarding', 'author', 'published', 'Requesting hardware', 'Open a ticket with the model you need and the reason. Standard laptops arrive within three working days.'],
        ['engineering', 'author', 'published', 'How we review code', 'Keep changes small, explain why and not only what, and answer review requests within one working day.'],
        ['engineering', 'editor', 'published', 'Rolling back a deployment', 'Run the rollback job for the affected service, then tell the on-call channel which version is live.'],
        ['engineering', 'author', 'in_review', 'Naming feature flags', 'Use the team name, the feature and the year, for example billing-invoice-export-2026.'],
        ['security', 'editor', 'published', 'Reporting a security problem', 'Write to the security channel straight away, even if you are not sure. Nobody is blamed for a false alarm.'],
        ['security', 'author', 'draft', 'Password manager guide', 'Everyone gets a licence on their first day. Shared logins belong in a shared vault.', 'Please add how to ask for access to a shared vault.'],
        ['people', 'editor', 'published', 'Booking time off', 'Book at least two weeks ahead for anything longer than three days, and agree cover with your team first.'],
        ['people', 'editor', 'in_review', 'Expense limits', 'Meals on business trips are covered up to the daily limit of the country you are visiting.'],
        ['people', 'author', 'draft', 'Working from abroad', 'Up to four weeks a year are possible after a check by the people team.'],
    ];

    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $users = collect([
            'admin' => 'Ada Novak',
            'editor' => 'Elias Brandt',
            'author' => 'Amira Haddad',
            'reader' => 'Rosa Lindqvist',
        ])->map(fn (string $name, string $role): User => User::factory()
            ->withRole(DefaultRole::from($role))
            ->create(['name' => $name, 'email' => "{$role}@example.com"]));

        $categories = collect([
            'onboarding' => 'Onboarding',
            'engineering' => 'Engineering',
            'security' => 'Security',
            'people' => 'People & Culture',
        ])->map(fn (string $name, string $slug): Category => Category::query()->create(compact('name', 'slug')));

        foreach (self::ARTICLES as $index => $article) {
            [$category, $author, $status, $title, $body] = $article;
            $date = now()->subDays(40 - $index * 4);

            Article::factory()->for($users[$author], 'author')->for($categories[$category])->create([
                'title' => $title,
                'body' => $body,
                'status' => $status,
                'review_note' => $article[5] ?? null,
                'published_at' => $status === ArticleStatus::Published->value ? $date->copy()->addDay() : null,
                'created_at' => $date,
                'updated_at' => $date,
            ]);
        }
    }
}
