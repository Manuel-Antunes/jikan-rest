<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\Producers;
use Illuminate\Support\Facades\Cache;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeCatalogMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Company (a producer of MyAnimeList): its fields, its animes, `companies`, `company(by)`, `node` and the companies an anime cites. */
class CatalogCompanyTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeCatalogMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class, Producers::class];
        Cache::flush();
    }

    private function company(int $id, string $name, array $extra = []): Producers
    {
        return Producers::factory()->createOne(['mal_id' => $id, 'name' => $name, 'createdAt' => now(), 'modifiedAt' => now(), ...$extra]);
    }

    public function test_a_company_is_scraped_once_and_answers_every_field(): void
    {
        $this->givenMyAnimeListCatalog(['producer:1:1' => $this->jikanProducer(1, 'Pierrot', [10, 11])]);

        $query = '{ company(by: {malId: 1}) { id malId name url titles { type title } images { jpg { image } } favorites established about animeCount externalLinks { name url } } }';
        $expected = ['data' => ['company' => [
            'id' => $this->gid('Company', 1), 'malId' => 1, 'name' => 'Pierrot', 'url' => 'https://myanimelist.net/anime/producer/1',
            'titles' => [['type' => 'Default', 'title' => 'Pierrot'], ['type' => 'Synonym', 'title' => 'Pierrot Inc.']],
            'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/company/1.png']],
            'favorites' => 99, 'established' => '1979-06-01', 'about' => 'About Pierrot.', 'animeCount' => 2,
            'externalLinks' => [['name' => 'Official Site', 'url' => 'https://example.test/1']],
        ]]];
        $this->graphQL($query)->assertExactJson($expected);
        $this->graphQL($query)->assertExactJson($expected); // from the base

        $this->assertSame(['producer:1:1'], $this->requested);
        $this->assertFalse(Producers::where('mal_id', 1)->sole()->summary_only);
    }

    public function test_company_by_global_id_and_the_errors_of_a_key(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->company(5, 'Stored');

        $this->graphQL('query ($id: ID!) { company(by: {id: $id}) { malId name } }', ['id' => $this->gid('Company', 5)])
            ->assertExactJson(['data' => ['company' => ['malId' => 5, 'name' => 'Stored']]]);

        foreach ([$this->gid('Manga', 5), $this->gid('Company', 'x')] as $id) {
            $this->graphQL('query ($id: ID!) { company(by: {id: $id}) { malId } }', ['id' => $id])
                ->assertJsonPath('data.company', null)
                ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
                ->assertJsonPath('errors.0.extensions.retryable', false);
        }

        $this->graphQL('{ company(by: {}) { malId } }')
            ->assertJsonPath('errors.0.extensions.validation', ['by.id' => ['Give exactly one of `id` or `malId`.']]);
        $this->assertSame([], $this->requested);
    }

    public function test_an_unknown_company_is_not_found_and_remembered(): void
    {
        $this->givenMyAnimeListCatalog([]);

        foreach ([1, 2] as $_) {
            $this->graphQL('{ company(by: {malId: 999}) { malId } }')
                ->assertJsonPath('data.company', null)
                ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
                ->assertJsonPath('errors.0.extensions.retryable', false);
        }
        $this->assertSame(['producer:999:1'], $this->requested);
    }

    public function test_node_loads_a_company_by_its_global_id(): void
    {
        $this->givenMyAnimeListCatalog(['producer:2:1' => $this->jikanProducer(2, 'Madhouse', [10])]);

        $this->graphQL('{ node(id: "'.$this->gid('Company', 2).'") { __typename id ... on Company { name about animeCount } } }')
            ->assertExactJson(['data' => ['node' => ['__typename' => 'Company', 'id' => $this->gid('Company', 2), 'name' => 'Madhouse', 'about' => 'About Madhouse.', 'animeCount' => 1]]]);
        $this->assertSame(['producer:2:1'], $this->requested);
    }

    public function test_the_animes_of_a_company_are_the_page_of_myanimelist_stored_as_summaries(): void
    {
        $this->givenMyAnimeListCatalog(['producer:1:1' => $this->jikanProducer(1, 'Pierrot', [30, 10, 20])]);
        $this->company(1, 'Stored company');

        $query = '{ company(by: {malId: 1}) { animes(first: 2) { totalCount pageInfo { hasNextPage endCursor } edges { cursor node { malId title } } } } }';
        $first = $this->graphQL($query)->assertJsonMissingPath('errors')->json('data.company.animes');

        $this->assertSame([30, 10], array_column(array_column($first['edges'], 'node'), 'malId'));
        $this->assertSame(['Anime 30', 'Anime 10'], array_column(array_column($first['edges'], 'node'), 'title'));
        $this->assertTrue($first['pageInfo']['hasNextPage']);
        $this->assertSame(3, $first['totalCount']);

        $after = $first['pageInfo']['endCursor'];
        $this->graphQL('query ($after: String) { company(by: {malId: 1}) { animes(first: 2, after: $after) { pageInfo { hasNextPage } edges { node { malId } } } } }', ['after' => $after])
            ->assertExactJson(['data' => ['company' => ['animes' => ['pageInfo' => ['hasNextPage' => false], 'edges' => [['node' => ['malId' => 20]]]]]]]);

        // the page is one document, asked once; the animes are stored as summaries
        $this->assertSame(['producer:1:1'], $this->requested);
        $this->assertTrue(Anime::where('mal_id', 30)->sole()->summary_only);
    }

    public function test_the_animes_of_a_company_fall_back_to_the_local_catalog_when_myanimelist_has_no_page(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->company(1, 'Stored company');
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'Studio work', 'members' => 10, 'studios' => [['mal_id' => 1, 'type' => 'anime', 'name' => 'x', 'url' => 'u']]]);
        Anime::factory()->createOne(['mal_id' => 2, 'title' => 'Licensed work', 'members' => 20, 'studios' => [], 'producers' => [], 'licensors' => [['mal_id' => 1, 'type' => 'anime', 'name' => 'x', 'url' => 'u']]]);
        Anime::factory()->createOne(['mal_id' => 3, 'title' => 'Other work', 'studios' => [['mal_id' => 9, 'type' => 'anime', 'name' => 'y', 'url' => 'u']], 'producers' => [], 'licensors' => []]);

        $this->graphQL('{ company(by: {malId: 1}) { animes { totalCount edges { node { title } } } } }')
            ->assertExactJson(['data' => ['company' => ['animes' => ['totalCount' => null, 'edges' => [['node' => ['title' => 'Licensed work']], ['node' => ['title' => 'Studio work']]]]]]]);
    }

    public function test_companies_without_arguments_is_the_list_of_myanimelist(): void
    {
        $this->givenMyAnimeListCatalog(['producers' => $this->jikanProducers([3 => 'C', 1 => 'A', 2 => 'B'])]);

        $this->graphQL('{ companies(first: 2) { totalCount pageInfo { hasNextPage } edges { node { malId name url animeCount } } } }')
            ->assertExactJson(['data' => ['companies' => [
                'totalCount' => 3, 'pageInfo' => ['hasNextPage' => true],
                'edges' => [
                    ['node' => ['malId' => 3, 'name' => 'C', 'url' => 'https://myanimelist.net/anime/producer/3', 'animeCount' => 30]],
                    ['node' => ['malId' => 1, 'name' => 'A', 'url' => 'https://myanimelist.net/anime/producer/1', 'animeCount' => 10]],
                ],
            ]]]);

        // the summary is in the base: the second page is served from it, and nothing the list carries needs a scrape
        $this->graphQL('{ companies(first: 2, after: "'.base64_encode('offset:2').'") { edges { node { name } } } }')
            ->assertExactJson(['data' => ['companies' => ['edges' => [['node' => ['name' => 'B']]]]]]);
        $this->assertSame(['producers'], $this->requested);
        $this->assertTrue(Producers::where('mal_id', 3)->sole()->summary_only);
    }

    public function test_companies_with_letter_or_order_reads_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->company(1, 'Bones', ['titles' => [['type' => 'Default', 'title' => 'Bones']], 'count' => 5, 'favorites' => 1]);
        $this->company(2, 'Brain', ['titles' => [['type' => 'Default', 'title' => 'Brain']], 'count' => 9, 'favorites' => 3]);
        $this->company(3, 'Sunrise', ['titles' => [['type' => 'Default', 'title' => 'Sunrise']], 'count' => 7, 'favorites' => 2]);

        $names = fn (string $arguments) => array_column(array_column($this->graphQL("{ companies({$arguments}) { edges { node { name } } } }")->assertJsonMissingPath('errors')->json('data.companies.edges'), 'node'), 'name');

        $this->assertSame(['Bones', 'Brain'], $names('letter: "B"'));
        $this->assertSame(['Brain', 'Sunrise', 'Bones'], $names('orderBy: COUNT, sort: DESC'));
        $this->assertSame(['Bones', 'Sunrise', 'Brain'], $names('orderBy: FAVORITES'));
        $this->assertSame(['Sunrise', 'Brain', 'Bones'], $names('sort: DESC'));
        $this->assertSame(['Brain'], $names('letter: "B", orderBy: COUNT, sort: DESC, first: 1'));
        $this->graphQL('{ companies(letter: "B", first: 1) { totalCount pageInfo { hasNextPage } } }')
            ->assertExactJson(['data' => ['companies' => ['totalCount' => null, 'pageInfo' => ['hasNextPage' => true]]]]);
        $this->assertSame([], $this->requested);
    }

    public function test_companies_with_a_text_searches_the_local_catalog(): void
    {
        $this->givenMyAnimeListCatalog([]);
        $this->company(1, 'Bones', ['titles' => [['type' => 'Default', 'title' => 'Bones']]]);
        $this->company(2, 'Sunrise', ['titles' => [['type' => 'Default', 'title' => 'Sunrise']]]);

        $this->graphQL('{ companies(query: "Sunrise") { edges { node { malId } } } }')
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => ['companies' => ['edges' => [['node' => ['malId' => 2]]]]]]);
        $this->assertSame([], $this->requested);
    }

    public function test_the_companies_an_anime_cites_are_stubs_that_hydrate_in_one_batch(): void
    {
        $this->givenMyAnimeListCatalog([
            'producer:7:1' => $this->jikanProducer(7, 'Studio Seven'),
            'producer:8:1' => $this->jikanProducer(8, 'Studio Eight'),
        ]);
        Anime::factory()->createOne([
            'mal_id' => 1, 'title' => 'Cited', 'createdAt' => now(), 'modifiedAt' => now(), 'summary_only' => false,
            'studios' => [['mal_id' => 7, 'type' => 'anime', 'name' => 'Studio Seven', 'url' => 'https://myanimelist.net/anime/producer/7']],
            'producers' => [['mal_id' => 8, 'type' => 'anime', 'name' => 'Studio Eight', 'url' => 'https://myanimelist.net/anime/producer/8']],
            'licensors' => [],
        ]);

        // what the citation carries needs no scrape
        $this->graphQL('{ anime(by: {malId: 1}) { studios { id name url } licensors { id } } }')
            ->assertExactJson(['data' => ['anime' => [
                'studios' => [['id' => $this->gid('Company', 7), 'name' => 'Studio Seven', 'url' => 'https://myanimelist.net/anime/producer/7']],
                'licensors' => [],
            ]]]);
        $this->assertSame([], $this->requested);

        $this->graphQL('{ anime(by: {malId: 1}) { studios { about animeCount } producers { malId established } } }')
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => ['anime' => [
                'studios' => [['about' => 'About Studio Seven.', 'animeCount' => 0]],
                'producers' => [['malId' => 8, 'established' => '1979-06-01']],
            ]]]);
        $this->assertEqualsCanonicalizing(['producer:7:1', 'producer:8:1'], $this->requested);
    }

    public function test_the_stored_companies_of_a_level_are_read_with_one_query(): void
    {
        $this->givenMyAnimeListCatalog([]);
        foreach ([1, 2, 3] as $id) {
            $this->company($id, "Stored {$id}", ['summary_only' => false]);
        }
        $ids = implode(',', array_map(fn (int $id) => '"'.$this->gid('Company', $id).'"', [1, 2, 3]));

        $queries = $this->countMongoQueries(fn () => $this->graphQL("{ nodes(ids: [{$ids}]) { ... on Company { name about } } }")
            ->assertJsonPath('data.nodes.*.name', ['Stored 1', 'Stored 2', 'Stored 3']));

        $this->assertSame(1, $queries);
        $this->assertSame([], $this->requested);
    }

    public function test_entities_resolves_a_company_by_either_key(): void
    {
        $this->company(4, 'Stored four', ['summary_only' => false]);

        $this->graphQL('query ($representations: [_Any!]!) { _entities(representations: $representations) { ... on Company { id malId name } } }', ['representations' => [
            ['__typename' => 'Company', 'malId' => 4],
            ['__typename' => 'Company', 'id' => $this->gid('Company', 4)],
            ['__typename' => 'Company', 'id' => $this->gid('Anime', 4)],
        ]])->assertExactJson(['data' => ['_entities' => [
            ['id' => $this->gid('Company', 4), 'malId' => 4, 'name' => 'Stored four'],
            ['id' => $this->gid('Company', 4), 'malId' => 4, 'name' => 'Stored four'],
            null,
        ]]]);
    }
}
