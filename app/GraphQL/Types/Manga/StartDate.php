<?php

namespace App\GraphQL\Types\Manga;

use App\GraphQL\Support\WorkDate;

final class StartDate extends WorkDate
{
    protected function path(): string
    {
        return 'published.prop.from';
    }
}
