<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Manga;
use App\Models\Person;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesFakePeopleMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** The base of the tests of Character and Person: MyAnimeList faked, the base empty, and the helpers to fill it. */
abstract class PeopleTestCase extends IntegrationTestCase
{
    use MakesGraphQLRequests;
    use UsesFakeMyAnimeList;
    use UsesFakePeopleMyAnimeList;
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class, Manga::class, Character::class, Person::class];
        Cache::flush();
    }

    /** A character of the base as a full document (the page was crawled), fresh unless `$with` says otherwise. */
    protected function storedCharacter(int $id, array $with = []): Character
    {
        return Character::factory()->createOne([
            'mal_id' => $id, 'name' => "Stored {$id}", 'url' => "https://myanimelist.net/character/{$id}",
            'images' => ['jpg' => ['image_url' => "https://example.test/c{$id}.jpg"]], 'member_favorites' => $id * 10, 'summary_only' => false,
            'createdAt' => now(), 'modifiedAt' => now(), ...$with,
        ]);
    }

    protected function storedPerson(int $id, array $with = []): Person
    {
        return Person::factory()->createOne([
            'mal_id' => $id, 'name' => "Stored {$id}", 'url' => "https://myanimelist.net/people/{$id}",
            'images' => ['jpg' => ['image_url' => "https://example.test/p{$id}.jpg"]], 'member_favorites' => $id * 10, 'summary_only' => false,
            'createdAt' => now(), 'modifiedAt' => now(), ...$with,
        ]);
    }

    /** What a list page of MyAnimeList leaves in the base: a summary. */
    protected function summaryCharacter(int $id, array $with = []): Character
    {
        return $this->storedCharacter($id, ['summary_only' => true, ...$with]);
    }

    protected function storedDocument(string $collection, string $key, array $attributes): void
    {
        DB::table($collection)->insert(['request_hash' => $key, 'createdAt' => now(), 'modifiedAt' => now(), ...$attributes]);
    }

    /** @return int[] the MyAnimeList numbers of the nodes of the connection at `$path` of the response */
    protected function nodeIds(TestResponse $response, string $path, string $type): array
    {
        return array_map(fn (array $edge) => (int) substr(base64_decode($edge['node']['id']), strlen($type) + 1), $response->json($path.'.edges'));
    }
}
