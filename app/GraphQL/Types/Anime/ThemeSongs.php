<?php

namespace App\GraphQL\Types\Anime;

use App\GraphQL\Support\ThemeSongParser;

/** Openings first, then endings, each numbered by its position in the list. */
final class ThemeSongs
{
    public function __invoke(mixed $root): array
    {
        $songs = [];
        foreach (['OPENING' => 'opening_themes', 'ENDING' => 'ending_themes'] as $kind => $attribute) {
            foreach (array_values($root->{$attribute} ?? []) as $index => $raw) {
                $songs[] = ThemeSongParser::parse($raw, $kind, $index + 1);
            }
        }

        return $songs;
    }
}
