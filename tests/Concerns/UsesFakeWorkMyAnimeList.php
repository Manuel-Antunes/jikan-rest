<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Jikan\Exception\BadResponseException;
use Jikan\MyAnimeList\MalClient;
use Tests\Support\RawJikan;

/**
 * A MyAnimeList client for the works (anime and manga) that answers from memory, never from the network. A Jikan model
 * is serialized to an array before it is stored, so the fake answers with that array directly (see RawJikan): what REST's
 * JSON item holds.
 *
 * `givenMalServes(['getAnimeStats' => [...], 'getAnimeReviews' => fn ($request) => [...]])`: the key is the method of
 * MalClient, the value what it returns, or a Closure that gets the request, or a Throwable to throw. Any method not
 * listed answers 404. Every request is recorded in `$malRequests` as `{method} {path}` (the path without the host).
 */
trait UsesFakeWorkMyAnimeList
{
    /** @var string[] */
    protected array $malRequests = [];

    private const MAL_METHODS = [
        'getAnime', 'getManga', 'getAnimeStats', 'getMangaStats', 'getAnimeMoreInfo', 'getMangaMoreInfo', 'getAnimeVideos',
        'getAnimeVideosEpisodes', 'getNewsList', 'getAnimeRecentlyUpdatedByUsers', 'getMangaRecentlyUpdatedByUsers',
        'getAnimeReviews', 'getMangaReviews', 'getAnimeForum', 'getMangaForum', 'getAnimeCharactersAndStaff', 'getAnimePictures',
        'getAnimeRecommendations', 'getMangaCharacters', 'getMangaPictures', 'getMangaRecommendations',
        'getAnimeSearch', 'getMangaSearch', 'getTopAnime', 'getTopManga',
    ];

    /** @param  array<string, mixed>  $answers */
    protected function givenMalServes(array $answers): void
    {
        $client = \Mockery::mock(MalClient::class);
        foreach (self::MAL_METHODS as $method) {
            $client->shouldReceive($method)->andReturnUsing(function ($request) use ($method, $answers) {
                $this->malRequests[] = $method.' '.str_replace('https://myanimelist.net/', '', $request->getPath());
                $answer = $answers[$method] ?? new BadResponseException('Not found', 404);

                $answer = $answer instanceof \Closure ? $answer($request) : $answer;
                $model = (new \ReflectionMethod(MalClient::class, $method))->getReturnType()->getName();
                if (is_array($answer) && class_exists($model)) {
                    $answer = RawJikan::of($model, $answer);
                }

                return $answer instanceof \Throwable ? throw $answer : $answer;
            });
        }
        $this->app->instance('JikanParser', $client);
        $this->app->instance('SerializerV4', RawJikan::serializer($this->app->make('SerializerV4')));
    }

    /** The requests of a method, in order. @return string[] */
    protected function malRequestsOf(string $method): array
    {
        return array_values(array_filter($this->malRequests, fn (string $request): bool => str_starts_with($request, "{$method} ")));
    }

    /** One page of a list of MyAnimeList (a search or a top): `results` are `[mal_id, title]` pairs. */
    protected function malPage(string $media, array $ids, bool $hasNextPage = false, string $prefix = 'Found'): array
    {
        return [
            'has_next_page' => $hasNextPage,
            'last_visible_page' => 1,
            'results' => array_map(fn (int $id): array => [
                'mal_id' => $id, 'url' => "https://myanimelist.net/{$media}/{$id}", 'title' => "{$prefix} {$id}",
                'images' => ['jpg' => ['image_url' => "https://cdn.myanimelist.net/images/{$media}/1/{$id}.jpg"]],
                'type' => $media === 'anime' ? 'TV' : 'Manga', 'score' => 7.5, 'members' => 50,
            ], $ids),
        ];
    }

    /** One page of a paged document (`results`), as MyAnimeList serializes it. */
    protected function malResults(array $items, bool $hasNextPage = false): array
    {
        return ['has_next_page' => $hasNextPage, 'last_visible_page' => 1, 'results' => $items];
    }

    /** The global id Lighthouse gives a `Type` with the key $id. */
    protected function globalId(string $type, int|string $id): string
    {
        return base64_encode("{$type}:{$id}");
    }

    protected function storedDocument(string $collection, string $key, array $attributes): void
    {
        DB::table($collection)->insert(['request_hash' => $key, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    protected function mongoReads(string $collection, callable $work): int
    {
        $connection = DB::connection('mongodb');
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        try {
            $work();

            return count(array_filter($connection->getQueryLog(), fn (array $log): bool => str_contains($log['query'], "\"find\" : \"{$collection}\"")));
        } finally {
            $connection->disableQueryLog();
        }
    }
}
