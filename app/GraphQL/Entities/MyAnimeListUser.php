<?php

namespace App\GraphQL\Entities;

use App\GraphQL\Support\CommunityEntityResolver;
use App\Models\Profile;

final class MyAnimeListUser extends CommunityEntityResolver
{
    protected function type(): string
    {
        return 'MyAnimeListUser';
    }

    protected function field(): string
    {
        return 'username';
    }

    protected function stub(string $key): ?Profile
    {
        return $key === '' ? null : Profile::stubFor($key);
    }
}
