<?php

declare(strict_types=1);

namespace Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Wearepixel\Australia\AustraliaServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [AustraliaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('australia.abr.guid', 'test-guid');
    }
}
