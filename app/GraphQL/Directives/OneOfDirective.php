<?php

namespace App\GraphQL\Directives;

use Nuwave\Lighthouse\Schema\Directives\BaseDirective;

/**
 * The spec's `@oneOf` (GraphQL, September 2025 edition), which graphql-php validates but Lighthouse does not know:
 * this class only lets Lighthouse accept it, and OneOfTypeRegistry marks the input type. Delete both once Lighthouse
 * passes `isOneOf` itself.
 */
final class OneOfDirective extends BaseDirective
{
    public static function definition(): string
    {
        return /** @lang GraphQL */ <<<'GRAPHQL'
"""
Indicates exactly one field must be supplied and this field must not be `null`.
"""
directive @oneOf on INPUT_OBJECT
GRAPHQL;
    }
}
