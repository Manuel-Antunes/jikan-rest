<?php

namespace App\GraphQL\Unions;

use App\GraphQL\Support\NodeStubs;

/** The concrete type of an entity of `_entities`: Lighthouse's own guess (the class name) fails for `Producers` (`Company`). */
final class _Entity
{
    public function __invoke(mixed $root): string
    {
        return NodeStubs::typeOf($root);
    }
}
