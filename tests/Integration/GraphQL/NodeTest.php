<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Producers;
use Illuminate\Support\Facades\Cache;
use Jikan\Exception\BadResponseException;
use Jikan\Model\Character\Character as JikanCharacter;
use Jikan\Model\Resource\CharacterImageResource\CharacterImageResource;
use Jikan\MyAnimeList\MalClient;
use Jikan\Request\Character\CharacterRequest;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Query.node and Query.nodes: the stub a global id names, hydrated only as far as the selection asks. */
class NodeTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class, Manga::class, Character::class, Person::class, Producers::class];
        Cache::flush();
    }

    /** @return array<string, array{class-string, string, string}> type => [model, the field of the type that is its name, the stored value] */
    public static function entities(): array
    {
        return [
            'Anime' => [Anime::class, 'title', 'Stored anime'],
            'Manga' => [Manga::class, 'title', 'Stored manga'],
            'Character' => [Character::class, 'name', 'Stored character'],
            'Person' => [Person::class, 'name', 'Stored person'],
            'Company' => [Producers::class, 'name', 'Stored company'],
        ];
    }

    #[DataProvider('entities')]
    public function test_node_answers_the_stored_entity_of_each_type_without_scraping(string $model, string $field, string $value): void
    {
        $type = array_search([$model, $field, $value], self::entities(), true);
        $model::factory()->createOne(['mal_id' => 11, $field => $value, 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->app->instance('JikanParser', \Mockery::mock(MalClient::class)); // any call would fail

        $this->graphQL('{ node(id: "'.$this->gid($type, 11).'") { __typename id ... on '.$type.' { '.$field.' } } }')
            ->assertExactJson(['data' => ['node' => ['__typename' => $type, 'id' => $this->gid($type, 11), $field => $value]]]);
    }

    public function test_a_genre_node_carries_the_media_in_its_id(): void
    {
        $this->graphQL('{ anime: node(id: "'.$this->gid('Genre', 'anime-1').'") { __typename id } manga: node(id: "'.$this->gid('Genre', 'manga-1').'") { __typename id } }')
            ->assertExactJson(['data' => [
                'anime' => ['__typename' => 'Genre', 'id' => $this->gid('Genre', 'anime-1')],
                'manga' => ['__typename' => 'Genre', 'id' => $this->gid('Genre', 'manga-1')],
            ]]);
    }

    public function test_nodes_answers_in_the_order_asked_with_null_for_what_is_no_node(): void
    {
        Anime::factory()->createOne(['mal_id' => 11, 'title' => 'Stored anime', 'createdAt' => now(), 'modifiedAt' => now()]);
        Person::factory()->createOne(['mal_id' => 3, 'name' => 'Stored person', 'createdAt' => now(), 'modifiedAt' => now()]);
        $ids = [
            $this->gid('Person', 3),
            'not a global id',                 // malformed
            $this->gid('Genre', 1),            // a genre needs the media
            $this->gid('Genre', 'novel-1'),
            $this->gid('Trailer', 1),          // a type that is not a node
            $this->gid('Anime', 'x'),          // the key of an anime is a number
            $this->gid('Anime', 0),
            $this->gid('Club', 1),             // a node since the G1 contract: answered as a stub, no I/O
            $this->gid('Anime', 11),
            $this->gid('Genre', 'manga-12'),
        ];

        $this->graphQL('query($ids: [ID!]!) { nodes(ids: $ids) { __typename id ... on Anime { title } ... on Person { name } } }', ['ids' => $ids])
            ->assertJsonMissingPath('errors')
            ->assertExactJson(['data' => ['nodes' => [
                ['__typename' => 'Person', 'id' => $this->gid('Person', 3), 'name' => 'Stored person'],
                null, null, null, null, null, null,
                ['__typename' => 'Club', 'id' => $this->gid('Club', 1)],
                ['__typename' => 'Anime', 'id' => $this->gid('Anime', 11), 'title' => 'Stored anime'],
                ['__typename' => 'Genre', 'id' => $this->gid('Genre', 'manga-12')],
            ]]]);
    }

    public function test_nodes_takes_at_most_a_hundred_ids(): void
    {
        $this->graphQL('query($ids: [ID!]!) { nodes(ids: $ids) { id } }', ['ids' => array_fill(0, 101, $this->gid('Anime', 1))])
            ->assertJsonPath('errors.0.extensions.validation', fn ($validation) => array_keys($validation) === ['ids']);
    }

    public function test_a_node_that_is_stored_only_as_a_summary_answers_its_summary_without_scraping(): void
    {
        Character::upsertSummary(['mal_id' => 7, 'title' => 'Lelouch', 'url' => 'https://myanimelist.net/character/7', 'images' => ['jpg' => ['image_url' => 'https://cdn.myanimelist.net/c.jpg']]]);
        $this->app->instance('JikanParser', \Mockery::mock(MalClient::class));

        $this->graphQL('{ node(id: "'.$this->gid('Character', 7).'") { ... on Character { name url images { jpg { image } } } } }')
            ->assertExactJson(['data' => ['node' => ['name' => 'Lelouch', 'url' => 'https://myanimelist.net/character/7', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/c.jpg']]]]]);
    }

    public function test_an_unstored_character_is_hydrated_by_the_batch_and_stored(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->shouldReceive('getCharacter')->andReturnUsing(function (CharacterRequest $request) {
            preg_match('~character/(\d+)~', $request->getPath(), $m);
            $this->scraped[] = (int) $m[1];
            if ((int) $m[1] === 9) {
                throw new BadResponseException('Not found', 404);
            }

            return $this->jikanModel(JikanCharacter::class, [
                'malId' => (int) $m[1], 'url' => "https://myanimelist.net/character/{$m[1]}", 'name' => "Scraped {$m[1]}", 'nameKanji' => null,
                'images' => CharacterImageResource::factory("https://cdn.myanimelist.net/images/characters/1/{$m[1]}.jpg"), 'memberFavorites' => 10,
            ]);
        });
        $this->app->instance('JikanParser', $client);

        $this->graphQL('{ nodes(ids: ["'.$this->gid('Character', 5).'", "'.$this->gid('Character', 9).'", "'.$this->gid('Character', 6).'"]) { id ... on Character { name } } }')
            ->assertJsonPath('data.nodes.0.name', 'Scraped 5')
            ->assertJsonPath('data.nodes.2.name', 'Scraped 6')
            ->assertJsonPath('data.nodes.1', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.path', ['nodes', 1, 'name']);
        $this->assertEqualsCanonicalizing([5, 6, 9], $this->scraped);
        $this->assertFalse(Character::query()->where('mal_id', 5)->sole()->summary_only);
    }

    public function test_the_nodes_of_a_level_are_read_with_one_query(): void
    {
        foreach ([1, 2, 3] as $id) {
            Character::factory()->createOne(['mal_id' => $id, 'name' => "Stored {$id}", 'createdAt' => now(), 'modifiedAt' => now()]);
        }
        $ids = implode(',', array_map(fn (int $id) => '"'.$this->gid('Character', $id).'"', [1, 2, 3]));

        $queries = $this->countMongoQueries(fn () => $this->graphQL("{ nodes(ids: [{$ids}]) { ... on Character { name } } }")
            ->assertJsonPath('data.nodes.*.name', ['Stored 1', 'Stored 2', 'Stored 3']));

        $this->assertSame(1, $queries);
    }
}
