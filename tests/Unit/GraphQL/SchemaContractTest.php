<?php

namespace Tests\Unit\GraphQL;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** What the gateway composes: the federation SDL `print-schema --federation` hands it. */
class SchemaContractTest extends TestCase
{
    private static ?string $sdl = null;

    private function sdl(): string
    {
        if (self::$sdl === null) {
            Artisan::call('lighthouse:print-schema', ['--federation' => true]);
            self::$sdl = Artisan::output();
        }

        return self::$sdl;
    }

    public function test_every_by_input_is_one_of(): void
    {
        preg_match_all('/^input (\w+By)\b([^{]*)\{/m', $this->sdl(), $inputs, PREG_SET_ORDER);

        $this->assertCount(8, $inputs);
        foreach ($inputs as [, $name, $directives]) {
            $this->assertStringContainsString('@oneOf', $directives, $name);
        }
        // graphql-php defines `@oneOf`: the SDL uses it and never redefines it
        $this->assertStringNotContainsString('directive @oneOf', $this->sdl());
    }

    public function test_cache_control_is_the_definition_every_desu_subgraph_composes(): void
    {
        $this->assertMatchesRegularExpression('/directive @cacheControl\(\s*"""[^"]+"""\s*maxAge: Int\s*"""[^"]+"""\s*scope: CacheControlScope\s*\) on FIELD_DEFINITION \| OBJECT/', $this->sdl());
        // no defaults (the gateway's response cache would apply them) and no argument the gateway does not implement
        $this->assertStringNotContainsString('maxAge: Int! = 0', $this->sdl());
        $this->assertStringNotContainsString('inheritMaxAge', $this->sdl());
    }
}
