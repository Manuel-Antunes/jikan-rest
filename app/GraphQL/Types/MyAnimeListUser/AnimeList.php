<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\UserListField;

final class AnimeList extends UserListField
{
    protected function kind(): string
    {
        return 'anime';
    }
}
