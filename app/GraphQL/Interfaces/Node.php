<?php

namespace App\GraphQL\Interfaces;

use App\GraphQL\Support\NodeStubs;

/** The concrete type of a `Node`: Lighthouse's own guess (the class name) fails for `Producers` (`Company`) and for a genre (an array). */
final class Node
{
    public function __invoke(mixed $root): string
    {
        return NodeStubs::typeOf($root);
    }
}
