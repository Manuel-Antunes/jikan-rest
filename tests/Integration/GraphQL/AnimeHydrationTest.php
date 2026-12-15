<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Cache;
use Jikan\MyAnimeList\MalClient;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class AnimeHydrationTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
        Cache::flush();
        $this->givenMyAnimeListKnows([]); // any scrape would be a 404, and is counted in $this->scraped
    }

    private function stored(int $id, array $attributes = []): Anime
    {
        return Anime::factory()->createOne([
            'mal_id' => $id,
            'title' => "Stored {$id}",
            'score' => 8.5,
            'createdAt' => now(),
            'modifiedAt' => now(),
            ...$attributes,
        ]);
    }

    private function entities(string $selection): string
    {
        return "{ _entities(representations: [
            {__typename: \"Anime\", malId: 1}, {__typename: \"Anime\", malId: 2}, {__typename: \"Anime\", malId: 3}
        ]) { ... on Anime { {$selection} } } }";
    }

    public function test_entities_selecting_only_the_id_do_no_io(): void
    {
        $queries = $this->countMongoQueries(function () {
            $this->graphQL($this->entities('id malId aid'))
                ->assertExactJson(['data' => ['_entities' => [
                    ['id' => $this->gid('Anime', 1), 'malId' => 1, 'aid' => 1],
                    ['id' => $this->gid('Anime', 2), 'malId' => 2, 'aid' => 2],
                    ['id' => $this->gid('Anime', 3), 'malId' => 3, 'aid' => 3],
                ]]]);
        });

        $this->assertSame(0, $queries);
        $this->assertSame([], $this->scraped);
    }

    public function test_entities_selecting_more_load_all_the_documents_in_one_query(): void
    {
        foreach ([1, 2, 3] as $id) {
            $this->stored($id);
        }

        $queries = $this->countMongoQueries(function () {
            $this->graphQL($this->entities('id title score'))
                ->assertJsonPath('data._entities.1', ['id' => $this->gid('Anime', 2), 'title' => 'Stored 2', 'score' => 8.5])
                ->assertJsonPath('data._entities.2.title', 'Stored 3');
        });

        $this->assertSame(1, $queries);
        $this->assertSame([], $this->scraped);
    }

    public function test_entity_the_source_does_not_know_fails_on_the_field_that_needs_the_document(): void
    {
        $this->stored(1);

        $this->graphQL($this->entities('id synopsis'))
            ->assertJsonPath('data._entities.0.synopsis', 'test')
            ->assertJsonPath('data._entities.1.id', $this->gid('Anime', 2)) // known without the document
            ->assertJsonPath('data._entities.1.synopsis', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false)
            ->assertJsonPath('errors.0.path', ['_entities', 1, 'synopsis']);
    }

    private function givenAnimeWithRelations(): void
    {
        $entry = fn (int $id, string $type) => ['mal_id' => $id, 'type' => $type, 'name' => "Related {$id}", 'url' => "https://myanimelist.net/{$type}/{$id}"];
        $this->stored(1, ['related' => [
            ['relation' => 'Sequel', 'entry' => [$entry(11, 'anime'), $entry(12, 'anime')]],
            ['relation' => 'Adaptation', 'entry' => [$entry(900, 'manga')]],
        ]]);
        $this->stored(11);
        $this->stored(12);
    }

    public function test_relations_need_no_query_beyond_the_root(): void
    {
        $this->givenAnimeWithRelations();

        $queries = $this->countMongoQueries(function () {
            $this->graphQL('{ anime(by: {malId: 1}) { relations { totalCount pageInfo { hasNextPage } edges { relation node { __typename id malId title url } } } } }')
                ->assertExactJson(['data' => ['anime' => ['relations' => [
                    'totalCount' => 3,
                    'pageInfo' => ['hasNextPage' => false],
                    'edges' => [
                        ['relation' => 'Sequel', 'node' => ['__typename' => 'Anime', 'id' => $this->gid('Anime', 11), 'malId' => 11, 'title' => 'Related 11', 'url' => 'https://myanimelist.net/anime/11']],
                        ['relation' => 'Sequel', 'node' => ['__typename' => 'Anime', 'id' => $this->gid('Anime', 12), 'malId' => 12, 'title' => 'Related 12', 'url' => 'https://myanimelist.net/anime/12']],
                        ['relation' => 'Adaptation', 'node' => ['__typename' => 'Manga', 'id' => $this->gid('Manga', 900), 'malId' => 900, 'title' => 'Related 900', 'url' => 'https://myanimelist.net/manga/900']],
                    ],
                ]]]]);
        });

        $this->assertSame(1, $queries);
    }

    public function test_selecting_more_of_related_animes_costs_one_query_for_all_of_them(): void
    {
        $this->givenAnimeWithRelations();

        $queries = $this->countMongoQueries(function () {
            $this->graphQL('{ anime(by: {malId: 1}) { relations { edges { node { malId ... on Anime { score } } } } } }')
                ->assertJsonPath('data.anime.relations.edges.0.node', ['malId' => 11, 'score' => 8.5])
                ->assertJsonPath('data.anime.relations.edges.1.node', ['malId' => 12, 'score' => 8.5])
                ->assertJsonPath('data.anime.relations.edges.2.node', ['malId' => 900]);
        });

        $this->assertSame(2, $queries); // the root, then the two related animes together
        $this->assertSame([], $this->scraped);
    }

    public function test_entities_resolve_by_global_id_or_by_mal_id_without_io(): void
    {
        $representations = [
            '{__typename: "Anime", id: "'.$this->gid('Anime', 7).'"}',
            '{__typename: "Anime", malId: 8}',
            '{__typename: "Anime", id: "'.$this->gid('Manga', 7).'"}', // another type
            '{__typename: "Anime", id: "not a global id"}',
        ];

        $queries = $this->countMongoQueries(function () use ($representations) {
            $this->graphQL('{ _entities(representations: ['.implode(',', $representations).']) { ... on Anime { id malId } } }')
                ->assertExactJson(['data' => ['_entities' => [
                    ['id' => $this->gid('Anime', 7), 'malId' => 7],
                    ['id' => $this->gid('Anime', 8), 'malId' => 8],
                    null,
                    null,
                ]]]);
        });

        $this->assertSame(0, $queries);
    }

    public function test_manga_entities_resolve_by_both_keys(): void
    {
        $this->graphQL('{ _entities(representations: [{__typename: "Manga", malId: 5}, {__typename: "Manga", id: "'.$this->gid('Manga', 6).'"}]) { ... on Manga { id malId } } }')
            ->assertExactJson(['data' => ['_entities' => [
                ['id' => $this->gid('Manga', 5), 'malId' => 5],
                ['id' => $this->gid('Manga', 6), 'malId' => 6],
            ]]]);
    }

    public function test_related_manga_has_its_own_global_id_even_when_the_number_is_an_animes(): void
    {
        $this->stored(1, ['related' => [['relation' => 'Adaptation', 'entry' => [
            ['mal_id' => 1, 'type' => 'manga', 'name' => 'Manga 1', 'url' => 'u'],
            ['mal_id' => 1, 'type' => 'anime', 'name' => 'Anime 1', 'url' => 'u'],
        ]]]]);

        $this->graphQL('{ anime(by: {malId: 1}) { relations { edges { node { __typename id malId } } } } }')
            ->assertJsonPath('data.anime.relations.edges.0.node', ['__typename' => 'Manga', 'id' => $this->gid('Manga', 1), 'malId' => 1])
            ->assertJsonPath('data.anime.relations.edges.1.node', ['__typename' => 'Anime', 'id' => $this->gid('Anime', 1), 'malId' => 1]);
        $this->assertNotSame($this->gid('Manga', 1), $this->gid('Anime', 1));
    }

    public function test_relations_paginate_with_cursors(): void
    {
        $this->givenAnimeWithRelations();

        $first = $this->graphQL('{ anime(by: {malId: 1}) { relations(first: 2) { pageInfo { hasNextPage hasPreviousPage endCursor } edges { node { malId } } } } }')
            ->assertJsonPath('data.anime.relations.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.anime.relations.pageInfo.hasPreviousPage', false)
            ->assertJsonCount(2, 'data.anime.relations.edges');
        $cursor = $first->json('data.anime.relations.pageInfo.endCursor');

        $this->graphQL('query ($after: String) { anime(by: {malId: 1}) { relations(first: 2, after: $after) { pageInfo { hasNextPage hasPreviousPage } edges { node { malId } } } } }', ['after' => $cursor])
            ->assertJsonPath('data.anime.relations.edges', [['node' => ['malId' => 900]]])
            ->assertJsonPath('data.anime.relations.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.anime.relations.pageInfo.hasPreviousPage', true);
    }

    public function test_stored_fields_are_resolved(): void
    {
        $this->stored(1, [
            'aired' => ['from' => null, 'to' => null, 'prop' => ['from' => ['day' => 3, 'month' => 4, 'year' => 1998], 'to' => ['day' => null, 'month' => null, 'year' => 1999]]],
            'demographics' => [],
            'explicit_genres' => [],
            'genres' => [['mal_id' => 1, 'type' => 'anime', 'name' => 'Action', 'url' => 'u1']],
            'themes' => [['mal_id' => 2, 'type' => 'anime', 'name' => 'Space', 'url' => 'u2']],
            'opening_themes' => ['#1: "Tank! (タンク!)" by The Seatbelts (eps 1-12)'],
            'ending_themes' => ['???'],
        ]);

        $this->graphQL('{ anime(by: {malId: 1}) {
            imageUrl startDate endDate
            all: genres { id kind } themes: genres(kinds: [THEME, EXPLICIT]) { name kind }
            themeSongs { kind sequence title japaneseTitle performer episodes { from to } raw }
        } }')->assertExactJson(['data' => ['anime' => [
            'imageUrl' => 'https://cdn.myanimelist.net/images/anime/4/19644l.jpg',
            'startDate' => '1998-04-03',
            'endDate' => '1999',
            'all' => [['id' => $this->gid('Genre', 'anime-1'), 'kind' => 'GENRE'], ['id' => $this->gid('Genre', 'anime-2'), 'kind' => 'THEME']],
            'themes' => [['name' => 'Space', 'kind' => 'THEME']],
            'themeSongs' => [
                ['kind' => 'OPENING', 'sequence' => 1, 'title' => 'Tank!', 'japaneseTitle' => 'タンク!', 'performer' => 'The Seatbelts', 'episodes' => [['from' => 1, 'to' => 12]], 'raw' => '#1: "Tank! (タンク!)" by The Seatbelts (eps 1-12)'],
                ['kind' => 'ENDING', 'sequence' => 1, 'title' => null, 'japaneseTitle' => null, 'performer' => null, 'episodes' => [], 'raw' => '???'],
            ],
        ]]]);
    }

    public function test_summary_only_document_is_enough_for_summary_fields_but_not_for_the_rest(): void
    {
        $this->givenMyAnimeListKnows([1 => 'Detailed']);
        $this->stored(1, ['summary_only' => true, 'background' => 'old']);

        $this->graphQL('{ anime(by: {malId: 1}) { id title score } }')->assertJsonPath('data.anime.score', 8.5);
        $this->assertSame([], $this->scraped);

        $this->graphQL('{ anime(by: {malId: 1}) { background } }');
        $this->assertSame([1], $this->scraped);
        $this->assertFalse(Anime::where('mal_id', 1)->first()->getAttributes()['summary_only']);
    }

    public function test_failover_fails_only_the_node_without_a_stored_copy(): void
    {
        $this->stored(1, ['modifiedAt' => now()->subDays(3)]);
        SourceHeartbeatProvider::setFailoverLock(time());
        try {
            $this->graphQL('{ _entities(representations: [{__typename: "Anime", malId: 1}, {__typename: "Anime", malId: 2}]) { ... on Anime { id score } } }')
                ->assertJsonPath('data._entities.0', ['id' => $this->gid('Anime', 1), 'score' => 8.5])
                ->assertJsonPath('data._entities.1', ['id' => $this->gid('Anime', 2), 'score' => null])
                ->assertJsonCount(1, 'errors')
                ->assertJsonPath('errors.0.path', ['_entities', 1, 'score'])
                ->assertJsonPath('errors.0.extensions', ['code' => 'NOT_FOUND', 'retryable' => true]);
        } finally {
            SourceHeartbeatProvider::clearFailoverLock();
        }
    }

    public function test_unexpected_error_fails_every_pending_node_instead_of_emptying_siblings(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getAnime')->andThrow(new \RuntimeException('connection reset'));
        $this->app->instance('JikanParser', $client);

        $response = $this->graphQL('{ _entities(representations: [{__typename: "Anime", malId: 1}, {__typename: "Anime", malId: 2}]) { ... on Anime { id score } } }');

        $response->assertJsonCount(2, 'errors')
            ->assertJsonPath('errors.0.path', ['_entities', 0, 'score'])
            ->assertJsonPath('errors.1.path', ['_entities', 1, 'score'])
            ->assertJsonPath('errors.0.message', 'Internal server error')
            ->assertJsonPath('errors.1.message', 'Internal server error');
    }

    public function test_the_known_set_does_not_leak_into_serialization(): void
    {
        $anime = Anime::stub(['mal_id' => 1], []);

        $this->assertArrayNotHasKey('known', $anime->toArray());
        $this->assertStringNotContainsString('known', $anime->toJson());
        $this->assertArrayNotHasKey('known', $this->stored(9)->getAttributes());
    }
}
