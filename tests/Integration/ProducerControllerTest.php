<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Producers;
use App\Testing\ScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class ProducerControllerTest extends IntegrationTestCase
{
    use UsesSyntheticMongoDbTransaction;
    use ScoutFlush;

    public function testProducersListing()
    {
        Producers::factory()->createOne();
        $this->get('/v4/producers')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [
                [
                    'mal_id',
                    'url',
                    'titles',
                    'images',
                    'count',
                    'favorites',
                    'established',
                    'about',
                    'count'
                ]
            ]]);
    }
}
