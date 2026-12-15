<?php

namespace App\GraphQL\Support;

use App\GraphQL\Exceptions\CatalogNotFoundException;
use App\Models\CachedDocument;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Genre\AnimeGenresRequest;
use Jikan\Request\Genre\MangaGenresRequest;
use Nuwave\Lighthouse\Execution\BatchLoader\BatchLoaderRegistry;

/**
 * The genres of one media (`anime`, `manga`) as MyAnimeList lists them: one document (`catalog_feeds`, `genres:{media}`),
 * read once per request. A `Genre` is an array: `id` (`anime-1`), `media`, `mal_id`, `kind`, `name`, `url`, `count`.
 */
final class GenreCatalog
{
    /** The groups of the list, with the GraphQL kind each one stands for. */
    private const GROUPS = [
        'genres' => 'GENRE',
        'explicit_genres' => 'EXPLICIT',
        'themes' => 'THEME',
        'demographics' => 'DEMOGRAPHIC',
    ];

    private ?CachedDocument $document = null;

    private function __construct(private readonly string $media) {}

    public static function of(string $media): self
    {
        return BatchLoaderRegistry::instance(['genre-catalog', $media], fn (): self => new self($media));
    }

    /**
     * @param  ?string  $group  `genres`, `explicit_genres`, `themes` or `demographics`; every group without it
     * @return list<array<string, mixed>>
     *
     * @throws CatalogNotFoundException MyAnimeList is unavailable and there is no copy
     */
    public function genres(?string $group = null): array
    {
        $this->document ??= CachedDocument::resolve('catalog_feeds', CachedDocument::key('genres', $this->media), fn (MalClient $jikan) => $this->media === 'anime'
            ? $jikan->getAnimeGenres(new AnimeGenresRequest)
            : $jikan->getMangaGenres(new MangaGenresRequest), ttlSeconds: config('jikan.feed_ttl'));

        $genres = [];
        foreach (self::GROUPS as $attribute => $kind) {
            foreach ($group === null || $group === $attribute ? ($this->document->{$attribute} ?? []) : [] as $genre) {
                $genres[] = [...$genre, 'id' => "{$this->media}-{$genre['mal_id']}", 'media' => $this->media, 'kind' => $kind];
            }
        }

        return $genres;
    }

    /** @return ?array<string, mixed> null when MyAnimeList lists no such genre */
    public function find(int $malId): ?array
    {
        foreach ($this->genres() as $genre) {
            if ($genre['mal_id'] === $malId) {
                return $genre;
            }
        }

        return null;
    }
}
