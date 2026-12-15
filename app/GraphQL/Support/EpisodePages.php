<?php

namespace App\GraphQL\Support;

use App\Support\AnimeDocuments;

/**
 * The episodes of one anime as MyAnimeList pages them (100 per page, `anime_episodes` documents), read by episode
 * number: asking for a window crawls only the pages that hold it, and page 1 says how many pages there are.
 */
final class EpisodePages
{
    public const PER_PAGE = 100;

    /** @var array<int, list<array<string, mixed>>> */
    private array $pages = [];

    private int $lastPage = 1;

    public function __construct(private readonly int $animeId) {}

    /**
     * The first `$count` episodes numbered `$from` or more.
     *
     * @return array{list<array<string, mixed>>, bool} the episodes, and whether there are more after them
     */
    public function forward(int $from, int $count): array
    {
        $episodes = [];
        $page = intdiv(max(1, $from) - 1, self::PER_PAGE) + 1;
        for (; count($episodes) < $count && $page <= $this->lastPage(); $page++) {
            $episodes = [...$episodes, ...array_filter($this->page($page), fn (array $e): bool => $e['mal_id'] >= $from)];
        }

        return [array_slice($episodes, 0, $count), count($episodes) > $count || $page <= $this->lastPage()];
    }

    /**
     * The last `$count` episodes numbered `$to` or less.
     *
     * @return array{list<array<string, mixed>>, bool} the episodes, and whether there are more before them
     */
    public function backward(int $to, int $count): array
    {
        $episodes = [];
        $page = min(intdiv(max(1, $to) - 1, self::PER_PAGE) + 1, $this->lastPage());
        for (; count($episodes) < $count && $page >= 1; $page--) {
            $episodes = [...array_filter($this->page($page), fn (array $e): bool => $e['mal_id'] <= $to), ...$episodes];
        }

        return [array_slice($episodes, max(0, count($episodes) - $count)), count($episodes) > $count || $page >= 1];
    }

    /** How many episodes the catalog holds: needs the last page, so it is asked only when selected. */
    public function total(): int
    {
        return ($this->lastPage() - 1) * self::PER_PAGE + count($this->page($this->lastPage()));
    }

    private function lastPage(): int
    {
        $this->page(1);

        return $this->lastPage;
    }

    /** @return list<array<string, mixed>> the episodes of a MyAnimeList page, none past the last one */
    private function page(int $number): array
    {
        if ($number !== 1 && $number > $this->lastPage()) {
            return [];
        }

        return $this->pages[$number] ??= $this->fetch($number);
    }

    private function fetch(int $number): array
    {
        $document = AnimeDocuments::episodes($this->animeId, $number);
        if ($number === 1) {
            $this->lastPage = max(1, (int) ($document->last_visible_page ?? 1));
        }

        // the anime id travels with the episode: its synopsis lives in a document of its own
        return array_map(fn (array $episode): array => [...$episode, 'anime_id' => $this->animeId], $document->results ?? []);
    }
}
