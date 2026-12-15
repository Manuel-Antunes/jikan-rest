<?php

namespace Tests\Integration\GraphQL;

use App\CarbonDateRange;
use App\Models\Anime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesFakeCatalogMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** `season`, `currentSeason`, `upcomingSeason`, `seasonArchive` and `schedule`: MyAnimeList's pages, or the local catalog when a filter needs it. */
class CatalogSeasonTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCatalogMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @param  array<string, mixed>  $state */
    private function anime(int $id, array $state): void
    {
        $factory = Anime::factory(1);
        $state = $factory->serializeStateDefinition(['aired' => new CarbonDateRange(Carbon::parse('2024-01-10'), null), 'rating' => 'PG-13 - Teens 13 or older', ...$state]);

        $factory->create(['mal_id' => $id, 'title' => "Local {$id}", ...$state]);
    }

    private function titles(array $edges): array
    {
        return array_column(array_column($edges, 'node'), 'title');
    }

    public function test_season_is_the_page_of_myanimelist_stored_as_summaries(): void
    {
        $this->givenMyAnimeListCatalog(['season:2024:winter' => $this->jikanSeasonal([3, 1, 2])]);

        $query = '{ season(year: 2024, season: WINTER, first: 2) { totalCount pageInfo { hasNextPage endCursor } edges { node { malId title mediaType } } } }';
        $page = $this->graphQL($query)->assertJsonMissingPath('errors')->json('data.season');

        $this->assertSame([3, 1], array_column(array_column($page['edges'], 'node'), 'malId'));
        $this->assertSame('TV', $page['edges'][0]['node']['mediaType']);
        $this->assertSame(3, $page['totalCount']);
        $this->assertTrue($page['pageInfo']['hasNextPage']);

        $this->graphQL('query ($after: String) { season(year: 2024, season: WINTER, first: 2, after: $after) { edges { node { malId } } } }', ['after' => $page['pageInfo']['endCursor']])
            ->assertExactJson(['data' => ['season' => ['edges' => [['node' => ['malId' => 2]]]]]]);
        $this->assertSame(['season:2024:winter'], $this->requested);
        $this->assertTrue(Anime::where('mal_id', 3)->sole()->summary_only);
    }

    public function test_the_arguments_myanimelist_has_no_equivalent_for_read_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog(['season:2024:winter' => $this->jikanSeasonal([1])]);
        $this->anime(10, ['premiered' => 'Winter 2024', 'type' => 'TV', 'members' => 5]);
        $this->anime(11, ['premiered' => 'Winter 2024', 'type' => 'Movie', 'members' => 9]);
        $this->anime(12, ['premiered' => 'Winter 2024', 'type' => 'TV', 'members' => 7, 'approved' => false]);
        $this->anime(13, ['premiered' => 'Spring 2024', 'type' => 'TV']);
        $this->anime(14, ['premiered' => 'Winter 2024', 'type' => 'TV', 'members' => 1, 'rating' => 'Rx - Hentai']);

        $titles = fn (string $arguments) => $this->titles($this->graphQL("{ season(year: 2024, season: WINTER, {$arguments}) { edges { node { title } } } }")->assertJsonMissingPath('errors')->json('data.season.edges'));

        $this->assertSame(['Local 10', 'Local 14'], $titles('filter: TV'));
        $this->assertSame(['Local 11'], $titles('filter: MOVIE'));
        $this->assertSame(['Local 11', 'Local 12', 'Local 10', 'Local 14'], $titles('unapproved: true'));
        $this->assertSame(['Local 11', 'Local 10'], $titles('sfw: true'));
        $this->assertSame([], $this->requested);
    }

    public function test_false_defaults_still_read_myanimelist(): void
    {
        $this->givenMyAnimeListCatalog(['season:2024:winter' => $this->jikanSeasonal([1])]);

        $this->graphQL('{ season(year: 2024, season: WINTER, sfw: false, unapproved: false, continuing: false) { edges { node { malId } } } }')
            ->assertExactJson(['data' => ['season' => ['edges' => [['node' => ['malId' => 1]]]]]]);
        $this->assertSame(['season:2024:winter'], $this->requested);
    }

    public function test_season_falls_back_to_the_local_catalog_when_myanimelist_has_no_page(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->anime(10, ['premiered' => 'Winter 2024', 'members' => 5]);

        $this->graphQL('{ season(year: 2024, season: WINTER) { totalCount edges { node { title } } } }')
            ->assertExactJson(['data' => ['season' => ['totalCount' => null, 'edges' => [['node' => ['title' => 'Local 10']]]]]]);
    }

    /** @return array<string, array{string, string, string}> now => the current season and the next one, as the keys of the pages */
    public static function clocks(): array
    {
        return [
            'january' => ['2024-01-05 12:00', '2024:winter', '2024:spring'],
            'april fools' => ['2024-04-01 00:30 Asia/Tokyo', '2024:spring', '2024:summer'],
            'march 31 in Tokyo is already april in UTC+9' => ['2024-03-31 16:00 UTC', '2024:spring', '2024:summer'],
            'september' => ['2024-09-30 12:00', '2024:summer', '2024:fall'],
            'december' => ['2024-12-31 12:00', '2024:fall', '2025:winter'],
        ];
    }

    #[DataProvider('clocks')]
    public function test_current_and_upcoming_season_follow_the_clock_of_tokyo(string $now, string $current, string $upcoming): void
    {
        Carbon::setTestNow(Carbon::parse($now));
        $this->givenMyAnimeListCatalog(["season:{$current}" => $this->jikanSeasonal([1]), "season:{$upcoming}" => $this->jikanSeasonal([2, 3])]);

        $this->graphQL('{ currentSeason { totalCount edges { node { malId } } } upcomingSeason { totalCount edges { node { malId } } } }')
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => [
                'currentSeason' => ['totalCount' => 1, 'edges' => [['node' => ['malId' => 1]]]],
                'upcomingSeason' => ['totalCount' => 2, 'edges' => [['node' => ['malId' => 2]], ['node' => ['malId' => 3]]]],
            ]]);
        $this->assertSame(["season:{$current}", 'season:'.$upcoming], $this->requested);
    }

    public function test_the_current_season_shares_the_page_with_season(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-02-10'));
        $this->givenMyAnimeListCatalog(['season:2024:winter' => $this->jikanSeasonal([1])]);

        $this->graphQL('{ season(year: 2024, season: WINTER) { totalCount } currentSeason { totalCount } }')
            ->assertExactJson(['data' => ['season' => ['totalCount' => 1], 'currentSeason' => ['totalCount' => 1]]]);
        $this->assertSame(['season:2024:winter'], $this->requested);
    }

    public function test_current_season_with_a_filter_reads_the_local_catalog(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-02-10'));
        $this->givenMyAnimeListCatalog([]);
        $this->anime(10, ['premiered' => 'Winter 2024', 'type' => 'TV']);
        $this->anime(11, ['premiered' => 'Winter 2024', 'type' => 'OVA']);
        $this->anime(12, ['premiered' => 'Summer 2024', 'type' => 'TV']);

        $this->graphQL('{ currentSeason(filter: TV) { edges { node { title } } } }')
            ->assertExactJson(['data' => ['currentSeason' => ['edges' => [['node' => ['title' => 'Local 10']]]]]]);
        $this->assertSame([], $this->requested);
    }

    public function test_upcoming_season_with_a_filter_is_what_has_not_aired_yet_locally(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-02-10'));
        $this->givenMyAnimeListCatalog([]);
        $this->anime(10, ['status' => 'Not yet aired', 'airing' => false, 'type' => 'TV', 'premiered' => null, 'members' => 1]);
        $this->anime(11, ['status' => 'Not yet aired', 'airing' => false, 'type' => 'Movie', 'premiered' => null, 'members' => 9]);
        $this->anime(12, ['status' => 'Currently Airing', 'type' => 'TV']);

        $titles = fn (string $arguments) => $this->titles($this->graphQL("{ upcomingSeason({$arguments}) { edges { node { title } } } }")->assertJsonMissingPath('errors')->json('data.upcomingSeason.edges'));

        $this->assertSame(['Local 11', 'Local 10'], $titles('sfw: true'));
        $this->assertSame(['Local 10'], $titles('filter: TV'));
    }

    public function test_the_season_archive_is_the_document_of_rest_newest_year_first(): void
    {
        $this->givenMyAnimeListCatalog(['season-list' => $this->jikanSeasonArchive([2022 => ['winter', 'spring'], 2024 => ['winter', 'spring', 'summer', 'fall'], 2023 => ['fall']])]);

        $this->graphQL('{ seasonArchive { year seasons } }')
            ->assertExactJson(['data' => ['seasonArchive' => [
                ['year' => 2024, 'seasons' => ['WINTER', 'SPRING', 'SUMMER', 'FALL']],
                ['year' => 2023, 'seasons' => ['FALL']],
                ['year' => 2022, 'seasons' => ['WINTER', 'SPRING']],
            ]]]);
        $this->graphQL('{ seasonArchive { year } }')->assertJsonMissingPath('errors');
        $this->assertSame(['season-list'], $this->requested);
    }

    public function test_schedule_filters_a_day_of_the_page_or_lists_every_day(): void
    {
        $this->givenMyAnimeListCatalog(['schedule' => $this->jikanSchedule(['monday' => [1, 2], 'tuesday' => [3], 'sunday' => [4], 'other' => [5], 'unknown' => [6]])]);

        $ids = fn (string $arguments) => array_column(array_column($this->graphQL('{ schedule'.($arguments === '' ? '' : "({$arguments})").' { totalCount edges { node { malId } } } }')->assertJsonMissingPath('errors')->json('data.schedule.edges'), 'node'), 'malId');

        $this->assertSame([1, 2], $ids('filter: MONDAY'));
        $this->assertSame([5], $ids('filter: OTHER'));
        $this->assertSame([6], $ids('filter: UNKNOWN'));
        $this->assertSame([1, 2, 3, 4, 5, 6], $ids(''));
        $this->assertSame([3, 4], $ids('first: 2, after: "'.base64_encode('offset:2').'"'));
        $this->graphQL('{ schedule { totalCount } }')->assertExactJson(['data' => ['schedule' => ['totalCount' => 6]]]);
        $this->graphQL('{ schedule(filter: MONDAY) { totalCount pageInfo { hasNextPage } } }')->assertExactJson(['data' => ['schedule' => ['totalCount' => 2, 'pageInfo' => ['hasNextPage' => false]]]]);
        $this->assertSame(['schedule', 'schedule', 'schedule', 'schedule'], $this->requested); // monday, other, unknown and every day: a page each, then from the base
    }

    public function test_schedule_with_kids_sfw_or_unapproved_reads_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog(['schedule' => $this->jikanSchedule(['monday' => [1]])]);
        $kids = [['mal_id' => 15, 'type' => 'anime', 'name' => 'Kids', 'url' => 'u']];
        $this->anime(10, ['type' => 'TV', 'status' => 'Currently Airing', 'broadcast' => 'Mondays at 23:00 (JST)', 'members' => 5, 'demographics' => []]);
        $this->anime(11, ['type' => 'TV', 'status' => 'Currently Airing', 'broadcast' => 'Mondays at 18:00 (JST)', 'members' => 9, 'demographics' => $kids]);
        $this->anime(12, ['type' => 'TV', 'status' => 'Currently Airing', 'broadcast' => 'Tuesdays at 18:00 (JST)', 'members' => 9, 'demographics' => []]);
        $this->anime(13, ['type' => 'TV', 'status' => 'Currently Airing', 'broadcast' => 'Mondays at 12:00 (JST)', 'members' => 9, 'demographics' => [], 'approved' => false]);
        $this->anime(14, ['type' => 'Movie', 'status' => 'Currently Airing', 'broadcast' => 'Mondays at 12:00 (JST)', 'demographics' => []]);

        $titles = fn (string $arguments) => $this->titles($this->graphQL("{ schedule({$arguments}) { edges { node { title } } } }")->assertJsonMissingPath('errors')->json('data.schedule.edges'));

        $this->assertSame(['Local 10'], $titles('filter: MONDAY, kids: false'));
        $this->assertSame(['Local 11'], $titles('filter: MONDAY, kids: true'));
        $this->assertSame(['Local 10', 'Local 13'], $titles('filter: MONDAY, unapproved: true, kids: false'));
        $this->assertSame(['Local 10', 'Local 12'], $titles('sfw: true, kids: false'));
        $this->assertSame([], $this->requested);
    }

    public function test_schedule_falls_back_to_the_local_catalog_when_myanimelist_cannot_be_read(): void
    {
        $this->givenMyAnimeListCatalog(['schedule' => new BadResponseException('Unavailable', 503)]);
        $this->anime(10, ['type' => 'TV', 'status' => 'Currently Airing', 'broadcast' => 'Mondays at 23:00 (JST)']);

        $this->graphQL('{ schedule(filter: MONDAY) { edges { node { title } } } }')
            ->assertExactJson(['data' => ['schedule' => ['edges' => [['node' => ['title' => 'Local 10']]]]]]);
    }
}
