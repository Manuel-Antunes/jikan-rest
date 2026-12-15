<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Unit;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Manga;
use Tests\TestCase;

/**
 * These only build queries, nothing is sent to the database.
 */
final class EloquentScopesTest extends TestCase
{
    private function wheredColumns($builder): array
    {
        return array_column($builder->getQuery()->wheres, 'column');
    }

    /**
     * The repositories used to cache one query builder per instance (and they were container singletons), so
     * the constraints of a query leaked into every later query built through the same repository.
     */
    public function test_top_queries_built_back_to_back_only_have_their_own_constraints()
    {
        $upcoming = Anime::query()->topUpcoming();
        $airing = Anime::query()->topAiring();
        $ranked = Anime::query()->orderByRank();

        $this->assertSame(['members' => -1], $upcoming->getQuery()->orders);
        $this->assertSame(['status'], $this->wheredColumns($upcoming));

        $this->assertSame(['score' => -1], $airing->getQuery()->orders);
        $this->assertSame(['airing'], $this->wheredColumns($airing));

        $this->assertSame(['rank' => 1], $ranked->getQuery()->orders);
        $this->assertSame(['rank', 'rank'], $this->wheredColumns($ranked));
    }

    public function test_top_queries_of_different_models_do_not_share_state()
    {
        $publishing = Manga::query()->topPublishing();
        $popular = Manga::query()->orderByPopularity();

        $this->assertSame(['publishing'], $this->wheredColumns($publishing));
        $this->assertSame([], $this->wheredColumns($popular));
        $this->assertSame(['members' => -1], $popular->getQuery()->orders);
    }

    public function test_cached_document_keeps_its_collection_when_models_are_derived_from_it()
    {
        $documents = CachedDocument::in('anime_pictures');

        $this->assertSame('anime_pictures', $documents->getTable());
        $this->assertSame('anime_pictures', $documents->newInstance()->getTable());
        $this->assertSame('anime_pictures', $documents->newFromBuilder(['request_hash' => 'a'])->getTable());
        $this->assertSame('anime_pictures', $documents->newQuery()->getQuery()->from);
        // a second collection doesn't affect the first one
        $this->assertSame('anime_stats', CachedDocument::in('anime_stats')->getTable());
        $this->assertSame('anime_pictures', $documents->getTable());
    }

    public function test_cached_document_is_not_searchable()
    {
        $this->assertFalse(method_exists(CachedDocument::class, 'searchable'));
        $this->expectException(\LogicException::class);
        CachedDocument::scrape();
    }
}
