<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety net: the tests wipe and refill the database they run on, so they
     * must only ever run on the throw-away in-memory database from phpunit.xml.
     * If the app is pointed at a real database (for example because the config
     * was cached with `php artisan config:cache`), stop before touching anything.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.$connection.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Refusing to run tests on the \"$connection\" database \"$database\". "
                .'Run `php artisan config:clear` and try again; tests must use the in-memory SQLite database from phpunit.xml.'
            );
        }

        return $app;
    }
}
