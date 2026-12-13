<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if ($app['db']->connection()->getDatabaseName() !== ':memory:') {
            throw new LogicException('Feature test harus menggunakan SQLite in-memory.');
        }

        return $app;
    }
}
