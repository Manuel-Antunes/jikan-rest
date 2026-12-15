<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\WorkForumPart;

final class ForumTopics extends WorkForumPart
{
    protected function foreignFilter(): string
    {
        return 'CHAPTER';
    }
}
