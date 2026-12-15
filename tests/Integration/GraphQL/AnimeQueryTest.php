<?php

namespace Tests\Integration\GraphQL;

use App\Models\Anime;
use App\Providers\SourceHeartbeatProvider;
use Illuminate\Support\Facades\Cache;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\Concerns\UsesFakeMyAnimeList;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class AnimeQueryTest extends IntegrationTestCase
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
    }

    private function storedAnime(int $id, \DateTimeInterface $modifiedAt): Anime
    {
        return Anime::factory()->createOne([
            'mal_id' => $id,
            'title' => "Stored {$id}",
            'createdAt' => $modifiedAt,
            'modifiedAt' => $modifiedAt,
        ]);
    }

    public function test_cache_hit_does_not_scrape(): void
    {
        $this->givenMyAnimeListKnows([1 => 'Upstream']);
        $this->storedAnime(1, now());

        $queries = $this->countMongoQueries(function () {
            $this->graphQL('{ anime(by: {malId: 1}) { id title } }')
                ->assertExactJson(['data' => ['anime' => ['id' => $this->gid('Anime', 1), 'title' => 'Stored 1']]]);
        });

        $this->assertSame([], $this->scraped);
        $this->assertSame(1, $queries);
    }

    public function test_cache_miss_scrapes_once_and_stores_the_document(): void
    {
        $this->givenMyAnimeListKnows([2 => 'Cowboy Bebop']);

        $this->graphQL('{ anime(by: {malId: 2}) { id malId aid title startDate endDate } }')
            ->assertExactJson(['data' => ['anime' => [
                'id' => $this->gid('Anime', 2), 'malId' => 2, 'aid' => 2, 'title' => 'Cowboy Bebop', 'startDate' => '1998-04-03', 'endDate' => '1999-04-24',
            ]]]);

        $this->assertSame([2], $this->scraped);
        $stored = Anime::where('mal_id', 2)->first();
        $this->assertSame('Cowboy Bebop', $stored->title);
        $this->assertSame('anime:2', $stored->request_hash);
        $this->assertNotNull($stored->createdAt);

        // the second request is served from the base
        $this->graphQL('{ anime(by: {malId: 2}) { title } }')->assertJsonPath('data.anime.title', 'Cowboy Bebop');
        $this->assertSame([2], $this->scraped);
    }

    public function test_expired_document_is_scraped_again_and_updated_in_place(): void
    {
        $this->givenMyAnimeListKnows([3 => 'Fresh title']);
        $this->storedAnime(3, now()->subDays(2));

        $this->graphQL('{ anime(by: {malId: 3}) { title } }')->assertJsonPath('data.anime.title', 'Fresh title');

        $this->assertSame([3], $this->scraped);
        $this->assertSame(1, Anime::where('mal_id', 3)->count());
        $this->assertTrue(Anime::where('mal_id', 3)->first()->modifiedAt->isAfter(now()->subMinute()));
    }

    public function test_not_found_is_not_retryable_and_the_negative_cache_stops_a_second_scrape(): void
    {
        $this->givenMyAnimeListKnows([]);

        foreach ([1, 2] as $_) {
            $this->graphQL('{ anime(by: {malId: 404}) { malId } }')
                ->assertJsonPath('data.anime', null)
                ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
                ->assertJsonPath('errors.0.extensions.retryable', false);
        }

        $this->assertSame([404], $this->scraped);
    }

    public function test_finds_by_global_id(): void
    {
        $this->givenMyAnimeListKnows([]);
        $this->storedAnime(5, now());

        $this->graphQL('query ($id: ID!) { anime(by: {id: $id}) { id malId aid title } }', ['id' => $this->gid('Anime', 5)])
            ->assertExactJson(['data' => ['anime' => ['id' => $this->gid('Anime', 5), 'malId' => 5, 'aid' => 5, 'title' => 'Stored 5']]]);
    }

    public function test_global_id_of_another_type_is_not_found_and_not_retryable(): void
    {
        $this->givenMyAnimeListKnows([5 => 'An anime with the same number']);
        $this->storedAnime(5, now());

        $this->graphQL('query ($id: ID!) { anime(by: {id: $id}) { malId } }', ['id' => $this->gid('Manga', 5)])
            ->assertJsonPath('data.anime', null)
            ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
            ->assertJsonPath('errors.0.extensions.retryable', false);
        $this->assertSame([], $this->scraped);
    }

    public function test_malformed_global_id_is_a_clear_client_error(): void
    {
        foreach (['not-a-global-id', base64_encode('Anime')] as $id) {
            $this->graphQL('query ($id: ID!) { anime(by: {id: $id}) { malId } }', ['id' => $id])
                ->assertJsonPath('data.anime', null)
                ->assertJsonPath('errors.0.message', "`{$id}` is not a valid global id.");
        }
    }

    public function test_exactly_one_key_is_required(): void
    {
        $id = $this->gid('Anime', 5);
        $none = "OneOf input object 'AnimeBy' must specify exactly one field.";

        // `AnimeBy` is `@oneOf`: graphql-php refuses it while validating, before anything resolves
        foreach (['{}' => $none, "{id: \"{$id}\", malId: 5}" => "OneOf input object 'AnimeBy' must specify exactly one field, but 2 fields were provided."] as $by => $message) {
            $this->graphQL("{ anime(by: {$by}) { malId } }")
                ->assertJsonMissingPath('data')
                ->assertJsonCount(1, 'errors')
                ->assertJsonPath('errors.0.message', $message);
        }
        // the same through variables, and a key given as null is no key
        foreach ([[], ['id' => $id, 'malId' => 5], ['malId' => null]] as $by) {
            $this->graphQL('query ($by: AnimeBy!) { anime(by: $by) { malId } }', ['by' => $by])
                ->assertJsonMissingPath('data.anime.malId')
                ->assertJsonCount(1, 'errors');
        }
        $this->graphQL('{ __type(name: "AnimeBy") { isOneOf } }')->assertJsonPath('data.__type.isOneOf', true);
        $this->assertSame([], $this->scraped);
    }

    public function test_unreachable_source_serves_the_stored_copy_or_fails_retryably(): void
    {
        SourceHeartbeatProvider::setFailoverLock(time());
        try {
            $this->givenMyAnimeListKnows([]);
            $this->storedAnime(6, now()->subDays(2));

            $this->graphQL('{ anime(by: {malId: 6}) { title } }')->assertJsonPath('data.anime.title', 'Stored 6');
            $this->graphQL('{ anime(by: {malId: 7}) { title } }')
                ->assertJsonPath('errors.0.extensions.code', 'NOT_FOUND')
                ->assertJsonPath('errors.0.extensions.retryable', true);
            $this->assertSame([], $this->scraped);
        } finally {
            SourceHeartbeatProvider::clearFailoverLock();
        }
    }
}
