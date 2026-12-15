<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\GenreAnime;
use App\Models\GenreManga;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class GenreControllerTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_anime_genre()
    {
        GenreAnime::factory()->createOne();
        $this->get('/v4/genres/anime')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [
                [
                    'mal_id',
                    'name',
                    'url',
                    'count',
                ],
            ]]);
    }

    public function test_manga_genre()
    {
        GenreManga::factory()->createOne();
        $this->get('/v4/genres/manga')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [
                [
                    'mal_id',
                    'name',
                    'url',
                    'count',
                ],
            ]]);
    }

    public function test404()
    {
        $this->mockJikanParserWith404RespondingUpstream();
        $this->get('/v4/genres')
            ->assertStatus(404);
    }
}
