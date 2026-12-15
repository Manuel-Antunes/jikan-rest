<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\CarbonDateRange;
use App\Enums\MangaOrderByEnum;
use App\Models\Manga;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class MangaSearchEndpointTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->searchIndexModelCleanupList = [
            Manga::class,
        ];
    }

    protected function getBaseUri(): string
    {
        return '/v4/manga';
    }

    private function generateFiveSpecificAndTenRandomElementsInDb(array $params): array
    {
        // 10 random elements
        Manga::factory(10)
            ->overrideFromQueryStringParameters($params, true)
            ->create();
        // 5 specific elements
        $f = Manga::factory(5)
            ->overrideFromQueryStringParameters($params);

        $f->create();

        return $f->raw()[0];
    }

    public static function limitParameterCombinationsProvider(): array
    {
        return [
            'query string = `?limit=5`' => [5, []],
            'query string = `?limit=5&type=manga`' => [5, ['type' => 'manga']],
            'query string = `?limit=5&type=novel&min_score=7`' => [5, ['type' => 'novel', 'min_score' => 7]],
            'query string = `?limit=5&type=manga&max_score=6`' => [5, ['type' => 'manga', 'max_score' => 6]],
            'query string = `?limit=5&type=manga&status=complete&max_score=8`' => [
                5,
                ['type' => 'manga', 'status' => 'complete', 'max_score' => 8],
            ],
            'query string = `?limit=5&type=oneshot&status=complete&max_score=8`' => [
                5,
                ['type' => 'oneshot', 'status' => 'complete', 'max_score' => 8],
            ],
        ];
    }

    public static function partialDatesParameterProvider(): array
    {
        return [
            [['start_date' => '2012']],
            [['start_date' => '2012-05']],
            [['end_date' => '2015']],
            [['end_date' => '2015-05']],
        ];
    }

    public static function startDatesParameterProvider(): array
    {
        return [
            [['start_date' => '2012-05-12']],
            [['start_date' => '2012-04-01']],
            [['start_date' => '2012-04-28']],
            [['start_date' => '2012-06-05', 'page' => 1]],
        ];
    }

    public static function endDatesParameterProvider(): array
    {
        return [
            [['end_date' => '2012-05-12']],
            [['end_date' => '2012-05-12', 'page' => 1]],
        ];
    }

    public static function startAndEndDatesParameterProvider(): array
    {
        return [
            [['start_date' => '2021-01-01', 'end_date' => '2021-03-22']],
            [['start_date' => '2021-01-01', 'end_date' => '2021-03-22', 'page' => 1]],
        ];
    }

    public static function genresParameterCombinationsProvider(): array
    {
        return [
            '?genres=1,2' => [['genres' => '1,2']],
            '?genres_exclude=4,5&type=manga' => [['genres_exclude' => '4,5', 'type' => 'manga']],
            '?genres=1,2&genres_exclude=3&min_score=8&type=manga&status=complete' => [['genres' => '1,2', 'genres_exclude' => '3', 'min_score' => 8, 'type' => 'manga', 'status' => 'complete', 'page' => 1]],
        ];
    }

    public static function emptyDateRangeProvider(): array
    {
        return [
            [['start_date' => '']],
            [['end_date' => '']],
            [['end_date' => '', 'start_date' => '']],
        ];
    }

    public static function commonParameterProvider(): array
    {
        return [
            [['status' => 'publishing']],
            [['status' => 'complete']],
            [['status' => 'upcoming']],
            [['status' => 'Publishing']],
            [['status' => 'Complete']],
            [['status' => 'Upcoming']],
            [['max_score' => '8']],
            [['min_score' => '6']],
            [['max_score' => '7', 'min_score' => '3']],
            [['type' => 'novel']],
            [['type' => 'lightnovel']],
            [['type' => 'oneshot']],
            [['score' => '8', 'magazines' => '83']],
        ];
    }

    public static function invalidScoreParameterProvider(): array
    {
        return [
            [['max_score' => '634638']],
            [['min_score' => '673473']],
            [['max_score' => '72344', 'min_score' => '3532325']],
            [['max_score' => 1, 'min_score' => 5]],
        ];
    }

    public static function orderByFieldMappingProvider(): array
    {
        $orderByFieldMappings = MangaOrderByEnum::toArray();
        $params = [];

        foreach ($orderByFieldMappings as $paramName => $orderByField) {
            $params[] = [$paramName, $orderByField];
        }

        return $params;
    }

    public static function letterParameterProvider(): array
    {
        $letters = range('a', 'f');
        $result = [];
        foreach ($letters as $letter) {
            $result[] = [['letter' => $letter], 5];
        }

        return $result;
    }

    /**
     * @test
     */
    public function should_return_method_not_allowed_response_if_method_not_allowed()
    {
        $this->json('POST', '/v4/anime', ['title' => 'Dum'])
            ->assertStatus(405);
    }

    #[DataProvider('limitParameterCombinationsProvider')]
    public function test_limit_parameter(int $limitCount, array $additionalParams)
    {
        Manga::factory(25)
            ->overrideFromQueryStringParameters($additionalParams)
            ->create();

        $content = $this->getJsonResponse([
            'limit' => $limitCount,
            ...$additionalParams,
        ]);

        $this->assertStatus(200);
        $this->assertPaginationData($limitCount, 25, $limitCount);
        $this->assertIsArray($content['data']);
        $this->assertCount($limitCount, $content['data']);
    }

    #[DataProvider('emptyDateRangeProvider')]
    public function test_search_by_empty_dates_should_not_raise_validation_error($params)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);

        $this->getJsonResponse($params);

        $this->assertStatus(200);
    }

    #[DataProvider('partialDatesParameterProvider')]
    public function test_search_by_start_date_should_raise_if_partial_date($params)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);
        $content = $this->getJsonResponse($params);

        $this->assertStatus(400);
        $this->assertEquals('ValidationException', data_get($content, 'type'));
    }

    #[DataProvider('startDatesParameterProvider')]
    public function test_search_by_start_date($params)
    {
        $overrides = $this->generateFiveSpecificAndTenRandomElementsInDb($params);

        $content = $this->getJsonResponse($params);

        $actualStartDate = Carbon::parse(data_get($content, 'data.0.published.from'));
        $paramStartDate = Carbon::parse($overrides['published']['from']);

        $this->assertStatus(200);
        $this->assertPaginationData(5);
        $this->assertGreaterThanOrEqual(0, $paramStartDate->diff($actualStartDate)->days);
        // we created 5 elements according to parameters, so we expect 5 of them.
        $this->assertCount(5, $content['data']);
    }

    #[DataProvider('endDatesParameterProvider')]
    public function test_search_by_end_date($params)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);

        $content = $this->getJsonResponse($params);

        $actualEndDate = Carbon::parse(data_get($content, 'data.0.published.to'));
        $paramEndDate = Carbon::parse($params['end_date']);

        $this->assertStatus(200);
        $this->assertPaginationData(5);
        $this->assertGreaterThanOrEqual(1, $actualEndDate->diff($paramEndDate)->days);
        // we created 5 elements according to parameters, so we expect 5 of them.
        $this->assertCount(5, $content['data']);
    }

    #[DataProvider('startAndEndDatesParameterProvider')]
    public function test_search_by_start_and_end_date($params)
    {
        $overrides = $this->generateFiveSpecificAndTenRandomElementsInDb($params);

        $content = $this->getJsonResponse($params);

        $actualStartDate = Carbon::parse(data_get($content, 'data.0.published.from'));
        $paramStartDate = Carbon::parse($overrides['published']['from']);
        $actualEndDate = Carbon::parse(data_get($content, 'data.0.published.to'));
        $paramEndDate = Carbon::parse($overrides['published']['to']);

        $this->assertStatus(200);
        $this->assertPaginationData(5);
        $this->assertGreaterThanOrEqual(0, $paramStartDate->diff($actualStartDate)->days);
        $this->assertLessThanOrEqual(0, $actualEndDate->diff($paramEndDate)->days);
        // we created 5 elements according to parameters, so we expect 5 of them.
        $this->assertCount(5, $content['data']);
    }

    public function test_search_with_start_date_equal_to_param()
    {
        // we test here whether the filtering works by start date
        // if the start date parameter's value exactly matches
        // with one item in the database.
        // this is mainly focused on mongodb features
        $startDate = '2015-02-01';
        $carbonStartDate = Carbon::parse($startDate);
        $fo = Manga::factory(5);
        $fo->create($fo->serializeStateDefinition([
            'published' => new CarbonDateRange(Carbon::parse('2002-01-01'), Carbon::parse('2002-02-02')),
        ]));
        $f = Manga::factory(1);
        $f->create($f->serializeStateDefinition([
            'published' => new CarbonDateRange($carbonStartDate, null),
        ]));

        $content = $this->getJsonResponse(['start_date' => $startDate]);
        $actualStartDate = Carbon::parse(data_get($content, 'data.0.published.from'));

        $this->assertStatus(200);
        $this->assertPaginationData(1);
        $this->assertEquals(0, $carbonStartDate->diff($actualStartDate)->days);
        $this->assertCount(1, $content['data']);
    }

    public function test_search_with_end_date_equal_to_param()
    {
        // we test here whether the filtering works by start date
        // if the end date parameter's value exactly matches
        // with one item in the database.
        // this is mainly focused on mongodb features
        $endDate = '2015-03-28';
        $carbonEndDate = Carbon::parse($endDate);
        $fo = Manga::factory(5);
        $fo->create($fo->serializeStateDefinition([
            'published' => new CarbonDateRange(Carbon::parse('2022-01-01'), Carbon::parse('2022-02-02')),
        ]));
        $f = Manga::factory(1);
        $f->create($f->serializeStateDefinition([
            'published' => new CarbonDateRange(Carbon::parse('2015-01-05'), $carbonEndDate),
        ]));

        $content = $this->getJsonResponse(['end_date' => $endDate]);
        $actualEndDate = Carbon::parse(data_get($content, 'data.0.published.to'));

        $this->assertStatus(200);
        $this->assertPaginationData(1);
        $this->assertEquals(0, $carbonEndDate->diff($actualEndDate)->days);
        $this->assertCount(1, $content['data']);
    }

    #[DataProvider('genresParameterCombinationsProvider')]
    public function test_search_by_genres($params)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);

        $content = $this->getJsonResponse($params);

        $this->assertStatus(200);
        $this->assertPaginationData(5);
        $this->assertIsArray($content['data']);
        // we created 5 elements according to parameters, so we expect 5 of them.
        $this->assertCount(5, $content['data']);
    }

    public function test_search_by_invalid_status_parameter()
    {
        $params = [
            'status' => 'gibberish',
        ];
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);
        $content = $this->getJsonResponse($params);

        $this->assertStatus(400);
        $this->assertEquals('ValidationException', data_get($content, 'type'));
    }

    #[DataProvider('invalidScoreParameterProvider')]
    public function test_search_by_invalid_score_parameters($params)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);
        $content = $this->getJsonResponse($params);

        $this->assertStatus(400);
        $this->assertEquals('ValidationException', data_get($content, 'type'));
    }

    #[DataProvider('commonParameterProvider')]
    public function test_search_by_common_params($params)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);

        $content = $this->getJsonResponse($params);

        $this->assertStatus(200);
        $this->assertPaginationData(5);
        $this->assertIsArray($content['data']);
        // we created 5 elements according to parameters, so we expect 5 of them.
        $this->assertCount(5, $content['data']);
    }

    public function test_search_by_explicit_default_min_max_scores()
    {
        // test for https://github.com/jikan-me/jikan-rest/issues/309
        Manga::factory(5)
            ->state(new Sequence(
                ['score' => null],
                ['score' => $this->faker->randomFloat(2, 1.0, 9.99)],
                ['score' => $this->faker->randomFloat(2, 1.0, 9.99)],
                ['score' => $this->faker->randomFloat(2, 1.0, 9.99)],
                ['score' => $this->faker->randomFloat(2, 1.0, 9.99)],
            ))
            ->overrideFromQueryStringParameters([
                'genres' => '1,2',
            ])
            ->create();
        $content = $this->getJsonResponse([
            'genres' => '1,2',
            'min_score' => '0.0',
            'max_score' => '10.0',
        ]);
        $this->assertStatus(200);
        $this->assertPaginationData(5);
        $this->assertIsArray($content['data']);
        $this->assertCount(5, $content['data']);
    }

    #[DataProvider('orderByFieldMappingProvider')]
    public function test_order_by_query_string_parameter(string $paramName, string $orderByField)
    {
        $expectedCount = 3;
        $f = Manga::factory($expectedCount);
        /**
         * @var Collection $items
         */
        $items = $f->createManyWithOrder($orderByField);
        $content = $this->getJsonResponse([
            'order_by' => $paramName,
        ]);

        $this->assertStatus(200);
        $this->assertPaginationData($expectedCount);
        $this->assertIsArray($content['data']);
        $this->assertCount($expectedCount, $content['data']);
        $expectedItems = $items->map(fn ($elem) => data_get($elem, $orderByField));
        $actualItems = collect($content['data'])->map(fn ($elem) => data_get($elem, $orderByField));

        if ($actualItems->first() instanceof Carbon && $expectedItems->first() instanceof Carbon) {
            $expectedItems = $expectedItems->map(fn (Carbon $elem) => $elem->getTimestamp());
            $actualItems = $actualItems->map(fn (Carbon $elem) => $elem->getTimestamp());
        }

        $this->assertEquals(0, $expectedItems->diff($actualItems)->count());
        $this->assertTrue($expectedItems->toArray() === $actualItems->toArray());
    }

    public function test_ordering_by_score_with_keyword_search()
    {
        // test for issue https://github.com/jikan-me/jikan-rest/issues/332
        $title = 'awesome manga';
        $items = Manga::factory(3)->state(new Sequence(
            ['score' => 8.05],
            ['score' => 7.15],
            ['score' => 6.51],
        ))->create([
            'titles' => [
                [
                    'type' => 'Default',
                    'title' => $title,
                ],
            ],
            'title' => $title,
            'title_english' => $title,
            'title_japanese' => $title,
            'title_synonyms' => [$title],
        ]);
        Manga::factory(3)->state(new Sequence(
            ['score' => 3.05],
            ['score' => 4.15],
            ['score' => 1.51],
        ))->create();

        $content = $this->getJsonResponse([
            'order_by' => 'score',
            'q' => 'awesome',
            'page' => 1,
            'sort' => 'desc',
            'limit' => 15,
        ]);

        $expectedItems = $items->map(fn ($elem) => data_get($elem, 'score'));
        $actualItems = collect($content['data'])->map(fn ($elem) => data_get($elem, 'score'));

        $this->assertPaginationData(3, 3, 15);
        $this->assertIsArray($content['data']);
        $this->assertCount(3, $content['data']);
        $this->assertCollectionsStrictlyEqual($expectedItems, $actualItems);
    }

    #[DataProvider('letterParameterProvider')]
    public function test_search_by_letter($params, $expectedCount)
    {
        $this->generateFiveSpecificAndTenRandomElementsInDb($params);
        $content = $this->getJsonResponse($params);

        $this->assertStatus(200);
        $this->assertPaginationData($expectedCount);
        $this->assertIsArray($content['data']);
        $this->assertCount($expectedCount, $content['data']);
    }

    public function test_search_by_invalid_letter_parameter()
    {
        $expectedCount = 0;
        $this->generateFiveSpecificAndTenRandomElementsInDb([
            'letter' => 'a',
        ]);
        $content = $this->getJsonResponse([
            'letter' => 'asd',
        ]);

        $this->assertStatus(400);
        $this->assertEquals('ValidationException', data_get($content, 'type'));
    }

    public function test_type_sense_search_pagination()
    {
        // this should test https://github.com/jikan-me/jikan-rest/issues/298
        $title = 'awesome manga';
        // typesense api only returns 250 hits max on one page
        Manga::factory(255)->create([
            'titles' => [
                [
                    'type' => 'Default',
                    'title' => $title,
                ],
            ],
            'title' => $title,
            'title_english' => $title,
            'title_japanese' => $title,
            'title_synonyms' => [$title],
        ]);
        Manga::factory(5)->create();

        $content = $this->getJsonResponse([
            'q' => 'awesome',
            'page' => 2,
        ]);

        $this->assertStatus(200);
        $this->assertPaginationData(25, 255);
        $this->assertIsArray($content['data']);
        $this->assertCount(25, $content['data']);
        // https://github.com/jikan-me/jikan-rest/issues/298 shows that the array indexes start at 25, not from 0
        $this->assertArrayHasKey(0, $content['data']);
    }
}
