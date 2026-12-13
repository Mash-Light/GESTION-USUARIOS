<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.default');
        $database = $app['db']->connection()->getDatabaseName();

        if (! $app->environment('testing') || $connection !== 'mysql'
            || $database !== 'gestion_usuarios_senior_test') {
            throw new \RuntimeException('Tests require the isolated gestion_usuarios_senior_test MySQL database.');
        }

        return $app;
    }
}
