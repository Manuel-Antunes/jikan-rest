<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Jikan\Exception\BadResponseException;
use Jikan\Model\Club\Club as JikanClub;
use Jikan\Model\Club\UserList;
use Jikan\Model\Club\UserProfile as ClubMember;
use Jikan\Model\Common\AnimeMeta;
use Jikan\Model\Common\CharacterMeta;
use Jikan\Model\Common\ClubMeta;
use Jikan\Model\Common\CommonMeta;
use Jikan\Model\Common\MalUrl;
use Jikan\Model\Common\MangaMeta;
use Jikan\Model\Common\PersonMeta;
use Jikan\Model\Common\Url;
use Jikan\Model\Common\UserMeta;
use Jikan\Model\Common\YoutubeMeta;
use Jikan\Model\Recommendations\RecentRecommendations;
use Jikan\Model\Recommendations\RecommendationListItem;
use Jikan\Model\Recommendations\Recommender;
use Jikan\Model\Recommendations\UserRecommendations;
use Jikan\Model\Resource\CharacterImageResource\CharacterImageResource;
use Jikan\Model\Resource\ClubImageResource\ClubImageResource;
use Jikan\Model\Resource\CommonImageResource\CommonImageResource;
use Jikan\Model\Resource\PersonImageResource\PersonImageResource;
use Jikan\Model\Resource\UserImageResource\UserImageResource;
use Jikan\Model\Resource\YoutubeImageResource;
use Jikan\Model\Reviews\FullAnimeReview;
use Jikan\Model\Reviews\Reactions;
use Jikan\Model\Reviews\Reviewer;
use Jikan\Model\Reviews\Reviews;
use Jikan\Model\Search\UserSearch;
use Jikan\Model\Search\UserSearchListItem;
use Jikan\Model\User\AnimeListItem;
use Jikan\Model\User\AnimeStats;
use Jikan\Model\User\FavoriteAnime;
use Jikan\Model\User\Favorites;
use Jikan\Model\User\Friend;
use Jikan\Model\User\Friends;
use Jikan\Model\User\History;
use Jikan\Model\User\LastAnimeUpdate;
use Jikan\Model\User\LastMangaUpdate;
use Jikan\Model\User\LastUpdates;
use Jikan\Model\User\MangaListItem;
use Jikan\Model\User\MangaStats;
use Jikan\Model\User\Profile as JikanProfile;
use Jikan\Model\User\Reviews\UserAnimeReview;
use Jikan\Model\User\Reviews\UserReviews;
use Jikan\Model\Watch\EpisodeListItem;
use Jikan\Model\Watch\Episodes;
use Jikan\Model\Watch\PromotionalVideoListItem;
use Jikan\Model\Watch\PromotionalVideos;
use Jikan\Model\Watch\RecentEpisodeListItem;
use Jikan\MyAnimeList\MalClient;

/**
 * MyAnimeList's members, clubs, reviews, recommendations and watch page, answered from memory (never the network). Needs
 * UsesFakeMyAnimeList (jikanModel(), answered(), $requested). The builders return what the Jikan client returns, so the
 * documents the code stores are the ones the real serializer writes.
 */
trait UsesFakeCommunity
{
    /** The collections the shared truncation of UsesSyntheticMongoDbTransaction leaves out. */
    protected function setUpUsesFakeCommunity(): void
    {
        foreach (['common', 'watch', 'users_animelist', 'users_mangalist'] as $collection) {
            DB::table($collection)->truncate();
        }
    }

    /**
     * MyAnimeList answers by what is asked of it; the keys are `profile:{user}`, `friends:{user}:{page}`,
     * `userreviews:{user}:{page}`, `userrecs:{user}:{page}`, `userclubs:{user}`, `history:{user}:{anime|manga|}`,
     * `animelist:{user}:{status}:{page}`, `mangalist:{user}:{status}:{page}`, `club:{id}`, `members:{id}:{page}`,
     * `reviews:{type}:{on|off spoiler}:{on|off preliminary}:{page}`, `recs:{type}:{page}`, `users:{query}:{page}`,
     * `watch:episodes`, `watch:episodes:popular`, `watch:promos:{page}`, `watch:promos:popular`. Any other request is a 404, a
     * Throwable value is thrown.
     *
     * @param  array<string, mixed>  $answers
     */
    protected function givenMyAnimeListCommunity(array $answers): void
    {
        $client = \Mockery::mock(MalClient::class);
        $keys = [
            'getUserProfile' => fn (string $p) => preg_match('~/profile/([^/]+)/$~', $p, $m) ? "profile:{$m[1]}" : null,
            'getUserFriends' => fn (string $p) => preg_match('~/profile/([^/]+)/friends\?p=(\d+)~', $p, $m) ? "friends:{$m[1]}:{$m[2]}" : null,
            'getUserReviews' => fn (string $p) => preg_match('~/profile/([^/]+)/reviews\?p=(\d+)~', $p, $m) ? "userreviews:{$m[1]}:{$m[2]}" : null,
            'getUserRecommendations' => fn (string $p) => preg_match('~/profile/([^/]+)/recommendations\?p=(\d+)~', $p, $m) ? "userrecs:{$m[1]}:{$m[2]}" : null,
            'getUserClubs' => fn (string $p) => preg_match('~/profile/([^/]+)/clubs~', $p, $m) ? "userclubs:{$m[1]}" : null,
            'getUserHistory' => fn (string $p) => preg_match('~/history/([^/]+)/(\w*)~', $p, $m) ? "history:{$m[1]}:{$m[2]}" : null,
            'getUserAnimeList' => fn (string $p) => preg_match('~/animelist/([^/]+)/load\.json\?offset=(\d+)&status=(\d+)~', $p, $m) ? "animelist:{$m[1]}:{$m[3]}:".((int) $m[2] / 300 + 1) : null,
            'getUserMangaList' => fn (string $p) => preg_match('~/mangalist/([^/]+)/load\.json\?offset=(\d+)&status=(\d+)~', $p, $m) ? "mangalist:{$m[1]}:{$m[3]}:".((int) $m[2] / 300 + 1) : null,
            'getClub' => fn (string $p) => preg_match('~cid=(\d+)~', $p, $m) ? "club:{$m[1]}" : null,
            'getClubUsers' => fn (string $p) => preg_match('~id=(\d+)&show=(\d+)~', $p, $m) ? "members:{$m[1]}:".((int) $m[2] / 36 + 1) : null,
            'getReviews' => fn (string $p) => preg_match('~reviews\.php\?p=(\d+)&t=(\w+)&spoiler=(\w+)&preliminary=(\w+)~', $p, $m) ? "reviews:{$m[2]}:{$m[3]}:{$m[4]}:{$m[1]}" : null,
            'getRecentRecommendations' => fn (string $p) => preg_match('~t=(\w+)(?:&show=(\d+))?~', $p, $m) ? "recs:{$m[1]}:".(isset($m[2]) ? (int) $m[2] / 100 + 1 : 1) : null,
            'getUserSearch' => fn (string $p) => preg_match('~users\.php\?q=([^&]*)(?:&show=(\d+))?~', $p, $m) ? 'users:'.urldecode($m[1]).':'.(isset($m[2]) ? (int) $m[2] / 24 + 1 : 1) : null,
            'getRecentEpisodes' => fn () => 'watch:episodes',
            'getPopularEpisodes' => fn () => 'watch:episodes:popular',
            'getRecentPromotionalVideos' => fn (string $p) => preg_match('~p=(\d+)~', $p, $m) ? "watch:promos:{$m[1]}" : null,
            'getPopularPromotionalVideos' => fn () => 'watch:promos:popular',
        ];
        foreach ($keys as $method => $key) {
            $client->shouldReceive($method)->andReturnUsing(fn ($request) => $this->answered($answers, $key($request->getPath()) ?? 'unknown'));
        }
        $this->app->instance('JikanParser', $client);
    }

    protected function jikanUserImage(string $username): UserImageResource
    {
        return UserImageResource::factory("https://cdn.myanimelist.net/images/userimages/{$username}.jpg");
    }

    protected function jikanWorkImage(int $id): CommonImageResource
    {
        return CommonImageResource::factory("https://cdn.myanimelist.net/images/anime/1/{$id}.jpg");
    }

    protected function jikanAnimeMeta(int $id, ?string $title = null): AnimeMeta
    {
        return $this->jikanModel(AnimeMeta::class, ['malId' => $id, 'url' => "https://myanimelist.net/anime/{$id}/x", 'images' => $this->jikanWorkImage($id), 'title' => $title ?? "Anime {$id}"]);
    }

    protected function jikanMangaMeta(int $id, ?string $title = null): MangaMeta
    {
        return $this->jikanModel(MangaMeta::class, ['malId' => $id, 'url' => "https://myanimelist.net/manga/{$id}/x", 'images' => $this->jikanWorkImage($id), 'title' => $title ?? "Manga {$id}"]);
    }

    protected function jikanUserMeta(string $username): UserMeta
    {
        return $this->jikanModel(UserMeta::class, ['username' => $username, 'url' => "https://myanimelist.net/profile/{$username}", 'images' => CommonImageResource::factory("https://cdn.myanimelist.net/images/userimages/{$username}.jpg")]);
    }

    /**
     * A full profile: 7 anime and 3 manga entries in the statistics, favorites of every kind, one update of each, two
     * external links and an "about me". The joined date is 2010-05-01.
     */
    protected function jikanProfile(string $username, ?int $malId = 77): JikanProfile
    {
        return $this->jikanModel(JikanProfile::class, [
            'malId' => $malId, 'username' => $username, 'url' => "https://myanimelist.net/profile/{$username}", 'images' => $this->jikanUserImage($username),
            'lastOnline' => new \DateTimeImmutable('2026-12-01T10:00:00+00:00'), 'gender' => 'Female', 'birthday' => new \DateTimeImmutable('1990-02-03T00:00:00+00:00'),
            'location' => 'Lisbon', 'joined' => new \DateTimeImmutable('2010-05-01T00:00:00+00:00'),
            'animeStats' => $this->jikanModel(AnimeStats::class, ['daysWatched' => 12.5, 'meanScore' => 7.25, 'watching' => 1, 'completed' => 4, 'onHold' => 1, 'dropped' => 0, 'planToWatch' => 1, 'totalEntries' => 7, 'rewatched' => 2, 'episodesWatched' => 120]),
            'mangaStats' => $this->jikanModel(MangaStats::class, ['daysRead' => 3.0, 'meanScore' => 8.0, 'reading' => 1, 'completed' => 1, 'onHold' => 0, 'dropped' => 0, 'planToRead' => 1, 'totalEntries' => 3, 'reread' => 0, 'chaptersRead' => 90, 'volumesRead' => 9]),
            'favorites' => $this->jikanModel(Favorites::class, [
                'anime' => [$this->jikanModel(FavoriteAnime::class, ['malId' => 1, 'url' => 'https://myanimelist.net/anime/1/x', 'images' => $this->jikanWorkImage(1), 'title' => 'Fav anime', 'type' => 'TV', 'startYear' => 1998])],
                'manga' => [],
                'characters' => [$this->jikanModel(CharacterMeta::class, ['malId' => 5, 'url' => 'https://myanimelist.net/character/5/x', 'images' => CharacterImageResource::factory('https://cdn.myanimelist.net/images/characters/1/5.jpg'), 'name' => 'Fav character'])],
                'people' => [$this->jikanModel(PersonMeta::class, ['malId' => 6, 'url' => 'https://myanimelist.net/people/6/x', 'images' => PersonImageResource::factory('https://cdn.myanimelist.net/images/voiceactors/1/6.jpg'), 'name' => 'Fav person'])],
            ]),
            'lastUpdates' => $this->jikanModel(LastUpdates::class, [
                'anime' => [$this->jikanModel(LastAnimeUpdate::class, ['entry' => $this->jikanAnimeMeta(1), 'score' => 9, 'status' => 'Watching', 'episodesSeen' => 5, 'episodesTotal' => 26, 'date' => new \DateTimeImmutable('2026-11-30T10:00:00+00:00')])],
                'manga' => [$this->jikanModel(LastMangaUpdate::class, ['entry' => $this->jikanMangaMeta(2), 'score' => null, 'status' => 'Reading', 'chaptersRead' => 3, 'chaptersTotal' => null, 'date' => new \DateTimeImmutable('2026-12-01T09:00:00+00:00')])],
            ]),
            'externalLinks' => [new Url('Twitter', 'https://twitter.com/x'), new Url('Blog', 'https://blog.test')],
            'about' => 'Hello, I like anime.',
        ]);
    }

    /** @param  array<string, string>  $friends username => when they became friends (ISO 8601) */
    protected function jikanFriends(array $friends, bool $hasNextPage = false): Friends
    {
        return $this->jikanModel(Friends::class, [
            'hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1,
            'results' => array_map(fn (string $username, string $since) => $this->jikanModel(Friend::class, [
                'user' => $this->jikanUserMeta($username), 'lastOnline' => new \DateTimeImmutable('2026-12-02T00:00:00+00:00'), 'friendsSince' => new \DateTimeImmutable($since),
            ]), array_keys($friends), $friends),
        ]);
    }

    private function jikanReactions(int $overall): Reactions
    {
        return $this->jikanModel(Reactions::class, ['overall' => $overall, 'nice' => 1, 'loveIt' => 2, 'funny' => 3, 'confusing' => 4, 'informative' => 5, 'wellWritten' => 6, 'creative' => 7]);
    }

    /** @param  int[]  $ids the reviews, each of the anime of the same number */
    protected function jikanUserReviews(array $ids, bool $hasNextPage = false): UserReviews
    {
        return $this->jikanModel(UserReviews::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => array_map(fn (int $id) => $this->jikanModel(UserAnimeReview::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/reviews.php?id={$id}", 'type' => 'Recommended', 'reactions' => $this->jikanReactions(10), 'date' => new \DateTimeImmutable('2026-10-01T12:00:00+00:00'),
            'review' => "Review {$id}", 'score' => 8, 'tags' => ['Recommended', 'Story'], 'isSpoiler' => false, 'isPreliminary' => true, 'episodesWatched' => 12, 'entry' => $this->jikanAnimeMeta($id),
        ]), $ids)]);
    }

    /** @param  array<int, string>  $reviews review id => username of the author; each is about the anime of the same number */
    protected function jikanReviews(array $reviews, bool $hasNextPage = false): Reviews
    {
        return $this->jikanModel(Reviews::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => array_map(fn (int $id, string $username) => $this->jikanModel(FullAnimeReview::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/reviews.php?id={$id}", 'type' => 'Recommended', 'reactions' => $this->jikanReactions(10), 'date' => new \DateTimeImmutable('2026-10-01T12:00:00+00:00'),
            'review' => "Review {$id}", 'score' => 8, 'tags' => ['Recommended'], 'isSpoiler' => false, 'isPreliminary' => false, 'episodesWatched' => null, 'entry' => $this->jikanAnimeMeta($id),
            'user' => $this->jikanModel(Reviewer::class, ['username' => $username, 'url' => "https://myanimelist.net/profile/{$username}", 'images' => $this->jikanUserImage($username)]),
        ]), array_keys($reviews), $reviews)]);
    }

    /** @param  list<array{int, int, string}>  $pairs [the anime recommended, the anime it is for, the author] */
    private function jikanRecommendationItems(array $pairs, bool $withUser): array
    {
        return array_map(fn (array $pair) => $this->jikanModel(RecommendationListItem::class, [
            'malId' => "{$pair[0]}-{$pair[1]}", 'entry' => [$this->jikanModel(CommonMeta::class, ['malId' => $pair[0], 'url' => "https://myanimelist.net/anime/{$pair[0]}/x", 'images' => $this->jikanWorkImage($pair[0]), 'title' => "Anime {$pair[0]}"]), $this->jikanModel(CommonMeta::class, ['malId' => $pair[1], 'url' => "https://myanimelist.net/anime/{$pair[1]}/x", 'images' => $this->jikanWorkImage($pair[1]), 'title' => "Anime {$pair[1]}"])],
            'content' => "If you liked {$pair[0]} try {$pair[1]}", 'date' => new \DateTimeImmutable('2026-09-09T09:00:00+00:00'),
            'user' => $this->jikanModel(Recommender::class, ['username' => $withUser ? $pair[2] : '', 'url' => $withUser ? "https://myanimelist.net/profile/{$pair[2]}" : '']),
        ]), $pairs);
    }

    /** @param  list<array{int, int, string}>  $pairs */
    protected function jikanRecentRecommendations(array $pairs, bool $hasNextPage = false): RecentRecommendations
    {
        return $this->jikanModel(RecentRecommendations::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => $this->jikanRecommendationItems($pairs, true)]);
    }

    /** @param  list<array{int, int, string}>  $pairs */
    protected function jikanUserRecommendations(array $pairs, bool $hasNextPage = false): UserRecommendations
    {
        return $this->jikanModel(UserRecommendations::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => $this->jikanRecommendationItems($pairs, false)]);
    }

    /** @param  array<int, string>  $clubs mal_id => name */
    protected function jikanUserClubs(array $clubs): array
    {
        return array_map(fn (int $id, string $name) => $this->jikanModel(ClubMeta::class, ['malId' => $id, 'name' => $name, 'url' => "https://myanimelist.net/clubs.php?cid={$id}"]), array_keys($clubs), $clubs);
    }

    /** @param  list<array{int, string}>  $entries [anime id, `anime` or `manga`], newest first */
    protected function jikanHistory(array $entries): array
    {
        return array_map(fn (array $entry, int $index) => $this->jikanModel(History::class, [
            'malUrl' => new MalUrl("Title {$entry[0]}", "https://myanimelist.net/{$entry[1]}/{$entry[0]}/x"), 'increment' => 3 + $index, 'date' => new \DateTimeImmutable('2026-12-0'.(5 - $index).'T08:00:00+00:00'),
        ]), $entries, array_keys($entries));
    }

    /** @param  int[]  $ids the animes of a member's list, in order; each is Watching (1) and rewatching when odd, with the score `id % 11` (so 11 is unscored) */
    protected function jikanAnimeList(array $ids): array
    {
        return array_map(fn (int $id) => $this->jikanModel(AnimeListItem::class, [
            'malId' => $id, 'title' => "Anime {$id}", 'videoUrl' => '', 'url' => "https://myanimelist.net/anime/{$id}/x", 'images' => $this->jikanWorkImage($id), 'type' => 'TV',
            'watchingStatus' => 1, 'score' => (float) ($id % 11), 'watchedEpisodes' => $id, 'totalEpisodes' => 26, 'airingStatus' => 2, 'seasonName' => 'Spring', 'seasonYear' => 1998,
            'hasEpisodeVideo' => false, 'hasPromoVideo' => false, 'hasVideo' => false, 'isRewatching' => $id % 2 === 1, 'tags' => 'seinen, action', 'rating' => 'R', 'startDate' => null, 'endDate' => null,
            'watchStartDate' => new \DateTimeImmutable('2020-01-05T00:00:00+00:00'), 'watchEndDate' => null, 'days' => null, 'storage' => null, 'priority' => 'LOW', 'addedToList' => true,
            'studios' => [], 'licensors' => [], 'genres' => [], 'demographics' => [],
        ]), $ids);
    }

    /** @param  int[]  $ids */
    protected function jikanMangaList(array $ids): array
    {
        return array_map(fn (int $id) => $this->jikanModel(MangaListItem::class, [
            'malId' => $id, 'title' => "Manga {$id}", 'url' => "https://myanimelist.net/manga/{$id}/x", 'images' => $this->jikanWorkImage($id), 'type' => 'Manga',
            'readingStatus' => 2, 'score' => 8.0, 'readChapters' => 40, 'readVolumes' => 4, 'totalChapters' => 40, 'totalVolumes' => 4, 'publishingStatus' => 2, 'isRereading' => false,
            'tags' => null, 'startDate' => null, 'endDate' => null, 'readStartDate' => null, 'readEndDate' => new \DateTimeImmutable('2021-03-04T00:00:00+00:00'), 'days' => null, 'retail' => null,
            'priority' => 'LOW', 'addedToList' => true, 'magazines' => [], 'genres' => [], 'demographics' => [],
        ]), $ids);
    }

    protected function jikanClub(int $id, string $name): JikanClub
    {
        return $this->jikanModel(JikanClub::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/clubs.php?cid={$id}", 'images' => ClubImageResource::factory("https://cdn.myanimelist.net/images/clubs/{$id}.jpg"), 'name' => $name, 'members' => 1234,
            'category' => 'Anime', 'created' => new \DateTimeImmutable('2012-06-07T00:00:00+00:00'), 'access' => 'public',
            'staff' => [new MalUrl('boss', 'https://myanimelist.net/profile/boss')],
            'anime' => [new MalUrl('Club anime', 'https://myanimelist.net/anime/9/x')], 'manga' => [new MalUrl('Club manga', 'https://myanimelist.net/manga/8/x')], 'characters' => [new MalUrl('Club character', 'https://myanimelist.net/character/7/x')],
        ]);
    }

    /** @param  string[]  $usernames */
    protected function jikanClubMembers(array $usernames, bool $hasNextPage = false): UserList
    {
        return $this->jikanModel(UserList::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => array_map(fn (string $username) => $this->jikanModel(ClubMember::class, [
            'username' => $username, 'url' => "https://myanimelist.net/profile/{$username}", 'images' => $this->jikanUserImage($username),
        ]), $usernames)]);
    }

    /** @param  string[]  $usernames */
    protected function jikanUserSearch(array $usernames, bool $hasNextPage = false): UserSearch
    {
        return $this->jikanModel(UserSearch::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => array_map(fn (string $username) => $this->jikanModel(UserSearchListItem::class, [
            'username' => $username, 'url' => "https://myanimelist.net/profile/{$username}", 'images' => $this->jikanUserImage($username), 'lastOnline' => new \DateTimeImmutable('2026-12-03T00:00:00+00:00'),
        ]), $usernames)]);
    }

    /** @param  int[]  $animeIds each has `$episodes` videos */
    protected function jikanWatchEpisodes(array $animeIds, int $episodes = 2): Episodes
    {
        return $this->jikanModel(Episodes::class, ['hasNextPage' => false, 'lastVisiblePage' => 1, 'results' => array_map(fn (int $id) => $this->jikanModel(EpisodeListItem::class, [
            'entry' => $this->jikanAnimeMeta($id), 'regionLocked' => $id % 2 === 0,
            'episodes' => array_map(fn (int $n) => $this->jikanModel(RecentEpisodeListItem::class, ['malId' => $n, 'url' => "https://myanimelist.net/anime/{$id}/x/episode/{$n}", 'title' => "Episode {$n}", 'premium' => false]), range(1, $episodes)),
        ]), $animeIds)]);
    }

    /** @param  int[]  $animeIds */
    protected function jikanWatchPromos(array $animeIds, bool $hasNextPage = false): PromotionalVideos
    {
        return $this->jikanModel(PromotionalVideos::class, ['hasNextPage' => $hasNextPage, 'lastVisiblePage' => 1, 'results' => array_map(fn (int $id) => $this->jikanModel(PromotionalVideoListItem::class, [
            'title' => "Promo {$id}", 'entry' => $this->jikanAnimeMeta($id),
            'trailer' => $this->jikanModel(YoutubeMeta::class, ['youtubeId' => "yt{$id}", 'url' => "https://www.youtube.com/watch?v=yt{$id}", 'embedUrl' => "https://www.youtube.com/embed/yt{$id}", 'images' => YoutubeImageResource::factory("yt{$id}")]),
        ]), $animeIds)]);
    }

    protected function notFound(): BadResponseException
    {
        return new BadResponseException('Not found', 404);
    }
}
