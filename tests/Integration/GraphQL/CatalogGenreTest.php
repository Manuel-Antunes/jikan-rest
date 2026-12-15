<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\Manga;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCatalogMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Genre: `genres`, its fields (also through `node`), and its works. */
class CatalogGenreTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCatalogMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class, Manga::class];
        Cache::flush();
    }

    private function givenGenreLists(): void
    {
        $this->givenMyAnimeListCatalog([
            'anime-genres' => $this->jikanGenreList('anime', ['genres' => [1 => 'Action', 2 => 'Adventure'], 'explicit_genres' => [9 => 'Ecchi'], 'themes' => [18 => 'Mecha'], 'demographics' => [27 => 'Shounen']]),
            'manga-genres' => $this->jikanGenreList('manga', ['genres' => [1 => 'Action'], 'demographics' => [27 => 'Shounen']]),
        ]);
    }

    public function test_genres_lists_the_genres_of_a_media_with_the_media_in_the_id(): void
    {
        $this->givenGenreLists();

        $this->graphQL('{ genres(media: ANIME) { id malId name url kind media count } }')
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => ['genres' => [
                ['id' => $this->gid('Genre', 'anime-1'), 'malId' => 1, 'name' => 'Action', 'url' => 'https://myanimelist.net/anime/genre/1', 'kind' => 'GENRE', 'media' => 'ANIME', 'count' => 100],
                ['id' => $this->gid('Genre', 'anime-2'), 'malId' => 2, 'name' => 'Adventure', 'url' => 'https://myanimelist.net/anime/genre/2', 'kind' => 'GENRE', 'media' => 'ANIME', 'count' => 200],
                ['id' => $this->gid('Genre', 'anime-9'), 'malId' => 9, 'name' => 'Ecchi', 'url' => 'https://myanimelist.net/anime/genre/9', 'kind' => 'EXPLICIT', 'media' => 'ANIME', 'count' => 900],
                ['id' => $this->gid('Genre', 'anime-18'), 'malId' => 18, 'name' => 'Mecha', 'url' => 'https://myanimelist.net/anime/genre/18', 'kind' => 'THEME', 'media' => 'ANIME', 'count' => 1800],
                ['id' => $this->gid('Genre', 'anime-27'), 'malId' => 27, 'name' => 'Shounen', 'url' => 'https://myanimelist.net/anime/genre/27', 'kind' => 'DEMOGRAPHIC', 'media' => 'ANIME', 'count' => 2700],
            ]]]);
        $this->graphQL('{ genres(media: MANGA) { id kind media } }')
            ->assertJsonPath('data.genres.*.id', [$this->gid('Genre', 'manga-1'), $this->gid('Genre', 'manga-27')])
            ->assertJsonPath('data.genres.*.media', ['MANGA', 'MANGA']);
        $this->assertSame(['anime-genres', 'manga-genres'], $this->requested);
    }

    public function test_the_filter_keeps_one_group(): void
    {
        $this->givenGenreLists();

        foreach (['GENRES' => ['Action', 'Adventure'], 'EXPLICIT_GENRES' => ['Ecchi'], 'THEMES' => ['Mecha'], 'DEMOGRAPHICS' => ['Shounen']] as $filter => $names) {
            $this->graphQL("{ genres(media: ANIME, filter: {$filter}) { name } }")->assertJsonPath('data.genres.*.name', $names);
        }
        $this->assertSame(['anime-genres'], $this->requested); // one document for the four
    }

    public function test_genres_is_retryable_when_myanimelist_is_down_and_there_is_no_copy(): void
    {
        $this->givenMyAnimeListCatalog(['anime-genres' => new BadResponseException('Unavailable', 503)]);

        $this->graphQL('{ genres(media: ANIME) { id } }')
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', true);
    }

    public function test_node_loads_the_name_url_kind_and_count_of_a_genre(): void
    {
        $this->givenGenreLists();

        $this->graphQL('query ($ids: [ID!]!) { nodes(ids: $ids) { __typename id ... on Genre { malId media name url kind count } } }', ['ids' => [
            $this->gid('Genre', 'anime-18'), $this->gid('Genre', 'manga-27'), $this->gid('Genre', 'anime-27'),
        ]])->assertJsonMissingPath('errors')->assertExactJson(['data' => ['nodes' => [
            ['__typename' => 'Genre', 'id' => $this->gid('Genre', 'anime-18'), 'malId' => 18, 'media' => 'ANIME', 'name' => 'Mecha', 'url' => 'https://myanimelist.net/anime/genre/18', 'kind' => 'THEME', 'count' => 1800],
            ['__typename' => 'Genre', 'id' => $this->gid('Genre', 'manga-27'), 'malId' => 27, 'media' => 'MANGA', 'name' => 'Shounen', 'url' => 'https://myanimelist.net/manga/genre/27', 'kind' => 'DEMOGRAPHIC', 'count' => 2700],
            ['__typename' => 'Genre', 'id' => $this->gid('Genre', 'anime-27'), 'malId' => 27, 'media' => 'ANIME', 'name' => 'Shounen', 'url' => 'https://myanimelist.net/anime/genre/27', 'kind' => 'DEMOGRAPHIC', 'count' => 2700],
        ]]]);
        // the list of each media is read once, however many genres and fields ask
        $this->assertSame(['anime-genres', 'manga-genres'], $this->requested);
    }

    public function test_node_of_an_id_the_list_does_not_have_is_not_found_but_the_id_alone_needs_no_list(): void
    {
        $this->givenGenreLists();

        $this->graphQL('{ node(id: "'.$this->gid('Genre', 'anime-9999').'") { id } }')
            ->assertExactJson(['data' => ['node' => ['id' => $this->gid('Genre', 'anime-9999')]]]);
        $this->assertSame([], $this->requested);

        $this->graphQL('{ node(id: "'.$this->gid('Genre', 'anime-9999').'") { ... on Genre { name } } }')
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false);
    }

    public function test_a_genre_a_work_cites_answers_what_it_carries_without_the_list(): void
    {
        $this->givenGenreLists();
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'Cited', 'createdAt' => now(), 'modifiedAt' => now(), 'summary_only' => false,
            'genres' => [['mal_id' => 1, 'type' => 'anime', 'name' => 'Action', 'url' => 'https://myanimelist.net/anime/genre/1']], 'explicit_genres' => [], 'themes' => [], 'demographics' => []]);

        $this->graphQL('{ anime(by: {malId: 1}) { genres { id name url kind media count } } }')
            ->assertExactJson(['data' => ['anime' => ['genres' => [
                ['id' => $this->gid('Genre', 'anime-1'), 'name' => 'Action', 'url' => 'https://myanimelist.net/anime/genre/1', 'kind' => 'GENRE', 'media' => 'ANIME', 'count' => null],
            ]]]]);
        $this->assertSame([], $this->requested);
    }

    public function test_the_works_of_a_genre_are_the_pages_of_myanimelist_for_its_media(): void
    {
        $this->givenMyAnimeListCatalog([
            'anime-genre:1:1' => $this->jikanAnimeGenre(1, 'Action', [3, 1, 2], hasNextPage: true),
            'manga-genre:1:1' => $this->jikanMangaGenre(1, 'Action', [30, 10]),
        ]);

        $this->graphQL('query ($anime: ID!, $manga: ID!) { anime: node(id: $anime) { ... on Genre { works(first: 2) { totalCount pageInfo { hasNextPage } edges { node { __typename malId title } } } } } manga: node(id: $manga) { ... on Genre { works { edges { node { __typename malId title } } } } } }', [
            'anime' => $this->gid('Genre', 'anime-1'), 'manga' => $this->gid('Genre', 'manga-1'),
        ])->assertJsonMissingPath('errors')->assertExactJson(['data' => [
            'anime' => ['works' => ['totalCount' => null, 'pageInfo' => ['hasNextPage' => true], 'edges' => [
                ['node' => ['__typename' => 'Anime', 'malId' => 3, 'title' => 'Anime 3']],
                ['node' => ['__typename' => 'Anime', 'malId' => 1, 'title' => 'Anime 1']],
            ]]],
            'manga' => ['works' => ['edges' => [
                ['node' => ['__typename' => 'Manga', 'malId' => 30, 'title' => 'Manga 30']],
                ['node' => ['__typename' => 'Manga', 'malId' => 10, 'title' => 'Manga 10']],
            ]]],
        ]]);

        $this->assertEqualsCanonicalizing(['anime-genre:1:1', 'manga-genre:1:1'], $this->requested);
        $this->assertSame(1, Anime::where('mal_id', 3)->count());
        $this->assertSame(1, Manga::where('mal_id', 30)->count());
    }

    public function test_the_works_of_a_genre_fall_back_to_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog([]);
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'In the genre', 'members' => 5, 'genres' => [['mal_id' => 18]], 'themes' => [], 'demographics' => [], 'explicit_genres' => []]);
        Anime::factory()->createOne(['mal_id' => 2, 'title' => 'A theme', 'members' => 9, 'genres' => [], 'themes' => [['mal_id' => 18]], 'demographics' => [], 'explicit_genres' => []]);
        Anime::factory()->createOne(['mal_id' => 3, 'title' => 'Elsewhere', 'genres' => [['mal_id' => 4]], 'themes' => [], 'demographics' => [], 'explicit_genres' => []]);

        $this->graphQL('{ node(id: "'.$this->gid('Genre', 'anime-18').'") { ... on Genre { works { edges { node { ... on Anime { title } } } } } } }')
            ->assertExactJson(['data' => ['node' => ['works' => ['edges' => [['node' => ['title' => 'A theme']], ['node' => ['title' => 'In the genre']]]]]]]);
    }
}
