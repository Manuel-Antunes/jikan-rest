<?php

namespace App\GraphQL\Entities;

use App\GraphQL\Support\WorkEntityResolver;

final class Anime extends WorkEntityResolver
{
    protected function model(): string
    {
        return \App\Models\Anime::class;
    }
}
