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
}