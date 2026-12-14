<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Anime;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class TypesenseSearchTest extends IntegrationTestCase
{
    use UsesSyntheticMongoDbTransaction;
    use UsesScoutFlush;

    public function testScoutHydratesModelsByMalIdFromTypesense()
    {
        $title = 'awesome anime';
        $created = Anime::factory(3)->create($this->searchableAnimeAttributes($title));

        $results = Anime::search('awesome')->get();

        $this->assertCount(3, $results);
        $this->assertEqualsCanonicalizing(
            $created->pluck('mal_id')->map(fn ($id) => (int) $id)->all(),
            $results->pluck('mal_id')->map(fn ($id) => (int) $id)->all()
        );
    }

    public function testSearchEndpointReturnsOnlyMatchingAnime()
    {
        $title = 'awesome anime';
        $created = Anime::factory(3)->create($this->searchableAnimeAttributes($title));
        Anime::factory(3)->create();

        $params = [
            'q' => 'awesome',
            'limit' => 25,
        ];

        $content = $this->getJsonResponse($params, '/v4/anime?' . http_build_query($params));

        $this->assertStatus(200);
        $this->assertPaginationData(3, 3, 25);
        $this->assertCount(3, $content['data']);
        $this->assertEqualsCanonicalizing(
            $created->pluck('mal_id')->map(fn ($id) => (int) $id)->all(),
            collect($content['data'])->pluck('mal_id')->map(fn ($id) => (int) $id)->all()
        );
    }

    private function searchableAnimeAttributes(string $title): array
    {
        return [
            'title' => $title,
            'title_english' => $title,
            'title_japanese' => $title,
            'title_synonyms' => [$title],
            'titles' => [
                [
                    'type' => 'Default',
                    'title' => $title,
                ],
            ],
        ];
    }
}
