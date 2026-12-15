<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\GenreCatalog;

final class Genres
{
    /** @param  array{media: string, filter?: ?string}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        return GenreCatalog::of(strtolower($args['media']))->genres(isset($args['filter']) ? strtolower($args['filter']) : null);
    }
}
