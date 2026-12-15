<?php

namespace Tests\Integration;

use App\Models\Anime;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** A document written from a MAL list (top, search) lacks the detail page: REST must crawl the full one, not serve it. */
class RestServesFullDocumentTest extends IntegrationTestCase
{
    use UsesFakeMyAnimeList, UsesScoutFlush, UsesSyntheticMongoDbTransaction;

    public function test_a_fresh_summary_only_document_is_crawled_before_rest_answers(): void
    {
        $this->searchIndexModelCleanupList = [Anime::class];
        Cache::flush();
        $this->givenMyAnimeListKnows([21 => 'One Piece']);
        Anime::upsertSummary(['mal_id' => 21, 'url' => 'https://myanimelist.net/anime/21', 'title' => 'One Piece (from the top)']);

        $this->get('/v4/anime/21')
            ->assertOk()
            ->assertJsonPath('data.title', 'One Piece');

        $this->assertSame([21], $this->scraped);
        $this->assertFalse(Anime::query()->where('mal_id', 21)->first()->summary_only);
    }
}
