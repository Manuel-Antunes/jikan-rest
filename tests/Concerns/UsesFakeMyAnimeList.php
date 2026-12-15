<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Jikan\Exception\BadResponseException;
use Jikan\Model\Anime\Anime as JikanAnime;
use Jikan\Model\Anime\AnimeCharactersAndStaff;
use Jikan\Model\Anime\AnimeEpisode;
use Jikan\Model\Anime\EpisodeListItem;
use Jikan\Model\Anime\Episodes;
use Jikan\Model\Character\CharacterListItem;
use Jikan\Model\Character\VoiceActor;
use Jikan\Model\Common\CharacterMeta;
use Jikan\Model\Common\DateRange;
use Jikan\Model\Common\PersonMeta;
use Jikan\Model\Resource\CommonImageResource\CommonImageResource;
use Jikan\Model\Search\AnimeSearch;
use Jikan\Model\Search\AnimeSearchListItem;
use Jikan\Model\Top\TopAnime;
use Jikan\Model\Top\TopAnimeListItem;
use Jikan\MyAnimeList\MalClient;
use Jikan\Parser\Anime\AnimeParser;
use Jikan\Request\Anime\AnimeRequest;

/**
 * Replaces the MyAnimeList client with one that answers from memory (never the network), counts the
 * scrapes, and counts the MongoDB queries a piece of code runs.
 */
trait UsesFakeMyAnimeList
{
    /** @var int[] the ids scraped, in order */
    protected array $scraped = [];

    /** @param  array<int, string|null>  $titles mal_id => title; null answers 404; any id not listed answers 404 */
    protected function givenMyAnimeListKnows(array $titles): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getAnime')->andReturnUsing(function (AnimeRequest $request) use ($titles) {
            preg_match('~/anime/(\d+)~', $request->getPath(), $m);
            $id = (int) $m[1];
            $this->scraped[] = $id;
            if (($titles[$id] ?? null) === null) {
                throw new BadResponseException('Not found', 404);
            }

            return $this->jikanAnime($id, $titles[$id]);
        });
        $this->app->instance('JikanParser', $client);
    }

    /** @var string[] what was asked of MyAnimeList through givenMyAnimeListServes(), in order, e.g. `episodes:1:2` */
    protected array $requested = [];

    /**
     * MyAnimeList answers the lists of an anime. The keys are `characters:{anime}`, `pictures:{anime}`,
     * `recommendations:{anime}`, `episodes:{anime}:{page}`, `episode:{anime}:{number}`, `anime:{id}`, `top:{page}` and
     * `search:{query}:{page}`; the value is what the Jikan client returns (see jikanEpisodes(), jikanTop() and
     * friends), or a Throwable to throw. Any other request is a 404.
     *
     * @param  array<string, mixed>  $answers
     */
    protected function givenMyAnimeListServes(array $answers): void
    {
        $client = \Mockery::mock(MalClient::class);
        $methods = [
            'getAnimeCharactersAndStaff' => 'characters', 'getAnimePictures' => 'pictures',
            'getAnimeRecommendations' => 'recommendations', 'getAnimeEpisodes' => 'episodes', 'getAnimeEpisode' => 'episode',
        ];
        foreach ($methods as $method => $name) {
            $client->shouldReceive($method)->andReturnUsing(function ($request) use ($name, $answers) {
                preg_match('~anime/(\d+)/?(?:_/episode(?:\?offset=(\d+)|/(\d+)))?~', $request->getPath(), $m);
                $key = match ($name) {
                    'episodes' => "episodes:{$m[1]}:".((int) $m[2] / 100 + 1),
                    'episode' => "episode:{$m[1]}:{$m[3]}",
                    default => "{$name}:{$m[1]}",
                };

                return $this->answered($answers, $key);
            });
        }
        $client->shouldReceive('getAnime')->andReturnUsing(fn (AnimeRequest $request) => $this->answered($answers, 'anime:'.preg_replace('~\D~', '', $request->getPath())));
        $client->shouldReceive('getTopAnime')->andReturnUsing(fn ($request) => $this->answered($answers, "top:{$request->getPage()}"));
        $client->shouldReceive('getAnimeSearch')->andReturnUsing(fn ($request) => $this->answered($answers, "search:{$request->getQuery()}:{$request->getPage()}"));
        $this->app->instance('JikanParser', $client);
    }

    private function answered(array $answers, string $key): mixed
    {
        $this->requested[] = $key;
        $answer = $answers[$key] ?? new BadResponseException('Not found', 404);

        return $answer instanceof \Throwable ? throw $answer : $answer;
    }

    /** @param  int[]  $ids one page of the top of MyAnimeList, best first: the title is `Top {id}`, the score falls with the id */
    protected function jikanTop(array $ids, bool $hasNextPage = true): TopAnime
    {
        return $this->jikanModel(TopAnime::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 100,
            'results' => array_map(fn (int $id) => $this->jikanModel(TopAnimeListItem::class, [
                'malId' => $id, 'rank' => $id, 'title' => "Top {$id}", 'url' => "https://myanimelist.net/anime/{$id}",
                'images' => CommonImageResource::factory("https://cdn.myanimelist.net/images/anime/1/{$id}.jpg"),
                'type' => 'TV', 'episodes' => 12, 'startDate' => 'Apr 1998', 'endDate' => null, 'members' => 1000 - $id, 'score' => 9 - $id / 100,
            ]), $ids),
        ]);
    }

    /** @param  int[]  $ids one page of a search of MyAnimeList: the title is `Found {id}` */
    protected function jikanSearch(array $ids, bool $hasNextPage = false): AnimeSearch
    {
        return $this->jikanModel(AnimeSearch::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 1,
            'results' => array_map(fn (int $id) => $this->jikanModel(AnimeSearchListItem::class, [
                'malId' => $id, 'url' => "https://myanimelist.net/anime/{$id}", 'title' => "Found {$id}", 'airing' => false,
                'images' => CommonImageResource::factory("https://cdn.myanimelist.net/images/anime/1/{$id}.jpg"),
                'synopsis' => 'A short synopsis...', 'type' => 'TV', 'episodes' => 3, 'score' => 7.5, 'rated' => 'PG',
                'startDate' => new \DateTimeImmutable('1998-04-03'), 'endDate' => null, 'members' => 50,
            ]), $ids),
        ]);
    }

    /** A Jikan model built without its parser: `$properties` are set by name, private ones included. */
    protected function jikanModel(string $class, array $properties): object
    {
        $reflection = new \ReflectionClass($class);
        $model = $reflection->newInstanceWithoutConstructor();
        foreach ($properties as $name => $value) {
            for ($owner = $reflection; ! $owner->hasProperty($name); $owner = $owner->getParentClass());
            $owner->getProperty($name)->setValue($model, $value);
        }

        return $model;
    }

    /** @param  int[]  $numbers the episodes of one MyAnimeList page */
    protected function jikanEpisodes(array $numbers, int $lastPage = 1): Episodes
    {
        return $this->jikanModel(Episodes::class, [
            'lastVisiblePage' => $lastPage,
            'hasNextPage' => false,
            'results' => array_map(fn (int $n) => $this->jikanModel(EpisodeListItem::class, [
                'malId' => $n, 'url' => null, 'title' => "Episode {$n}", 'titleJapanese' => null, 'titleRomanji' => null,
                'aired' => null, 'score' => 4.5, 'filler' => $n % 2 === 0, 'recap' => false, 'forumUrl' => null,
            ]), $numbers),
        ]);
    }

    protected function jikanEpisode(int $number, ?string $synopsis): AnimeEpisode
    {
        return $this->jikanModel(AnimeEpisode::class, [
            'malId' => $number, 'url' => null, 'title' => "Episode {$number}", 'titleJapanese' => null, 'titleRomanji' => null,
            'duration' => null, 'aired' => null, 'filler' => false, 'recap' => false, 'synopsis' => $synopsis,
        ]);
    }

    /** @param  array<int, array{name: string, role: string, voices?: array<int, array{string, string}>}>  $characters mal_id => character; a voice is [name, language] */
    protected function jikanCharacters(array $characters): AnimeCharactersAndStaff
    {
        $images = ['jpg' => ['image_url' => 'https://example.test/c.jpg']];

        return $this->jikanModel(AnimeCharactersAndStaff::class, [
            'staff' => [],
            'characters' => array_map(fn (int $id, array $c) => $this->jikanModel(CharacterListItem::class, [
                'character' => $this->jikanModel(CharacterMeta::class, ['malId' => $id, 'url' => "https://example.test/character/{$id}", 'images' => $images, 'name' => $c['name']]),
                'role' => $c['role'],
                'favorites' => 100 - $id,
                'voiceActors' => array_map(fn (array $voice, int $i) => $this->jikanModel(VoiceActor::class, [
                    'person' => $this->jikanModel(PersonMeta::class, ['malId' => $id * 10 + $i, 'url' => 'https://example.test/person', 'images' => $images, 'name' => $voice[0]]),
                    'language' => $voice[1],
                ]), $c['voices'] ?? [], array_keys($c['voices'] ?? [])),
            ]), array_keys($characters), $characters),
        ]);
    }

    /** The global id Lighthouse gives a `Type` with the key $id (the MyAnimeList number; `anime-1` for a Genre). */
    protected function gid(string $type, int|string $id): string
    {
        return base64_encode("{$type}:{$id}");
    }

    protected function jikanAnime(int $id, string $title): JikanAnime
    {
        $parser = \Mockery::mock(AnimeParser::class)->shouldIgnoreMissing();
        $parser->shouldReceive('getId')->andReturn($id);
        $parser->shouldReceive('getURL')->andReturn("https://myanimelist.net/anime/{$id}");
        $parser->shouldReceive('getTitle')->andReturn($title);
        $parser->shouldReceive('getAired')->andReturn(new DateRange('Apr 3, 1998 to Apr 24, 1999'));

        return JikanAnime::fromParser($parser);
    }

    /** @return int the number of MongoDB queries $work ran */
    protected function countMongoQueries(callable $work): int
    {
        $connection = DB::connection('mongodb');
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        try {
            $work();

            return count($connection->getQueryLog());
        } finally {
            $connection->disableQueryLog();
        }
    }
}
