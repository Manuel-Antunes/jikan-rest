<?php

namespace App\GraphQL\Types\Genre;

use App\GraphQL\Support\GenreAttribute;

final class Kind extends GenreAttribute
{
    protected function attribute(): string
    {
        return 'kind';
    }
}
