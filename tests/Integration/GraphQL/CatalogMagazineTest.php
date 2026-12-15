<?php

namespace Tests\Integration\GraphQL;

use App\Models\Magazine;
use App\Models\Manga;
use Illuminate\Support\Facades\Cache;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCatalogMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Magazine: its fields, its mangas, `magazines`, `magazine(by)`, `node` and the magazines a manga is serialized in. */
class CatalogMagazineTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCatalogMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Manga::class, Magazine::class];
        Cache::flush();
    }

    private function magazine(int $id, string $name, array $extra = []): Magazine
    {
        return Magazine::factory()->createOne(['mal_id' => $id, 'name' => $name, 'createdAt' => now(), 'modifiedAt' => now(), 'summary_only' => false, ...$extra]);
    }

    public function test_a_magazine_the_base_does_not_have_is_read_from_its_page(): void
    {
        $this->givenMyAnimeListCatalog(['magazine:83:1' => $this->jikanMagazine(83, 'Weekly Shounen Jump', [1])]);

        $query = '{ magazine(by: {malId: 83}) { id malId name url mangaCount } }';
        $expected = ['data' => ['magazine' => ['id' => $this->gid('Magazine', 83), 'malId' => 83, 'name' => 'Weekly Shounen Jump', 'url' => 'https://myanimelist.net/manga/magazine/83', 'mangaCount' => null]]];
        $this->graphQL($query)->assertExactJson($expected);
        $this->graphQL($query)->assertExactJson($expected);

        $this->assertSame(['magazine:83:1'], $this->requested);
        $this->assertFalse(Magazine::where('mal_id', 83)->sole()->summary_only);
    }

    public function test_a_magazine_of_the_list_answers_its_count_without_its_page(): void
    {
        $this->givenMyAnimeListCatalog(['magazines' => $this->jikanMagazines([83 => 'Jump'])]);
        $this->graphQL('{ magazines { edges { node { malId } } } }')->assertJsonMissingPath('errors');
        $this->requested = [];

        $this->graphQL('{ magazine(by: {malId: 83}) { name url mangaCount } }')
            ->assertExactJson(['data' => ['magazine' => ['name' => 'Jump', 'url' => 'https://myanimelist.net/manga/magazine/83', 'mangaCount' => 830]]]);
        $this->assertSame([], $this->requested);
    }

    public function test_magazine_by_global_id_node_and_not_found(): void
    {
        $this->givenMyAnimeListCatalog(['magazine:5:1' => $this->jikanMagazine(5, 'Ribon')]);

        $this->graphQL('query ($id: ID!) { magazine(by: {id: $id}) { name } node(id: $id) { __typename id ... on Magazine { name } } }', ['id' => $this->gid('Magazine', 5)])
            ->assertExactJson(['data' => [
                'magazine' => ['name' => 'Ribon'],
                'node' => ['__typename' => 'Magazine', 'id' => $this->gid('Magazine', 5), 'name' => 'Ribon'],
            ]]);

        foreach ([['malId: 404'], ['id: "'.$this->gid('Company', 5).'"']] as [$by]) {
            $this->graphQL("{ magazine(by: {{$by}}) { name } }")
                ->assertJsonPath('data.magazine', null)
                ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
                ->assertJsonPath('errors.0.extensions.retryable', false);
        }
        $this->graphQL('{ magazine(by: {}) { name } }')
            ->assertJsonPath('errors.0.extensions.validation', ['by.id' => ['Give exactly one of `id` or `malId`.']]);
    }

    public function test_the_mangas_of_a_magazine_are_paged_by_the_hundreds_of_myanimelist(): void
    {
        $page1 = range(1, 100);
        $this->givenMyAnimeListCatalog([
            'magazine:83:1' => $this->jikanMagazine(83, 'Jump', $page1, hasNextPage: true),
            'magazine:83:2' => $this->jikanMagazine(83, 'Jump', [101, 102]),
        ]);
        $this->magazine(83, 'Jump');

        $mangas = fn (int $first, ?string $after) => $this->graphQL(
            'query ($first: Int, $after: String) { magazine(by: {malId: 83}) { mangas(first: $first, after: $after) { totalCount pageInfo { hasNextPage endCursor } edges { node { malId title } } } } }',
            ['first' => $first, 'after' => $after],
        )->assertJsonMissingPath('errors')->json('data.magazine.mangas');

        $first = $mangas(98, null);
        $this->assertCount(98, $first['edges']);
        $this->assertNull($first['totalCount']);
        $this->assertTrue($first['pageInfo']['hasNextPage']);

        // a window across the two pages
        $second = $mangas(5, $first['pageInfo']['endCursor']);
        $this->assertSame([99, 100, 101, 102], array_column(array_column($second['edges'], 'node'), 'malId'));
        $this->assertSame('Manga 101', $second['edges'][2]['node']['title']);
        $this->assertFalse($second['pageInfo']['hasNextPage']);
        $this->assertSame(102, $second['totalCount']);

        $this->assertSame(['magazine:83:1', 'magazine:83:2'], $this->requested);
        $this->assertTrue(Manga::where('mal_id', 101)->sole()->summary_only);
    }

    public function test_the_mangas_of_a_magazine_fall_back_to_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->magazine(9, 'Local');
        Manga::factory()->createOne(['mal_id' => 1, 'title' => 'Serialized', 'serializations' => [['mal_id' => 9, 'type' => 'manga', 'name' => 'Local', 'url' => 'u']]]);
        Manga::factory()->createOne(['mal_id' => 2, 'title' => 'Elsewhere', 'serializations' => [['mal_id' => 3, 'type' => 'manga', 'name' => 'Other', 'url' => 'u']]]);

        $this->graphQL('{ magazine(by: {malId: 9}) { mangas { edges { node { title } } } } }')
            ->assertExactJson(['data' => ['magazine' => ['mangas' => ['edges' => [['node' => ['title' => 'Serialized']]]]]]]);
    }

    public function test_magazines_without_arguments_is_the_list_of_myanimelist(): void
    {
        $this->givenMyAnimeListCatalog(['magazines' => $this->jikanMagazines([3 => 'Zeta', 1 => 'Alpha'])]);

        $this->graphQL('{ magazines { totalCount edges { node { malId name url mangaCount } } } }')
            ->assertExactJson(['data' => ['magazines' => ['totalCount' => 2, 'edges' => [
                ['node' => ['malId' => 3, 'name' => 'Zeta', 'url' => 'https://myanimelist.net/manga/magazine/3', 'mangaCount' => 30]],
                ['node' => ['malId' => 1, 'name' => 'Alpha', 'url' => 'https://myanimelist.net/manga/magazine/1', 'mangaCount' => 10]],
            ]]]]);
        $this->assertSame(['magazines'], $this->requested);
    }

    public function test_magazines_with_a_letter_or_an_order_reads_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->magazine(3, 'Zeta', ['count' => 1]);
        $this->magazine(1, 'Alpha', ['count' => 2]);
        $this->magazine(2, 'Alto', ['count' => 3]);
        $names = fn (string $arguments) => array_column(array_column($this->graphQL("{ magazines({$arguments}) { edges { node { name } } } }")->assertJsonMissingPath('errors')->json('data.magazines.edges'), 'node'), 'name');

        $this->assertSame(['Alpha', 'Alto'], $names('letter: "A"'));
        $this->assertSame(['Alto', 'Alpha', 'Zeta'], $names('orderBy: COUNT, sort: DESC'));
        $this->assertSame(['Alpha', 'Alto', 'Zeta'], $names('orderBy: NAME'));
        $this->assertSame(['Zeta'], $names('orderBy: MAL_ID, sort: DESC, first: 1'));
        $this->assertSame([], $this->requested);
    }

    public function test_the_magazines_a_manga_is_serialized_in_hydrate_in_one_batch(): void
    {
        $this->givenMyAnimeListCatalog(['magazine:7:1' => $this->jikanMagazine(7, 'Seven'), 'magazine:8:1' => $this->jikanMagazine(8, 'Eight')]);
        Manga::factory()->createOne([
            'mal_id' => 1, 'title' => 'Serialized', 'createdAt' => now(), 'modifiedAt' => now(), 'summary_only' => false,
            'serializations' => [
                ['mal_id' => 7, 'type' => 'manga', 'name' => 'Seven', 'url' => 'https://myanimelist.net/manga/magazine/7'],
                ['mal_id' => 8, 'type' => 'manga', 'name' => 'Eight', 'url' => 'https://myanimelist.net/manga/magazine/8'],
            ],
        ]);

        $this->graphQL('{ manga(by: {malId: 1}) { serializations { id name url } } }')
            ->assertJsonPath('data.manga.serializations.*.name', ['Seven', 'Eight']);
        $this->assertSame([], $this->requested);

        $this->graphQL('{ manga(by: {malId: 1}) { serializations { mangaCount } } }')->assertJsonMissingPath('errors');
        $this->assertEqualsCanonicalizing(['magazine:7:1', 'magazine:8:1'], $this->requested);
    }

    public function test_entities_resolves_a_magazine_by_either_key(): void
    {
        $this->magazine(4, 'Stored four', ['summary_only' => false, 'modifiedAt' => now()]);

        $this->graphQL('query ($representations: [_Any!]!) { _entities(representations: $representations) { ... on Magazine { id name } } }', ['representations' => [
            ['__typename' => 'Magazine', 'malId' => 4],
            ['__typename' => 'Magazine', 'id' => $this->gid('Magazine', 4)],
            ['__typename' => 'Magazine', 'id' => 'not an id'],
        ]])->assertExactJson(['data' => ['_entities' => [
            ['id' => $this->gid('Magazine', 4), 'name' => 'Stored four'],
            ['id' => $this->gid('Magazine', 4), 'name' => 'Stored four'],
            null,
        ]]]);
    }
}
