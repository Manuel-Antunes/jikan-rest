<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\PeopleLookup;
use App\Models\Person as PersonModel;

final class Person
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args */
    public function __invoke(mixed $root, array $args): PersonModel
    {
        return PeopleLookup::find(PersonModel::class, $args['by']);
    }
}
