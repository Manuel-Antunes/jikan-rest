<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\Models\Anime;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;
use Typesense\Client as Typesense;

class SearchDoctorTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public function test_a_collection_in_step_with_the_config_and_the_database_has_no_issue(): void
    {
        Anime::factory(2)->create();

        $this->assertSame(['stored' => 2, 'indexed' => 2, 'issues' => []], $this->animeRow());
    }

    public function test_a_document_saved_without_being_indexed_is_reported(): void
    {
        Anime::factory()->create();
        Anime::withoutSyncingToSearch(fn () => Anime::factory()->create());

        $row = $this->animeRow();
        $this->assertSame(['2 stored, 1 indexed'], $row['issues']);
        $this->assertSame(1, $this->exitCode);
    }

    public function test_a_collection_older_than_the_config_is_reported_with_the_fix(): void
    {
        // a collection created before `popularity` and the other sortable fields were declared
        $typesense = new Typesense(config('scout.typesense.client-settings'));
        $typesense->collections->create(['name' => (new Anime)->searchableAs(), 'fields' => [
            ['name' => '.*', 'type' => 'auto'],
            ['name' => 'title', 'type' => 'string', 'sort' => true],
        ]]);

        $issues = $this->animeRow()['issues'];
        $this->assertContains('popularity missing', $issues);
        $this->assertContains('run scout:flush + scout:import', $issues);
        $this->assertNotContains('title missing', $issues);
    }

    public function test_with_the_mongo_driver_there_is_nothing_to_check(): void
    {
        config(['scout.driver' => 'mongo']);

        $this->assertSame(0, Artisan::call('search:doctor'));
        $this->assertStringContainsString('there is no Typesense to check', Artisan::output());
    }

    private int $exitCode = 0;

    /** @return array{stored: int, indexed: ?int, issues: list<string>} */
    private function animeRow(): array
    {
        $this->exitCode = Artisan::call('search:doctor', ['--json' => true]);
        $row = collect(json_decode(Artisan::output(), true))->firstWhere('model', Anime::class);

        return ['stored' => $row['stored'], 'indexed' => $row['indexed'], 'issues' => $row['issues']];
    }
}
