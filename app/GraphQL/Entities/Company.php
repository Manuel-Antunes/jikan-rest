<?php

namespace App\GraphQL\Entities;

use App\GraphQL\Support\CatalogEntityResolver;
use App\Models\Producers;

final class Company extends CatalogEntityResolver
{
    protected function model(): string
    {
        return Producers::class;
    }

    protected function type(): string
    {
        return 'Company';
    }
}
