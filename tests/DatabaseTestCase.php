<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;

abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('The isolated database tests require pdo_sqlite.');
        }

        parent::setUp();
    }

    protected function beforeRefreshingDatabase(): void
    {
        $connection = $this->app['db']->connection();

        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new LogicException('Database tests may only refresh an in-memory SQLite database.');
        }
    }
}
