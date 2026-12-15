<?php

namespace App\GraphQL\Support;

/** `titles` of an Anime or Manga: the document's list, empty for a document that predates it. */
abstract class WorkTitles
{
    public function __invoke(mixed $root): array
    {
        return $root->titles ?? [];
    }
}
