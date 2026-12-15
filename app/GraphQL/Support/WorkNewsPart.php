<?php

namespace App\GraphQL\Support;

/** `news`: documents `{anime|manga}:{id}:news:{page}`. */
abstract class WorkNewsPart extends WorkPagedPart
{
    protected function part(): string
    {
        return 'news';
    }
}
