<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\CompanyCitations;

final class Licensors extends CompanyCitations
{
    protected function attribute(): string
    {
        return 'licensors';
    }
}
