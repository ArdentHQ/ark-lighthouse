<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;

/**
 * Runs browser tests against a seeded sqlite file of their own, so they never
 * touch the dev database. RefreshDatabase rebuilds it once per run and rolls
 * back each test's writes.
 */
abstract class BrowserTestCase extends TestCase
{
    protected bool $seed = true;

    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $database = $app->databasePath('browser.sqlite');

        if (! file_exists($database)) {
            touch($database);
        }

        $app->make('config')->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => $database,
        ]);

        return $app;
    }
}
