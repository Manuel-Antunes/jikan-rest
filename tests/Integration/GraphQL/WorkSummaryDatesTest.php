<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\Manga;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeWorkMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** A card of a season, schedule, producer, genre or magazine page dates the work with `airing_start`/`publishing_start`. */
class WorkSummaryDatesTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeWorkMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class, Manga::class];
    }

    public function test_the_start_of_a_card_is_the_start_date_of_the_summary(): void
    {
        Anime::upsertSummary(['mal_id' => 1, 'title' => 'Card', 'url' => 'https://myanimelist.net/anime/1', 'airing_start' => '1998-04-03T00:00:00+00:00']);
        Anime::upsertSummary(['mal_id' => 2, 'title' => 'Item', 'url' => 'https://myanimelist.net/anime/2', 'start_date' => 'Apr 2001']);
        Anime::upsertSummary(['mal_id' => 3, 'title' => 'Undated', 'url' => 'https://myanimelist.net/anime/3', 'airing_start' => null]);
        Manga::upsertSummary(['mal_id' => 4, 'title' => 'Card', 'url' => 'https://myanimelist.net/manga/4', 'publishing_start' => '1997-07-22T00:00:00+00:00']);
        $this->givenMalServes([]);

        $this->graphQL('{ a: anime(by: {malId: 1}) { startDate } b: anime(by: {malId: 2}) { startDate } c: anime(by: {malId: 3}) { startDate } m: manga(by: {malId: 4}) { startDate } }')
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => ['a' => ['startDate' => '1998-04-03'], 'b' => ['startDate' => '2001-04'], 'c' => ['startDate' => null], 'm' => ['startDate' => '1997-07-22']]]);
        $this->assertSame([], $this->malRequests, 'a summary answers startDate without the detail page');
    }
}
