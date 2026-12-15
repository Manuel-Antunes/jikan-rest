<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Base class for integration tests, which need the database schema (indexes) in place.
 *
 * RefreshDatabase runs `migrate:fresh` once per test run (dropping the collections
 * with their indexes and recreating them from the squash migration), and calls
 * `beginDatabaseTransaction()` before every test. Integration test classes override
 * that method through the SyntheticMongoDbTransaction trait, which truncates the
 * collections instead of opening a MongoDB session transaction (the test container
 * runs a standalone MongoDB, which does not support transactions).
 */
abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * migrate:fresh on laravel-mongodb drops the whole database, so refuse to run against anything but the
     * Testcontainers one. A cached config ignores the URI bootstrap/integration.php puts in the environment and
     * points the suite at the developer's database: that is how `jikan` was dropped on 2026-12-14.
     */
    protected function beforeRefreshingDatabase()
    {
        $database = config('database.connections.mongodb.database');

        if ($this->app->configurationIsCached() || $database !== 'test') {
            throw new \RuntimeException(sprintf(
                'Refusing to refresh MongoDB database "%s"%s: integration tests only run against the Testcontainers '
                .'database "test". Run `php artisan config:clear` and use the integration suite bootstrap.',
                $database,
                $this->app->configurationIsCached() ? ' with a cached config' : '',
            ));
        }
    }
}
