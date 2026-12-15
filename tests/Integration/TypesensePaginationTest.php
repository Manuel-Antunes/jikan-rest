<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Contracts\SearchAnalyticsService;
use App\Models\Anime;
use App\Services\Search\JikanTypesenseEngine;
use App\Support\JikanConfig;
use Laravel\Scout\Builder;
use Laravel\Scout\EngineManager;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;
use Typesense\Client as Typesense;

/**
 * A search page costs one Typesense request for that page, however large the catalog is (the totals are Typesense's `found`).
 */
class TypesensePaginationTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    /** @var list<array{page: int, per_page: int, sort_by: string}> the Typesense searches the requests made */
    private array $typesenseSearches = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
        $searches = &$this->typesenseSearches;
        $engines = $this->app->make(EngineManager::class);
        $engines->forgetDrivers();
        $engines->extend('typesense', function ($app) use (&$searches) {
            return new class(new Typesense(config('scout.typesense.client-settings')), 1000, config('scout.typesense'), $app->make(JikanConfig::class), $app->make(SearchAnalyticsService::class), $searches) extends JikanTypesenseEngine
            {
                public function __construct($typesense, $max, $config, $jikan, $analytics, private array &$searches)
                {
                    parent::__construct($typesense, $max, $config, $jikan, $analytics);
                }

                protected function performSearch(Builder $builder, array $options = []): mixed
                {
                    $this->searches[] = ['page' => $options['page'], 'per_page' => $options['per_page'], 'sort_by' => $options['sort_by']];

                    return parent::performSearch($builder, $options);
                }
            };
        });
    }

    private function awesomeAnimes(int $count, array $attributes = []): void
    {
        $title = 'awesome anime';
        Anime::factory($count)->create([
            'titles' => [['type' => 'Default', 'title' => $title]],
            'title' => $title,
            'title_english' => $title,
            'title_japanese' => $title,
            'title_synonyms' => [$title],
            ...$attributes,
        ]);
    }

    public function test_only_the_requested_page_is_asked_from_typesense()
    {
        // more than the 250 hits Typesense returns per page: the old pagination fetched them all before slicing
        $this->awesomeAnimes(300);

        $this->get('/v4/anime?q=awesome&page=3&limit=20')->assertOk()
            ->assertJsonPath('pagination.items.total', 300)
            ->assertJsonPath('pagination.items.count', 20)
            ->assertJsonPath('pagination.current_page', 3)
            ->assertJsonPath('pagination.last_visible_page', 15)
            ->assertJsonPath('pagination.has_next_page', true);

        $this->assertCount(1, $this->typesenseSearches);
        $this->assertSame(3, $this->typesenseSearches[0]['page']);
        $this->assertSame(20, $this->typesenseSearches[0]['per_page']);
    }

    public function test_the_last_page_is_one_request_too()
    {
        $this->awesomeAnimes(300);

        $this->get('/v4/anime?q=awesome&page=12&limit=25')->assertOk()
            ->assertJsonPath('pagination.items.count', 25)
            ->assertJsonPath('pagination.has_next_page', false);
        $this->get('/v4/anime?q=awesome&page=13&limit=25')->assertOk()
            ->assertJsonPath('pagination.items.count', 0)
            ->assertJsonPath('pagination.items.total', 300);

        $this->assertCount(2, $this->typesenseSearches);
    }

    public function test_order_by_score_sorts_in_typesense()
    {
        $this->awesomeAnimes(2, ['score' => 5.5]);
        $this->awesomeAnimes(1, ['score' => 9.5]);

        $response = $this->get('/v4/anime?q=awesome&order_by=score&sort=desc')->assertOk();

        $this->assertSame([9.5, 5.5, 5.5], collect($response->json('data'))->pluck('score')->all());
        $this->assertStringStartsWith('score:desc,_text_match', $this->typesenseSearches[0]['sort_by']);
    }

    public function test_filters_on_indexed_fields_are_evaluated_by_typesense()
    {
        $this->awesomeAnimes(8, ['type' => 'Movie']);
        $this->awesomeAnimes(4, ['type' => 'TV', 'score' => 8.0]);
        $this->awesomeAnimes(2, ['type' => 'TV', 'score' => 4.0]);

        $this->get('/v4/anime?q=awesome&type=tv&min_score=6&limit=3&page=2')->assertOk()
            ->assertJsonPath('pagination.items.total', 4)
            ->assertJsonPath('pagination.items.count', 1)
            ->assertJsonPath('pagination.last_visible_page', 2)
            ->assertJsonPath('pagination.has_next_page', false);

        $this->assertCount(1, $this->typesenseSearches);
    }

    public function test_filters_on_the_documents_are_applied_before_the_totals_and_the_pages()
    {
        // the genre lives only in the Mongo documents: Typesense cannot tell which of its 12 hits survive
        $genre = [['mal_id' => 2, 'type' => 'anime', 'name' => 'Adventure', 'url' => 'https://myanimelist.net/anime/genre/2/Adventure']];
        $this->awesomeAnimes(8);
        $this->awesomeAnimes(4, ['genres' => $genre]);

        $this->get('/v4/anime?q=awesome&genres=2&limit=3&page=2')->assertOk()
            ->assertJsonPath('pagination.items.total', 4)
            ->assertJsonPath('pagination.items.count', 1)
            ->assertJsonPath('pagination.last_visible_page', 2)
            ->assertJsonPath('pagination.has_next_page', false);
    }
}
