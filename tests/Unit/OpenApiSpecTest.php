<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use OpenApi\Generator;
use Tests\TestCase;

/**
 * storage/api-docs/api-docs.json is generated from the #[OA\...] attributes (nx run anime-federation:openapi).
 * These tests keep it current and complete.
 */
final class OpenApiSpecTest extends TestCase
{
    /** Registered /v4 GET routes with no operation in the spec (they were never documented). */
    private const UNDOCUMENTED = ['/', '/users/recentlyonline'];

    private static function spec(): array
    {
        return json_decode((string) file_get_contents(base_path('storage/api-docs/api-docs.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /** `{id}`/`{episodeId}` are the same path template: compare by shape, not by parameter name. */
    private static function shape(string $path): string
    {
        return (string) preg_replace('/\{[^}]+}/', '{}', $path);
    }

    public function test_every_registered_v4_get_route_is_an_operation_in_the_spec(): void
    {
        $documented = [];
        foreach (self::spec()['paths'] as $path => $item) {
            if (isset($item['get'])) {
                $documented[self::shape($path)] = true;
            }
        }

        $missing = [];
        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            if (! in_array('GET', $route->methods(), true) || ! str_starts_with($route->uri(), 'v4')) {
                continue;
            }
            // a trailing optional segment ("{filter?}") is documented as the path without it
            $path = '/'.ltrim(substr($route->uri(), 2), '/');
            $path = (string) preg_replace('#/\{[^}]+\?}$#', '', $path) ?: '/';
            if (! isset($documented[self::shape($path)]) && ! in_array($path, self::UNDOCUMENTED, true)) {
                $missing[] = $path;
            }
        }

        $this->assertSame([], $missing, 'GET routes without an OpenAPI operation; run `nx run anime-federation:openapi`');
    }

    public function test_the_committed_spec_matches_the_attributes(): void
    {
        $generated = (new Generator)->generate(
            [base_path('app/Http'), base_path('app/Enums'), base_path('app/Dto')],
            validate: false,
        );

        $this->assertEquals(
            self::spec(),
            json_decode($generated->toJson(), true),
            'storage/api-docs/api-docs.json is stale; run `nx run anime-federation:openapi`',
        );
    }
}
