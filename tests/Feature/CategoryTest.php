<?php

namespace Tests\Feature;

use App\Enums\DefaultRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Tests\ApiTestCase;

class CategoryTest extends ApiTestCase
{
    public function test_editors_manage_categories(): void
    {
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create());

        $id = $this->postJson('/api/v1/categories', ['name' => 'Remote Work'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'remote-work')
            ->json('data.id');

        $this->patchJson("/api/v1/categories/{$id}", ['name' => 'Working remotely'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Working remotely')
            ->assertJsonPath('data.slug', 'remote-work');
        $this->deleteJson("/api/v1/categories/{$id}")->assertNoContent();
        $this->getJson("/api/v1/categories/{$id}")->assertNotFound();
    }

    public function test_readers_can_only_look(): void
    {
        $category = Category::factory()->create();
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Reader)->create());

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.0.id', $category->id);
        $this->getJson("/api/v1/categories/{$category->id}")->assertOk();
        $this->postJson('/api/v1/categories', ['name' => 'Nope'])->assertForbidden();
        $this->patchJson("/api/v1/categories/{$category->id}", ['name' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();
    }

    public function test_a_category_with_articles_cannot_be_deleted(): void
    {
        $category = Article::factory()->create()->category;

        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create())
            ->deleteJson("/api/v1/categories/{$category->id}")
            ->assertStatus(409);

        $this->assertModelExists($category);
    }

    public function test_slugs_are_unique_and_well_formed(): void
    {
        $category = Category::factory()->create(['name' => 'Security', 'slug' => 'security']);
        $this->actingWithToken(User::factory()->withRole(DefaultRole::Editor)->create());

        $this->postJson('/api/v1/categories', ['name' => 'Security'])->assertJsonValidationErrors('slug');
        $this->postJson('/api/v1/categories', ['name' => 'Other', 'slug' => 'Not A Slug'])->assertJsonValidationErrors('slug');
        // Nothing is left of this name in a slug.
        $this->postJson('/api/v1/categories', ['name' => '!!!'])->assertJsonValidationErrors('slug');
        // Keeping its own slug is fine.
        $this->patchJson("/api/v1/categories/{$category->id}", ['slug' => 'security'])->assertOk();
    }
}
