<?php

namespace App\Support;

use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Manga\MangaCharactersRequest;
use Jikan\Request\Manga\MangaForumRequest;
use Jikan\Request\Manga\MangaMoreInfoRequest;
use Jikan\Request\Manga\MangaNewsRequest;
use Jikan\Request\Manga\MangaPicturesRequest;
use Jikan\Request\Manga\MangaRecentlyUpdatedByUsersRequest;
use Jikan\Request\Manga\MangaRecommendationsRequest;
use Jikan\Request\Manga\MangaReviewsRequest;
use Jikan\Request\Manga\MangaStatsRequest;

/** The MyAnimeList sub-resources of a manga kept as CachedDocuments, like AnimeDocuments: same keys as the REST handlers. */
final class MangaDocuments
{
    /**
     * @param  array<string, mixed>  $options  `reviews`: `sort`, `spoilers`, `preliminary`; `forum`: `filter`
     * @return array{string, string, \Closure(MalClient): mixed} the collection, the canonical key and what asks MyAnimeList
     */
    public static function spec(string $part, int $mangaId, int $page = 1, array $options = []): array
    {
        $key = fn (mixed ...$parts): string => CachedDocument::key('manga', $mangaId, ...$parts);

        return match ($part) {
            'characters' => ['manga_characters', $key('characters'), fn (MalClient $jikan) => ['characters' => $jikan->getMangaCharacters(new MangaCharactersRequest($mangaId))]],
            'pictures' => ['manga_pictures', $key('pictures'), fn (MalClient $jikan) => ['pictures' => $jikan->getMangaPictures(new MangaPicturesRequest($mangaId))]],
            'recommendations' => ['manga_recommendations', $key('recommendations'), fn (MalClient $jikan) => ['recommendations' => $jikan->getMangaRecommendations(new MangaRecommendationsRequest($mangaId))]],
            'stats' => ['manga_stats', $key('stats'), fn (MalClient $jikan) => $jikan->getMangaStats(new MangaStatsRequest($mangaId))],
            'moreinfo' => ['manga_moreinfo', $key('moreinfo'), fn (MalClient $jikan) => ['moreinfo' => $jikan->getMangaMoreInfo(new MangaMoreInfoRequest($mangaId))]],
            'news' => ['manga_news', $key('news', $page), fn (MalClient $jikan) => $jikan->getNewsList(new MangaNewsRequest($mangaId, $page))],
            'userupdates' => ['manga_userupdates', $key('userupdates', $page), fn (MalClient $jikan) => $jikan->getMangaRecentlyUpdatedByUsers(new MangaRecentlyUpdatedByUsersRequest($mangaId, $page))],
            'reviews' => [
                'manga_reviews',
                $key('reviews', $page, $options['sort'], $options['spoilers'], $options['preliminary']),
                fn (MalClient $jikan) => $jikan->getMangaReviews(new MangaReviewsRequest($mangaId, $page, $options['sort'], $options['spoilers'], $options['preliminary'])),
            ],
            'forum' => ['manga_forum', $key('forum', $options['filter']), fn (MalClient $jikan) => ['topics' => $jikan->getMangaForum(new MangaForumRequest($mangaId, $options['filter']))]],
            default => throw new \InvalidArgumentException("Unknown manga part `{$part}`."),
        };
    }
}
