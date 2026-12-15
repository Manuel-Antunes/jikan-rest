<?php

namespace App\GraphQL\Types\Genre;

/** `WorkKind` is upper case, the id of the genre and the model names are lower case. */
final class Media
{
    /** @param  array{media: string}  $root */
    public function __invoke(array $root): string
    {
        return strtoupper($root['media']);
    }
}
