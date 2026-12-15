<?php

namespace Tests\Concerns;

use Jikan\Exception\BadResponseException;
use Jikan\Model\Character\Animeography;
use Jikan\Model\Character\Character as JikanCharacter;
use Jikan\Model\Character\Mangaography;
use Jikan\Model\Character\VoiceActor;
use Jikan\Model\Common\AnimeMeta;
use Jikan\Model\Common\CharacterMeta;
use Jikan\Model\Common\MangaMeta;
use Jikan\Model\Common\PersonMeta;
use Jikan\Model\Person\AnimeStaffPosition;
use Jikan\Model\Person\Person as JikanPerson;
use Jikan\Model\Person\PublishedManga;
use Jikan\Model\Person\VoiceActingRole;
use Jikan\Model\Resource\CharacterImageResource\CharacterImageResource;
use Jikan\Model\Resource\PersonImageResource\PersonImageResource;
use Jikan\Model\Search\CharacterSearch;
use Jikan\Model\Search\CharacterSearchListItem;
use Jikan\Model\Search\PersonSearch;
use Jikan\Model\Search\PersonSearchListItem;
use Jikan\Model\Top\TopCharacterListItem;
use Jikan\Model\Top\TopCharacters;
use Jikan\Model\Top\TopPeople;
use Jikan\Model\Top\TopPersonListItem;
use Jikan\MyAnimeList\MalClient;

/**
 * MyAnimeList answers the characters and the people (never the network). Needs UsesFakeMyAnimeList for jikanModel().
 * `$requested` lists what was asked, in order.
 */
trait UsesFakePeopleMyAnimeList
{
    /**
     * The keys are `character:{id}`, `person:{id}`, `character-pictures:{id}`, `person-pictures:{id}`,
     * `top-characters:{page}`, `top-people:{page}`, `search-characters:{query}:{letter}:{page}` and
     * `search-people:{query}:{letter}:{page}` (the letter and the query are empty when not given); the value is what the
     * Jikan client returns (see the jikan* builders), or a Throwable to throw. Any other request is a 404.
     *
     * @param  array<string, mixed>  $answers
     */
    protected function givenMyAnimeListKnowsPeople(array $answers): void
    {
        $client = \Mockery::mock(MalClient::class);
        $id = fn ($request) => (int) preg_replace('~\D~', '', parse_url($request->getPath(), PHP_URL_PATH));
        $search = function ($request, string $kind) use ($answers) {
            parse_str((string) parse_url($request->getPath(), PHP_URL_QUERY), $query);
            $page = isset($query['show']) ? intdiv((int) $query['show'], 50) + 1 : 1;

            return $this->peopleAnswered($answers, "search-{$kind}:".($query['q'] ?? '').':'.($query['letter'] ?? '').":{$page}");
        };

        $client->shouldReceive('getCharacter')->andReturnUsing(fn ($request) => $this->peopleAnswered($answers, 'character:'.$id($request)));
        $client->shouldReceive('getPerson')->andReturnUsing(fn ($request) => $this->peopleAnswered($answers, 'person:'.$id($request)));
        $client->shouldReceive('getCharacterPictures')->andReturnUsing(fn ($request) => $this->peopleAnswered($answers, 'character-pictures:'.$id($request)));
        $client->shouldReceive('getPersonPictures')->andReturnUsing(fn ($request) => $this->peopleAnswered($answers, 'person-pictures:'.$id($request)));
        $client->shouldReceive('getTopCharacters')->andReturnUsing(fn ($request) => $this->peopleAnswered($answers, "top-characters:{$request->getPage()}"));
        $client->shouldReceive('getTopPeople')->andReturnUsing(fn ($request) => $this->peopleAnswered($answers, "top-people:{$request->getPage()}"));
        $client->shouldReceive('getCharacterSearch')->andReturnUsing(fn ($request) => $search($request, 'characters'));
        $client->shouldReceive('getPersonSearch')->andReturnUsing(fn ($request) => $search($request, 'people'));
        $this->app->instance('JikanParser', $client);
    }

    private function peopleAnswered(array $answers, string $key): mixed
    {
        $this->requested[] = $key;
        $answer = $answers[$key] ?? new BadResponseException('Not found', 404);

        return $answer instanceof \Throwable ? throw $answer : $answer;
    }

    private function jikanImages(): array
    {
        return ['jpg' => ['image_url' => 'https://example.test/c.jpg']];
    }

    /**
     * @param  array<int, string>  $anime  anime id => title, with the role `Main`
     * @param  array<int, string>  $manga  manga id => title, with the role `Supporting`
     * @param  array<int, array{string, string}>  $voices  person id => [name, language]
     */
    protected function jikanCharacter(int $id, string $name, array $anime = [], array $manga = [], array $voices = [], array $with = []): JikanCharacter
    {
        return $this->jikanModel(JikanCharacter::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/character/{$id}", 'name' => $name, 'nameKanji' => "{$name} 漢字",
            'nicknames' => ["{$name}-chan", "Little {$name}"], 'about' => "About {$name}.", 'memberFavorites' => 500 + $id,
            'images' => CharacterImageResource::factory("https://cdn.myanimelist.net/images/characters/1/{$id}.jpg"),
            'animeography' => array_map(fn (int $animeId, string $title) => $this->jikanModel(Animeography::class, [
                'anime' => new AnimeMeta($title, "https://myanimelist.net/anime/{$animeId}/x", "https://cdn.myanimelist.net/images/anime/1/{$animeId}.jpg"), 'role' => 'Main',
            ]), array_keys($anime), $anime),
            'mangaography' => array_map(fn (int $mangaId, string $title) => $this->jikanModel(Mangaography::class, [
                'manga' => new MangaMeta($title, "https://myanimelist.net/manga/{$mangaId}/x", "https://cdn.myanimelist.net/images/manga/1/{$mangaId}.jpg"), 'role' => 'Supporting',
            ]), array_keys($manga), $manga),
            'voiceActors' => array_map(fn (int $personId, array $voice) => $this->jikanModel(VoiceActor::class, [
                'person' => new PersonMeta($voice[0], "https://myanimelist.net/people/{$personId}/x", "https://cdn.myanimelist.net/images/voiceactors/1/{$personId}.jpg"), 'language' => $voice[1],
            ]), array_keys($voices), $voices),
            ...$with,
        ]);
    }

    /**
     * @param  array<int, array{string, string, string}>  $voiceRoles  character id => [character name, anime title, role]; the anime id is the character id + 1000
     * @param  array<int, array{string, string}>  $staff  anime id => [title, position]
     * @param  array<int, array{string, string}>  $manga  manga id => [title, position]
     */
    protected function jikanPerson(int $id, string $name, array $voiceRoles = [], array $staff = [], array $manga = [], array $with = []): JikanPerson
    {
        return $this->jikanModel(JikanPerson::class, [
            'malId' => $id, 'url' => "https://myanimelist.net/people/{$id}", 'name' => $name, 'givenName' => 'Given', 'familyName' => $name,
            'alternateNames' => ["{$name}-san"], 'websiteUrl' => 'https://example.test/site', 'birthday' => new \DateTimeImmutable('1962-12-04'),
            'about' => "About {$name}.", 'memberFavorites' => 900 + $id,
            'images' => PersonImageResource::factory("https://cdn.myanimelist.net/images/voiceactors/1/{$id}.jpg"),
            'voiceActingRoles' => array_map(fn (int $characterId, array $role) => $this->jikanModel(VoiceActingRole::class, [
                'role' => $role[2],
                'anime' => new AnimeMeta($role[1], 'https://myanimelist.net/anime/'.($characterId + 1000).'/x', 'https://cdn.myanimelist.net/images/anime/1/'.($characterId + 1000).'.jpg'),
                'character' => new CharacterMeta($role[0], "https://myanimelist.net/character/{$characterId}/x", "https://cdn.myanimelist.net/images/characters/1/{$characterId}.jpg"),
            ]), array_keys($voiceRoles), $voiceRoles),
            'animeStaffPositions' => array_map(fn (int $animeId, array $entry) => $this->jikanModel(AnimeStaffPosition::class, [
                'position' => $entry[1],
                'anime' => new AnimeMeta($entry[0], "https://myanimelist.net/anime/{$animeId}/x", "https://cdn.myanimelist.net/images/anime/1/{$animeId}.jpg"),
            ]), array_keys($staff), $staff),
            'publishedManga' => array_map(fn (int $mangaId, array $entry) => $this->jikanModel(PublishedManga::class, [
                'position' => $entry[1],
                'mangaMeta' => new MangaMeta($entry[0], "https://myanimelist.net/manga/{$mangaId}/x", "https://cdn.myanimelist.net/images/manga/1/{$mangaId}.jpg"),
            ]), array_keys($manga), $manga),
            ...$with,
        ]);
    }

    /** @param  int[]  $ids  a page of the top of characters, best first; the title is `Top character {id}` */
    protected function jikanTopCharacters(array $ids, bool $hasNextPage = true): TopCharacters
    {
        return $this->jikanModel(TopCharacters::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 20,
            'results' => array_map(fn (int $id) => $this->jikanModel(TopCharacterListItem::class, [
                'malId' => $id, 'rank' => $id, 'title' => "Top character {$id}", 'url' => "https://myanimelist.net/character/{$id}",
                'images' => CharacterImageResource::factory("https://cdn.myanimelist.net/images/characters/1/{$id}.jpg"),
                'nameKanji' => '岡', 'animeography' => [], 'mangaography' => [], 'favorites' => 1000 - $id,
            ]), $ids),
        ]);
    }

    /** @param  int[]  $ids  a page of the top of people, best first; the title is `Top person {id}` */
    protected function jikanTopPeople(array $ids, bool $hasNextPage = true): TopPeople
    {
        return $this->jikanModel(TopPeople::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 20,
            'results' => array_map(fn (int $id) => $this->jikanModel(TopPersonListItem::class, [
                'malId' => $id, 'rank' => $id, 'title' => "Top person {$id}", 'url' => "https://myanimelist.net/people/{$id}",
                'images' => PersonImageResource::factory("https://cdn.myanimelist.net/images/voiceactors/1/{$id}.jpg"),
                'nameKanji' => '岡', 'favorites' => 1000 - $id, 'birthday' => new \DateTimeImmutable('1970-01-02'),
            ]), $ids),
        ]);
    }

    /** @param  int[]  $ids  a page of a search for characters; the name is `Found character {id}` */
    protected function jikanCharacterSearch(array $ids, bool $hasNextPage = false): CharacterSearch
    {
        return $this->jikanModel(CharacterSearch::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 1,
            'results' => array_map(fn (int $id) => $this->jikanModel(CharacterSearchListItem::class, [
                'malId' => $id, 'url' => "https://myanimelist.net/character/{$id}", 'name' => "Found character {$id}", 'alternativeNames' => ['Nick'],
                'images' => CharacterImageResource::factory("https://cdn.myanimelist.net/images/characters/1/{$id}.jpg"), 'anime' => [], 'manga' => [],
            ]), $ids),
        ]);
    }

    /** @param  int[]  $ids  a page of a search for people; the name is `Found person {id}` */
    protected function jikanPersonSearch(array $ids, bool $hasNextPage = false): PersonSearch
    {
        return $this->jikanModel(PersonSearch::class, [
            'hasNextPage' => $hasNextPage,
            'lastVisiblePage' => 1,
            'results' => array_map(fn (int $id) => $this->jikanModel(PersonSearchListItem::class, [
                'malId' => $id, 'url' => "https://myanimelist.net/people/{$id}", 'name' => "Found person {$id}", 'alternativeNames' => ['Nick'],
                'images' => PersonImageResource::factory("https://cdn.myanimelist.net/images/voiceactors/1/{$id}.jpg"),
            ]), $ids),
        ]);
    }

    /** @param  int  $count  pictures of a gallery, as the client returns them */
    protected function jikanPictures(int $count): array
    {
        return array_map(fn (int $n) => ['jpg' => ['image_url' => "https://example.test/{$n}.jpg"], 'webp' => ['image_url' => "https://example.test/{$n}.webp"]], range(1, $count));
    }
}
