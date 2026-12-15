<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class TypesenseSearchTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_scout_hydrates_models_by_mal_id_from_typesense()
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

    public function test_search_endpoint_returns_only_matching_anime()
    {
        $title = 'awesome anime';
        $created = Anime::factory(3)->create($this->searchableAnimeAttributes($title));
        Anime::factory(3)->create();

        $params = [
            'q' => 'awesome',
            'limit' => 25,
        ];

        $content = $this->getJsonResponse($params, '/v4/anime?'.http_build_query($params));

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
