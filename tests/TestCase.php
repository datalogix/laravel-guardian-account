<?php

namespace Datalogix\GuardianAccount\Tests;

use Datalogix\Guardian\Testing\TestCase as GuardianTestCase;
use Datalogix\GuardianAccount\AccountServiceProvider;

/**
 * Guardian's own test case, with the plugin installed.
 */
abstract class TestCase extends GuardianTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AccountServiceProvider::class];
    }

    protected function fixtureViewPaths(): array
    {
        return [__DIR__.'/Fixtures/views/guardian'];
    }
}
