<?php

namespace Tests\Integration\GraphQL;

use App\Models\CachedDocument;
use App\Models\Character;
use Illuminate\Testing\TestResponse;
use Jikan\Exception\BadResponseException;

/** The roots of the people family: where each list is read from (MyAnimeList, or the local catalog) and what it answers. */
class PeopleRootsTest extends PeopleTestCase
{
    private function names(TestResponse $response, string $path): array
    {
        return array_column(array_column($response->json($path.'.edges'), 'node'), 'name');
    }

    public function test_the_top_of_characters_is_my_anime_lists_in_its_order_as_summaries(): void
    {
        $this->givenMyAnimeListKnowsPeople(['top-characters:1' => $this->jikanTopCharacters([30, 10, 20])]);

        $response = $this->graphQL('{ topCharacters(first: 2) { totalCount pageInfo { hasNextPage endCursor } edges { cursor node { id malId name url images { jpg { image } } } } } }')
            ->assertJsonPath('data.topCharacters.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.topCharacters.totalCount', null)
            ->assertJsonPath('data.topCharacters.edges.0.node', [
                'id' => $this->gid('Character', 30), 'malId' => 30, 'name' => 'Top character 30', 'url' => 'https://myanimelist.net/character/30',
                'images' => ['jpg' => ['image' => 'https://cdn.myanimelist.net/images/characters/1/30.jpg']],
            ]);
        $this->assertSame(['Top character 30', 'Top character 10'], $this->names($response, 'data.topCharacters'));
        $this->assertSame(['top-characters:1'], $this->requested, 'the summary fields need no crawl of the characters');
        $this->assertTrue(Character::query()->where('mal_id', 30)->sole()->summary_only);

        $cursor = $response->json('data.topCharacters.pageInfo.endCursor');
        $this->graphQL("{ topCharacters(first: 2, after: \"{$cursor}\") { edges { node { name } } } }")->assertJsonPath('data.topCharacters.edges.0.node.name', 'Top character 20');
        $this->assertSame(['top-characters:1'], $this->requested, 'the second window is the stored page');
    }

    public function test_the_favorites_of_a_person_of_the_top_need_the_full_page(): void
    {
        $this->givenMyAnimeListKnowsPeople(['top-people:1' => $this->jikanTopPeople([5, 6]), 'person:5' => $this->jikanPerson(5, 'Five'), 'person:6' => $this->jikanPerson(6, 'Six')]);

        $this->graphQL('{ topPeople { edges { node { name favorites } } } }')
            ->assertJsonPath('data.topPeople.edges.0.node.favorites', 905)
            ->assertJsonPath('data.topPeople.edges.1.node.favorites', 906);
        $this->assertSame(['top-people:1', 'person:5', 'person:6'], $this->requested);
    }

    public function test_the_tops_fall_back_to_the_local_catalog_by_favorites_when_my_anime_list_is_down(): void
    {
        $this->givenMyAnimeListKnowsPeople(['top-characters:1' => new BadResponseException('Server error', 500), 'top-people:1' => new BadResponseException('Server error', 500)]);
        foreach ([1 => 10, 2 => 30, 3 => 20] as $id => $favorites) {
            $this->storedCharacter($id, ['member_favorites' => $favorites]);
            $this->storedPerson($id, ['member_favorites' => $favorites]);
        }
        $this->storedCharacter(4, ['member_favorites' => null]);

        $this->assertSame(['Stored 2', 'Stored 3', 'Stored 1'], $this->names($this->graphQL('{ topCharacters { edges { node { name } } } }'), 'data.topCharacters'));
        $this->assertSame(['Stored 2', 'Stored 3'], $this->names($this->graphQL('{ topPeople(first: 2) { edges { node { name } } } }'), 'data.topPeople'));
        $this->graphQL('{ topPeople(first: 2) { pageInfo { hasNextPage } } }')->assertJsonPath('data.topPeople.pageInfo.hasNextPage', true);
    }

    public function test_a_text_is_searched_on_my_anime_list_and_stored_as_summaries(): void
    {
        $this->givenMyAnimeListKnowsPeople(['search-characters:spike::1' => $this->jikanCharacterSearch([7, 3])]);

        $query = '{ characters(query: " Spike ") { totalCount edges { node { id name } } } }';
        $this->graphQL($query)
            ->assertJsonPath('data.characters.totalCount', 2)
            ->assertJsonPath('data.characters.edges.0.node', ['id' => $this->gid('Character', 7), 'name' => 'Found character 7'])
            ->assertJsonPath('data.characters.edges.1.node.name', 'Found character 3');
        $this->graphQL($query)->assertJsonCount(2, 'data.characters.edges');

        $this->assertSame(['search-characters:spike::1'], $this->requested, 'the second answer is the stored page');
        $this->assertSame([7, 3], CachedDocument::in('catalog_feeds')->where('request_hash', 'character:search:'.sha1('spike').':1')->sole()->ids);
    }

    public function test_a_letter_is_a_search_of_my_anime_list_too(): void
    {
        $this->givenMyAnimeListKnowsPeople(['search-people::A:1' => $this->jikanPersonSearch([1, 2]), 'search-characters::K:1' => $this->jikanCharacterSearch([5])]);

        $this->assertSame(['Found person 1', 'Found person 2'], $this->names($this->graphQL('{ people(letter: "a") { edges { node { name } } } }'), 'data.people'));
        $this->assertSame(['Found character 5'], $this->names($this->graphQL('{ characters(letter: "K") { edges { node { name } } } }'), 'data.characters'));
        $this->assertSame(['search-people::A:1', 'search-characters::K:1'], $this->requested);
        $this->assertSame([1, 2], CachedDocument::in('catalog_feeds')->where('request_hash', 'person:letter:A:1')->sole()->ids);
    }

    public function test_a_letter_is_one_letter_and_does_not_go_with_a_text(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);

        foreach (['letter: "ab"', 'letter: "1"', 'letter: "a", query: "abc"'] as $arguments) {
            $this->graphQL("{ characters({$arguments}) { edges { node { name } } } }")->assertJsonPath('errors.0.extensions.validation.letter.0', fn ($message) => is_string($message));
        }
        $this->assertSame([], $this->requested);
    }

    public function test_a_sort_is_the_local_catalog_with_the_rest_semantics(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $this->storedCharacter(1, ['name' => 'Charlie', 'member_favorites' => 5]);
        $this->storedCharacter(2, ['name' => 'alice', 'member_favorites' => 50]);
        $this->storedCharacter(3, ['name' => 'Bob', 'member_favorites' => 20]);
        $this->storedCharacter(4, ['name' => 'Bobby', 'member_favorites' => 20]);

        $names = fn (string $arguments) => $this->names($this->graphQL('{ characters'.($arguments === '' ? '' : "({$arguments})").' { edges { node { name } } } }'), 'data.characters');

        $this->assertSame(['Charlie', 'alice', 'Bob', 'Bobby'], $names(''), 'nothing at all: by mal_id');
        $this->assertSame(['Charlie', 'alice', 'Bob', 'Bobby'], $names('sort: ASC'));
        $this->assertSame(['Bobby', 'Bob', 'alice', 'Charlie'], $names('sort: DESC'));
        $this->assertSame(['Bob', 'Bobby', 'Charlie', 'alice'], $names('orderBy: NAME'));
        $this->assertSame(['alice', 'Bob', 'Bobby', 'Charlie'], $names('orderBy: FAVORITES, sort: DESC'));
        $this->assertSame(['Charlie', 'Bob', 'Bobby', 'alice'], $names('orderBy: FAVORITES'));
        $this->assertSame(['Bobby', 'Bob'], $names('letter: "B", orderBy: NAME, sort: DESC'), 'a letter is a name that starts with it');
        $this->assertSame([], $this->requested, 'none of them asks MyAnimeList');
    }

    public function test_a_sort_with_a_text_searches_the_local_engine(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $this->storedCharacter(1, ['name' => 'Spike Spiegel', 'member_favorites' => 5]);
        $this->storedCharacter(2, ['name' => 'Spike Jones', 'member_favorites' => 50]);
        $this->storedCharacter(3, ['name' => 'Faye Valentine', 'member_favorites' => 500]);

        $response = $this->graphQL('{ characters(query: "spike", orderBy: FAVORITES, sort: DESC) { edges { node { name } } } }');

        $this->assertSame(['Spike Jones', 'Spike Spiegel'], $this->names($response, 'data.characters'));
        $this->assertSame([], $this->requested);
    }

    public function test_people_are_sorted_by_birthday(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $this->storedPerson(1, ['name' => 'Young', 'birthday' => '1990-01-01T00:00:00+00:00']);
        $this->storedPerson(2, ['name' => 'Old', 'birthday' => '1950-06-01T00:00:00+00:00']);

        $this->assertSame(['Old', 'Young'], $this->names($this->graphQL('{ people(orderBy: BIRTHDAY) { edges { node { name birthday } } } }'), 'data.people'));
        $this->graphQL('{ people(orderBy: BIRTHDAY, sort: DESC) { edges { node { birthday } } } }')->assertJsonPath('data.people.edges.0.node.birthday', '1990-01-01');
    }

    public function test_local_windows_page_with_cursors(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        foreach (range(1, 5) as $id) {
            $this->storedPerson($id);
        }

        $first = $this->graphQL('{ people(first: 2) { pageInfo { hasNextPage hasPreviousPage endCursor } edges { node { name } } } }')
            ->assertJsonPath('data.people.pageInfo.hasNextPage', true)
            ->assertJsonPath('data.people.pageInfo.hasPreviousPage', false);
        $cursor = $first->json('data.people.pageInfo.endCursor');

        $this->graphQL("{ people(first: 2, after: \"{$cursor}\") { pageInfo { hasNextPage hasPreviousPage } edges { node { name } } } }")
            ->assertJsonPath('data.people.edges.0.node.name', 'Stored 3')
            ->assertJsonPath('data.people.pageInfo.hasPreviousPage', true)
            ->assertJsonPath('data.people.pageInfo.hasNextPage', true);
    }

    public function test_a_text_without_my_anime_list_is_the_local_search(): void
    {
        $this->givenMyAnimeListKnowsPeople(['search-people:yamadera::1' => new BadResponseException('Server error', 500)]);
        $this->storedPerson(1, ['name' => 'Koichi Yamadera']);
        $this->storedPerson(2, ['name' => 'Someone Else']);

        $this->assertSame(['Koichi Yamadera'], $this->names($this->graphQL('{ people(query: "yamadera") { edges { node { name } } } }'), 'data.people'));
        $this->assertSame(['search-people:yamadera::1'], $this->requested);
    }

    public function test_a_text_my_anime_list_refuses_is_not_asked(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $this->storedPerson(1, ['name' => 'Ab Cd']);

        $this->assertSame(['Ab Cd'], $this->names($this->graphQL('{ people(query: "ab") { edges { node { name } } } }'), 'data.people'));
        $this->assertSame([], $this->requested);
    }

    public function test_the_random_roots_answer_a_stored_entity_or_null_for_an_empty_catalog(): void
    {
        $this->givenMyAnimeListKnowsPeople([]);
        $this->graphQL('{ randomCharacter { id } randomPerson { id } }')->assertExactJson(['data' => ['randomCharacter' => null, 'randomPerson' => null]]);

        $this->storedCharacter(7, ['name' => 'Only character']);
        $this->storedPerson(8, ['name' => 'Only person']);
        $this->graphQL('{ randomCharacter { id name } randomPerson { id name } }')->assertExactJson(['data' => [
            'randomCharacter' => ['id' => $this->gid('Character', 7), 'name' => 'Only character'],
            'randomPerson' => ['id' => $this->gid('Person', 8), 'name' => 'Only person'],
        ]]);
        $this->assertSame([], $this->requested);
    }

    public function test_a_random_summary_hydrates_for_the_page_fields(): void
    {
        $this->givenMyAnimeListKnowsPeople(['character:7' => $this->jikanCharacter(7, 'Seven', anime: [1 => 'A'])]);
        $this->summaryCharacter(7);

        $this->graphQL('{ randomCharacter { name animeography { totalCount } } }')->assertJsonPath('data.randomCharacter.animeography.totalCount', 1);
        $this->assertSame(['character:7'], $this->requested);
    }
}
