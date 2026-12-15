<?php

namespace App\GraphQL\Types\Manga;

use App\GraphQL\Support\WorkForumPart;

final class ForumTopics extends WorkForumPart
{
    protected function foreignFilter(): string
    {
        return 'EPISODE';
    }
}
