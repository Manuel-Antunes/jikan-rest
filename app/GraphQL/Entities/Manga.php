<?php

namespace App\GraphQL\Entities;

use App\GraphQL\Support\WorkEntityResolver;

final class Manga extends WorkEntityResolver
{
    protected function model(): string
    {
        return \App\Models\Manga::class;
    }
}
