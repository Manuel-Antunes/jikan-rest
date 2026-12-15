<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Club;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class ClubControllerTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_main()
    {
        Club::factory()->createOne([
            'mal_id' => 1,
        ]);
        $this->get('/v4/clubs/1')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [
                'mal_id',
                'name',
                'url',
                'images' => [
                    'jpg' => [
                        'image_url',
                    ],
                ],
                'members',
                'category',
                'created',
                'access',
            ]]);
    }

    public function test_members()
    {
        $dummyUsername = $this->faker->userName();
        $document = $this->dummyResultsDocument('clubs:1:members:1', [
            [
                'username' => $this->faker->userName(),
                'url' => 'https://myanimelist.net/profile/'.$dummyUsername,
                'images' => [
                    'jpg' => [
                        'image_url' => 'http://httpbin.org/get',
                    ],
                    'webp' => [
                        'image_url' => 'http://httpbin.org/get',
                    ],
                ],
            ],
        ]);
        DB::table('clubs_members')->insert($document);
        $this->get('/v4/clubs/1/members')
            ->assertStatus(200)
            ->assertJsonStructure([
                'pagination' => [
                    'last_visible_page',
                    'has_next_page',
                ],
                'data' => [
                    [
                        'username',
                        'url',
                        'images' => [
                            'jpg' => [
                                'image_url',
                            ],
                            'webp' => [
                                'image_url',
                            ],
                        ],
                    ],
                ],
            ]);
    }

    public function test404()
    {
        $this->mockJikanParserWith404RespondingUpstream();
        $this->get('/v4/clubs/1000000')
            ->assertStatus(404);
    }
}
