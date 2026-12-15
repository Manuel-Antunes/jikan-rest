<?php

namespace App\GraphQL\Types\Character;

use App\GraphQL\Support\PeopleCitations;
use App\Models\Character;

final class Voices
{
    /** @param  array{language?: ?string}  $args */
    public function __invoke(Character $root, array $args): array
    {
        $language = $args['language'] ?? null;
        $voices = array_filter($root->voice_actors ?? [], fn (array $voice): bool => $language === null || $voice['language'] === $language);

        return array_values(array_map(fn (array $voice): array => [
            'person' => PeopleCitations::person($voice['person']),
            'language' => $voice['language'],
        ], $voices));
    }
}
