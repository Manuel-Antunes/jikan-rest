<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Manga;
use App\Models\Person;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class SearchControllerTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_anime_search()
    {
        Anime::factory(3)->create();
        $this->get('/v4/anime?order_by=mal_id&sort=asc')
            ->assertStatus(200)
            ->assertJsonStructure([
                'pagination' => [
                    'last_visible_page',
                    'has_next_page',
                    'items' => [
                        'count',
                        'total',
                        'per_page',
                    ],
                ],
                'data' => [
                    [
                        'mal_id',
                        'url',
                        'images' => [
                            'jpg' => [
                                'image_url',
                                'small_image_url',
                                'large_image_url',
                            ],
                            'webp' => [
                                'image_url',
                                'small_image_url',
                                'large_image_url',
                            ],
                        ],
                        'trailer' => [
                            'youtube_id',
                            'url',
                            'embed_url',
                            'images' => [
                                'image_url',
                                'small_image_url',
                                'medium_image_url',
                                'large_image_url',
                                'maximum_image_url',
                            ],
                        ],
                        'title',
                        'title_english',
                        'title_japanese',
                        'title_synonyms',
                        'type',
                        'source',
                        'episodes',
                        'status',
                        'airing',
                        'aired' => [
                            'from',
                            'to',
                            'prop' => [
                                'from' => [
                                    'day',
                                    'month',
                                    'year',
                                ],
                                'to' => [
                                    'day',
                                    'month',
                                    'year',
                                ],
                            ],
                            'string',
                        ],
                        'duration',
                        'rating',
                        'score',
                        'scored_by',
                        'rank',
                        'popularity',
                        'members',
                        'favorites',
                        'synopsis',
                        'background',
                        'season',
                        'year',
                        'themes',
                        'broadcast' => [
                            'day',
                            'time',
                            'timezone',
                            'string',
                        ],
                        'producers' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                        'licensors' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                        'studios' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                        'genres' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                    ],
                ],
            ]);
    }

    public function test_manga_search()
    {
        Manga::factory(3)->create();
        $this->get('/v4/manga?order_by=mal_id&sort=asc')
            ->assertStatus(200)
            ->assertJsonStructure([
                'pagination' => [
                    'last_visible_page',
                    'has_next_page',
                    'items' => [
                        'count',
                        'total',
                        'per_page',
                    ],
                ],
                'data' => [
                    [
                        'mal_id',
                        'url',
                        'images' => [
                            'jpg' => [
                                'image_url',
                                'small_image_url',
                                'large_image_url',
                            ],
                            'webp' => [
                                'image_url',
                                'small_image_url',
                                'large_image_url',
                            ],
                        ],
                        'title',
                        'title_english',
                        'title_japanese',
                        'title_synonyms',
                        'type',
                        'chapters',
                        'volumes',
                        'status',
                        'publishing',
                        'published' => [
                            'from',
                            'to',
                            'prop' => [
                                'from' => [
                                    'day',
                                    'month',
                                    'year',
                                ],
                                'to' => [
                                    'day',
                                    'month',
                                    'year',
                                ],
                            ],
                            'string',
                        ],
                        'score',
                        'scored_by',
                        'rank',
                        'popularity',
                        'members',
                        'favorites',
                        'synopsis',
                        'background',
                        'authors' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                        'serializations' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                        'genres' => [
                            [
                                'mal_id',
                                'type',
                                'name',
                                'url',
                            ],
                        ],
                    ],
                ],
            ]);
    }

    public function test_people_search()
    {
        Person::factory(2)->create();
        Person::factory()->createOne([
            'name' => 'Sawano Kuma',
        ]);
        $this->get('/v4/people?q=Sawano')
            ->assertStatus(200)
            ->assertJsonStructure([
                'pagination' => [
                    'last_visible_page',
                    'has_next_page',
                    'items' => [
                        'count',
                        'total',
                        'per_page',
                    ],
                ],
                'data' => [
                    [
                        'mal_id',
                        'url',
                        'website_url',
                        'images' => [
                            'jpg' => [
                                'image_url',
                            ],
                        ],
                        'name',
                        'given_name',
                        'family_name',
                        'alternate_names',
                        'birthday',
                        'favorites',
                        'about',
                    ],
                ],
            ]);
    }

    public function test_character_search()
    {
        Character::factory(2)->create();
        Character::factory()->createOne([
            'name' => 'Okabe',
        ]);
        $this->get('/v4/characters?q=Okabe')
            ->assertStatus(200)
            ->assertJsonStructure([
                'pagination' => [
                    'last_visible_page',
                    'has_next_page',
                    'items' => [
                        'count',
                        'total',
                        'per_page',
                    ],
                ],
                'data' => [
                    [
                        'mal_id',
                        'url',
                        'images' => [
                            'jpg' => [
                                'image_url',
                            ],
                            'webp' => [
                                'image_url',
                            ],
                        ],
                        'name',
                        'nicknames',
                        'favorites',
                        'about',
                    ],
                ],
            ]);
    }
}
