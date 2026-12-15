<?php

namespace App\GraphQL\Support;

/**
 * `genres(kinds)` of an Anime or Manga: the four lists of the document with the kind each one stands for, and the
 * media (`anime`, `manga`) that makes the id of the genre unique: MyAnimeList numbers the two apart (Genre.id).
 */
abstract class WorkGenres
{
    private const KINDS = [
        'genres' => 'GENRE',
        'explicit_genres' => 'EXPLICIT',
        'themes' => 'THEME',
        'demographics' => 'DEMOGRAPHIC',
    ];

    /** @param  array{kinds?: ?string[]}  $args */
    public function __invoke(mixed $root, array $args): array
    {
        $kinds = $args['kinds'] ?? null;
        $media = strtolower(class_basename($root));
        $genres = [];
        foreach (self::KINDS as $attribute => $kind) {
            if ($kinds !== null && ! in_array($kind, $kinds, true)) {
                continue;
            }
            foreach ($root->{$attribute} ?? [] as $genre) {
                $genres[] = [...$genre, 'id' => "{$media}-{$genre['mal_id']}", 'media' => $media, 'kind' => $kind];
            }
        }

        return $genres;
    }
}
