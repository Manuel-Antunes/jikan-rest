<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\CachedDocument;
use App\Models\Character;
use App\Providers\SourceHeartbeatProvider;
use Jikan\Exception\BadResponseException;

/** Character: its fields, its arestas to the animes, mangas and voices, its gallery, and `character(by)`. */
class CharacterTest extends PeopleTestCase
{
    private function spike(): array
    {
        return ['character:1' => $this->jikanCharacter(1, 'Spike', anime: [1 => 'Cowboy Bebop', 5 => 'Bebop Movie'], manga: [7 => 'Bebop Manga'], voices: [10 => ['Koichi Yamadera', 'Japanese'], 11 => ['Steven Blum', 'English']])];
    }

    public function test_the_full_page_is_crawled_once_and_answers_every_field_with_citations_as_stubs(): void
    {
        $this->givenMyAnimeListKnowsPeople($this->spike());

        $this->graphQL('{ character(by: {malId: 1}) {
            id malId name nameKanji nicknames url favorites about images { jpg { image } }
            animeography(first: 1) { totalCount pageInfo { hasNextPage } edges { role node { id malId title url images { jpg { image } } } } }
            mangaography { totalCount edges { role node { id title url } } }
            voices { language person { id name url images { jpg { image } } } }
            japanese: voices(language: "Japanese") { person { name } }
        } }')->assertExactJson(['data' => ['character' => [
            'id' => $this->gid('Character', 1), 'malId' => 1, 'name' => 'Spike', 'nameKanji' => 'Spike 漢字', 'nicknames' => ['Spike-chan', 'Little Spike'],
            'url' => 'https://myanimelist.net/character/1', 'favorites' => 501, 'about' => 'About Spike.', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/characters/1/1.jpg']],
            'animeography' => [
                'totalCount' => 2, 'pageInfo' => ['hasNextPage' => true],
                'edges' => [['role' => 'Main', 'node' => ['id' => $this->gid('Anime', 1), 'malId' => 1, 'title' => 'Cowboy Bebop', 'url' => 'https://myanimelist.net/anime/1/x', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/anime/1/1.jpg']]]]],
            ],
            'mangaography' => ['totalCount' => 1, 'edges' => [['role' => 'Supporting', 'node' => ['id' => $this->gid('Manga', 7), 'title' => 'Bebop Manga', 'url' => 'https://myanimelist.net/manga/7/x']]]],
            'voices' => [
                ['language' => 'Japanese', 'person' => ['id' => $this->gid('Person', 10), 'name' => 'Koichi Yamadera', 'url' => 'https://myanimelist.net/people/10/x', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/voiceactors/1/10.jpg']]]],
                ['language' => 'English', 'person' => ['id' => $this->gid('Person', 11), 'name' => 'Steven Blum', 'url' => 'https://myanimelist.net/people/11/x', 'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/voiceactors/1/11.jpg']]]],
            ],
            'japanese' => [['person' => ['name' => 'Koichi Yamadera']]],
        ]]]);

        $this->assertSame(['character:1'], $this->requested, 'the anime, the manga and the people it cites are stubs: none is loaded');
        $stored = Character::query()->where('mal_id', 1)->sole();
        $this->assertFalse($stored->summary_only);
        $this->assertSame('character:1', $stored->request_hash);
    }

    public function test_animeography_pages_with_a_cursor(): void
    {
        $this->givenMyAnimeListKnowsPeople(['character:1' => $this->jikanCharacter(1, 'Spike', anime: [1 => 'A', 2 => 'B', 3 => 'C'])]);

        $page = fn (string $after) => $this->graphQL("{ character(by: {malId: 1}) { animeography(first: 2{$after}) { pageInfo { hasNextPage hasPreviousPage endCursor } edges { cursor node { title } } } } }");

        $first = $page('')->assertJsonPath('data.character.animeography.edges.1.node.title', 'B')
            ->assertJsonPath('data.character.animeography.pageInfo.hasNextPage', true);
        $cursor = $first->json('data.character.animeography.pageInfo.endCursor');
        $this->assertSame($cursor, $first->json('data.character.animeography.edges.1.cursor'));

        $page(", after: \"{$cursor}\"")
            ->assertJsonPath('data.character.animeography.edges.0.node.title', 'C')
            ->assertJsonPath('data.character.animeography.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.character.animeography.pageInfo.hasPreviousPage', true);
        $this->assertSame(['character:1'], $this->requested);
    }

    public function test_a_character_without_anything_answers_empty_lists(): void
    {
        $this->givenMyAnimeListKnowsPeople(['character:2' => $this->jikanCharacter(2, 'Nobody', with: ['nameKanji' => null, 'about' => null, 'nicknames' => []])]);

        $this->graphQL('{ character(by: {malId: 2}) { nameKanji about nicknames voices { language } animeography { edges { role } totalCount } mangaography { edges { role } } } }')
            ->assertExactJson(['data' => ['character' => [
                'nameKanji' => null, 'about' => null, 'nicknames' => [], 'voices' => [], 'animeography' => ['edges' => [], 'totalCount' => 0], 'mangaography' => ['edges' => []],
            ]]]);
    }

    public function test_pictures_come_from_the_gallery_document_without_crawling_the_character(): void
    {
        $this->givenMyAnimeListKnowsPeople(['character-pictures:1' => $this->jikanPictures(3)]);
        $this->summaryCharacter(1);

        $query = '{ character(by: {malId: 1}) { name pictures(first: 2) { totalCount pageInfo { hasNextPage endCursor } edges { node { jpg { image } webp { image } } } } } }';
        $this->graphQL($query)
            ->assertJsonPath('data.character.pictures.totalCount', 3)
            ->assertJsonPath('data.character.pictures.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.character.pictures.edges.1.node', ['jpg' => ['image' => 'https://example.test/2.jpg'], 'webp' => ['image' => 'https://example.test/2.webp']])
            ->assertJsonCount(2, 'data.character.pictures.edges');
        $this->graphQL($query)->assertJsonPath('data.character.pictures.totalCount', 3);

        $this->assertSame(['character-pictures:1'], $this->requested, 'one scrape, shared by the second query; the character itself is not crawled');
        $this->assertSame('character-pictures:1', CachedDocument::in('characters_pictures')->sole()->request_hash === 'characters:1:pictures' ? 'character-pictures:1' : 'wrong key');
    }

    public function test_the_pictures_of_a_level_are_read_with_one_query_and_do_not_crawl_the_characters(): void
    {
        foreach ([1, 2, 3] as $id) {
            $this->summaryCharacter($id);
            $this->storedDocument('characters_pictures', "characters:{$id}:pictures", ['pictures' => $this->jikanPictures($id)]);
        }
        $this->givenMyAnimeListKnowsPeople([]);

        $queries = $this->countMongoQueries(function () {
            $this->graphQL('{ characters(orderBy: MAL_ID) { edges { node { pictures { totalCount } } } } }')
                ->assertJsonPath('data.characters.edges.0.node.pictures.totalCount', 1)
                ->assertJsonPath('data.characters.edges.2.node.pictures.totalCount', 3);
        });

        $this->assertSame(2, $queries, 'the list, and the three galleries together');
        $this->assertSame([], $this->requested);
    }

    public function test_a_level_of_characters_selecting_the_full_page_costs_one_query_whatever_its_size(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $citation = fn (int $id) => [['role' => 'Main', 'anime' => ['mal_id' => $id, 'url' => 'https://example.test/a', 'title' => "Anime {$id}", 'images' => null]]];
        $list = '{ characters(orderBy: MAL_ID, first: 50) { edges { node { name animeography { edges { role node { title } } } } } } }';
        $nodes = fn (int $count) => '{ nodes(ids: ['.implode(',', array_map(fn (int $id) => '"'.$this->gid('Character', $id).'"', range(1, $count))).']) { ... on Character { name animeography { edges { role node { title } } } } } }';

        $counts = [];
        foreach ([3, 25] as $size) {
            foreach (range(1, $size) as $id) {
                Character::query()->where('mal_id', $id)->exists() || $this->storedCharacter($id, ['animeography' => $citation($id)]);
            }
            // the list is the stored documents, which know the whole page; the stubs of `nodes` are hydrated together
            $counts[$size] = [
                $this->countMongoQueries(fn () => $this->graphQL($list)->assertJsonCount($size, 'data.characters.edges')->assertJsonPath('data.characters.edges.2.node.animeography.edges.0.node.title', 'Anime 3')),
                $this->countMongoQueries(fn () => $this->graphQL($nodes($size))->assertJsonPath('data.nodes.2.animeography.edges.0.node.title', 'Anime 3')),
            ];
        }

        $this->assertSame([1, 1], $counts[25]);
        $this->assertSame($counts[3], $counts[25]);
        $this->assertSame([], $this->requested);
    }

    public function test_a_level_of_summaries_selecting_the_full_page_is_crawled_one_page_each(): void
    {
        $this->givenMyAnimeListKnowsPeople([
            'character:1' => $this->jikanCharacter(1, 'One', anime: [1 => 'A']),
            'character:2' => $this->jikanCharacter(2, 'Two', anime: [2 => 'B']),
        ]);
        $this->summaryCharacter(1);
        $this->summaryCharacter(2);

        $this->graphQL('{ characters(orderBy: MAL_ID) { edges { node { name animeography { edges { node { title } } } } } } }')
            ->assertJsonPath('data.characters.edges.0.node.animeography.edges.0.node.title', 'A')
            ->assertJsonPath('data.characters.edges.1.node.animeography.edges.0.node.title', 'B');
        $this->assertSame(['character:1', 'character:2'], $this->requested);
    }

    public function test_a_summary_is_crawled_only_for_the_fields_that_need_the_full_page(): void
    {
        $this->givenMyAnimeListKnowsPeople($this->spike());
        $this->summaryCharacter(1, ['name' => 'Summary Spike']);

        $this->graphQL('{ character(by: {malId: 1}) { name url images { jpg { image } } } }')->assertJsonPath('data.character.name', 'Summary Spike');
        $this->assertSame([], $this->requested);

        $this->graphQL('{ character(by: {malId: 1}) { name nicknames } }')->assertJsonPath('data.character.nicknames', ['Spike-chan', 'Little Spike']);
        $this->assertSame(['character:1'], $this->requested);
        $this->assertFalse(Character::query()->where('mal_id', 1)->sole()->summary_only);
    }

    public function test_finds_by_global_id(): void
    {
        $this->storedCharacter(5, ['name' => 'Stored five']);
        $this->givenMyAnimeListKnowsPeople([]);

        $this->graphQL('query ($id: ID!) { character(by: {id: $id}) { id malId name } }', ['id' => $this->gid('Character', 5)])
            ->assertExactJson(['data' => ['character' => ['id' => $this->gid('Character', 5), 'malId' => 5, 'name' => 'Stored five']]]);
    }

    public function test_not_found_is_not_retryable_and_the_negative_cache_stops_a_second_scrape(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);

        foreach ([1, 2] as $_) {
            $this->graphQL('{ character(by: {malId: 404}) { malId } }')
                ->assertJsonPath('data.character', null)
                ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
                ->assertJsonPath('errors.0.extensions.retryable', false);
        }
        $this->assertSame(['character:404'], $this->requested);
    }

    public function test_a_global_id_of_another_type_or_a_number_that_is_no_id_is_not_found_without_asking(): void
    {
        $this->givenMyAnimeListKnowsPeople(['character:5' => $this->jikanCharacter(5, 'Same number')]);

        $this->graphQL('query ($id: ID!) { character(by: {id: $id}) { malId } }', ['id' => $this->gid('Person', 5)])
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false);
        $this->graphQL('{ character(by: {malId: 0}) { malId } }')->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
        $this->assertSame([], $this->requested);
    }

    public function test_exactly_one_key_is_required(): void
    {
        $id = $this->gid('Character', 1);
        foreach (['{}', "{id: \"{$id}\", malId: 1}"] as $by) {
            $this->graphQL("{ character(by: {$by}) { malId } }")
                ->assertJsonMissingPath('data')
                ->assertJsonPath('errors.0.message', fn (string $message) => str_starts_with($message, "OneOf input object 'CharacterBy' must specify exactly one field"));
        }
    }

    public function test_an_unreachable_source_serves_the_stored_copy_or_fails_retryably(): void
    {
        $this->givenMyAnimeListKnowsPeople(['character:6' => new BadResponseException('Server error', 500), 'character:7' => new BadResponseException('Server error', 500)]);
        $this->storedCharacter(6, ['name' => 'Old copy', 'modifiedAt' => now()->subDays(30)]);

        $this->graphQL('{ character(by: {malId: 6}) { name } }')->assertJsonPath('data.character.name', 'Old copy');
        $this->graphQL('{ character(by: {malId: 7}) { name } }')
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', true);
        SourceHeartbeatProvider::clearFailoverLock();
    }

    public function test_a_field_of_a_character_that_my_anime_list_does_not_know_fails_alone(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);

        $this->graphQL('{ node(id: "'.$this->gid('Character', 9).'") { id ... on Character { name } } }')
            ->assertJsonPath('data.node', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
    }

    public function test_node_answers_a_character_as_far_as_the_selection_asks(): void
    {
        $this->givenMyAnimeListKnowsPeople($this->spike());

        $this->graphQL('{ node(id: "'.$this->gid('Character', 1).'") { __typename id ... on Character { malId } } }')
            ->assertExactJson(['data' => ['node' => ['__typename' => 'Character', 'id' => $this->gid('Character', 1), 'malId' => 1]]]);
        $this->assertSame([], $this->requested);

        $this->graphQL('{ nodes(ids: ["'.$this->gid('Character', 1).'"]) { ... on Character { name animeography { totalCount } } } }')
            ->assertJsonPath('data.nodes.0', ['name' => 'Spike', 'animeography' => ['totalCount' => 2]]);
    }

    public function test_the_edge_is_walked_both_ways_from_the_animes_characters(): void
    {
        $this->storedAnimeWithCharacter();
        $this->givenMyAnimeListKnowsPeople(['character:10' => $this->jikanCharacter(10, 'Spike', anime: [1 => 'Cowboy Bebop', 9 => 'Another'], voices: [100 => ['Koichi Yamadera', 'Japanese']])]);

        $this->graphQL('{ anime(by: {malId: 1}) { title characters { edges { role node { id name nicknames
            animeography { edges { role node { malId title } } }
            voices { language person { id name } } } } } } }')
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.anime.characters.edges.0.node.name', 'Spike')
            ->assertJsonPath('data.anime.characters.edges.0.node.animeography.edges.1.node', ['malId' => 9, 'title' => 'Another'])
            ->assertJsonPath('data.anime.characters.edges.0.node.voices.0.person.id', $this->gid('Person', 100));
    }

    private function storedAnimeWithCharacter(): void
    {
        Anime::factory()->createOne(['mal_id' => 1, 'title' => 'Stored 1', 'createdAt' => now(), 'modifiedAt' => now()]);
        $this->storedDocument('anime_characters_staff', 'anime:1:characters', ['characters' => [[
            'character' => ['mal_id' => 10, 'url' => 'https://example.test/character/10', 'images' => ['jpg' => ['image_url' => 'https://example.test/c.jpg']], 'name' => 'Spike'],
            'role' => 'Main', 'favorites' => 90,
            'voice_actors' => [['person' => ['mal_id' => 100, 'url' => 'https://example.test/person/100', 'images' => ['jpg' => ['image_url' => 'https://example.test/c.jpg']], 'name' => 'Koichi Yamadera'], 'language' => 'Japanese']],
        ]], 'staff' => []]);
    }
}
