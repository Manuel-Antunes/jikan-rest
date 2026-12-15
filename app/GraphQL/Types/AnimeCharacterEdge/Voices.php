<?php

namespace App\GraphQL\Types\AnimeCharacterEdge;

use App\GraphQL\Support\PeopleCitations;

final class Voices
{
    /**
     * @param  array{voice_actors: list<array{person: array, language: string}>}  $edge
     * @param  array{language?: ?string}  $args
     */
    public function __invoke(array $edge, array $args): array
    {
        $language = $args['language'] ?? null;

        $voices = array_filter($edge['voice_actors'], fn (array $voice): bool => $language === null || $voice['language'] === $language);

        return array_values(array_map(fn (array $voice): array => ['person' => PeopleCitations::person($voice['person']), 'language' => $voice['language']], $voices));
    }
}
