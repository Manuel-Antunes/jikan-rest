<?php

namespace App\GraphQL\Types\Genre;

use App\GraphQL\Support\GenreAttribute;

final class Name extends GenreAttribute
{
    protected function attribute(): string
    {
        return 'name';
    }
}
