<?php

namespace Tests\Integration\GraphQL;

use App\Models\CachedDocument;
use App\Models\Person;

/** Person: its fields, its edges to characters, animes and mangas, its gallery, and `person(by)`. */
class PersonTest extends PeopleTestCase
{
    private function yamadera(): array
    {
        return ['person:10' => $this->jikanPerson(
            10,
            'Koichi Yamadera',
            voiceRoles: [1 => ['Spike', 'Cowboy Bebop', 'Main'], 2 => ['Jet', 'Cowboy Bebop', 'Supporting']],
            staff: [3 => ['Some Show', 'Director, Key Animation (eps 1, 3), Storyboard'], 4 => ['Other Show', 'Music']],
            manga: [8 => ['Some Manga', 'Story & Art']],
        )];
    }

    public function test_the_full_page_is_crawled_once_and_answers_every_field_with_citations_as_stubs(): void
    {
        $this->givenMyAnimeListKnowsPeople($this->yamadera());

        $this->graphQL('{ person(by: {malId: 10}) {
            id malId name givenName familyName alternateNames url websiteUrl birthday favorites about images { jpg { image } }
            voiceRoles(first: 1) { totalCount pageInfo { hasNextPage } edges { role node { id name url } anime { id malId title } } }
            staffPositions { totalCount edges { positions node { id title url } } }
            mangaWork { totalCount edges { position node { id title } } }
        } }')->assertExactJson(['data' => ['person' => [
            'id' => $this->gid('Person', 10), 'malId' => 10, 'name' => 'Koichi Yamadera', 'givenName' => 'Given', 'familyName' => 'Koichi Yamadera',
            'alternateNames' => ['Koichi Yamadera-san'], 'url' => 'https://myanimelist.net/people/10', 'websiteUrl' => 'https://example.test/site',
            'birthday' => '1962-12-04', 'favorites' => 910, 'about' => 'About Koichi Yamadera.',
            'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/voiceactors/1/10.jpg']],
            'voiceRoles' => [
                'totalCount' => 2, 'pageInfo' => ['hasNextPage' => true],
                'edges' => [['role' => 'Main', 'node' => ['id' => $this->gid('Character', 1), 'name' => 'Spike', 'url' => 'https://myanimelist.net/character/1/x'], 'anime' => ['id' => $this->gid('Anime', 1001), 'malId' => 1001, 'title' => 'Cowboy Bebop']]],
            ],
            'staffPositions' => ['totalCount' => 2, 'edges' => [
                ['positions' => ['Director', 'Key Animation (eps 1, 3)', 'Storyboard'], 'node' => ['id' => $this->gid('Anime', 3), 'title' => 'Some Show', 'url' => 'https://myanimelist.net/anime/3/x']],
                ['positions' => ['Music'], 'node' => ['id' => $this->gid('Anime', 4), 'title' => 'Other Show', 'url' => 'https://myanimelist.net/anime/4/x']],
            ]],
            'mangaWork' => ['totalCount' => 1, 'edges' => [['position' => 'Story & Art', 'node' => ['id' => $this->gid('Manga', 8), 'title' => 'Some Manga']]]],
        ]]]);

        $this->assertSame(['person:10'], $this->requested, 'the characters, animes and mangas it cites are stubs: none is loaded');
        $this->assertFalse(Person::query()->where('mal_id', 10)->sole()->summary_only);
    }

    public function test_the_lists_page_with_a_cursor(): void
    {
        $roles = [1 => ['A', 'X', 'Main'], 2 => ['B', 'X', 'Main'], 3 => ['C', 'X', 'Main']];
        $this->givenMyAnimeListKnowsPeople(['person:10' => $this->jikanPerson(10, 'P', voiceRoles: $roles)]);

        $page = fn (string $after) => $this->graphQL("{ person(by: {malId: 10}) { voiceRoles(first: 2{$after}) { pageInfo { hasNextPage hasPreviousPage endCursor } edges { node { name } } } } }");

        $cursor = $page('')->assertJsonPath('data.person.voiceRoles.pageInfo.hasNextPage', true)->json('data.person.voiceRoles.pageInfo.endCursor');
        $page(", after: \"{$cursor}\"")
            ->assertJsonPath('data.person.voiceRoles.edges.0.node.name', 'C')
            ->assertJsonPath('data.person.voiceRoles.pageInfo.hasNextPage', false)
            ->assertJsonPath('data.person.voiceRoles.pageInfo.hasPreviousPage', true);
    }

    public function test_a_person_with_nothing_answers_nulls_and_empty_lists(): void
    {
        $this->givenMyAnimeListKnowsPeople(['person:2' => $this->jikanPerson(2, 'Nobody', with: ['givenName' => null, 'familyName' => null, 'websiteUrl' => null, 'birthday' => null, 'about' => null, 'alternateNames' => []])]);

        $this->graphQL('{ person(by: {malId: 2}) { givenName familyName websiteUrl birthday about alternateNames voiceRoles { edges { role } } staffPositions { edges { positions } } mangaWork { totalCount } } }')
            ->assertExactJson(['data' => ['person' => [
                'givenName' => null, 'familyName' => null, 'websiteUrl' => null, 'birthday' => null, 'about' => null, 'alternateNames' => [],
                'voiceRoles' => ['edges' => []], 'staffPositions' => ['edges' => []], 'mangaWork' => ['totalCount' => 0],
            ]]]);
    }

    public function test_pictures_come_from_the_gallery_document_without_crawling_the_person(): void
    {
        $this->givenMyAnimeListKnowsPeople(['person-pictures:3' => $this->jikanPictures(2)]);
        $this->storedPerson(3, ['summary_only' => true]);

        $this->graphQL('{ person(by: {malId: 3}) { name pictures { totalCount edges { node { jpg { image } } } } } }')
            ->assertJsonPath('data.person.pictures.totalCount', 2)
            ->assertJsonPath('data.person.pictures.edges.0.node.jpg.image', 'https://example.test/1.jpg');

        $this->assertSame(['person-pictures:3'], $this->requested);
        $this->assertSame('people:3:pictures', CachedDocument::in('people_pictures')->sole()->request_hash);
    }

    public function test_the_pictures_of_a_level_are_read_with_one_query(): void
    {
        foreach ([1, 2, 3] as $id) {
            $this->storedPerson($id, ['summary_only' => true]);
            $this->storedDocument('people_pictures', "people:{$id}:pictures", ['pictures' => $this->jikanPictures($id)]);
        }
        $this->givenMyAnimeListKnowsPeople([]);

        $queries = $this->countMongoQueries(fn () => $this->graphQL('{ people(orderBy: MAL_ID) { edges { node { pictures { totalCount } } } } }')
            ->assertJsonPath('data.people.edges.2.node.pictures.totalCount', 3));

        $this->assertSame(2, $queries);
        $this->assertSame([], $this->requested);
    }

    public function test_a_level_of_people_selecting_the_full_page_costs_one_query_whatever_its_size(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $nodes = fn (int $count) => '{ nodes(ids: ['.implode(',', array_map(fn (int $id) => '"'.$this->gid('Person', $id).'"', range(1, $count))).']) { ... on Person { name staffPositions { edges { positions } } } } }';
        $counts = [];
        foreach ([3, 25] as $size) {
            foreach (range(1, $size) as $id) {
                Person::query()->where('mal_id', $id)->exists() || $this->storedPerson($id, ['anime_staff_positions' => [['position' => 'Music', 'anime' => ['mal_id' => $id, 'url' => 'u', 'title' => 't', 'images' => null]]]]);
            }
            $counts[$size] = $this->countMongoQueries(fn () => $this->graphQL($nodes($size))->assertJsonPath('data.nodes.2.staffPositions.edges.0.positions', ['Music']));
        }

        $this->assertSame(1, $counts[25]);
        $this->assertSame($counts[3], $counts[25]);
    }

    public function test_finds_by_global_id_and_node_answers_a_person(): void
    {
        $this->storedPerson(5, ['name' => 'Stored five']);
        $this->givenMyAnimeListKnowsPeople([]);

        $this->graphQL('query ($id: ID!) { person(by: {id: $id}) { id malId name } node(id: $id) { __typename ... on Person { name } } }', ['id' => $this->gid('Person', 5)])
            ->assertExactJson(['data' => [
                'person' => ['id' => $this->gid('Person', 5), 'malId' => 5, 'name' => 'Stored five'],
                'node' => ['__typename' => 'Person', 'name' => 'Stored five'],
            ]]);
    }

    public function test_not_found_a_foreign_id_and_the_two_keys(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);

        $this->graphQL('{ person(by: {malId: 404}) { malId } }')
            ->assertJsonPath('data.person', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false);
        $this->graphQL('query ($id: ID!) { person(by: {id: $id}) { malId } }', ['id' => $this->gid('Character', 404)])
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND');
        $this->graphQL('{ person(by: {}) { malId } }')
            ->assertJsonPath('errors.0.extensions.validation', ['by.id' => ['Give exactly one of `id` or `malId`.']]);
        $this->assertSame(['person:404'], $this->requested);
    }

    public function test_the_edges_are_walked_both_ways_between_characters_and_people(): void
    {
        $this->givenMyAnimeListKnowsPeople([
            'character:1' => $this->jikanCharacter(1, 'Spike', voices: [10 => ['Koichi Yamadera', 'Japanese']]),
            'character:2' => $this->jikanCharacter(2, 'Jet', voices: [10 => ['Koichi Yamadera', 'Japanese'], 11 => ['Someone', 'English']]),
            ...$this->yamadera(),
        ]);

        $this->graphQL('{ character(by: {malId: 1}) { name voices { language person { name voiceRoles { edges { role node { malId name voices(language: "Japanese") { person { malId } } } anime { title } } } } } } }')
            ->assertJsonMissingPath('errors')
            ->assertJsonPath('data.character.voices.0.person.name', 'Koichi Yamadera')
            ->assertJsonPath('data.character.voices.0.person.voiceRoles.edges.1.node.name', 'Jet')
            ->assertJsonPath('data.character.voices.0.person.voiceRoles.edges.1.anime.title', 'Cowboy Bebop')
            ->assertJsonPath('data.character.voices.0.person.voiceRoles.edges.1.node.voices', [['person' => ['malId' => 10]]]);
        $this->assertSame(['character:1', 'person:10', 'character:2'], $this->requested);
    }
}
