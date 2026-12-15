<?php

namespace App\GraphQL\Types\Manga;

use App\GraphQL\Support\WorkLinks;

final class ExternalLinks extends WorkLinks
{
    protected function attribute(): string
    {
        return 'external_links';
    }
}
