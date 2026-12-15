<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\WorkLinks;

final class Streaming extends WorkLinks
{
    protected function attribute(): string
    {
        return 'streaming_links';
    }
}
