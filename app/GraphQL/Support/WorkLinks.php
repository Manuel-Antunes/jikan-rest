<?php

namespace App\GraphQL\Support;

/** A list of links the document of the work keeps under `$attribute` (`external_links`, `streaming_links`). */
abstract class WorkLinks
{
    abstract protected function attribute(): string;

    public function __invoke(mixed $root): ?array
    {
        return $root->{$this->attribute()};
    }
}
