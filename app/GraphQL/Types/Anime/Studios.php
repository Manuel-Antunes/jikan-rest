<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\CompanyCitations;

final class Studios extends CompanyCitations
{
    protected function attribute(): string
    {
        return 'studios';
    }
}
