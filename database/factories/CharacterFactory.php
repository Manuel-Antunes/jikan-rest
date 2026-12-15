<?php

namespace Database\Factories;

use App\Models\Character;
use Carbon\Carbon;
use Tests\Concerns\UsesJikanDataGenerator;

class CharacterFactory extends JikanModelFactory
{
    use UsesJikanDataGenerator;

    protected $model = Character::class;

    protected function definitionInternal(): array
    {
        $mal_id = $this->createMalId();
        $url = $this->createMalUrl($mal_id, 'character');

        return [
            'mal_id' => $mal_id,
            'url' => $url,
            'images' => [
                'jpg' => [
                    'image_url' => 'https://cdn.myanimelist.net/images/characters/4/50197.jpg',
                ],
                'webp' => [
                    'image_url' => 'https://cdn.myanimelist.net/images/characters/4/50197.webp',
                    'small_image_url' => 'https://cdn.myanimelist.net/images/characters/4/50197t.webp',
                ],
            ],
            'name' => $this->faker->name(),
            'name_kanji' => '岡',
            'nicknames' => [],
            'member_favorites' => $this->faker->randomDigitNotNull(),
            'about' => 'test',
            'createdAt' => Carbon::now(),
            'modifiedAt' => Carbon::now(),
            'request_hash' => sprintf('request:%s:%s', 'characters', $this->getItemTestUrl('character', $mal_id)),
            'animeography' => [],
            'mangaography' => [],
            'voice_actors' => [
                [
                    'person' => [
                        'mal_id' => 11,
                        'url' => 'https://myanimelist.net/people/11/Kouichi_Yamadera',
                        'images' => [
                            'jpg' => [
                                'image_url' => 'https://cdn.myanimelist.net/images/voiceactors/1/16847.jpg',
                            ],
                        ],
                        'name' => 'Yamadera, Kouichi',
                    ],
                    'language' => 'Japanese',
                ],
            ],
        ];
    }
}
