<?php

namespace App\GraphQL\Entities;

use App\GraphQL\Support\CatalogEntityResolver;
use App\Models\Magazine as MagazineModel;

final class Magazine extends CatalogEntityResolver
{
    protected function model(): string
    {
        return MagazineModel::class;
    }

    protected function type(): string
    {
        return 'Magazine';
    }
}
