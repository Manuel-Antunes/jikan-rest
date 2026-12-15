<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Magazine;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class MagazineControllerTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_magazines_listing()
    {
        Magazine::factory(1)->create();
        $this->get('/v4/magazines')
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
}
