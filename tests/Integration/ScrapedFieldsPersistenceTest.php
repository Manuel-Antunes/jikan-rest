<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use App\Models\Producers;
use App\Models\Profile;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * The models used to whitelist their scraped fields ($fillable), so a field the scraper returned but the list
 * lacked was silently dropped when the document was first stored. Everything scraped is stored now.
 */
final class ScrapedFieldsPersistenceTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    /** Makes the model's static scrape() return $scraped; the model and the database are real. */
    private function givenMalReturns(array $scraped): void
    {
        $this->app->instance('JikanParser', new class
        {
            public function __call(string $name, array $arguments)
            {
                return null;
            }
        });
        $this->app->instance('SerializerV4', new class(json_encode($scraped))
        {
            public function __construct(private readonly string $scraped) {}

            public function serialize(): string
            {
                return $this->scraped;
            }
        });
    }

    public function test_producer_name_and_external_links_are_persisted()
    {
        $externalLinks = [['name' => 'Official Site', 'url' => 'https://example.com']];
        $this->givenMalReturns(['mal_id' => 77, 'name' => 'Studio Test', 'external_links' => $externalLinks, 'titles' => [['type' => 'Default', 'title' => 'Studio Test']]]);

        Producers::resolveFresh(77);

        $stored = Producers::where('mal_id', 77)->firstOrFail();
        $this->assertSame('Studio Test', $stored->name);
        $this->assertEquals($externalLinks, $stored->external_links);
    }

    public function test_anime_external_and_streaming_links_are_persisted()
    {
        $links = [['name' => 'Crunchyroll', 'url' => 'https://example.com/watch']];
        $this->givenMalReturns(['mal_id' => 5, 'title' => 'Cowboy Bebop', 'aired' => ['from' => null, 'to' => null], 'external_links' => $links, 'streaming_links' => $links]);

        Anime::resolveFresh(5);

        $stored = Anime::where('mal_id', 5)->firstOrFail();
        $this->assertEquals($links, $stored->external_links);
        $this->assertEquals($links, $stored->streaming_links);
    }

    public function test_profile_last_updates_are_persisted()
    {
        $updates = ['anime' => [['entry' => ['mal_id' => 1]]]];
        $this->givenMalReturns(['mal_id' => 9, 'username' => 'kompot', 'last_updates' => $updates, 'external_links' => []]);

        Profile::resolveFresh('kompot');

        $stored = Profile::where('username', 'kompot')->firstOrFail();
        $this->assertEquals($updates, $stored->last_updates);
        $this->assertSame([], $stored->external_links);
    }
}
