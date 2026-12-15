<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\WorkDate;

final class StartDate extends WorkDate
{
    protected function path(): string
    {
        return 'aired.prop.from';
    }
}
