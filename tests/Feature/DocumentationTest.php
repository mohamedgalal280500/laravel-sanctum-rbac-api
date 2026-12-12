<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\Permission;
use Illuminate\Routing\Route;
use Tests\OpenApiContract;
use Tests\TestCase;

/**
 * ApiTestCase checks the content of every answer. This checks that nothing is missing or left over.
 */
class DocumentationTest extends TestCase
{
    public function test_every_route_is_documented_and_every_documented_route_exists(): void
    {
        $routes = collect($this->app['router']->getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
            // Laravel accepts PUT and PATCH for updates. They are partial, so only PATCH is documented.
            ->map(fn (Route $route): string => (in_array('PATCH', $route->methods(), true) ? 'PATCH' : $route->methods()[0])
                .' '.substr($route->uri(), strlen('api/v1')))
            ->sort()
            ->values()
            ->all();

        $documented = [];

        foreach (OpenApiContract::schema()->paths as $path => $item) {
            foreach (array_keys($item->getOperations()) as $method) {
                $documented[] = strtoupper($method).' '.$path;
            }
        }

        sort($documented);

        $this->assertSame($documented, $routes);
    }

    public function test_the_documented_values_match_the_code(): void
    {
        $schemas = OpenApiContract::schema()->components->schemas;

        $this->assertSame(Permission::values(), $schemas['PermissionName']->enum);
        $this->assertSame(array_column(ArticleStatus::cases(), 'value'), $schemas['ArticleStatus']->enum);
    }

    public function test_the_documentation_page_loads_the_specification(): void
    {
        $this->get('/')->assertRedirect('/docs');
        $this->get('/docs')->assertOk()->assertSee('docs\\/openapi.yaml', false);
        $this->get('/docs/openapi.yaml')->assertOk();
    }
}
