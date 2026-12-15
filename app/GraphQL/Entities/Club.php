<?php

namespace App\GraphQL\Entities;

use App\GraphQL\Support\CommunityEntityResolver;

final class Club extends CommunityEntityResolver
{
    protected function type(): string
    {
        return 'Club';
    }

    protected function field(): string
    {
        return 'malId';
    }

    protected function stub(string $key): ?\App\Models\Club
    {
        return ctype_digit(trim($key)) && (int) $key > 0 ? \App\Models\Club::stubFor((int) $key) : null;
    }
}
