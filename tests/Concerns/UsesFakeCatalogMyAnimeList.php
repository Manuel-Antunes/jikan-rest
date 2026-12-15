<?php

namespace Tests\Concerns;

use Jikan\Exception\BadResponseException;
use Jikan\Model\Common\AnimeCard;
use Jikan\Model\Common\MangaCard;
use Jikan\Model\Common\Title;
use Jikan\Model\Common\Url;
use Jikan\Model\Genre\AnimeGenre;
use Jikan\Model\Genre\AnimeGenreList;
use Jikan\Model\Genre\AnimeGenreListItem;
use Jikan\Model\Genre\MangaGenre;
use Jikan\Model\Genre\MangaGenreList;
use Jikan\Model\Genre\MangaGenreListItem;
use Jikan\Model\Magazine\Magazine as JikanMagazine;
use Jikan\Model\Magazine\MagazineList;
use Jikan\Model\Magazine\MagazineListItem;
use Jikan\Model\Producer\Producer as JikanProducer;
use Jikan\Model\Producer\ProducerAnime;
use Jikan\Model\Producer\ProducerList;
use Jikan\Model\Producer\ProducerListItem;
use Jikan\Model\Resource\CommonImageResource\CommonImageResource;
use Jikan\Model\Resource\WrapImageResource\WrapImageResource;
use Jikan\Model\Schedule\Schedule;
use Jikan\Model\Seasonal\Seasonal;
use Jikan\Model\Seasonal\SeasonalAnime;
use Jikan\Model\SeasonList\SeasonArchive;
use Jikan\Model\SeasonList\SeasonListItem;
use Jikan\MyAnimeList\MalClient;

/**
 * MyAnimeList answers the catalog (companies, magazines, genres, seasons, the schedule) from memory, never the network.
 * Builds on UsesFakeMyAnimeList, whose jikanModel() and countMongoQueries() it uses.
 */
trait UsesFakeCatalogMyAnimeList
{
    use UsesFakeMyAnimeList;

    /**
     * The keys are `producer:{id}:{page}`, `producers`, `magazine:{id}:{page}`, `magazines`, `anime-genre:{id}:{page}`,
     * `manga-genre:{id}:{page}`, `anime-genres`, `manga-genres`, `season:{year}:{season}`, `season-list` and `schedule`;
     * the value is what the Jikan client returns, or a Throwable to throw. Any other request is a 404. What was asked
     * lands in `$this->requested`.
     *
     * @param  array<string, mixed>  $answers
     */
    protected function givenMyAnimeListCatalog(array $answers): void
    {
        $client = \Mockery::mock(MalClient::class);
        $paged = ['getProducer' => 'producer', 'getMagazine' => 'magazine', 'getAnimeGenre' => 'anime-genre', 'getMangaGenre' => 'manga-genre'];
        foreach ($paged as $method => $name) {
            $client->shouldReceive($method)->andReturnUsing(fn ($request) => $this->answered($answers, "{$name}:{$request->getId()}:{$request->getPage()}"));
        }
        foreach (['getProducers' => 'producers', 'getMagazines' => 'magazines', 'getAnimeGenres' => 'anime-genres', 'getMangaGenres' => 'manga-genres', 'getSeasonList' => 'season-list', 'getSchedule' => 'schedule'] as $method => $key) {
            $client->shouldReceive($method)->andReturnUsing(fn () => $this->answered($answers, $key));
        }
        $client->shouldReceive('getSeasonal')->andReturnUsing(fn ($request) => $this->answered($answers, "season:{$request->getYear()}:{$request->getSeason()}"));
        $this->app->instance('JikanParser', $client);
    }

    /** @param  int[]  $ids  the title of an anime is `Anime {id}` */
    protected function jikanAnimeCards(array $ids, string $class = AnimeCard::class): array
    {
        return array_map(fn (int $id) => $this->jikanModel($class, [
            'malId' => $id, 'url' => "https://myanimelist.net/anime/{$id}", 'title' => "Anime {$id}",
            'images' => CommonImageResource::factory("https://cdn.myanimelist.net/images/anime/1/{$id}.jpg"),
            'synopsis' => 'A synopsis.', 'type' => 'TV', 'episodes' => 12, 'members' => 1000 - $id, 'score' => 7.5,
            'genres' => [], 'explicitGenres' => [], 'themes' => [], 'demographics' => [], 'producers' => [], 'source' => 'Manga', 'r18' => false, 'kids' => false,
        ]), $ids);
    }

    /** @param  int[]  $ids  the title of a manga is `Manga {id}` */
    protected function jikanMangaCards(array $ids): array
    {
        return array_map(fn (int $id) => $this->jikanModel(MangaCard::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/manga/{$id}", 'title' => "Manga {$id}",
            'images' => CommonImageResource::factory("https://cdn.myanimelist.net/images/manga/1/{$id}.jpg"),
            'synopsis' => 'A synopsis.', 'type' => 'Manga', 'volumes' => 3, 'members' => 1000 - $id, 'score' => 7.5,
            'genres' => [], 'explicitGenres' => [], 'themes' => [], 'demographics' => [], 'authors' => [], 'serialization' => [],
        ]), $ids);
    }

    /** @param  int[]  $animeIds */
    protected function jikanProducer(int $id, string $name, array $animeIds = [], int $count = 0): JikanProducer
    {
        return $this->jikanModel(JikanProducer::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/anime/producer/{$id}", 'name' => $name,
            'images' => WrapImageResource::factory("https://cdn.myanimelist.net/images/company/{$id}.png"),
            'titles' => [new Title(Title::TYPE_DEFAULT, $name), new Title(Title::TYPE_SYNONYM, "{$name} Inc.")],
            'established' => new \DateTimeImmutable('1979-06-01'), 'favorites' => 99, 'about' => "About {$name}.",
            'externalLinks' => [new Url('Official Site', "https://example.test/{$id}")],
            'count' => $count ?: count($animeIds),
            'results' => $this->jikanAnimeCards($animeIds, ProducerAnime::class),
            'hasNextPage' => false, 'lastVisiblePage' => 1,
        ]);
    }

    /** @param  array<int, string>  $companies mal_id => name */
    protected function jikanProducers(array $companies): ProducerList
    {
        return $this->jikanModel(ProducerList::class, ['producers' => array_map(
            fn (int $id, string $name) => $this->jikanModel(ProducerListItem::class, ['malId' => $id, 'name' => $name, 'url' => "https://myanimelist.net/anime/producer/{$id}", 'count' => $id * 10]),
            array_keys($companies), $companies,
        )]);
    }

    /** @param  int[]  $mangaIds */
    protected function jikanMagazine(int $id, string $name, array $mangaIds = [], bool $hasNextPage = false): JikanMagazine
    {
        return $this->jikanModel(JikanMagazine::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/manga/magazine/{$id}", 'name' => $name,
            'results' => array_map(fn ($card) => $card, $this->jikanMangaCards($mangaIds)),
            'hasNextPage' => $hasNextPage, 'lastVisiblePage' => $hasNextPage ? 2 : 1,
        ]);
    }

    /** @param  array<int, string>  $magazines mal_id => name */
    protected function jikanMagazines(array $magazines): MagazineList
    {
        return $this->jikanModel(MagazineList::class, ['magazines' => array_map(
            fn (int $id, string $name) => $this->jikanModel(MagazineListItem::class, ['malId' => $id, 'name' => $name, 'url' => "https://myanimelist.net/manga/magazine/{$id}", 'count' => $id * 10]),
            array_keys($magazines), $magazines,
        )]);
    }

    /** @param  int[]  $animeIds */
    protected function jikanAnimeGenre(int $id, string $name, array $animeIds, bool $hasNextPage = false): AnimeGenre
    {
        return $this->jikanModel(AnimeGenre::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/anime/genre/{$id}", 'name' => $name, 'count' => 5000, 'description' => '',
            'results' => $this->jikanAnimeCards($animeIds), 'hasNextPage' => $hasNextPage, 'lastVisiblePage' => $hasNextPage ? 2 : 1,
        ]);
    }

    /** @param  int[]  $mangaIds */
    protected function jikanMangaGenre(int $id, string $name, array $mangaIds): MangaGenre
    {
        return $this->jikanModel(MangaGenre::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/manga/genre/{$id}", 'name' => $name, 'count' => 6000, 'description' => '',
            'results' => $this->jikanMangaCards($mangaIds), 'hasNextPage' => false, 'lastVisiblePage' => 1,
        ]);
    }

    /**
     * @param  array<string, array<int, string>>  $groups  `genres`, `explicit_genres`, `themes`, `demographics`: mal_id => name
     */
    protected function jikanGenreList(string $media, array $groups): AnimeGenreList|MangaGenreList
    {
        [$list, $item] = $media === 'anime' ? [AnimeGenreList::class, AnimeGenreListItem::class] : [MangaGenreList::class, MangaGenreListItem::class];
        $items = fn (string $group) => array_map(
            fn (int $id, string $name) => $this->jikanModel($item, ['malId' => $id, 'name' => $name, 'url' => "https://myanimelist.net/{$media}/genre/{$id}", 'count' => $id * 100]),
            array_keys($groups[$group] ?? []), $groups[$group] ?? [],
        );

        return $this->jikanModel($list, ['genres' => $items('genres'), 'explicitGenres' => $items('explicit_genres'), 'themes' => $items('themes'), 'demographics' => $items('demographics')]);
    }

    /** @param  int[]  $ids */
    protected function jikanSeasonal(array $ids): Seasonal
    {
        return $this->jikanModel(Seasonal::class, ['seasonName' => 'Winter', 'seasonYear' => 2024, 'anime' => $this->jikanAnimeCards($ids, SeasonalAnime::class)]);
    }

    /** @param  array<string, int[]>  $days  `monday`... `unknown` => anime ids */
    protected function jikanSchedule(array $days): Schedule
    {
        $schedule = new Schedule;
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'other', 'unknown'] as $day) {
            $schedule->{$day} = $this->jikanAnimeCards($days[$day] ?? []);
        }

        return $schedule;
    }

    /** @param  array<int, string[]>  $years year => seasons, as MyAnimeList lists them */
    protected function jikanSeasonArchive(array $years): SeasonArchive
    {
        return $this->jikanModel(SeasonArchive::class, ['results' => array_map(
            fn (int $year, array $seasons) => $this->jikanModel(SeasonListItem::class, ['year' => $year, 'seasons' => $seasons]),
            array_keys($years), $years,
        )]);
    }

    protected function notFound(): BadResponseException
    {
        return new BadResponseException('Not found', 404);
    }
}
