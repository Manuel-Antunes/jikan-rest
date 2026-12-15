<?php

namespace App\GraphQL\Support;

use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Watch\PopularEpisodesRequest;
use Jikan\Request\Watch\PopularPromotionalVideosRequest;
use Jikan\Request\Watch\RecentEpisodesRequest;
use Jikan\Request\Watch\RecentPromotionalVideosRequest;

/** The lists of MyAnimeList's watch page, as the REST `watch` documents: `watch:episodes:{recent|popular}`, `watch:promos:popular` and `watch:promos:recent:{page}`. */
final class WatchFeed
{
    public static function episodes(bool $popular): CommunityList
    {
        $which = $popular ? 'popular' : 'recent';

        return new CommunityList(
            'watch',
            fn (): string => CachedDocument::key('watch', 'episodes', $which),
            fn (): \Closure => fn (MalClient $jikan) => $popular ? $jikan->getPopularEpisodes(new PopularEpisodesRequest) : $jikan->getRecentEpisodes(new RecentEpisodesRequest),
            fn (array $episodes): array => $episodes,
        );
    }

    /** The recent promos are paged; the popular ones are one document. */
    public static function promos(bool $popular): CommunityList
    {
        return new CommunityList(
            'watch',
            fn (int $page): string => $popular ? CachedDocument::key('watch', 'promos', 'popular') : CachedDocument::key('watch', 'promos', 'recent', $page),
            fn (int $page): \Closure => fn (MalClient $jikan) => $popular ? $jikan->getPopularPromotionalVideos(new PopularPromotionalVideosRequest) : $jikan->getRecentPromotionalVideos(new RecentPromotionalVideosRequest($page)),
            fn (array $promo): array => ['node' => $promo],
        );
    }
}
