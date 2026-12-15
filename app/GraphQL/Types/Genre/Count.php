<?php

namespace App\GraphQL\Types\Genre;

use App\GraphQL\Support\GenreAttribute;

final class Count extends GenreAttribute
{
    protected function attribute(): string
    {
        return 'count';
    }

    /** A genre cited by a work (it carries its name) has no count; only the one `node(id)` names is looked up. */
    public function __invoke(array $root): mixed
    {
        return isset($root['name']) ? ($root['count'] ?? null) : parent::__invoke($root);
    }
}
