<?php

namespace App\GraphQL\Types\Genre;

use App\GraphQL\Support\GenreAttribute;

final class Url extends GenreAttribute
{
    protected function attribute(): string
    {
        return 'url';
    }
}
