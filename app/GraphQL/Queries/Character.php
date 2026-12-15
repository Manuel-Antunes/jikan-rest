<?php

namespace App\GraphQL\Queries;

use App\GraphQL\Support\PeopleLookup;
use App\Models\Character as CharacterModel;

final class Character
{
    /** @param  array{by: array{id?: ?array{0: string, 1: string}, malId?: ?int}}  $args */
    public function __invoke(mixed $root, array $args): CharacterModel
    {
        return PeopleLookup::find(CharacterModel::class, $args['by']);
    }
}
