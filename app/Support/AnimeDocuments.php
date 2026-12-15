<?php

namespace App\Support;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Anime\AnimeCharactersAndStaffRequest;
use Jikan\Request\Anime\AnimeEpisodeRequest;
use Jikan\Request\Anime\AnimeEpisodesRequest;
use Jikan\Request\Anime\AnimeForumRequest;
use Jikan\Request\Anime\AnimeMoreInfoRequest;
use Jikan\Request\Anime\AnimeNewsRequest;
use Jikan\Request\Anime\AnimePicturesRequest;
use Jikan\Request\Anime\AnimeRecentlyUpdatedByUsersRequest;
use Jikan\Request\Anime\AnimeRecommendationsRequest;
use Jikan\Request\Anime\AnimeReviewsRequest;
use Jikan\Request\Anime\AnimeStatsRequest;
use Jikan\Request\Anime\AnimeVideosEpisodesRequest;
use Jikan\Request\Anime\AnimeVideosRequest;

/**
 * The MyAnimeList sub-resources of an anime kept as CachedDocuments: where each is stored, under which key and how it
 * is fetched. The REST handlers and the GraphQL side both read them from here, so they share the document.
 */
final class AnimeDocuments
{
    private const COLLECTIONS = [
        'characters' => 'anime_characters_staff',
        'pictures' => 'anime_pictures',
        'recommendations' => 'anime_recommendations',
        'episodes' => 'anime_episodes',
        'episode' => 'anime_episode',
    ];

    /** The collection of a part: `characters`, `pictures`, `recommendations`, `episodes` or `episode`. */
    public static function collection(string $part): string
    {
        return self::COLLECTIONS[$part];
    }

    /** The canonical key: `anime:{id}:{part}`, plus the page or episode number of `episodes`/`episode`. */
    public static function key(int $animeId, string $part, ?int $number = null): string
    {
        return CachedDocument::key('anime', $animeId, $part, ...($number === null ? [] : [$number]));
    }

    /** @return \Closure(MalClient): mixed asks MyAnimeList for the document of the part */
    public static function request(string $part, int $animeId): \Closure
    {
        return match ($part) {
            'characters' => fn (MalClient $jikan) => $jikan->getAnimeCharactersAndStaff(new AnimeCharactersAndStaffRequest($animeId)),
            'pictures' => fn (MalClient $jikan) => ['pictures' => $jikan->getAnimePictures(new AnimePicturesRequest($animeId))],
            'recommendations' => fn (MalClient $jikan) => ['recommendations' => $jikan->getAnimeRecommendations(new AnimeRecommendationsRequest($animeId))],
            // episodes and episode are paged: their fetch takes the page/number (episodes(), episode())
            default => throw new \InvalidArgumentException("No single-document fetch for the anime part `{$part}`."),
        };
    }

    /**
     * Where and how any sub-document of an anime is kept, with the keys the REST handlers (`app/Features/Anime*Handler`)
     * use, so both read the same document. `$page` is the page of the paged parts (`videos_episodes`, `news`,
     * `userupdates`, `reviews`); `$options` the variants (`reviews`: `sort`, `spoilers`, `preliminary`; `forum`: `filter`).
     *
     * @param  array<string, mixed>  $options
     * @return array{string, string, \Closure(MalClient): mixed} the collection, the canonical key and what asks MyAnimeList
     */
    public static function spec(string $part, int $animeId, int $page = 1, array $options = []): array
    {
        $key = fn (mixed ...$parts): string => CachedDocument::key('anime', $animeId, ...$parts);

        return match ($part) {
            'characters', 'pictures', 'recommendations' => [self::collection($part), self::key($animeId, $part), self::request($part, $animeId)],
            'stats' => ['anime_stats', $key('stats'), fn (MalClient $jikan) => $jikan->getAnimeStats(new AnimeStatsRequest($animeId))],
            'moreinfo' => ['anime_moreinfo', $key('moreinfo'), fn (MalClient $jikan) => ['moreinfo' => $jikan->getAnimeMoreInfo(new AnimeMoreInfoRequest($animeId))]],
            'videos' => ['anime_videos', $key('videos'), fn (MalClient $jikan) => $jikan->getAnimeVideos(new AnimeVideosRequest($animeId))],
            'videos_episodes' => ['anime_videos_episodes', $key('videos', 'episodes', $page), fn (MalClient $jikan) => $jikan->getAnimeVideosEpisodes(new AnimeVideosEpisodesRequest($animeId, $page))],
            'news' => ['anime_news', $key('news', $page), fn (MalClient $jikan) => $jikan->getNewsList(new AnimeNewsRequest($animeId, $page))],
            'userupdates' => ['anime_userupdates', $key('userupdates', $page), fn (MalClient $jikan) => $jikan->getAnimeRecentlyUpdatedByUsers(new AnimeRecentlyUpdatedByUsersRequest($animeId, $page))],
            'reviews' => [
                'anime_reviews',
                $key('reviews', $page, $options['sort'], $options['spoilers'], $options['preliminary']),
                fn (MalClient $jikan) => $jikan->getAnimeReviews(new AnimeReviewsRequest($animeId, $page, $options['sort'], $options['spoilers'], $options['preliminary'])),
            ],
            'forum' => ['anime_forum', $key('forum', $options['filter']), fn (MalClient $jikan) => ['topics' => $jikan->getAnimeForum(new AnimeForumRequest($animeId, $options['filter']))]],
            default => throw new \InvalidArgumentException("Unknown anime part `{$part}`."),
        };
    }

    /** @throws CatalogNotFoundException */
    public static function part(string $part, int $animeId): CachedDocument
    {
        return CachedDocument::resolve(self::collection($part), self::key($animeId, $part), self::request($part, $animeId));
    }

    /** @throws CatalogNotFoundException */
    public static function episodes(int $animeId, int $page = 1): CachedDocument
    {
        return CachedDocument::resolve(
            self::collection('episodes'),
            self::key($animeId, 'episodes', $page),
            fn (MalClient $jikan, ?int $page = null) => $jikan->getAnimeEpisodes(new AnimeEpisodesRequest($animeId, $page)),
            $page,
        );
    }

    /** @throws CatalogNotFoundException */
    public static function episode(int $animeId, int $number): CachedDocument
    {
        return CachedDocument::resolve(
            self::collection('episode'),
            self::key($animeId, 'episode', $number),
            fn (MalClient $jikan) => $jikan->getAnimeEpisode(new AnimeEpisodeRequest($animeId, $number)),
        );
    }
}
