<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * A trait for test cases which want to clear the database after each test
 *
 * @codeCoverageIgnore
 */
trait UsesSyntheticMongoDbTransaction
{
    private const TEST_DATABASE = 'test';

    public function beginDatabaseTransaction(): void
    {
        // every collection is truncated below: never do that to anything but the throwaway test database
        $database = DB::connection('mongodb')->getDatabase()->getDatabaseName();
        if ($database !== self::TEST_DATABASE) {
            throw new \RuntimeException(sprintf(
                'Refusing to truncate MongoDB database "%s": tests must run against "%s" (set by bootstrap/integration.php).',
                $database,
                self::TEST_DATABASE
            ));
        }

        // every collection, not a list: a collection missing from a list leaked state between tests (the heartbeat's
        // `failovers` turned later tests' MAL calls into failover); deleteMany keeps the indexes the migrations made
        $mongo = DB::connection('mongodb')->getDatabase();
        foreach ($mongo->listCollectionNames() as $collection) {
            if ($collection !== 'migrations' && ! str_starts_with($collection, 'system.')) {
                $mongo->selectCollection($collection)->deleteMany([]);
            }
        }
    }
}
