<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Jikan\Exception\BadResponseException;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** characters, pictures and recommendations of an Anime: one document each, batched per level of the query. */
class AnimePartsTest extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const CHARACTERS = [
        10 => ['name' => 'Spike', 'role' => 'Main', 'voices' => [['Koichi Yamadera', 'Japanese'], ['Steven Blum', 'English']]],
        11 => ['name' => 'Jet', 'role' => 'Supporting', 'voices' => [['Unsho Ishizuka', 'Japanese']]],
        12 => ['name' => 'Faye', 'role' => 'Supporting'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
        Cache::flush();
    }

    private function stored(int $id, array $attributes = []): void
    {
        Anime::factory()->createOne(['mal_id' => $id, 'title' => "Stored {$id}", 'score' => 8.5, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    private function storedDocument(string $collection, string $key, array $attributes): void
    {
        DB::table($collection)->insert(['request_hash' => $key, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    private function entities(array $ids, string $selection): string
    {
        $representations = implode(',', array_map(fn (int $id) => "{__typename: \"Anime\", malId: {$id}}", $ids));

        return "{ _entities(representations: [{$representations}]) { ... on Anime { {$selection} } } }";
    }

    public function test_characters_are_a_connection_in_the_order_of_my_anime_list_with_their_voices(): void
    {
        $this->stored(1);
        $this->givenMyAnimeListServes(['characters:1' => $this->jikanCharacters(self::CHARACTERS)]);

        $query = fn (string $after) => "{ anime(by: {malId: 1}) { characters(first: 2{$after}) {
            totalCount pageInfo { hasNextPage hasPreviousPage endCursor }
            edges { cursor role favorites node { id name url images { jpg { image } } }
                japanese: voices(language: \"Japanese\") { language person { id name } }
                all: voices { language } }
        } } }";

        $first = $this->graphQL($query(''))
            ->assertJsonPath('data.anime.characters.totalCount', 3)
            ->assertJsonPath('data.anime.characters.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.anime.characters.pageInfo.hasPreviousPage', false)
            ->assertJsonPath('data.anime.characters.edges.0.role', 'Main')
            ->assertJsonPath('data.anime.characters.edges.0.favorites', 90)
            ->assertJsonPath('data.anime.characters.edges.0.node', [
                'id' => $this->gid('Character', 10), 'name' => 'Spike', 'url' => 'https://example.test/character/10',
                'images' => ['jpg' => ['image' => 'https://example.test/c.jpg']],
            ])
            ->assertJsonPath('data.anime.characters.edges.0.japanese', [['language' => 'Japanese', 'person' => ['id' => $this->gid('Person', 100), 'name' => 'Koichi Yamadera']]])
            ->assertJsonPath('data.anime.characters.edges.0.all', [['language' => 'Japanese'], ['language' => 'English']])
            ->assertJsonPath('data.anime.characters.edges.1.node.name', 'Jet');

        $cursor = $first->json('data.anime.characters.pageInfo.endCursor');
        $this->assertSame($cursor, $first->json('data.anime.characters.edges.1.cursor'));

        $this->graphQL($query(", after: \"{$cursor}\""))
            ->assertJsonPath('data.anime.characters.edges.0.node.name', 'Faye')
            ->assertJsonPath('data.anime.characters.edges.0.all', [])
            ->assertJsonPath('data.anime.characters.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.anime.characters.pageInfo.hasPreviousPage', true);

        $this->assertSame(['characters:1'], $this->requested); // the second page came from the stored document
    }

    public function test_pictures_are_a_connection_of_image_sets(): void
    {
        $this->stored(1);
        $pictures = array_map(fn (int $n) => ['jpg' => ['image_url' => "https://example.test/{$n}.jpg"], 'webp' => ['image_url' => "https://example.test/{$n}.webp"]], [1, 2, 3]);
        $this->givenMyAnimeListServes(['pictures:1' => $pictures]);

        $this->graphQL('{ anime(by: {malId: 1}) { pictures(first: 2) { totalCount pageInfo { hasNextPage endCursor } edges { node { jpg { image } webp { image } } } } } }')
            ->assertJsonPath('data.anime.pictures.totalCount', 3)
            ->assertJsonPath('data.anime.pictures.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.anime.pictures.edges.1.node', ['jpg' => ['image' => 'https://example.test/2.jpg'], 'webp' => ['image' => 'https://example.test/2.webp']])
            ->assertJsonCount(2, 'data.anime.pictures.edges');
    }

    private function recommendations(): array
    {
        $entry = fn (int $id) => ['mal_id' => $id, 'url' => "https://example.test/anime/{$id}", 'title' => "Recommended {$id}",
            'images' => ['jpg' => ['image_url' => "https://example.test/{$id}.jpg", 'large_image_url' => "https://example.test/{$id}l.jpg"]]];

        return [
            ['entry' => $entry(2), 'url' => 'https://example.test/rec/1-2', 'votes' => 3],
            ['entry' => $entry(3), 'url' => 'https://example.test/rec/1-3', 'votes' => 9],
            ['entry' => $entry(4), 'url' => 'https://example.test/rec/1-4', 'votes' => 3],
        ];
    }

    public function test_recommendations_are_the_most_voted_first_and_only_hydrate_what_is_selected(): void
    {
        $this->stored(1);
        $this->storedDocument('anime_recommendations', 'anime:1:recommendations', ['recommendations' => $this->recommendations()]);
        $this->stored(2);
        $this->stored(3, ['score' => 7.5]);
        $this->stored(4);
        $this->givenMyAnimeListServes([]);

        $cheap = '{ anime(by: {malId: 1}) { recommendations(first: 2) { totalCount edges { votes node { id malId url title imageUrl } } } } }';
        $queries = $this->countMongoQueries(fn () => $this->graphQL($cheap)
            ->assertJsonPath('data.anime.recommendations.totalCount', 3)
            ->assertJsonPath('data.anime.recommendations.edges.0', ['votes' => 9, 'node' => [
                'id' => $this->gid('Anime', 3), 'malId' => 3, 'url' => 'https://example.test/anime/3', 'title' => 'Recommended 3',
                'imageUrl' => 'https://example.test/3l.jpg',
            ]])
            ->assertJsonPath('data.anime.recommendations.edges.1.node.id', $this->gid('Anime', 2))); // a tie keeps the order of MyAnimeList
        $this->assertSame(2, $queries); // the anime, and the recommendations: none of the recommended animes

        $full = '{ anime(by: {malId: 1}) { recommendations(first: 3) { edges { node { title score } } } } }';
        $queries = $this->countMongoQueries(fn () => $this->graphQL($full)
            ->assertJsonPath('data.anime.recommendations.edges.0.node', ['title' => 'Recommended 3', 'score' => 7.5])
            ->assertJsonPath('data.anime.recommendations.edges.2.node', ['title' => 'Recommended 4', 'score' => 8.5]));
        $this->assertSame(3, $queries); // the anime, the recommendations, and all the recommended animes in one
        $this->assertSame([], $this->requested);
    }

    public function test_a_list_of_animes_reads_the_documents_of_their_characters_with_one_query(): void
    {
        foreach ([1, 2, 3] as $id) {
            $this->storedDocument('anime_characters_staff', "anime:{$id}:characters", ['characters' => [
                ['character' => ['mal_id' => $id, 'name' => "C{$id}", 'url' => 'u', 'images' => null], 'role' => 'Main', 'favorites' => 1, 'voice_actors' => []],
            ], 'staff' => []]);
        }
        $this->givenMyAnimeListServes([]);

        $queries = $this->countMongoQueries(fn () => $this->graphQL($this->entities([1, 2, 3], 'characters { edges { role } }'))
            ->assertJsonPath('data._entities.2.characters.edges.0.role', 'Main')
            ->assertJsonMissingPath('errors'));

        $this->assertSame(1, $queries);
    }

    public function test_the_missing_documents_of_a_list_are_scraped_once_each_and_kept_for_the_next_query(): void
    {
        $this->storedDocument('anime_pictures', 'anime:2:pictures', ['pictures' => [['jpg' => ['image_url' => 'stored']]]]);
        $picture = fn (string $url) => [['jpg' => ['image_url' => $url]]];
        $this->givenMyAnimeListServes(['pictures:1' => $picture('one'), 'pictures:3' => $picture('three')]);

        $query = $this->entities([1, 2, 3], 'pictures { edges { node { jpg { image } } } }');
        $this->graphQL($query)
            ->assertJsonPath('data._entities.0.pictures.edges.0.node.jpg.image', 'one')
            ->assertJsonPath('data._entities.1.pictures.edges.0.node.jpg.image', 'stored')
            ->assertJsonPath('data._entities.2.pictures.edges.0.node.jpg.image', 'three');
        $this->graphQL($query)->assertJsonMissingPath('errors');

        $this->assertSame(['pictures:1', 'pictures:3'], $this->requested);
    }

    public function test_a_part_my_anime_list_does_not_have_fails_only_that_field_of_that_anime(): void
    {
        $this->storedDocument('anime_pictures', 'anime:1:pictures', ['pictures' => [['jpg' => ['image_url' => 'stored']]]]);
        $this->givenMyAnimeListServes(['pictures:3' => new BadResponseException('down', 503)]); // 2 is not served: 404

        $response = $this->graphQL($this->entities([1, 2, 3], 'malId pictures { totalCount }'))
            ->assertJsonPath('data._entities.0', ['malId' => 1, 'pictures' => ['totalCount' => 1]])
            ->assertJsonPath('data._entities.1', ['malId' => 2, 'pictures' => null])
            ->assertJsonPath('data._entities.2', ['malId' => 3, 'pictures' => null]);

        $errors = $response->json('errors');
        $this->assertCount(2, $errors);
        $this->assertSame(['_entities', 1, 'pictures'], $errors[0]['path']);
        $this->assertSame('NOT_FOUND', $errors[0]['extensions']['code']);
        $this->assertFalse($errors[0]['extensions']['retryable']);
        $this->assertSame(['_entities', 2, 'pictures'], $errors[1]['path']);
        $this->assertTrue($errors[1]['extensions']['retryable']);
    }
}
