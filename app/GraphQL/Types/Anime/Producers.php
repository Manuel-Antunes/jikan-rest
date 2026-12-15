<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\CompanyCitations;

final class Producers extends CompanyCitations
{
    protected function attribute(): string
    {
        return 'producers';
    }
}
