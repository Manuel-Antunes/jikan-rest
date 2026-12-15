<?php

namespace App\GraphQL\Types\MyAnimeListUser;

use App\GraphQL\Support\UserListField;

final class MangaList extends UserListField
{
    protected function kind(): string
    {
        return 'manga';
    }
}
